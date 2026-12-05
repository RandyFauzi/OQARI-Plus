<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('users', 'outlet_password_pending')) {
            Schema::table('users', fn (Blueprint $table) => $table->boolean('outlet_password_pending')->default(false));
        }

        DB::table('branches')
            ->join('shops', 'shops.id', '=', 'branches.shop_id')
            ->where('shops.branches_enabled', true)
            ->where('branches.is_active', true)
            ->select('branches.id')
            ->chunkById(100, function (Collection $branches): void {
                foreach ($branches as $branch) {
                    $this->provisionAccount($branch->id);
                }
            }, 'branches.id', 'id');
    }

    public function down(): void
    {
        // Preserve provisioned users and any activity recorded after setup.
        Schema::table('users', fn (Blueprint $table) => $table->dropColumn('outlet_password_pending'));
    }

    private function provisionAccount(int $branchId): void
    {
        DB::transaction(function () use ($branchId): void {
            $branch = DB::table('branches')->where('is_active', true)->lockForUpdate()->find($branchId);
            if (! $branch || DB::table('users')->where('outlet_branch_id', $branchId)->exists()) {
                return;
            }

            $email = 'outlet-'.$branchId.'@outlet.oqari.test';
            while (DB::table('users')->where('email', $email)->exists()) {
                $email = 'outlet-'.$branchId.'-'.Str::lower(Str::random(8)).'@outlet.oqari.test';
            }

            DB::table('users')->insert([
                'shop_id' => $branch->shop_id,
                'outlet_branch_id' => $branchId,
                'name' => $branch->name,
                'email' => $email,
                'password' => Hash::make(Str::password(32)),
                'role' => 'outlet',
                'outlet_password_pending' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        });
    }
};
