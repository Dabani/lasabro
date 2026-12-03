<?php

use App\Http\Controllers\Api\V1;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function () {

    // ---- public ------------------------------------------------------------------------------
    Route::get('public/config', [V1\PublicController::class, 'config']);
    Route::get('public/logo', [V1\PublicController::class, 'logo']);
    Route::get('kit/manifest', [V1\KitController::class, 'manifest'])->middleware('throttle:60,1');   // edition, theme, active plugins for any frontend
    Route::get('health', [V1\HealthController::class, 'ping'])->middleware('throttle:health');   // Minimal readiness probe

    Route::post('auth/login', [V1\AuthController::class, 'login'])->middleware('throttle:login');
    Route::post('auth/forgot-password', [V1\AuthController::class, 'forgotPassword'])->middleware('throttle:login');
    Route::post('auth/reset-password', [V1\AuthController::class, 'resetPassword'])->middleware('throttle:login');
    Route::get('auth/activation', [V1\AuthController::class, 'activationCheck'])->middleware('throttle:login');
    Route::post('auth/activate', [V1\AuthController::class, 'activate'])->middleware('throttle:login');

    // ---- authenticated + tenant context -------------------------------------------------------
    Route::middleware(['auth:sanctum', 'org.context'])->group(function () {
        require __DIR__.'/foundation.php';
        // Projects and tasks   // Approvals, rules, scope, employees, clients

        Route::post('auth/logout', [V1\AuthController::class, 'logout']);

        Route::get('me', [V1\MeController::class, 'show']);
        Route::patch('me', [V1\MeController::class, 'update']);
        Route::post('me/password', [V1\MeController::class, 'password']);
        Route::post('me/avatar', [V1\MeController::class, 'avatar']);
        Route::post('me/organization', [V1\MeController::class, 'switchOrganization']);
        Route::get('users/{user}/avatar', [V1\MeController::class, 'avatarFile']);

        Route::get('menu', [V1\MenuController::class, 'index']);
        Route::get('dashboard', [V1\DashboardController::class, 'index'])->middleware('perm:dashboard.view');

        Route::get('languages', [V1\LookupController::class, 'languages']);
        Route::get('lookups', [V1\LookupController::class, 'index']);
        Route::get('lookup-types', [V1\LookupController::class, 'types'])->middleware('perm:lookup.view');
        Route::middleware('perm:lookup.manage')->group(function () {
            Route::post('lookup-values', [V1\LookupController::class, 'store']);
            Route::patch('lookup-values/{id}', [V1\LookupController::class, 'update']);
            Route::delete('lookup-values/{id}', [V1\LookupController::class, 'destroy']);
        });

        Route::get('organizations/current', [V1\OrganizationController::class, 'show'])->middleware('perm:organization.view');
        Route::middleware('perm:organization.update')->group(function () {
            Route::patch('organizations/current', [V1\OrganizationController::class, 'update']);
            Route::post('organizations/current/logo', [V1\OrganizationController::class, 'logo']);
        });

        // Departments/locations: read for anyone who may pick them; write needs manage.
        Route::get('departments', [V1\DepartmentController::class, 'index'])->middleware('perm:department.view');
        Route::middleware('perm:department.manage')->group(function () {
            Route::post('departments', [V1\DepartmentController::class, 'store']);
            Route::patch('departments/{id}', [V1\DepartmentController::class, 'update']);
            Route::delete('departments/{id}', [V1\DepartmentController::class, 'destroy']);
        });
        Route::get('locations', [V1\LocationController::class, 'index'])->middleware('perm:location.view');
        Route::middleware('perm:location.manage')->group(function () {
            Route::post('locations', [V1\LocationController::class, 'store']);
            Route::patch('locations/{id}', [V1\LocationController::class, 'update']);
            Route::delete('locations/{id}', [V1\LocationController::class, 'destroy']);
        });

        Route::get('users/summary', [V1\UserController::class, 'summary'])->middleware('perm:user.view');
        Route::post('users/bulk', [V1\UserController::class, 'bulk'])->middleware('perm:user.suspend,user.create');
        Route::get('users', [V1\UserController::class, 'index'])->middleware('perm:user.view');
        Route::get('users/{id}', [V1\UserController::class, 'show'])->middleware('perm:user.view');
        Route::post('users', [V1\UserController::class, 'store'])->middleware('perm:user.create');
        Route::post('users/import', [V1\UserController::class, 'import'])->middleware('perm:data.import,user.create');
        Route::patch('users/{id}', [V1\UserController::class, 'update'])->middleware('perm:user.update');
        Route::post('users/{id}/status', [V1\UserController::class, 'setStatus'])->middleware('perm:user.suspend');
        Route::post('users/{id}/invite', [V1\UserController::class, 'invite'])->middleware('perm:user.create');
        Route::delete('users/{id}', [V1\UserController::class, 'destroy'])->middleware('perm:user.create');
        Route::get('users/{id}/activity', [V1\UserController::class, 'activity'])->middleware('perm:audit_log.view');

        Route::get('roles', [V1\RoleController::class, 'index'])->middleware('perm:role.view');
        Route::get('permissions', [V1\RoleController::class, 'permissions'])->middleware('perm:role.view');
        Route::get('dashboard-widgets', [V1\RoleController::class, 'widgets'])->middleware('perm:role.view');
        Route::middleware('perm:role.manage')->group(function () {
            Route::post('roles', [V1\RoleController::class, 'store']);
            Route::patch('roles/{id}', [V1\RoleController::class, 'update']);
            Route::delete('roles/{id}', [V1\RoleController::class, 'destroy']);
        });

        // ---- service desk: cases, notifications, chat ----------------------------------------------
        Route::get('notifications', [V1\NotificationController::class, 'index']);
        Route::post('notifications/read-all', [V1\NotificationController::class, 'readAll']);
        Route::post('notifications/{id}/read', [V1\NotificationController::class, 'read']);

        // ---- Reports (view and export are separate permissions; each report also needs its module permission) ----
        Route::get('reports', [V1\ReportController::class, 'index'])->middleware('perm:report.view,report.receive');
        Route::get('reports/{code}', [V1\ReportController::class, 'show'])->middleware(['perm:report.view,report.receive', 'throttle:reports']);
        Route::get('reports/{code}/export', [V1\ReportController::class, 'export'])->middleware(['perm:report.export', 'throttle:report-export']);
        Route::get('health/details', [V1\HealthController::class, 'details'])->middleware('perm:audit_log.view');

        Route::get('audit-logs', [V1\AuditLogController::class, 'index'])->middleware('perm:audit_log.view');
        Route::get('audit-logs/{id}', [V1\AuditLogController::class, 'show'])->middleware('perm:audit_log.view');
    });
});
