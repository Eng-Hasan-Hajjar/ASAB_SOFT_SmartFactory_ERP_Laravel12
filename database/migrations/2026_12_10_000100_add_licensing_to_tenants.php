<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Phase 02 — commercial licensing for factories (tenants).
 *
 * Safe for factories created in Phase 01: every new column is nullable or
 * has a permissive default (no end date = no expiry, NULL modules = all
 * modules, NULL max_users = unlimited), so nothing is disabled on deploy.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tenants', function (Blueprint $table) {
            $table->string('city', 100)->nullable()->after('country');
            $table->string('contact_person', 150)->nullable()->after('city');
            $table->string('contact_phone', 40)->nullable()->after('contact_person');
            $table->string('contact_email', 190)->nullable()->after('contact_phone');
            $table->string('license_type', 40)->default('standard')->after('status');
            $table->date('license_starts_at')->nullable()->after('license_type');
            $table->date('license_ends_at')->nullable()->after('license_starts_at');
            $table->unsignedInteger('max_users')->nullable()->after('license_ends_at');
            $table->json('enabled_modules')->nullable()->after('max_users');
            $table->string('status_reason', 500)->nullable()->after('enabled_modules');
            $table->timestamp('status_changed_at')->nullable()->after('status_reason');
            $table->index('license_ends_at');
        });

        // Append-only history of licence changes.
        Schema::create('tenant_license_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('actor_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('action', 40);
            $table->string('from_status', 20)->nullable();
            $table->string('to_status', 20)->nullable();
            $table->date('from_ends_at')->nullable();
            $table->date('to_ends_at')->nullable();
            $table->string('reason', 500)->nullable();
            $table->json('changes')->nullable();
            $table->timestamp('created_at')->useCurrent();
            $table->index(['tenant_id', 'created_at']);
        });

        // Remembers which permissions were already offered to a factory's
        // template roles, so syncing is idempotent and never re-grants a
        // permission a factory deliberately removed.
        Schema::create('tenant_permission_rollouts', function (Blueprint $table) {
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->string('permission_key', 100);
            $table->timestamp('rolled_out_at')->useCurrent();
            $table->primary(['tenant_id', 'permission_key']);
        });

        // Per-factory document numbering (row-locked when incremented).
        Schema::create('document_sequences', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->string('key', 60);
            $table->string('period', 10);
            $table->unsignedInteger('next_number')->default(1);
            $table->timestamps();
            $table->unique(['tenant_id', 'key', 'period']);
        });

        // Private file attachments (stored on the non-public disk).
        Schema::create('attachments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->string('attachable_type', 120);
            $table->unsignedBigInteger('attachable_id');
            $table->string('category', 40)->nullable();
            $table->string('disk', 40);
            $table->string('path', 500);
            $table->string('original_name', 255);
            $table->string('mime_type', 120);
            $table->unsignedBigInteger('size');
            $table->char('sha256', 64);
            $table->foreignId('uploaded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();
            $table->unique(['tenant_id', 'id']);
            $table->index(['tenant_id', 'attachable_type', 'attachable_id'], 'attachments_owner_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('attachments');
        Schema::dropIfExists('document_sequences');
        Schema::dropIfExists('tenant_permission_rollouts');
        Schema::dropIfExists('tenant_license_events');

        Schema::table('tenants', function (Blueprint $table) {
            $table->dropIndex(['license_ends_at']);
            $table->dropColumn([
                'city', 'contact_person', 'contact_phone', 'contact_email', 'license_type',
                'license_starts_at', 'license_ends_at', 'max_users', 'enabled_modules',
                'status_reason', 'status_changed_at',
            ]);
        });
    }
};
