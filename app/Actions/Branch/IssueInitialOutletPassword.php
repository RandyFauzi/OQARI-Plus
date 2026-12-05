<?php

namespace App\Actions\Branch;

use App\Models\Shop;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class IssueInitialOutletPassword
{
    /** @return array{account: User, password: string} */
    public function execute(Shop $shop, int $branchId): array
    {
        return DB::transaction(function () use ($shop, $branchId): array {
            $shop->branches()->where('is_active', true)->lockForUpdate()->findOrFail($branchId);
            $account = $shop->users()->where('role', 'outlet')->unarchived()->where('is_active', true)
                ->where('outlet_branch_id', $branchId)->lockForUpdate()->firstOrFail();
            abort_unless($account->outlet_password_pending, 409, 'Kata sandi awal sudah dibuat. Tetapkan kata sandi baru dari Akun Outlet jika diperlukan.');

            $password = Str::password(24);
            $account->forceFill([
                'password' => $password,
                'outlet_password_pending' => false,
                'account_version' => (int) $account->account_version + 1,
                'remember_token' => null,
            ])->save();

            return ['account' => $account, 'password' => $password];
        });
    }
}
