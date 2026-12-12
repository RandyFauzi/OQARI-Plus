<?php

namespace Tests\Feature;

use App\Models\Shop;
use App\Models\SuperAdminAuditLog;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class SuperAdminUserManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_superadmin_can_filter_users_by_category_and_search(): void
    {
        $superadmin = User::factory()->create(['role' => 'superadmin', 'shop_id' => null, 'name' => 'Root Platform']);
        $shop = Shop::factory()->create(['name' => 'Kopi Test']);
        $owner = User::factory()->create(['role' => 'owner', 'shop_id' => $shop->id, 'name' => 'Owner Satu']);
        $outlet = User::factory()->create(['role' => 'outlet', 'shop_id' => $shop->id, 'name' => 'Terminal Outlet Satu']);
        $warehouse = User::factory()->create(['role' => 'warehouse', 'shop_id' => $shop->id, 'name' => 'Gudang Satu']);
        $cashier = User::factory()->create(['role' => 'cashier', 'shop_id' => $shop->id, 'name' => 'Kasir Satu', 'staff_code' => 'STF-001']);

        $this->actingAs($superadmin)
            ->get(route('superadmin.users.index', ['category' => 'superadmin']))
            ->assertOk()
            ->assertSee($superadmin->name)
            ->assertDontSee($owner->name)
            ->assertDontSee($cashier->name);

        $this->get(route('superadmin.users.index', ['category' => 'owner']))
            ->assertOk()
            ->assertSee($owner->name)
            ->assertDontSee($superadmin->email);

        $this->get(route('superadmin.users.index', ['category' => 'outlet']))
            ->assertOk()
            ->assertSee($outlet->name)
            ->assertDontSee($owner->name);

        $this->get(route('superadmin.users.index', ['category' => 'backoffice']))
            ->assertOk()
            ->assertSee($warehouse->name)
            ->assertDontSee($cashier->name);

        $this->get(route('superadmin.users.index', ['category' => 'crew', 'user_search' => 'STF-001']))
            ->assertOk()
            ->assertSee($cashier->name)
            ->assertDontSee($warehouse->name);
    }

    public function test_superadmin_can_crud_superadmin_accounts_and_cannot_delete_self(): void
    {
        $superadmin = User::factory()->create(['role' => 'superadmin', 'shop_id' => null]);
        $shop = Shop::factory()->create();

        $this->actingAs($superadmin)
            ->post(route('superadmin.users.store'), [
                'name' => 'Admin Platform Kedua',
                'email' => 'platform2@oqari.test',
                'password' => 'SuperSecret123',
                'role' => 'superadmin',
                'shop_id' => $shop->id,
            ])
            ->assertRedirect(route('superadmin.users.index', ['category' => 'superadmin']));

        $created = User::where('email', 'platform2@oqari.test')->firstOrFail();
        $this->assertSame('superadmin', $created->role);
        $this->assertNull($created->shop_id);
        $this->assertTrue(Hash::check('SuperSecret123', $created->password));
        $this->assertTrue(SuperAdminAuditLog::where('action', 'user.created')->where('target_id', $created->id)->exists());

        $this->put(route('superadmin.users.update', $created), [
            'name' => 'Admin Platform Revisi',
            'email' => 'platform2@oqari.test',
            'role' => 'superadmin',
            'shop_id' => $shop->id,
        ])->assertRedirect(route('superadmin.users.index'));

        $created->refresh();
        $this->assertSame('Admin Platform Revisi', $created->name);
        $this->assertNull($created->shop_id);
        $this->assertTrue(SuperAdminAuditLog::where('action', 'user.updated')->where('target_id', $created->id)->exists());

        $this->delete(route('superadmin.users.destroy', $superadmin))
            ->assertSessionHas('error');
        $this->assertDatabaseHas('users', ['id' => $superadmin->id]);

        $this->delete(route('superadmin.users.destroy', $created))
            ->assertSessionHas('success');
        $this->assertDatabaseMissing('users', ['id' => $created->id]);
    }
}
