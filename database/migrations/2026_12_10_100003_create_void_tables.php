<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('void_reasons')) {
            Schema::create('void_reasons', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('shop_id')->nullable()->constrained()->cascadeOnDelete();
                $table->string('code', 40);
                $table->string('label', 120);
                $table->boolean('requires_note')->default(false);
                $table->boolean('requires_approval')->default(true);
                $table->string('default_stock_action', 16)->default('restock');
                $table->boolean('is_active')->default(true);
                $table->timestamps();

                $table->unique(['shop_id', 'code']);
                $table->index(['shop_id', 'is_active']);
            });
        }

        if (! Schema::hasTable('void_transactions')) {
            Schema::create('void_transactions', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('shop_id')->constrained()->cascadeOnDelete();
                $table->string('void_number', 40)->unique();
                $table->foreignId('order_id')->constrained()->cascadeOnDelete();
                $table->foreignId('cash_register_session_id')->nullable()->constrained()->nullOnDelete();
                $table->string('scope', 16);
                $table->foreignId('void_reason_id')->nullable()->constrained('void_reasons')->nullOnDelete();
                $table->string('reason_code', 40);
                $table->text('reason_note')->nullable();
                $table->decimal('total_void_amount', 15, 2);
                $table->decimal('cash_refund_amount', 15, 2)->default(0);
                $table->decimal('non_cash_refund_amount', 15, 2)->default(0);
                $table->string('idempotency_key', 100)->nullable();
                $table->foreignId('requested_by')->constrained('users')->restrictOnDelete();
                $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamp('voided_at');
                $table->timestamps();

                $table->unique(['shop_id', 'idempotency_key']);
                $table->index(['shop_id', 'order_id']);
                $table->index(['shop_id', 'voided_at']);
            });
        }

        if (! Schema::hasTable('void_transaction_items')) {
            Schema::create('void_transaction_items', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('void_transaction_id')->constrained('void_transactions')->cascadeOnDelete();
                $table->foreignId('order_item_id')->constrained('order_items')->cascadeOnDelete();
                $table->foreignId('product_id')->nullable()->constrained('products')->nullOnDelete();
                $table->decimal('quantity_voided', 12, 3);
                $table->decimal('unit_price', 15, 2);
                $table->decimal('amount_voided', 15, 2);
                $table->string('stock_disposition', 16)->default('none');
                $table->timestamps();

                $table->index('order_item_id');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('void_transaction_items');
        Schema::dropIfExists('void_transactions');
        Schema::dropIfExists('void_reasons');
    }
};
