<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            if (! Schema::hasColumn('users', 'staff_code')) {
                $table->string('staff_code', 32)->nullable()->after('email');
                $table->unique(['shop_id', 'staff_code'], 'users_shop_staff_code_unique');
            }
            $table->string('email')->nullable()->change();
            $table->string('password')->nullable()->change();
        });

        $crewRoles = ['admin', 'manager', 'cashier', 'barista', 'kitchen', 'crew'];
        $shops = DB::table('users')
            ->whereIn('role', $crewRoles)
            ->whereNull('staff_code')
            ->whereNotNull('shop_id')
            ->distinct()
            ->pluck('shop_id');

        foreach ($shops as $shopId) {
            $users = DB::table('users')
                ->where('shop_id', $shopId)
                ->whereIn('role', $crewRoles)
                ->whereNull('staff_code')
                ->orderBy('id')
                ->get(['id']);

            $seq = 1;
            foreach ($users as $row) {
                do {
                    $candidate = sprintf('STF-%03d', $seq++);
                    $exists = DB::table('users')
                        ->where('shop_id', $shopId)
                        ->where('staff_code', $candidate)
                        ->exists();
                } while ($exists);

                DB::table('users')
                    ->where('id', $row->id)
                    ->update(['staff_code' => $candidate]);
            }
        }
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            if (Schema::hasColumn('users', 'staff_code')) {
                $table->dropUnique('users_shop_staff_code_unique');
                $table->dropColumn('staff_code');
            }
        });
    }
};
