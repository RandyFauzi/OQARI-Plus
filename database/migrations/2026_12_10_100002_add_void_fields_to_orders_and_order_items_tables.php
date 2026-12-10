<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table): void {
            if (! Schema::hasColumn('orders', 'voided_amount')) {
                $table->decimal('voided_amount', 15, 2)->default(0)->after('grand_total');
            }
            if (! Schema::hasColumn('orders', 'refund_due_amount')) {
                $table->decimal('refund_due_amount', 15, 2)->default(0)->after('voided_amount');
            }
            if (! Schema::hasColumn('orders', 'voided_at')) {
                $table->timestamp('voided_at')->nullable()->after('refund_due_amount');
            }
            if (! Schema::hasColumn('orders', 'voided_by')) {
                $table->foreignId('voided_by')->nullable()->after('voided_at')->constrained('users')->nullOnDelete();
            }
            if (! Schema::hasColumn('orders', 'void_approved_by')) {
                $table->foreignId('void_approved_by')->nullable()->after('voided_by')->constrained('users')->nullOnDelete();
            }
        });

        Schema::table('order_items', function (Blueprint $table): void {
            if (! Schema::hasColumn('order_items', 'voided_quantity')) {
                $table->decimal('voided_quantity', 12, 3)->default(0)->after('quantity');
            }
            if (! Schema::hasColumn('order_items', 'voided_amount')) {
                $table->decimal('voided_amount', 15, 2)->default(0)->after('subtotal');
            }
            if (! Schema::hasColumn('order_items', 'voided_at')) {
                $table->timestamp('voided_at')->nullable()->after('voided_amount');
            }
            if (! Schema::hasColumn('order_items', 'voided_by')) {
                $table->foreignId('voided_by')->nullable()->after('voided_at')->constrained('users')->nullOnDelete();
            }
        });

        Schema::table('payments', function (Blueprint $table): void {
            if (! Schema::hasColumn('payments', 'refunded_amount')) {
                $table->decimal('refunded_amount', 15, 2)->default(0)->after('amount');
            }
            if (! Schema::hasColumn('payments', 'refund_status')) {
                $table->string('refund_status', 32)->default('NONE')->after('refunded_amount');
            }
        });
    }

    public function down(): void
    {
        Schema::table('payments', function (Blueprint $table): void {
            foreach (['refunded_amount', 'refund_status'] as $column) {
                if (Schema::hasColumn('payments', $column)) {
                    $table->dropColumn($column);
                }
            }
        });

        Schema::table('order_items', function (Blueprint $table): void {
            if (Schema::hasColumn('order_items', 'voided_by')) {
                $table->dropConstrainedForeignId('voided_by');
            }
            foreach (['voided_quantity', 'voided_amount', 'voided_at'] as $column) {
                if (Schema::hasColumn('order_items', $column)) {
                    $table->dropColumn($column);
                }
            }
        });

        Schema::table('orders', function (Blueprint $table): void {
            if (Schema::hasColumn('orders', 'void_approved_by')) {
                $table->dropConstrainedForeignId('void_approved_by');
            }
            if (Schema::hasColumn('orders', 'voided_by')) {
                $table->dropConstrainedForeignId('voided_by');
            }
            foreach (['voided_amount', 'refund_due_amount', 'voided_at'] as $column) {
                if (Schema::hasColumn('orders', $column)) {
                    $table->dropColumn($column);
                }
            }
        });
    }
};
