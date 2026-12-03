<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('shops', 'ordering_mode')) {
            Schema::table('shops', function (Blueprint $table): void {
                $table->string('ordering_mode', 20)->default('qr_menu')->after('theme_style');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('shops', 'ordering_mode')) {
            Schema::table('shops', function (Blueprint $table): void {
                $table->dropColumn('ordering_mode');
            });
        }
    }
};
