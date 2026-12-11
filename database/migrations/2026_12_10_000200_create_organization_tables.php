<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * F12 — organizational & technical structure.
 * Every cross-table reference uses a composite (tenant_id, id) foreign key
 * so rows of two different factories can never be linked.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('org_units', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->unsignedBigInteger('parent_id')->nullable();
            $table->string('type', 30); // directorate | department | section | unit
            $table->string('code', 30)->nullable();
            $table->string('name_ar', 150);
            $table->string('name_en', 150);
            $table->text('description')->nullable();
            $table->unsignedBigInteger('manager_employee_id')->nullable(); // FK added with employees
            $table->boolean('is_active')->default(true);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['tenant_id', 'id']);
            $table->unique(['tenant_id', 'code']);
            $table->index(['tenant_id', 'parent_id']);
            $table->foreign(['tenant_id', 'parent_id'])->references(['tenant_id', 'id'])->on('org_units');
        });

        Schema::create('job_titles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->string('code', 30)->nullable();
            $table->string('name_ar', 150);
            $table->string('name_en', 150);
            $table->text('description')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['tenant_id', 'id']);
            $table->unique(['tenant_id', 'code']);
        });

        Schema::create('positions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->unsignedBigInteger('org_unit_id')->nullable();
            $table->unsignedBigInteger('job_title_id')->nullable();
            $table->unsignedBigInteger('reports_to_id')->nullable();
            $table->string('code', 30)->nullable();
            $table->string('name_ar', 150);
            $table->string('name_en', 150);
            $table->text('responsibilities')->nullable();
            $table->string('grade', 30)->nullable();
            $table->unsignedSmallInteger('headcount')->default(1);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['tenant_id', 'id']);
            $table->unique(['tenant_id', 'code']);
            $table->foreign(['tenant_id', 'org_unit_id'])->references(['tenant_id', 'id'])->on('org_units');
            $table->foreign(['tenant_id', 'job_title_id'])->references(['tenant_id', 'id'])->on('job_titles');
            $table->foreign(['tenant_id', 'reports_to_id'])->references(['tenant_id', 'id'])->on('positions');
        });

        Schema::create('facility_nodes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->unsignedBigInteger('parent_id')->nullable();
            // branch | site | building | hall | production_line | work_center | station
            $table->string('type', 30);
            $table->string('code', 30)->nullable();
            $table->string('name_ar', 150);
            $table->string('name_en', 150);
            $table->text('description')->nullable();
            $table->string('address', 300)->nullable();
            $table->unsignedBigInteger('responsible_employee_id')->nullable(); // FK added with employees
            $table->text('responsibilities')->nullable();
            $table->decimal('capacity', 14, 3)->nullable();
            $table->string('capacity_unit', 30)->nullable();
            $table->json('specs')->nullable();
            $table->boolean('is_active')->default(true);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['tenant_id', 'id']);
            $table->unique(['tenant_id', 'code']);
            $table->index(['tenant_id', 'type']);
            $table->foreign(['tenant_id', 'parent_id'])->references(['tenant_id', 'id'])->on('facility_nodes');
        });

        Schema::create('technical_documents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->unsignedBigInteger('facility_node_id')->nullable();
            $table->unsignedBigInteger('org_unit_id')->nullable();
            $table->unsignedBigInteger('owner_employee_id')->nullable(); // FK added with employees
            $table->string('doc_type', 30); // instruction | sop | manual | drawing | safety | other
            $table->string('code', 40)->nullable();
            $table->string('title', 200);
            $table->string('version', 20)->default('1.0');
            $table->string('status', 20)->default('draft'); // draft | active | obsolete
            $table->date('effective_date')->nullable();
            $table->date('review_date')->nullable();
            $table->longText('body')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['tenant_id', 'id']);
            $table->unique(['tenant_id', 'code']);
            $table->index(['tenant_id', 'doc_type', 'status']);
            $table->foreign(['tenant_id', 'facility_node_id'])->references(['tenant_id', 'id'])->on('facility_nodes');
            $table->foreign(['tenant_id', 'org_unit_id'])->references(['tenant_id', 'id'])->on('org_units');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('technical_documents');
        Schema::dropIfExists('facility_nodes');
        Schema::dropIfExists('positions');
        Schema::dropIfExists('job_titles');
        Schema::dropIfExists('org_units');
    }
};
