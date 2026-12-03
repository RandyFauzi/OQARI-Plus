<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('whatsapp_connections')) {
            Schema::create('whatsapp_connections', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('shop_id')->constrained()->cascadeOnDelete();
                $table->string('session_id', 64)->default('default');
                $table->string('tenant_id', 64)->index();
                $table->string('status', 32)->default('disconnected');
                $table->string('phone_number', 32)->nullable();
                $table->timestamp('last_connected_at')->nullable();
                $table->text('last_error')->nullable();
                $table->timestamps();

                $table->unique(['shop_id', 'session_id']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('whatsapp_connections');
    }
};
