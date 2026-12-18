<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Lasabro.Core: columns that let menu_items hold plugin-declared and organization-made navigation items (R-02). */
return new class extends Migration
{
    private const COLUMNS = ['plugin_id', 'is_custom', 'description_key', 'external_url', 'open_in_new_tab', 'created_by'];

    public function up(): void
    {
        Schema::table('menu_items', function (Blueprint $t) {
            if (! Schema::hasColumn('menu_items', 'plugin_id')) {
                $t->string('plugin_id', 80)->nullable()->after('code')->index();
            }
            if (! Schema::hasColumn('menu_items', 'is_custom')) {
                $t->boolean('is_custom')->default(false)->after('plugin_id');
            }
            if (! Schema::hasColumn('menu_items', 'description_key')) {
                $t->string('description_key', 160)->nullable()->after('label');
            }
            if (! Schema::hasColumn('menu_items', 'external_url')) {
                $t->string('external_url', 500)->nullable()->after('route');
            }
            if (! Schema::hasColumn('menu_items', 'open_in_new_tab')) {
                $t->boolean('open_in_new_tab')->default(false)->after('external_url');
            }
            if (! Schema::hasColumn('menu_items', 'created_by')) {
                $t->ulid('created_by')->nullable()->after('is_active');
            }
        });
    }

    public function down(): void
    {
        // The index goes first: SQLite cannot drop a column that is still indexed.
        if (Schema::hasIndex('menu_items', ['plugin_id'])) {
            Schema::table('menu_items', fn (Blueprint $t) => $t->dropIndex(['plugin_id']));
        }
        $present = array_values(array_filter(self::COLUMNS, fn (string $c) => Schema::hasColumn('menu_items', $c)));
        if ($present !== []) {
            Schema::table('menu_items', fn (Blueprint $t) => $t->dropColumn($present));
        }
    }
};
