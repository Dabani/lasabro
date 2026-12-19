<?php

use Illuminate\Support\Facades\Route;
use Lasabro\Core\Http\Controllers as V1;

/*
 | Routes of the core for a signed-in user inside an organization. The framework mounts this file in the authenticated,
 | organization-scoped group (prefix and middleware come from config/lasabro.php).
 */

Route::post('auth/logout', [V1\AuthController::class, 'logout']);

Route::get('me', [V1\MeController::class, 'show']);
Route::patch('me', [V1\MeController::class, 'update']);
Route::post('me/password', [V1\MeController::class, 'password']);
Route::post('me/avatar', [V1\MeController::class, 'avatar']);
Route::post('me/organization', [V1\MeController::class, 'switchOrganization']);
Route::middleware('throttle:120,1')->group(function () {
    Route::put('me/navigation/preferences', [V1\MeNavigationController::class, 'preferences']);
    Route::put('me/navigation/favorites', [V1\MeNavigationController::class, 'favorites']);
    Route::post('me/navigation/recents', [V1\MeNavigationController::class, 'recordRecent']);
    Route::delete('me/navigation/recents', [V1\MeNavigationController::class, 'clearRecents']);
});
Route::get('users/{user}/avatar', [V1\MeController::class, 'avatarFile']);

Route::get('menu', [V1\MenuController::class, 'index']);
Route::get('navigation', [V1\NavigationController::class, 'show']);
Route::get('navigation/profiles', [V1\NavigationProfileController::class, 'index'])->middleware('perm:navigation.view');
Route::get('navigation/profiles/{profile}/tree', [V1\NavigationProfileController::class, 'tree'])->middleware('perm:navigation.view');
Route::get('navigation/profiles/{profile}/preview', [V1\NavigationProfileController::class, 'preview'])->middleware('perm:navigation.view');
Route::middleware(['perm:navigation.manage', 'throttle:60,1'])->group(function () {
    Route::post('navigation/profiles', [V1\NavigationProfileController::class, 'store']);
    Route::patch('navigation/profiles/{profile}', [V1\NavigationProfileController::class, 'update']);
    Route::delete('navigation/profiles/{profile}', [V1\NavigationProfileController::class, 'destroy']);
    Route::put('navigation/profiles/{profile}/items', [V1\NavigationProfileController::class, 'saveItems']);
    Route::put('navigation/profiles/{profile}/roles', [V1\NavigationProfileController::class, 'assignRoles']);
    Route::put('navigation/default-profile', [V1\NavigationProfileController::class, 'setDefault']);
    Route::post('navigation/custom-items', [V1\CustomNavigationItemController::class, 'store']);
    Route::patch('navigation/custom-items/{item}', [V1\CustomNavigationItemController::class, 'update']);
    Route::delete('navigation/custom-items/{item}', [V1\CustomNavigationItemController::class, 'destroy']);
});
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

// ---- notifications -------------------------------------------------------------------------
Route::get('notifications', [V1\NotificationController::class, 'index']);
Route::post('notifications/read-all', [V1\NotificationController::class, 'readAll']);
Route::post('notifications/{id}/read', [V1\NotificationController::class, 'read']);

Route::get('health/details', [V1\HealthController::class, 'details'])->middleware('perm:audit_log.view');

Route::get('audit-logs', [V1\AuditLogController::class, 'index'])->middleware('perm:audit_log.view');
Route::get('audit-logs/{id}', [V1\AuditLogController::class, 'show'])->middleware('perm:audit_log.view');

// ---- department scope ---------------------------------------------------------------------------------------------------
Route::middleware('perm:scope.manage')->group(function () {
    Route::get('department-access', [V1\DepartmentAccessController::class, 'index']);
    Route::post('department-access', [V1\DepartmentAccessController::class, 'store']);
    Route::delete('department-access/{id}', [V1\DepartmentAccessController::class, 'destroy']);
});
