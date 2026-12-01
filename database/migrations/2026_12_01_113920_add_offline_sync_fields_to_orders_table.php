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
            if (! Schema::hasColumn('orders', 'offline_created_at')) {
                $table->timestamp('offline_created_at')->nullable()->after('paid_at');
            }
            if (! Schema::hasColumn('orders', 'synced_at')) {
                $table->timestamp('synced_at')->nullable()->after('offline_created_at');
            }
            if (! Schema::hasColumn('orders', 'local_receipt_no')) {
                $table->string('local_receipt_no', 32)->nullable()->after('synced_at');
            }
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('orders')) {
            return;
        }

        Schema::table('orders', function (Blueprint $table): void {
            $columns = array_values(array_filter([
                Schema::hasColumn('orders', 'offline_created_at') ? 'offline_created_at' : null,
                Schema::hasColumn('orders', 'synced_at') ? 'synced_at' : null,
                Schema::hasColumn('orders', 'local_receipt_no') ? 'local_receipt_no' : null,
            ]));

            if ($columns !== []) {
                $table->dropColumn($columns);
            }
        });
    }
};
