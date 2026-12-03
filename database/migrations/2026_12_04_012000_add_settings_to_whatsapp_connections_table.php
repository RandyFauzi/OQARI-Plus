<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('whatsapp_connections') && ! Schema::hasColumn('whatsapp_connections', 'settings')) {
            Schema::table('whatsapp_connections', function (Blueprint $table): void {
                $table->json('settings')->nullable()->after('last_error');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('whatsapp_connections') && Schema::hasColumn('whatsapp_connections', 'settings')) {
            Schema::table('whatsapp_connections', function (Blueprint $table): void {
                $table->dropColumn('settings');
            });
        }
    }
};
