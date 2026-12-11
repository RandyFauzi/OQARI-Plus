<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('modifiers')) {
            Schema::table('modifiers', function (Blueprint $table): void {
                if (! Schema::hasColumn('modifiers', 'is_merchant_price_active')) {
                    $table->boolean('is_merchant_price_active')->default(false)->after('price_adjustment');
                }
                if (! Schema::hasColumn('modifiers', 'merchant_prices')) {
                    $table->json('merchant_prices')->nullable()->after('is_merchant_price_active');
                }
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('modifiers')) {
            Schema::table('modifiers', function (Blueprint $table): void {
                if (Schema::hasColumn('modifiers', 'merchant_prices')) {
                    $table->dropColumn('merchant_prices');
                }
                if (Schema::hasColumn('modifiers', 'is_merchant_price_active')) {
                    $table->dropColumn('is_merchant_price_active');
                }
            });
        }
    }
};
