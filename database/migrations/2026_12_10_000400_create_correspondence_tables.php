<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * F05 — Correspondence & Document Management.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('correspondences', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->string('reference_no', 40);
            $table->string('type', 30);
            $table->string('title', 250);
            $table->string('subject', 500)->nullable();
            $table->longText('body')->nullable();
            $table->string('sender_name', 200)->nullable();
            $table->unsignedBigInteger('sender_org_unit_id')->nullable();
            $table->string('recipient_name', 200)->nullable();
            $table->unsignedBigInteger('recipient_org_unit_id')->nullable();
            $table->unsignedBigInteger('responsible_org_unit_id')->nullable();
            $table->unsignedBigInteger('responsible_employee_id')->nullable();
            $table->date('correspondence_date');
            $table->date('received_date')->nullable();
            $table->date('due_date')->nullable();
            $table->string('priority', 20)->default('normal');
            $table->string('confidentiality', 20)->default('normal');
            $table->string('status', 20)->default('draft');
            $table->string('keywords', 500)->nullable();
            $table->text('notes')->nullable();
            $table->string('external_reference', 100)->nullable();
            $table->unsignedBigInteger('parent_id')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('closed_at')->nullable();
            $table->timestamp('archived_at')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['tenant_id', 'id']);
            $table->unique(['tenant_id', 'reference_no']);
            $table->index(['tenant_id', 'status']);
            $table->index(['tenant_id', 'type']);
            $table->index(['tenant_id', 'confidentiality']);
            $table->index(['tenant_id', 'due_date']);
            $table->foreign(['tenant_id', 'sender_org_unit_id'], 'corr_sender_unit_fk')->references(['tenant_id', 'id'])->on('org_units');
            $table->foreign(['tenant_id', 'recipient_org_unit_id'], 'corr_recipient_unit_fk')->references(['tenant_id', 'id'])->on('org_units');
            $table->foreign(['tenant_id', 'responsible_org_unit_id'], 'corr_responsible_unit_fk')->references(['tenant_id', 'id'])->on('org_units');
            $table->foreign(['tenant_id', 'responsible_employee_id'], 'corr_responsible_employee_fk')->references(['tenant_id', 'id'])->on('employees');
            $table->foreign(['tenant_id', 'parent_id'], 'corr_parent_fk')->references(['tenant_id', 'id'])->on('correspondences');
        });

        Schema::create('correspondence_assignments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->unsignedBigInteger('correspondence_id');
            $table->unsignedBigInteger('org_unit_id')->nullable();
            $table->unsignedBigInteger('employee_id')->nullable();
            $table->foreignId('assigned_by')->nullable()->constrained('users')->nullOnDelete();
            $table->text('instructions')->nullable();
            $table->date('due_date')->nullable();
            $table->string('status', 20)->default('pending'); // pending | received | completed | superseded
            $table->timestamp('received_at')->nullable();
            $table->foreignId('received_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();

            $table->unique(['tenant_id', 'id']);
            $table->index(['tenant_id', 'employee_id', 'status']);
            $table->index(['tenant_id', 'org_unit_id', 'status']);
            $table->foreign(['tenant_id', 'correspondence_id'], 'corr_assign_corr_fk')->references(['tenant_id', 'id'])->on('correspondences')->cascadeOnDelete();
            $table->foreign(['tenant_id', 'org_unit_id'], 'corr_assign_unit_fk')->references(['tenant_id', 'id'])->on('org_units');
            $table->foreign(['tenant_id', 'employee_id'], 'corr_assign_employee_fk')->references(['tenant_id', 'id'])->on('employees');
        });

        // Immutable timeline of everything done to a correspondence.
        Schema::create('correspondence_actions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->unsignedBigInteger('correspondence_id');
            $table->string('action', 30);
            $table->string('from_status', 20)->nullable();
            $table->string('to_status', 20)->nullable();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->text('body')->nullable();
            $table->json('meta')->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['tenant_id', 'correspondence_id']);
            $table->foreign(['tenant_id', 'correspondence_id'], 'corr_action_corr_fk')->references(['tenant_id', 'id'])->on('correspondences')->cascadeOnDelete();
        });

        Schema::create('correspondence_links', function (Blueprint $table) {
            $table->unsignedBigInteger('tenant_id');
            $table->unsignedBigInteger('correspondence_id');
            $table->unsignedBigInteger('related_id');
            $table->primary(['correspondence_id', 'related_id']);
            $table->foreign('tenant_id')->references('id')->on('tenants')->cascadeOnDelete();
            $table->foreign(['tenant_id', 'correspondence_id'], 'corr_link_a_fk')->references(['tenant_id', 'id'])->on('correspondences')->cascadeOnDelete();
            $table->foreign(['tenant_id', 'related_id'], 'corr_link_b_fk')->references(['tenant_id', 'id'])->on('correspondences')->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('correspondence_links');
        Schema::dropIfExists('correspondence_actions');
        Schema::dropIfExists('correspondence_assignments');
        Schema::dropIfExists('correspondences');
    }
};
