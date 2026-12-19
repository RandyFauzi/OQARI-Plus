<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasColumn('shops', 'allow_negative_stock')) {
            return;
        }

        Schema::table('shops', function (Blueprint $table): void {
            $table->boolean('allow_negative_stock')->default(false)->after('is_open');
        });
    }

    public function down(): void
    {
        if (! Schema::hasColumn('shops', 'allow_negative_stock')) {
            return;
        }

        Schema::table('shops', function (Blueprint $table): void {
            $table->dropColumn('allow_negative_stock');
        });
    }
};
