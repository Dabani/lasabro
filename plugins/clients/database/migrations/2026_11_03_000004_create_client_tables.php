<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Lasabro.Clients: external clients, their contacts and portal identities.
 * Each table is created only when it is missing, so installations that already have it (created by the former single foundation
 * migration) are left untouched.
 * No ENUM and no JSON columns: every list is a lookup_values row. Monetary values are DECIMAL(15,2). Timestamps are UTC.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('clients')) {
            Schema::create('clients', function (Blueprint $t) {
                $t->ulid('id')->primary();
                $t->foreignUlid('organization_id')->constrained()->cascadeOnDelete();
                $t->string('code', 30);
                $t->string('name');
                $t->foreignUlid('status_id')->constrained('lookup_values');
                $t->string('email')->nullable();
                $t->string('phone', 40)->nullable();
                $t->text('address')->nullable();
                $t->string('tax_number', 60)->nullable();
                $t->boolean('portal_enabled')->default(false);
                $t->timestamps();
                $t->softDeletes();
                $t->unique(['organization_id', 'code']);
            });
        }

        if (! Schema::hasTable('client_contacts')) {
            Schema::create('client_contacts', function (Blueprint $t) {
                $t->ulid('id')->primary();
                $t->foreignUlid('organization_id')->constrained()->cascadeOnDelete();
                $t->foreignUlid('client_id')->constrained()->cascadeOnDelete();
                $t->string('name');
                $t->string('email')->nullable();
                $t->string('phone', 40)->nullable();
                $t->string('job_title', 120)->nullable();
                $t->boolean('is_primary')->default(false);
                $t->timestamps();
                $t->index(['client_id']);
            });
        }

        if (! Schema::hasTable('client_identities')) {
            Schema::create('client_identities', function (Blueprint $t) {   // never shares the internal users table or permission matrix
                $t->ulid('id')->primary();
                $t->foreignUlid('organization_id')->constrained()->cascadeOnDelete();
                $t->foreignUlid('client_id')->constrained()->cascadeOnDelete();
                $t->foreignUlid('client_contact_id')->nullable()->constrained('client_contacts')->nullOnDelete();
                $t->string('email');
                $t->string('password');
                $t->boolean('is_active')->default(true);
                $t->timestamp('last_login_at')->nullable();
                $t->rememberToken();
                $t->timestamps();
                $t->unique(['organization_id', 'email']);
            });
        }
    }

    public function down(): void
    {
        foreach (['client_identities', 'client_contacts', 'clients'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
