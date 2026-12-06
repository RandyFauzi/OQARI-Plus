<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('checklist_templates')) {
            Schema::create('checklist_templates', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('shop_id')->constrained()->cascadeOnDelete();
                $table->foreignId('target_branch_id')->nullable()->constrained('branches')->cascadeOnDelete();
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->string('title');
                $table->text('description')->nullable();
                $table->string('frequency', 20)->default('DAILY');
                $table->json('target_roles')->nullable();
                $table->boolean('is_active')->default(true);
                $table->timestamps();

                $table->index(['shop_id', 'is_active']);
            });
        }

        if (! Schema::hasTable('checklist_template_items')) {
            Schema::create('checklist_template_items', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('checklist_template_id')->constrained('checklist_templates')->cascadeOnDelete();
                $table->string('title');
                $table->text('instructions')->nullable();
                $table->boolean('require_photo')->default(true);
                $table->unsignedInteger('sort_order')->default(0);
                $table->timestamps();

                $table->index(['checklist_template_id', 'sort_order'], 'checklist_items_template_order_idx');
            });
        }

        if (! Schema::hasTable('checklist_runs')) {
            Schema::create('checklist_runs', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('shop_id')->constrained()->cascadeOnDelete();
                $table->foreignId('branch_id')->nullable()->constrained('branches')->cascadeOnDelete();
                $table->foreignId('checklist_template_id')->constrained('checklist_templates')->cascadeOnDelete();
                $table->date('period_date');
                $table->timestamps();

                $table->index(['shop_id', 'period_date']);
                $table->unique(['checklist_template_id', 'branch_id', 'period_date'], 'checklist_runs_unique_period');
            });
        }

        if (! Schema::hasTable('checklist_submissions')) {
            Schema::create('checklist_submissions', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('checklist_run_id')->constrained('checklist_runs')->cascadeOnDelete();
                $table->foreignId('checklist_template_item_id')->constrained('checklist_template_items')->cascadeOnDelete();
                $table->foreignId('shop_id')->constrained()->cascadeOnDelete();
                $table->foreignId('branch_id')->nullable()->constrained('branches')->cascadeOnDelete();
                $table->foreignId('submitted_by_user_id')->nullable()->constrained('users')->nullOnDelete();
                $table->foreignId('outlet_user_id')->nullable()->constrained('users')->nullOnDelete();
                $table->string('evidence_photo_path')->nullable();
                $table->text('notes')->nullable();
                $table->timestamp('submitted_at');
                $table->timestamps();

                $table->unique(['checklist_run_id', 'checklist_template_item_id'], 'checklist_sub_unique_run_item');
                $table->index(['shop_id', 'checklist_template_item_id', 'submitted_at'], 'checklist_sub_item_history_idx');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('checklist_submissions');
        Schema::dropIfExists('checklist_runs');
        Schema::dropIfExists('checklist_template_items');
        Schema::dropIfExists('checklist_templates');
    }
};
