<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('orders') && ! Schema::hasColumn('orders', 'merchant_fee_amount')) {
            Schema::table('orders', function (Blueprint $table): void {
                $table->decimal('merchant_fee_amount', 12, 2)->default(0)->after('discount_amount');
            });
        }

        if (Schema::hasTable('order_items') && ! Schema::hasColumn('order_items', 'merchant_fee_amount')) {
            Schema::table('order_items', function (Blueprint $table): void {
                $table->decimal('merchant_fee_amount', 12, 2)->default(0)->after('subtotal');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('orders') && Schema::hasColumn('orders', 'merchant_fee_amount')) {
            Schema::table('orders', function (Blueprint $table): void {
                $table->dropColumn('merchant_fee_amount');
            });
        }

        if (Schema::hasTable('order_items') && Schema::hasColumn('order_items', 'merchant_fee_amount')) {
            Schema::table('order_items', function (Blueprint $table): void {
                $table->dropColumn('merchant_fee_amount');
            });
        }
    }
};
