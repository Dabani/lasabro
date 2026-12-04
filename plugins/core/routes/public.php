<?php

use Illuminate\Support\Facades\Route;
use Lasabro\Core\Http\Controllers as V1;

/*
 | Routes of the core that need no sign-in. The framework mounts this file under the API prefix with the public middleware
 | (config/lasabro.php), so the paths are unchanged: /api/v1/public/config, /api/v1/auth/login, ...
 */

Route::get('public/config', [V1\PublicController::class, 'config']);
Route::get('public/logo', [V1\PublicController::class, 'logo']);
Route::get('kit/manifest', [V1\KitController::class, 'manifest'])->middleware('throttle:60,1');   // edition, theme, active plugins for any frontend
Route::get('health', [V1\HealthController::class, 'ping'])->middleware('throttle:health');   // Minimal readiness probe

Route::post('auth/login', [V1\AuthController::class, 'login'])->middleware('throttle:login');
Route::post('auth/forgot-password', [V1\AuthController::class, 'forgotPassword'])->middleware('throttle:login');
Route::post('auth/reset-password', [V1\AuthController::class, 'resetPassword'])->middleware('throttle:login');
Route::get('auth/activation', [V1\AuthController::class, 'activationCheck'])->middleware('throttle:login');
Route::post('auth/activate', [V1\AuthController::class, 'activate'])->middleware('throttle:login');
