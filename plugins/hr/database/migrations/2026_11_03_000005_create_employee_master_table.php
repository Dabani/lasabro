<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Lasabro.Hr: the employee master record.
 * Each table is created only when it is missing, so installations that already have it (created by the former single foundation
 * migration) are left untouched.
 * No ENUM and no JSON columns: every list is a lookup_values row. Monetary values are DECIMAL(15,2). Timestamps are UTC.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('hr_employees')) {
            Schema::create('hr_employees', function (Blueprint $t) {
                $t->ulid('id')->primary();
                $t->foreignUlid('organization_id')->constrained()->cascadeOnDelete();
                $t->string('employee_number', 30);
                $t->string('first_name', 100);
                $t->string('last_name', 100);
                $t->string('email')->nullable();
                $t->string('phone', 40)->nullable();
                $t->foreignUlid('category_id')->constrained('lookup_values');
                $t->foreignUlid('status_id')->constrained('lookup_values');
                $t->ulid('department_id')->nullable();
                $t->ulid('manager_employee_id')->nullable();
                $t->ulid('user_id')->nullable();                       // optional one-to-one login
                $t->string('position_title', 150)->nullable();
                $t->date('hired_on')->nullable();
                $t->date('ended_on')->nullable();
                $t->text('national_id')->nullable();                   // encrypted cast (ciphertext)
                $t->text('bank_account')->nullable();                  // encrypted cast (ciphertext)
                $t->timestamps();
                $t->softDeletes();
                $t->unique(['organization_id', 'employee_number']);
                $t->unique('user_id');
                $t->index(['organization_id', 'department_id']);
                $t->foreign('department_id')->references('id')->on('departments')->nullOnDelete();
                $t->foreign('user_id')->references('id')->on('users')->nullOnDelete();
                $t->foreign('manager_employee_id')->references('id')->on('hr_employees')->nullOnDelete();
            });
        }
    }

    public function down(): void
    {
        foreach (['hr_employees'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
