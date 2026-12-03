<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('whatsapp_connections') && ! Schema::hasColumn('whatsapp_connections', 'qr_data_url')) {
            Schema::table('whatsapp_connections', function (Blueprint $table): void {
                $table->text('qr_data_url')->nullable()->after('phone_number');
            });
        }

        if (! Schema::hasTable('whatsapp_message_logs')) {
            Schema::create('whatsapp_message_logs', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('shop_id')->constrained()->cascadeOnDelete();
                $table->string('tenant_id', 64)->index();
                $table->string('session_id', 64)->default('default');
                $table->string('direction', 16)->default('outbound');
                $table->string('job_id', 100)->nullable()->index();
                $table->string('msg_id', 120)->nullable();
                $table->string('phone', 32);
                $table->text('message');
                $table->string('priority', 16)->default('normal');
                $table->string('status', 32)->default('queued');
                $table->text('error')->nullable();
                $table->timestamp('sent_at')->nullable();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('whatsapp_message_logs');

        if (Schema::hasTable('whatsapp_connections') && Schema::hasColumn('whatsapp_connections', 'qr_data_url')) {
            Schema::table('whatsapp_connections', function (Blueprint $table): void {
                $table->dropColumn('qr_data_url');
            });
        }
    }
};
