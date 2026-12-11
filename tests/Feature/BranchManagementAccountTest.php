<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\Shop;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class BranchManagementAccountTest extends TestCase
{
    use RefreshDatabase;

    public function test_owner_can_create_branch_with_outlet_email_and_password(): void
    {
        $shop = Shop::factory()->create(['branches_enabled' => true]);
        $owner = User::factory()->create(['shop_id' => $shop->id, 'role' => 'owner', 'is_active' => true]);

        $this->actingAs($owner)
            ->post(route('admin.branches.store'), [
                'name' => 'Outlet Kemang',
                'address' => 'Jl. Kemang Raya No. 10',
                'outlet_email' => 'kemang@burgerkat.test',
                'outlet_password' => 'rahasia1234',
            ])
            ->assertRedirect(route('admin.branches.index'))
            ->assertSessionHasNoErrors();

        $branch = Branch::where('shop_id', $shop->id)->where('name', 'Outlet Kemang')->firstOrFail();
        $this->assertSame('Jl. Kemang Raya No. 10', $branch->address);

        $outletUser = User::where('outlet_branch_id', $branch->id)->where('role', 'outlet')->firstOrFail();
        $this->assertSame('kemang@burgerkat.test', $outletUser->email);
        $this->assertFalse($outletUser->outlet_password_pending);
        $this->assertTrue(Hash::check('rahasia1234', (string) $outletUser->password));
    }

    public function test_owner_can_edit_branch_details_and_outlet_account(): void
    {
        $shop = Shop::factory()->create(['branches_enabled' => true]);
        $owner = User::factory()->create(['shop_id' => $shop->id, 'role' => 'owner', 'is_active' => true]);
        $branch = Branch::factory()->create(['shop_id' => $shop->id, 'name' => 'Outlet Lama', 'address' => 'Alamat Lama', 'is_active' => true]);

        $this->actingAs($owner)
            ->put(route('admin.branches.update', $branch->id), [
                'edit_branch_id' => $branch->id,
                'name' => 'Outlet Baru',
                'address' => 'Jl. Sudirman No. 99',
                'outlet_email' => 'baru@burgerkat.test',
                'outlet_password' => 'passwordbaru123',
            ])
            ->assertRedirect(route('admin.branches.index'))
            ->assertSessionHasNoErrors();

        $branch->refresh();
        $this->assertSame('Outlet Baru', $branch->name);
        $this->assertSame('Jl. Sudirman No. 99', $branch->address);

        $outletUser = User::where('outlet_branch_id', $branch->id)->where('role', 'outlet')->firstOrFail();
        $this->assertSame('baru@burgerkat.test', $outletUser->email);
        $this->assertTrue(Hash::check('passwordbaru123', (string) $outletUser->password));
    }

    public function test_other_shop_owner_cannot_update_foreign_branch(): void
    {
        $shopA = Shop::factory()->create(['branches_enabled' => true]);
        $shopB = Shop::factory()->create(['branches_enabled' => true]);
        $ownerB = User::factory()->create(['shop_id' => $shopB->id, 'role' => 'owner', 'is_active' => true]);
        $branchA = Branch::factory()->create(['shop_id' => $shopA->id, 'is_active' => true]);

        $this->actingAs($ownerB)
            ->put(route('admin.branches.update', $branchA->id), [
                'name' => 'Hack',
            ])
            ->assertNotFound();
    }
}
