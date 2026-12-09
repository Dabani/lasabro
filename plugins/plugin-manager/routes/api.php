<?php

use Illuminate\Support\Facades\Route;
use Lasabro\PluginManager\Http\Controllers\OperationController;
use Lasabro\PluginManager\Http\Controllers\PackageController;
use Lasabro\PluginManager\Http\Controllers\PluginController;

/**
 * Plugin Manager routes, mounted by the framework inside the authenticated, organization-scoped group (see config/lasabro.php).
 * Fixed paths come before the {id} routes; plugin ids look like Lasabro.Hr.
 */
Route::get('plugins', [PluginController::class, 'index'])->middleware('perm:plugins.view');
Route::post('plugins/discover', [PluginController::class, 'discover'])->middleware('perm:plugins.manage');
Route::post('plugins/packages/install', [PackageController::class, 'install'])->middleware(['perm:plugins.install', 'throttle:plugin-operations']);
Route::get('plugins/operations', [OperationController::class, 'index'])->middleware('perm:plugins.install');
Route::get('plugins/operations/{operation}', [OperationController::class, 'show'])->where('operation', '[0-9A-Za-z]{26}')->middleware('perm:plugins.install');
Route::post('plugins/packages/audit', [PackageController::class, 'audit'])->middleware(['perm:plugins.install', 'throttle:plugin-operations']);

Route::middleware('perm:plugins.view')->get('plugins/{id}', [PluginController::class, 'show'])->where('id', '[A-Za-z0-9.]+');
Route::middleware('perm:plugins.manage')->group(function () {
    Route::post('plugins/{id}/install', [PluginController::class, 'install'])->where('id', '[A-Za-z0-9.]+');
    Route::post('plugins/{id}/activate', [PluginController::class, 'activate'])->where('id', '[A-Za-z0-9.]+');
    Route::post('plugins/{id}/deactivate', [PluginController::class, 'deactivate'])->where('id', '[A-Za-z0-9.]+');
    Route::post('plugins/{id}/uninstall', [PluginController::class, 'uninstall'])->where('id', '[A-Za-z0-9.]+');
});
Route::post('plugins/{id}/remove', [PackageController::class, 'remove'])->where('id', '[A-Za-z0-9.]+')->middleware(['perm:plugins.install', 'throttle:plugin-operations']);
