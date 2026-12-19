<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('financial_journals')) {
            return;
        }

        Schema::table('financial_journals', function (Blueprint $table): void {
            if (! Schema::hasColumn('financial_journals', 'source_type')) {
                $table->string('source_type', 120)->nullable()->after('reference_no');
            }
            if (! Schema::hasColumn('financial_journals', 'source_id')) {
                $table->unsignedBigInteger('source_id')->nullable()->after('source_type');
            }
            if (! Schema::hasIndex('financial_journals', 'financial_journals_source_idx')) {
                $table->index(['shop_id', 'source_type', 'source_id'], 'financial_journals_source_idx');
            }
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('financial_journals')) {
            return;
        }

        Schema::table('financial_journals', function (Blueprint $table): void {
            $table->dropIndex('financial_journals_source_idx');
            if (Schema::hasColumn('financial_journals', 'source_id')) {
                $table->dropColumn('source_id');
            }
            if (Schema::hasColumn('financial_journals', 'source_type')) {
                $table->dropColumn('source_type');
            }
        });
    }
};
