<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\Shop;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class StaffIdAuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_staff_can_be_created_without_email_or_password_and_gets_auto_staff_code(): void
    {
        $shop = Shop::factory()->create();
        $owner = User::factory()->create([
            'shop_id' => $shop->id,
            'role' => 'owner',
            'is_active' => true,
        ]);

        $this->actingAs($owner)
            ->post(route('admin.users.store'), [
                'name' => 'Kasir Pagi',
                'role' => 'cashier',
                'crew_pin' => '123456',
                'permission_mode' => 'role',
            ])
            ->assertRedirect(route('admin.users.index'))
            ->assertSessionHasNoErrors();

        $staff = User::where('shop_id', $shop->id)->where('name', 'Kasir Pagi')->firstOrFail();
        $this->assertNull($staff->email);
        $this->assertNull($staff->password);
        $this->assertSame('STF-001', $staff->staff_code);
        $this->assertTrue(Hash::check('123456', (string) $staff->crew_pin_hash));
    }

    public function test_warehouse_role_still_requires_email_and_password(): void
    {
        $shop = Shop::factory()->create();
        $owner = User::factory()->create([
            'shop_id' => $shop->id,
            'role' => 'owner',
            'is_active' => true,
        ]);

        $this->actingAs($owner)
            ->post(route('admin.users.store'), [
                'name' => 'Gudang Tanpa Email',
                'role' => 'warehouse',
                'permission_mode' => 'role',
            ])
            ->assertSessionHasErrors(['email', 'password']);
    }

    public function test_staff_code_is_unique_per_shop_but_allowed_across_different_shops(): void
    {
        $shopA = Shop::factory()->create();
        $shopB = Shop::factory()->create();
        $ownerA = User::factory()->create(['shop_id' => $shopA->id, 'role' => 'owner', 'is_active' => true]);
        $ownerB = User::factory()->create(['shop_id' => $shopB->id, 'role' => 'owner', 'is_active' => true]);

        $this->actingAs($ownerA)
            ->post(route('admin.users.store'), [
                'name' => 'Barista A',
                'role' => 'barista',
                'staff_code' => 'KSR-01',
                'crew_pin' => '112233',
            ])
            ->assertSessionHasNoErrors();

        $this->actingAs($ownerA)
            ->post(route('admin.users.store'), [
                'name' => 'Barista Duplikat',
                'role' => 'barista',
                'staff_code' => 'KSR-01',
                'crew_pin' => '445566',
            ])
            ->assertSessionHasErrors(['staff_code']);

        $this->actingAs($ownerB)
            ->post(route('admin.users.store'), [
                'name' => 'Barista B',
                'role' => 'barista',
                'staff_code' => 'KSR-01',
                'crew_pin' => '654321',
            ])
            ->assertSessionHasNoErrors();
    }

    public function test_outlet_crew_can_login_using_staff_code_and_pin(): void
    {
        $shop = Shop::factory()->create(['branches_enabled' => true]);
        $branch = Branch::factory()->create(['shop_id' => $shop->id, 'is_active' => true]);
        $outlet = User::factory()->create([
            'shop_id' => $shop->id,
            'role' => 'outlet',
            'outlet_branch_id' => $branch->id,
            'outlet_password_pending' => false,
            'is_active' => true,
        ]);

        $crew = User::factory()->create([
            'shop_id' => $shop->id,
            'email' => null,
            'password' => null,
            'staff_code' => 'STF-009',
            'role' => 'cashier',
            'crew_pin_hash' => Hash::make('987654'),
            'is_active' => true,
        ]);

        $this->actingAs($outlet)
            ->post(route('admin.outlet.crew.login'), [
                'staff_code' => 'stf-009',
                'password' => '987654',
            ])
            ->assertRedirect(route('admin.outlet.dashboard'))
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('outlet_crew_sessions', [
            'outlet_user_id' => $outlet->id,
            'crew_user_id' => $crew->id,
        ]);
    }
}
