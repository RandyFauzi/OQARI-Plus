<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('orders')) {
            return;
        }

        Schema::table('orders', function (Blueprint $table): void {
            if (! Schema::hasColumn('orders', 'order_channel')) {
                $table->string('order_channel', 32)->nullable()->after('fulfillment_type');
                $table->index(['shop_id', 'order_channel'], 'orders_shop_order_channel_idx');
            }
            if (! Schema::hasColumn('orders', 'merchant_order_code')) {
                $table->string('merchant_order_code', 64)->nullable()->after('order_channel');
            }
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('orders')) {
            return;
        }

        Schema::table('orders', function (Blueprint $table): void {
            if (Schema::hasColumn('orders', 'order_channel')) {
                $table->dropIndex('orders_shop_order_channel_idx');
                $table->dropColumn('order_channel');
            }
            if (Schema::hasColumn('orders', 'merchant_order_code')) {
                $table->dropColumn('merchant_order_code');
            }
        });
    }
};
