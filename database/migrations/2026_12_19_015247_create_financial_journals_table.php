<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('financial_journals')) {
            return;
        }

        Schema::create('financial_journals', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('shop_id')->constrained()->cascadeOnDelete();
            $table->foreignId('branch_id')->nullable()->constrained()->nullOnDelete();
            $table->date('entry_date');
            $table->string('type', 20);
            $table->string('category', 80);
            $table->string('description', 255);
            $table->decimal('amount', 14, 2);
            $table->string('payment_method', 30)->default('CASH');
            $table->string('reference_no', 80)->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['shop_id', 'entry_date']);
            $table->index(['shop_id', 'branch_id', 'entry_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('financial_journals');
    }
};
