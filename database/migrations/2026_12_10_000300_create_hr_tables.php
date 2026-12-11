<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * F04 — employees, contracts, basic salary data, shifts, attendance, leaves.
 * Money uses DECIMAL (never float). Cross-table links use composite
 * (tenant_id, id) foreign keys.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('shifts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->string('code', 30);
            $table->string('name_ar', 120);
            $table->string('name_en', 120);
            $table->string('kind', 20); // morning | evening | night | custom
            $table->time('start_time');
            $table->time('end_time'); // end <= start means the shift crosses midnight
            $table->unsignedSmallInteger('break_minutes')->default(0);
            $table->unsignedSmallInteger('grace_minutes')->default(0);
            $table->json('work_days'); // [0..6], 0 = Sunday
            $table->string('color', 20)->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['tenant_id', 'id']);
            $table->unique(['tenant_id', 'code']);
        });

        Schema::create('employees', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->string('employee_no', 30);
            $table->string('name_ar', 150);
            $table->string('name_en', 150)->nullable();
            $table->string('photo_path', 500)->nullable();
            $table->string('gender', 10)->nullable();
            $table->date('birth_date')->nullable();
            $table->string('nationality', 60)->nullable();
            $table->string('phone', 40)->nullable();
            $table->string('email', 190)->nullable();
            $table->string('address', 300)->nullable();
            $table->date('hire_date')->nullable();
            $table->string('employment_type', 20)->default('full_time');
            $table->string('status', 20)->default('active');
            $table->unsignedBigInteger('org_unit_id')->nullable();
            $table->unsignedBigInteger('position_id')->nullable();
            $table->unsignedBigInteger('job_title_id')->nullable();
            $table->unsignedBigInteger('manager_id')->nullable();
            $table->unsignedBigInteger('facility_node_id')->nullable();
            $table->unsignedBigInteger('shift_id')->nullable();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->text('qualifications')->nullable();
            $table->text('skills')->nullable();
            $table->text('experience')->nullable();
            $table->text('notes')->nullable();
            $table->date('terminated_at')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['tenant_id', 'id']);
            $table->unique(['tenant_id', 'employee_no']);
            $table->unique(['tenant_id', 'user_id']);
            $table->index(['tenant_id', 'status']);
            $table->index(['tenant_id', 'org_unit_id']);
            $table->foreign(['tenant_id', 'org_unit_id'])->references(['tenant_id', 'id'])->on('org_units');
            $table->foreign(['tenant_id', 'position_id'])->references(['tenant_id', 'id'])->on('positions');
            $table->foreign(['tenant_id', 'job_title_id'])->references(['tenant_id', 'id'])->on('job_titles');
            $table->foreign(['tenant_id', 'manager_id'])->references(['tenant_id', 'id'])->on('employees');
            $table->foreign(['tenant_id', 'facility_node_id'])->references(['tenant_id', 'id'])->on('facility_nodes');
            $table->foreign(['tenant_id', 'shift_id'])->references(['tenant_id', 'id'])->on('shifts');
        });

        // Late composite FKs from the organization tables to employees.
        Schema::table('org_units', function (Blueprint $table) {
            $table->foreign(['tenant_id', 'manager_employee_id'], 'org_units_manager_fk')->references(['tenant_id', 'id'])->on('employees');
        });
        Schema::table('facility_nodes', function (Blueprint $table) {
            $table->foreign(['tenant_id', 'responsible_employee_id'], 'facility_nodes_responsible_fk')->references(['tenant_id', 'id'])->on('employees');
        });
        Schema::table('technical_documents', function (Blueprint $table) {
            $table->foreign(['tenant_id', 'owner_employee_id'], 'technical_documents_owner_fk')->references(['tenant_id', 'id'])->on('employees');
        });

        Schema::create('employment_contracts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->unsignedBigInteger('employee_id');
            $table->string('contract_no', 40);
            $table->string('contract_type', 30); // permanent | fixed_term | probation | seasonal | consultancy
            $table->date('start_date');
            $table->date('end_date')->nullable();
            $table->string('status', 20)->default('active'); // draft | active | expired | terminated | renewed
            $table->decimal('basic_salary', 14, 2)->nullable();
            $table->char('currency', 3)->nullable();
            $table->decimal('weekly_hours', 5, 2)->nullable();
            $table->date('probation_end_date')->nullable();
            $table->unsignedBigInteger('renewed_from_id')->nullable();
            $table->text('terms')->nullable();
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['tenant_id', 'id']);
            $table->unique(['tenant_id', 'contract_no']);
            $table->index(['tenant_id', 'status', 'end_date']);
            $table->foreign(['tenant_id', 'employee_id'])->references(['tenant_id', 'id'])->on('employees')->cascadeOnDelete();
            $table->foreign(['tenant_id', 'renewed_from_id'])->references(['tenant_id', 'id'])->on('employment_contracts');
        });

        Schema::create('salary_components', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->unsignedBigInteger('employee_id');
            $table->string('kind', 20); // allowance | deduction
            $table->string('name', 120);
            $table->decimal('amount', 14, 2);
            $table->char('currency', 3);
            $table->boolean('is_recurring')->default(true);
            $table->date('effective_from');
            $table->date('effective_to')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['tenant_id', 'id']);
            $table->foreign(['tenant_id', 'employee_id'])->references(['tenant_id', 'id'])->on('employees')->cascadeOnDelete();
        });

        Schema::create('shift_assignments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->unsignedBigInteger('employee_id');
            $table->unsignedBigInteger('shift_id');
            $table->date('start_date');
            $table->date('end_date')->nullable();
            $table->string('notes', 300)->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['tenant_id', 'id']);
            $table->index(['tenant_id', 'employee_id', 'start_date']);
            $table->foreign(['tenant_id', 'employee_id'])->references(['tenant_id', 'id'])->on('employees')->cascadeOnDelete();
            $table->foreign(['tenant_id', 'shift_id'])->references(['tenant_id', 'id'])->on('shifts');
        });

        Schema::create('attendance_records', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->unsignedBigInteger('employee_id');
            $table->date('work_date');
            $table->unsignedBigInteger('shift_id')->nullable();
            $table->dateTime('check_in_at')->nullable();
            $table->dateTime('check_out_at')->nullable();
            $table->string('status', 20); // present | late | absent | on_leave | incomplete
            $table->unsignedInteger('worked_minutes')->default(0);
            $table->unsignedInteger('late_minutes')->default(0);
            $table->unsignedInteger('early_leave_minutes')->default(0);
            $table->unsignedInteger('overtime_minutes')->default(0);
            $table->string('source', 20)->default('manual'); // manual | self | device | import | system
            $table->string('device_ref', 100)->nullable(); // reserved for future biometric devices
            $table->string('notes', 500)->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['tenant_id', 'id']);
            $table->unique(['tenant_id', 'employee_id', 'work_date']);
            $table->index(['tenant_id', 'work_date']);
            $table->foreign(['tenant_id', 'employee_id'])->references(['tenant_id', 'id'])->on('employees')->cascadeOnDelete();
            $table->foreign(['tenant_id', 'shift_id'])->references(['tenant_id', 'id'])->on('shifts');
        });

        Schema::create('attendance_corrections', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->unsignedBigInteger('attendance_record_id');
            $table->json('old_values');
            $table->json('new_values');
            $table->string('reason', 500);
            $table->foreignId('corrected_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('created_at')->useCurrent();

            $table->foreign(['tenant_id', 'attendance_record_id'], 'attendance_corrections_record_fk')
                ->references(['tenant_id', 'id'])->on('attendance_records')->cascadeOnDelete();
        });

        Schema::create('leave_types', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->string('code', 30);
            $table->string('name_ar', 120);
            $table->string('name_en', 120);
            $table->decimal('annual_days', 5, 1)->default(0);
            $table->boolean('is_paid')->default(true);
            $table->boolean('requires_balance')->default(true);
            $table->boolean('allow_negative_balance')->default(false);
            $table->string('color', 20)->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['tenant_id', 'id']);
            $table->unique(['tenant_id', 'code']);
        });

        Schema::create('leave_balances', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->unsignedBigInteger('employee_id');
            $table->unsignedBigInteger('leave_type_id');
            $table->unsignedSmallInteger('year');
            $table->decimal('entitled_days', 6, 1)->default(0);
            $table->decimal('carried_days', 6, 1)->default(0);
            $table->decimal('used_days', 6, 1)->default(0);
            $table->timestamps();

            $table->unique(['tenant_id', 'id']);
            $table->unique(['tenant_id', 'employee_id', 'leave_type_id', 'year'], 'leave_balances_unique_year');
            $table->foreign(['tenant_id', 'employee_id'])->references(['tenant_id', 'id'])->on('employees')->cascadeOnDelete();
            $table->foreign(['tenant_id', 'leave_type_id'])->references(['tenant_id', 'id'])->on('leave_types');
        });

        Schema::create('leave_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->unsignedBigInteger('employee_id');
            $table->unsignedBigInteger('leave_type_id');
            $table->date('start_date');
            $table->date('end_date');
            $table->decimal('days', 6, 1);
            $table->text('reason')->nullable();
            $table->string('status', 20)->default('pending'); // pending | approved | rejected | cancelled
            $table->foreignId('requested_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('decided_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('decided_at')->nullable();
            $table->string('decision_note', 500)->nullable();
            $table->timestamps();

            $table->unique(['tenant_id', 'id']);
            $table->index(['tenant_id', 'status']);
            $table->index(['tenant_id', 'employee_id', 'start_date']);
            $table->foreign(['tenant_id', 'employee_id'])->references(['tenant_id', 'id'])->on('employees')->cascadeOnDelete();
            $table->foreign(['tenant_id', 'leave_type_id'])->references(['tenant_id', 'id'])->on('leave_types');
        });

        Schema::create('leave_request_actions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->unsignedBigInteger('leave_request_id');
            $table->string('action', 20);
            $table->string('from_status', 20)->nullable();
            $table->string('to_status', 20);
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('note', 500)->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->foreign(['tenant_id', 'leave_request_id'], 'leave_request_actions_request_fk')
                ->references(['tenant_id', 'id'])->on('leave_requests')->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('leave_request_actions');
        Schema::dropIfExists('leave_requests');
        Schema::dropIfExists('leave_balances');
        Schema::dropIfExists('leave_types');
        Schema::dropIfExists('attendance_corrections');
        Schema::dropIfExists('attendance_records');
        Schema::dropIfExists('shift_assignments');
        Schema::dropIfExists('salary_components');
        Schema::dropIfExists('employment_contracts');

        // SQLite drops foreign keys by column list, MySQL by constraint name.
        $sqlite = Schema::getConnection()->getDriverName() === 'sqlite';
        Schema::table('technical_documents', fn (Blueprint $t) => $t->dropForeign($sqlite ? ['tenant_id', 'owner_employee_id'] : 'technical_documents_owner_fk'));
        Schema::table('facility_nodes', fn (Blueprint $t) => $t->dropForeign($sqlite ? ['tenant_id', 'responsible_employee_id'] : 'facility_nodes_responsible_fk'));
        Schema::table('org_units', fn (Blueprint $t) => $t->dropForeign($sqlite ? ['tenant_id', 'manager_employee_id'] : 'org_units_manager_fk'));

        Schema::dropIfExists('employees');
        Schema::dropIfExists('shifts');
    }
};
