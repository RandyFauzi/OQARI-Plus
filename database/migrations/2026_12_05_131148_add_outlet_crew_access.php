<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('shops', 'outlet_login_enabled')) {
            Schema::table('shops', fn (Blueprint $table) => $table->boolean('outlet_login_enabled')->default(false));
        }
        if (! Schema::hasColumn('users', 'outlet_branch_id')) {
            Schema::table('users', fn (Blueprint $table) => $table->foreignId('outlet_branch_id')->nullable()->unique()->constrained('branches')->nullOnDelete());
        }
        if (! Schema::hasColumn('users', 'crew_pin_hash')) {
            Schema::table('users', fn (Blueprint $table) => $table->string('crew_pin_hash')->nullable());
        }
        if (! Schema::hasColumn('orders', 'operator_id')) {
            Schema::table('orders', fn (Blueprint $table) => $table->foreignId('operator_id')->nullable()->constrained('users')->nullOnDelete());
        }
        if (Schema::hasTable('outlet_crew_sessions')) {
            return;
        }
        Schema::create('outlet_crew_sessions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('outlet_user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('crew_user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('branch_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('account_version');
            $table->timestamp('started_at');
            $table->timestamp('expires_at');
            $table->timestamp('ended_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('outlet_crew_sessions');
        Schema::table('orders', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('operator_id');
        });
        Schema::table('users', function (Blueprint $table): void {
            $table->dropForeign(['outlet_branch_id']);
            $table->dropUnique(['outlet_branch_id']);
            $table->dropColumn(['outlet_branch_id', 'crew_pin_hash']);
        });
        Schema::table('shops', function (Blueprint $table): void {
            $table->dropColumn('outlet_login_enabled');
        });
    }
};
