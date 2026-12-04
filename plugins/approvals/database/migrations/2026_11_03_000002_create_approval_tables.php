<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Lasabro.Approvals: flows with ordered steps, requests, decisions that are never edited, delegations.
 * approval_requests.rule_version_id is a plain column here; Lasabro.Rules adds its foreign key (it owns rule_versions).
 * Each table is created only when it is missing, so installations that already have it (created by the former single foundation
 * migration) are left untouched.
 * No ENUM and no JSON columns: every list is a lookup_values row. Monetary values are DECIMAL(15,2). Timestamps are UTC.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('approval_flows')) {
            Schema::create('approval_flows', function (Blueprint $t) {
                $t->ulid('id')->primary();
                $t->foreignUlid('organization_id')->constrained()->cascadeOnDelete();
                $t->string('code', 60);
                $t->string('name');
                $t->text('description')->nullable();
                $t->foreignUlid('subject_type_id')->nullable()->constrained('lookup_values');   // null = any subject
                $t->unsignedInteger('version')->default(1);
                $t->date('effective_from');
                $t->date('effective_to')->nullable();
                $t->boolean('is_active')->default(true);
                $t->foreignUlid('created_by')->nullable()->constrained('users')->nullOnDelete();
                $t->timestamps();
                $t->unique(['organization_id', 'code', 'version']);
            });
        }

        if (! Schema::hasTable('approval_steps')) {
            Schema::create('approval_steps', function (Blueprint $t) {
                $t->ulid('id')->primary();
                $t->foreignUlid('organization_id')->constrained()->cascadeOnDelete();
                $t->foreignUlid('flow_id')->constrained('approval_flows')->cascadeOnDelete();
                $t->unsignedSmallInteger('step_order');
                $t->string('label', 120);
                $t->foreignUlid('step_type_id')->constrained('lookup_values');
                $t->foreignUlid('role_id')->nullable()->constrained('roles')->nullOnDelete();
                $t->foreignUlid('user_id')->nullable()->constrained('users')->nullOnDelete();
                $t->unsignedInteger('escalate_after_hours')->nullable();
                $t->timestamps();
                $t->unique(['flow_id', 'step_order']);
            });
        }

        if (! Schema::hasTable('approval_requests')) {
            Schema::create('approval_requests', function (Blueprint $t) {
                $t->ulid('id')->primary();
                $t->foreignUlid('organization_id')->constrained()->cascadeOnDelete();
                $t->foreignUlid('flow_id')->constrained('approval_flows');
                $t->foreignUlid('subject_type_id')->constrained('lookup_values');
                $t->ulid('subject_id');                                   // polymorphic by lookup code + id (no morph class names stored)
                $t->foreignUlid('requester_id')->constrained('users');
                $t->ulid('department_id')->nullable();
                $t->string('title');
                $t->decimal('amount', 15, 2)->nullable();
                $t->char('currency_code', 3)->nullable();
                $t->foreignUlid('status_id')->constrained('lookup_values');
                $t->unsignedSmallInteger('current_step')->default(1);
                $t->ulid('rule_version_id')->nullable();                  // rule version used to pick the flow (never rewritten)
                $t->boolean('used_default_flow')->default(false);         // true when no rule applied (safe default)
                $t->timestamp('submitted_at');
                $t->timestamp('step_started_at');
                $t->timestamp('last_escalated_at')->nullable();
                $t->timestamp('completed_at')->nullable();
                $t->text('requester_comment')->nullable();
                $t->timestamps();
                $t->index(['organization_id', 'status_id']);
                $t->index(['subject_type_id', 'subject_id']);
                $t->foreign('department_id')->references('id')->on('departments')->nullOnDelete();
            });
        }

        if (! Schema::hasTable('approval_actions')) {
            Schema::create('approval_actions', function (Blueprint $t) {   // immutable decisions
                $t->ulid('id')->primary();
                $t->foreignUlid('organization_id')->constrained()->cascadeOnDelete();
                $t->foreignUlid('request_id')->constrained('approval_requests')->cascadeOnDelete();
                $t->unsignedSmallInteger('step_order');
                $t->foreignUlid('actor_id')->constrained('users');
                $t->foreignUlid('on_behalf_of_id')->nullable()->constrained('users');   // delegation context
                $t->foreignUlid('decision_id')->constrained('lookup_values');
                $t->text('comment')->nullable();
                $t->unsignedInteger('rule_version_number')->nullable();
                $t->timestamp('acted_at')->useCurrent();
                $t->index(['request_id', 'step_order']);
            });
        }

        if (! Schema::hasTable('approval_delegations')) {
            Schema::create('approval_delegations', function (Blueprint $t) {
                $t->ulid('id')->primary();
                $t->foreignUlid('organization_id')->constrained()->cascadeOnDelete();
                $t->foreignUlid('delegator_id')->constrained('users')->cascadeOnDelete();
                $t->foreignUlid('delegate_id')->constrained('users')->cascadeOnDelete();
                $t->date('valid_from');
                $t->date('valid_to');
                $t->boolean('is_active')->default(true);
                $t->timestamps();
                $t->index(['organization_id', 'delegate_id', 'is_active']);
            });
        }
    }

    public function down(): void
    {
        foreach (['approval_delegations', 'approval_actions', 'approval_requests', 'approval_steps', 'approval_flows'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
