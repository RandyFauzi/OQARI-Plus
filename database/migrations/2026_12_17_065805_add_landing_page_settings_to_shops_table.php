<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('shops', function (Blueprint $table): void {
            if (! Schema::hasColumn('shops', 'landing_page_settings')) {
                $table->json('landing_page_settings')->nullable()->after('social_settings');
            }
        });
    }

    public function down(): void
    {
        Schema::table('shops', function (Blueprint $table): void {
            if (Schema::hasColumn('shops', 'landing_page_settings')) {
                $table->dropColumn('landing_page_settings');
            }
        });
    }
};
