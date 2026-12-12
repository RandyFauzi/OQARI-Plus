<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('system_error_logs')) {
            return;
        }

        Schema::create('system_error_logs', function (Blueprint $table): void {
            $table->id();
            $table->string('fingerprint', 64)->unique();
            $table->string('exception_class');
            $table->text('message');
            $table->string('file');
            $table->unsignedInteger('line')->default(0);
            $table->string('app_frame')->nullable();
            $table->text('url')->nullable();
            $table->string('method', 16)->nullable();
            $table->string('route_name')->nullable();
            $table->unsignedBigInteger('shop_id')->nullable()->index();
            $table->string('shop_name')->nullable();
            $table->unsignedBigInteger('branch_id')->nullable();
            $table->unsignedBigInteger('user_id')->nullable();
            $table->string('user_role', 50)->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->json('request_payload')->nullable();
            $table->text('trace_excerpt')->nullable();
            $table->unsignedInteger('occurrences')->default(1);
            $table->timestamp('last_emailed_at')->nullable();
            $table->timestamp('last_seen_at')->index();
            $table->timestamp('resolved_at')->nullable()->index();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('system_error_logs');
    }
};
