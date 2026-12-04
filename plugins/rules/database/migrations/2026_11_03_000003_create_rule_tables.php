<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Lasabro.Rules: versioned rule sets, conditions and outcomes, activations, legal parameters.
 * Requires Lasabro.Approvals (approval_flows, approval_requests). The two foreign keys that close the loop between a rule version
 * and the approval request that activated it are added here, and only when the rule tables are created by this migration.
 * Each table is created only when it is missing, so installations that already have it (created by the former single foundation
 * migration) are left untouched.
 * No ENUM and no JSON columns: every list is a lookup_values row. Monetary values are DECIMAL(15,2). Timestamps are UTC.
 */
return new class extends Migration
{
    public function up(): void
    {
        $fresh = ! Schema::hasTable('rule_sets');

        if (! Schema::hasTable('rule_sets')) {
            Schema::create('rule_sets', function (Blueprint $t) {
                $t->ulid('id')->primary();
                $t->foreignUlid('organization_id')->constrained()->cascadeOnDelete();
                $t->foreignUlid('domain_id')->constrained('lookup_values');
                $t->string('code', 60);
                $t->string('name');
                $t->text('description')->nullable();
                $t->foreignUlid('owner_user_id')->nullable()->constrained('users')->nullOnDelete();
                $t->boolean('is_legal_profile')->default(false);       // activation needs a recorded human sign-off
                $t->boolean('requires_full_coverage')->default(false); // amount bands must leave no gap (blocks activation)
                $t->foreignUlid('created_by')->nullable()->constrained('users')->nullOnDelete();
                $t->timestamps();
                $t->unique(['organization_id', 'code']);
            });
        }

        if (! Schema::hasTable('rule_versions')) {
            Schema::create('rule_versions', function (Blueprint $t) {
                $t->ulid('id')->primary();
                $t->foreignUlid('organization_id')->constrained()->cascadeOnDelete();
                $t->foreignUlid('rule_set_id')->constrained('rule_sets')->cascadeOnDelete();
                $t->unsignedInteger('version');
                $t->foreignUlid('status_id')->constrained('lookup_values');
                $t->unsignedInteger('priority')->default(100);
                $t->date('effective_from');
                $t->date('effective_to')->nullable();
                $t->text('rationale')->nullable();
                $t->foreignUlid('verification_status_id')->constrained('lookup_values');
                $t->string('source_reference', 255)->nullable();       // legal / policy source
                $t->foreignUlid('signed_off_by')->nullable()->constrained('users')->nullOnDelete();
                $t->timestamp('signed_off_at')->nullable();
                $t->text('signoff_note')->nullable();
                $t->foreignUlid('created_by')->nullable()->constrained('users')->nullOnDelete();
                $t->ulid('approval_request_id')->nullable();
                $t->timestamp('submitted_at')->nullable();
                $t->timestamp('activated_at')->nullable();
                $t->timestamps();
                $t->unique(['rule_set_id', 'version']);
                $t->index(['organization_id', 'status_id', 'effective_from']);
            });
        }

        if (! Schema::hasTable('rule_conditions')) {
            Schema::create('rule_conditions', function (Blueprint $t) {
                $t->ulid('id')->primary();
                $t->foreignUlid('organization_id')->constrained()->cascadeOnDelete();
                $t->foreignUlid('rule_version_id')->constrained('rule_versions')->cascadeOnDelete();
                $t->foreignUlid('attribute_id')->constrained('lookup_values');
                $t->foreignUlid('operator_id')->constrained('lookup_values');
                $t->string('value_text', 255)->nullable();
                $t->decimal('value_decimal', 15, 2)->nullable();
                $t->decimal('value_decimal_to', 15, 2)->nullable();    // upper bound for "between"
                $t->timestamps();
            });
        }

        if (! Schema::hasTable('rule_outcomes')) {
            Schema::create('rule_outcomes', function (Blueprint $t) {
                $t->ulid('id')->primary();
                $t->foreignUlid('organization_id')->constrained()->cascadeOnDelete();
                $t->foreignUlid('rule_version_id')->constrained('rule_versions')->cascadeOnDelete();
                $t->string('outcome_key', 80);                          // e.g. approval_flow, min_quotations, max_days
                $t->foreignUlid('approval_flow_id')->nullable()->constrained('approval_flows')->nullOnDelete();
                $t->string('value_text', 255)->nullable();
                $t->decimal('value_decimal', 15, 2)->nullable();
                $t->bigInteger('value_integer')->nullable();
                $t->boolean('value_boolean')->nullable();
                $t->timestamps();
                $t->unique(['rule_version_id', 'outcome_key']);
            });
        }

        if (! Schema::hasTable('rule_activations')) {
            Schema::create('rule_activations', function (Blueprint $t) {
                $t->ulid('id')->primary();
                $t->foreignUlid('organization_id')->constrained()->cascadeOnDelete();
                $t->foreignUlid('rule_version_id')->constrained('rule_versions')->cascadeOnDelete();
                $t->foreignUlid('status_id')->constrained('lookup_values');
                $t->foreignUlid('actor_id')->nullable()->constrained('users')->nullOnDelete();
                $t->text('note')->nullable();
                $t->timestamp('created_at')->useCurrent();
            });
        }

        if (! Schema::hasTable('legal_parameters')) {
            Schema::create('legal_parameters', function (Blueprint $t) {
                $t->ulid('id')->primary();
                $t->foreignUlid('organization_id')->constrained()->cascadeOnDelete();
                $t->foreignUlid('domain_id')->constrained('lookup_values');
                $t->string('code', 80);
                $t->string('name');
                $t->foreignUlid('bound_type_id')->constrained('lookup_values');   // floor | ceiling
                $t->decimal('value_decimal', 15, 4);
                $t->string('unit', 30)->nullable();
                $t->date('valid_from');
                $t->date('valid_to')->nullable();
                $t->string('source_citation', 255)->nullable();
                $t->foreignUlid('verification_status_id')->constrained('lookup_values');
                $t->foreignUlid('verified_by')->nullable()->constrained('users')->nullOnDelete();
                $t->timestamp('verified_at')->nullable();
                $t->timestamps();
                $t->unique(['organization_id', 'code', 'valid_from']);
            });
        }

        if ($fresh) {
            Schema::table('rule_versions', fn (Blueprint $t) => $t->foreign('approval_request_id')->references('id')->on('approval_requests')->nullOnDelete());
            Schema::table('approval_requests', fn (Blueprint $t) => $t->foreign('rule_version_id')->references('id')->on('rule_versions')->nullOnDelete());
        }
    }

    public function down(): void
    {
        Schema::table('approval_requests', fn (Blueprint $t) => $t->dropForeign(['rule_version_id']));
        Schema::table('rule_versions', fn (Blueprint $t) => $t->dropForeign(['approval_request_id']));
        foreach (['legal_parameters', 'rule_activations', 'rule_outcomes', 'rule_conditions', 'rule_versions', 'rule_sets'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
