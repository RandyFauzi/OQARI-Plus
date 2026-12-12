<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Shop;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Tests\TestCase;

class TenantIsolationTest extends TestCase
{
    use RefreshDatabase;

    public function test_belongs_to_shop_blocks_cross_tenant_write_when_authenticated(): void
    {
        $shopA = Shop::factory()->create();
        $shopB = Shop::factory()->create();
        $userA = User::factory()->create(['shop_id' => $shopA->id, 'role' => 'owner']);

        $this->actingAs($userA);

        try {
            Category::create([
                'shop_id' => $shopB->id,
                'name' => 'Cross Tenant Category',
            ]);
            $this->fail('Expected NotFoundHttpException was not thrown.');
        } catch (NotFoundHttpException $e) {
            $this->assertSame(404, $e->getStatusCode());
        }

        $this->assertDatabaseMissing('categories', [
            'shop_id' => $shopB->id,
            'name' => 'Cross Tenant Category',
        ]);
    }

    public function test_belongs_to_shop_auto_fills_shop_id_and_scopes_queries_to_authenticated_shop(): void
    {
        $shopA = Shop::factory()->create();
        $shopB = Shop::factory()->create();
        $userA = User::factory()->create(['shop_id' => $shopA->id, 'role' => 'owner']);
        $userB = User::factory()->create(['shop_id' => $shopB->id, 'role' => 'owner']);

        $this->actingAs($userA);
        $catA = Category::create(['name' => 'Category A']);
        $this->assertSame($shopA->id, $catA->shop_id);

        $this->actingAs($userB);
        $catB = Category::create(['name' => 'Category B']);
        $this->assertSame($shopB->id, $catB->shop_id);

        $this->actingAs($userA);
        $visibleIds = Category::query()->pluck('id')->all();

        $this->assertSame([$catA->id], $visibleIds);
    }

    public function test_resolve_branch_returns_forbidden_when_outlet_user_has_no_shop(): void
    {
        $outletUser = User::factory()->create([
            'shop_id' => null,
            'role' => 'outlet',
            'outlet_branch_id' => null,
            'is_active' => true,
        ]);

        $this->actingAs($outletUser)
            ->get(route('admin.dashboard'))
            ->assertForbidden();
    }
}
