<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Lasabro.PluginManager: package operations started from the screen (install, remove). The command's output is kept in `log`, one line per
 * line, so the screen can follow it while a queue worker runs it. The user is a plain ULID (no foreign key): the plugin does not depend on
 * the users table of the core.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('lasabro_plugin_operations')) {
            return;
        }
        Schema::create('lasabro_plugin_operations', function (Blueprint $t) {
            $t->ulid('id')->primary();
            $t->ulid('user_id')->nullable()->index();
            $t->string('kind', 20);                         // install | remove
            $t->string('subject', 200);                     // the package asked for, or the plugin id to remove
            $t->json('options')->nullable();
            $t->string('status', 20)->default('queued')->index();   // queued | running | succeeded | failed
            $t->longText('log')->nullable();
            $t->timestamp('started_at')->nullable();
            $t->timestamp('finished_at')->nullable();
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('lasabro_plugin_operations');
    }
};
