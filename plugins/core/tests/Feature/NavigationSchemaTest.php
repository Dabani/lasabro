<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/** T-04: the navigation migrations create their columns and tables, and are reversible. */
class NavigationSchemaTest extends TestCase
{
    use RefreshDatabase;

    private const COLUMNS = ['plugin_id', 'is_custom', 'description_key', 'external_url', 'open_in_new_tab', 'created_by'];

    private const TABLES = [
        'navigation_profiles' => ['id', 'organization_id', 'code', 'name', 'description', 'base_profile_id', 'version', 'created_by'],
        'navigation_profile_items' => ['id', 'profile_id', 'menu_item_id', 'is_hidden', 'reparent', 'parent_menu_item_id', 'sort_order', 'icon'],
        'navigation_profile_item_labels' => ['profile_item_id', 'language_id', 'label'],
        'menu_item_labels' => ['menu_item_id', 'language_id', 'label'],
        'navigation_profile_roles' => ['role_id', 'profile_id', 'organization_id'],
        'navigation_favorites' => ['id', 'organization_id', 'user_id', 'menu_item_id', 'sort_order'],
        'navigation_recents' => ['id', 'organization_id', 'user_id', 'menu_item_id', 'visited_at'],
        'user_navigation_preferences' => ['id', 'organization_id', 'user_id', 'panel_collapsed'],
    ];

    private function migrationFiles(): array
    {
        return array_map(
            fn (string $name) => require base_path("../../../plugins/core/database/migrations/{$name}.php"),
            ['2026_12_20_000001_extend_menu_items_for_navigation', '2026_12_20_000002_create_navigation_tables'],
        );
    }

    private function assertSchemaPresent(): void
    {
        $this->assertTrue(Schema::hasColumns('menu_items', self::COLUMNS));
        foreach (self::TABLES as $table => $columns) {
            $this->assertTrue(Schema::hasColumns($table, $columns), $table);
        }
    }

    public function test_migrations_go_up_down_and_up_again(): void
    {
        [$columns, $tables] = $this->migrationFiles();
        $this->assertSchemaPresent();

        $tables->down();
        $columns->down();
        foreach (array_keys(self::TABLES) as $table) {
            $this->assertFalse(Schema::hasTable($table), $table);
        }
        foreach (self::COLUMNS as $column) {
            $this->assertFalse(Schema::hasColumn('menu_items', $column), $column);
        }

        $columns->up();
        $tables->up();
        $this->assertSchemaPresent();

        // Running up() twice changes nothing and does not fail.
        $columns->up();
        $tables->up();
        $this->assertSchemaPresent();
    }
}
