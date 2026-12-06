<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table): void {
            if (! Schema::hasColumn('products', 'is_merchant_price_active')) {
                $table->boolean('is_merchant_price_active')->default(false)->after('is_discount_active');
            }
            if (! Schema::hasColumn('products', 'merchant_prices')) {
                $table->json('merchant_prices')->nullable()->after('is_merchant_price_active');
            }
        });
    }

    public function down(): void
    {
        Schema::table('products', function (Blueprint $table): void {
            $columns = array_values(array_filter([
                Schema::hasColumn('products', 'merchant_prices') ? 'merchant_prices' : null,
                Schema::hasColumn('products', 'is_merchant_price_active') ? 'is_merchant_price_active' : null,
            ]));
            if ($columns !== []) {
                $table->dropColumn($columns);
            }
        });
    }
};
