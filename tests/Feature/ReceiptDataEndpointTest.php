<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\Shop;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReceiptDataEndpointTest extends TestCase
{
    use RefreshDatabase;

    public function test_receipt_data_endpoint_returns_formatted_json_and_enforces_shop_isolation(): void
    {
        $shop = Shop::factory()->create(['onboarding_status' => 'completed', 'name' => 'Burgerkat Demo']);
        $cashier = User::factory()->create(['shop_id' => $shop->id, 'role' => 'cashier']);
        $product = Product::factory()->create(['shop_id' => $shop->id, 'price' => 32000, 'name' => 'Sultan']);

        $order = Order::create([
            'shop_id' => $shop->id,
            'order_number' => 'OQR-20261206-0013',
            'order_status' => 'COMPLETED',
            'payment_status' => 'PAID',
            'payment_method' => 'CASH',
            'fulfillment_type' => 'TAKEAWAY',
            'subtotal' => 32000,
            'grand_total' => 32000,
            'amount_paid' => 50000,
            'change_amount' => 18000,
            'user_id' => $cashier->id,
        ]);

        OrderItem::create([
            'order_id' => $order->id,
            'product_id' => $product->id,
            'product_name' => 'Sultan',
            'quantity' => 1,
            'unit_price' => 32000,
            'subtotal' => 32000,
            'status' => 'completed',
        ]);

        $this->actingAs($cashier)
            ->getJson(route('admin.orders.receipt-data', $order->id))
            ->assertOk()
            ->assertJsonPath('order_id', $order->id)
            ->assertJsonPath('shop.name', 'Burgerkat Demo')
            ->assertJsonPath('grand_total', 32000)
            ->assertJsonPath('items.0.name', 'Sultan');

        $otherShop = Shop::factory()->create(['onboarding_status' => 'completed']);
        $otherUser = User::factory()->create(['shop_id' => $otherShop->id, 'role' => 'cashier']);

        $this->actingAs($otherUser)
            ->getJson(route('admin.orders.receipt-data', $order->id))
            ->assertNotFound();
    }
}
