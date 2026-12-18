<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;
use Lasabro\Core\Models\Organization;
use Lasabro\Core\Support\Declared;

/**
 * Lasabro.Core: gives the navigation permissions to the administrators of existing installations (R-10).
 * Does nothing on a database without organizations: a fresh install declares and grants them while seeding.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('organizations') || ! Organization::query()->exists()) {
            return;
        }
        Declared::permissions([
            ['navigation.view', 'organization', 'View navigation profiles and preview them'],
            ['navigation.manage', 'organization', 'Create and edit navigation profiles, custom links and role assignments'],
        ], true);
        Declared::grant(['admin' => ['navigation.view', 'navigation.manage']]);
    }

    /** Grants are data an administrator may since have changed, so a rollback leaves them in place. */
    public function down(): void {}
};
