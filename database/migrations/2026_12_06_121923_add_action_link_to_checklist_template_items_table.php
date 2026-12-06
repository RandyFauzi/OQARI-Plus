<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('checklist_template_items', function (Blueprint $table): void {
            if (! Schema::hasColumn('checklist_template_items', 'action_route')) {
                $table->string('action_route', 80)->nullable()->after('require_photo');
            }
            if (! Schema::hasColumn('checklist_template_items', 'action_label')) {
                $table->string('action_label', 80)->nullable()->after('action_route');
            }
        });
    }

    public function down(): void
    {
        Schema::table('checklist_template_items', function (Blueprint $table): void {
            $columns = array_values(array_filter([
                Schema::hasColumn('checklist_template_items', 'action_label') ? 'action_label' : null,
                Schema::hasColumn('checklist_template_items', 'action_route') ? 'action_route' : null,
            ]));
            if ($columns !== []) {
                $table->dropColumn($columns);
            }
        });
    }
};
