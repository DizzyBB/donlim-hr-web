<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tna_plans', function (Blueprint $table) {
            $table->string('section')->nullable()->after('department');
            $table->string('position')->nullable()->after('section');
            $table->unsignedSmallInteger('plan_year')->nullable()->after('position');
            $table->string('priority')->default('MEDIUM')->after('plan_year'); // HIGH, MEDIUM, LOW

            $table->string('target_participant')->nullable()->after('participants_count');
            $table->decimal('current_competency', 5, 2)->nullable()->after('target_participant');
            $table->decimal('required_competency', 5, 2)->nullable()->after('current_competency');
            $table->text('gap_cause')->nullable()->after('required_competency');
            $table->text('problem')->nullable()->after('gap_cause');
            $table->text('impact')->nullable()->after('problem');
            $table->text('training_plan')->nullable()->after('impact');
            $table->string('training_method')->nullable()->after('training_plan'); // OJT, IHT, PT
            $table->text('other_solution')->nullable()->after('training_method');

            $table->string('actual_period')->nullable()->after('planned_period');
            $table->string('duration_text')->nullable()->after('actual_period');
            $table->text('actual_budget_note')->nullable()->after('actual_cost');
            $table->string('coordinator')->nullable()->after('actual_budget_note');
            $table->text('objective')->nullable()->after('coordinator');
            $table->string('method_text')->nullable()->after('objective');
            $table->string('assessment_method')->nullable()->after('method_text');
            $table->string('material_status')->nullable()->after('assessment_method');
            $table->text('execution_note')->nullable()->after('material_status');

            $table->string('source_file')->nullable()->after('notes');
            $table->string('import_fingerprint', 64)->nullable()->index()->after('source_file');
        });
    }

    public function down(): void
    {
        Schema::table('tna_plans', function (Blueprint $table) {
            $table->dropColumn([
                'section',
                'position',
                'plan_year',
                'priority',
                'target_participant',
                'current_competency',
                'required_competency',
                'gap_cause',
                'problem',
                'impact',
                'training_plan',
                'training_method',
                'other_solution',
                'actual_period',
                'duration_text',
                'actual_budget_note',
                'coordinator',
                'objective',
                'method_text',
                'assessment_method',
                'material_status',
                'execution_note',
                'source_file',
                'import_fingerprint',
            ]);
        });
    }
};
