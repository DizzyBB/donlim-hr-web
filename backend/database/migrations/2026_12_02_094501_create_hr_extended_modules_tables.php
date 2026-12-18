<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tna_plans', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->string('type')->default('internal'); // internal, external
            $table->string('department')->nullable();
            $table->string('planned_period')->nullable();
            $table->unsignedInteger('participants_count')->default(1);
            $table->decimal('estimated_cost', 15, 2)->default(0);
            $table->decimal('actual_cost', 15, 2)->default(0);
            $table->string('status')->default('planned'); // planned, approved, ongoing, completed, cancelled
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        Schema::create('training_agreements', function (Blueprint $table) {
            $table->id();
            $table->string('agreement_number')->nullable();
            $table->foreignId('karyawan_id')->nullable()->constrained('karyawans')->nullOnDelete();
            $table->string('employee_name')->nullable();
            $table->string('training_title');
            $table->decimal('training_cost', 15, 2)->default(0);
            $table->unsignedInteger('bond_months')->default(12);
            $table->date('start_date')->nullable();
            $table->date('end_date')->nullable();
            $table->string('termination_basis')->nullable();
            $table->string('status')->default('active'); // active, completed, terminated
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        Schema::create('compensation_rules', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->string('termination_basis')->default('RESIGN');
            $table->string('calc_mode')->default('TENURE'); // TENURE, FLAT
            $table->unsignedInteger('min_months')->default(0);
            $table->unsignedInteger('max_months')->nullable();
            $table->decimal('rate_percent', 5, 2)->default(100);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('training_activities', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->string('category')->default('training');
            $table->string('planned_period')->nullable();
            $table->decimal('estimated_cost', 15, 2)->default(0);
            $table->decimal('actual_cost', 15, 2)->default(0);
            $table->string('status')->default('planned'); // planned, ongoing, completed, cancelled
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        Schema::create('certificates', function (Blueprint $table) {
            $table->id();
            $table->foreignId('karyawan_id')->nullable()->constrained('karyawans')->nullOnDelete();
            $table->string('certification_type');
            $table->string('certificate_number')->nullable();
            $table->date('issued_at')->nullable();
            $table->date('expires_at')->nullable();
            $table->boolean('is_renewed')->default(false);
            $table->text('renewal_notes')->nullable();
            $table->string('file_path')->nullable();
            $table->timestamps();
        });

        Schema::create('career_records', function (Blueprint $table) {
            $table->id();
            $table->foreignId('karyawan_id')->nullable()->constrained('karyawans')->nullOnDelete();
            $table->string('type'); // mutation, promotion, permanent, salary, recommendation
            $table->string('title');
            $table->string('from_value')->nullable();
            $table->string('to_value')->nullable();
            $table->date('effective_date')->nullable();
            $table->string('status')->default('pending'); // pending, approved, rejected, completed
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        Schema::create('internal_documents', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('category')->default('general');
            $table->string('file_path');
            $table->string('mime_type')->nullable();
            $table->unsignedBigInteger('file_size')->default(0);
            $table->foreignId('uploaded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('audit_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('actor_name')->nullable();
            $table->string('action');
            $table->string('entity');
            $table->string('entity_id')->nullable();
            $table->text('detail')->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('audit_logs');
        Schema::dropIfExists('internal_documents');
        Schema::dropIfExists('career_records');
        Schema::dropIfExists('certificates');
        Schema::dropIfExists('training_activities');
        Schema::dropIfExists('compensation_rules');
        Schema::dropIfExists('training_agreements');
        Schema::dropIfExists('tna_plans');
    }
};
