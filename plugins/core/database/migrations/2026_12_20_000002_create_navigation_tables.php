<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Lasabro.Core: navigation profiles, their overrides and labels, role assignments and personal navigation state (R-03 to R-08).
 * Each table is created only when it is missing. No ENUM and no JSON columns.
 */
return new class extends Migration
{
    public function up(): void
    {
        // R-03  Named sets of overrides, owned by one organization.
        if (! Schema::hasTable('navigation_profiles')) {
            Schema::create('navigation_profiles', function (Blueprint $t) {
                $t->ulid('id')->primary();
                $t->foreignUlid('organization_id')->constrained()->cascadeOnDelete();
                $t->string('code', 60);   // generated slug, immutable
                $t->string('name', 120);
                $t->string('description', 500)->nullable();
                $t->ulid('base_profile_id')->nullable();   // NULL = system navigation
                $t->unsignedInteger('version')->default(1);   // optimistic concurrency, +1 on every structural save
                $t->ulid('created_by')->nullable();
                $t->timestamps();
                $t->unique(['organization_id', 'code'], 'nav_profiles_org_code_uq');
                $t->foreign('base_profile_id', 'nav_profiles_base_fk')->references('id')->on('navigation_profiles')->restrictOnDelete();
            });
        }

        // R-03  One row = what this profile changes about one item.
        if (! Schema::hasTable('navigation_profile_items')) {
            Schema::create('navigation_profile_items', function (Blueprint $t) {
                $t->ulid('id')->primary();
                $t->foreignUlid('profile_id')->constrained('navigation_profiles')->cascadeOnDelete();
                $t->foreignUlid('menu_item_id')->constrained('menu_items')->cascadeOnDelete();
                $t->boolean('is_hidden')->default(false);
                $t->boolean('reparent')->default(false);   // true = parent_menu_item_id is an override (NULL then means "module level")
                $t->ulid('parent_menu_item_id')->nullable();
                $t->unsignedSmallInteger('sort_order')->nullable();   // NULL = inherit
                $t->string('icon', 60)->nullable();   // NULL = inherit
                $t->timestamps();
                $t->unique(['profile_id', 'menu_item_id'], 'nav_pitems_profile_item_uq');
                $t->foreign('parent_menu_item_id', 'nav_pitems_parent_fk')->references('id')->on('menu_items')->cascadeOnDelete();
            });
        }

        // R-04  Label overrides of a profile item, one row per language.
        if (! Schema::hasTable('navigation_profile_item_labels')) {
            Schema::create('navigation_profile_item_labels', function (Blueprint $t) {
                $t->foreignUlid('profile_item_id')->constrained('navigation_profile_items')->cascadeOnDelete();
                $t->foreignUlid('language_id')->constrained('languages')->cascadeOnDelete();
                $t->string('label', 80);
                $t->primary(['profile_item_id', 'language_id'], 'nav_pil_pk');
            });
        }

        // R-04  Translations of a custom item's label, one row per language (the default text is menu_items.label).
        if (! Schema::hasTable('menu_item_labels')) {
            Schema::create('menu_item_labels', function (Blueprint $t) {
                $t->foreignUlid('menu_item_id')->constrained('menu_items')->cascadeOnDelete();
                $t->foreignUlid('language_id')->constrained('languages')->cascadeOnDelete();
                $t->string('label', 80);
                $t->primary(['menu_item_id', 'language_id'], 'menu_item_labels_pk');
            });
        }

        // R-05  A role has at most one profile.
        if (! Schema::hasTable('navigation_profile_roles')) {
            Schema::create('navigation_profile_roles', function (Blueprint $t) {
                $t->foreignUlid('role_id')->primary()->constrained()->cascadeOnDelete();
                $t->foreignUlid('profile_id')->constrained('navigation_profiles')->cascadeOnDelete();
                $t->foreignUlid('organization_id')->constrained()->cascadeOnDelete();   // denormalised for tenant checks
                $t->timestamps();
            });
        }

        // R-06  Personal favorites.
        if (! Schema::hasTable('navigation_favorites')) {
            Schema::create('navigation_favorites', function (Blueprint $t) {
                $t->ulid('id')->primary();
                $t->foreignUlid('organization_id')->constrained()->cascadeOnDelete();
                $t->foreignUlid('user_id')->constrained()->cascadeOnDelete();
                $t->foreignUlid('menu_item_id')->constrained('menu_items')->cascadeOnDelete();
                $t->unsignedSmallInteger('sort_order')->default(0);
                $t->timestamps();
                $t->unique(['user_id', 'organization_id', 'menu_item_id'], 'nav_fav_uq');
                $t->index(['user_id', 'organization_id', 'sort_order'], 'nav_fav_order_ix');
            });
        }

        // R-07  Personal recent pages.
        if (! Schema::hasTable('navigation_recents')) {
            Schema::create('navigation_recents', function (Blueprint $t) {
                $t->ulid('id')->primary();
                $t->foreignUlid('organization_id')->constrained()->cascadeOnDelete();
                $t->foreignUlid('user_id')->constrained()->cascadeOnDelete();
                $t->foreignUlid('menu_item_id')->constrained('menu_items')->cascadeOnDelete();
                $t->timestamp('visited_at');
                $t->unique(['user_id', 'organization_id', 'menu_item_id'], 'nav_recent_uq');
                $t->index(['user_id', 'organization_id', 'visited_at'], 'nav_recent_time_ix');
            });
        }

        // R-08  Personal shell state (one row per user per organization).
        if (! Schema::hasTable('user_navigation_preferences')) {
            Schema::create('user_navigation_preferences', function (Blueprint $t) {
                $t->ulid('id')->primary();
                $t->foreignUlid('organization_id')->constrained()->cascadeOnDelete();
                $t->foreignUlid('user_id')->constrained()->cascadeOnDelete();
                $t->boolean('panel_collapsed')->default(false);
                $t->timestamps();
                $t->unique(['user_id', 'organization_id'], 'nav_pref_uq');
            });
        }
    }

    public function down(): void
    {
        foreach ([
            'user_navigation_preferences',
            'navigation_recents',
            'navigation_favorites',
            'navigation_profile_roles',
            'menu_item_labels',
            'navigation_profile_item_labels',
            'navigation_profile_items',
            'navigation_profiles',
        ] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
