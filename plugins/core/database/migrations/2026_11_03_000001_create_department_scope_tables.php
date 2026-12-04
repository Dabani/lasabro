<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Lasabro.Core: which departments a user may see.
 * Each table is created only when it is missing, so installations that already have it (created by the former single foundation
 * migration) are left untouched.
 * No ENUM and no JSON columns: every list is a lookup_values row. Monetary values are DECIMAL(15,2). Timestamps are UTC.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('user_department_assignments')) {
            Schema::create('user_department_assignments', function (Blueprint $t) {
                $t->ulid('id')->primary();
                $t->foreignUlid('organization_id')->constrained()->cascadeOnDelete();
                $t->foreignUlid('user_id')->constrained()->cascadeOnDelete();
                $t->foreignUlid('department_id')->nullable()->constrained()->cascadeOnDelete();   // null only for organization scope
                $t->foreignUlid('scope_level_id')->constrained('lookup_values');
                $t->boolean('is_head')->default(false);               // department head: resolves "department_head" approval steps
                $t->timestamps();
                $t->unique(['user_id', 'department_id']);
                $t->index(['organization_id', 'department_id', 'is_head']);
            });
        }
    }

    public function down(): void
    {
        foreach (['user_department_assignments'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
