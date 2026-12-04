<?php

use App\Http\Controllers\Api\V1;
use Illuminate\Support\Facades\Route;

/*
 | Routes. Required once from routes/api.php inside the authenticated "org.context" group:
 |     require __DIR__ . '/foundation.php';
 | Portal (external client) routes are registered by routes/portal.php outside that group.
 */

// ---- department scope ---------------------------------------------------------------------------------------------------
Route::middleware('perm:scope.manage')->group(function () {
    Route::get('department-access', [V1\DepartmentAccessController::class, 'index']);
    Route::post('department-access', [V1\DepartmentAccessController::class, 'store']);
    Route::delete('department-access/{id}', [V1\DepartmentAccessController::class, 'destroy']);
});

// ---- employee master ---------------------------------------------------------------------------------------------------------
Route::get('employees', [V1\EmployeeController::class, 'index'])->middleware('perm:employee.view');
Route::get('employees/{id}', [V1\EmployeeController::class, 'show'])->middleware('perm:employee.view');
Route::get('employees/{id}/sensitive', [V1\EmployeeController::class, 'sensitive'])->middleware('perm:employee.view_sensitive');
Route::middleware('perm:employee.manage')->group(function () {
    Route::post('employees', [V1\EmployeeController::class, 'store']);
    Route::patch('employees/{id}', [V1\EmployeeController::class, 'update']);
    Route::delete('employees/{id}', [V1\EmployeeController::class, 'destroy']);
    Route::post('employees/{id}/user', [V1\EmployeeController::class, 'linkUser']);
});

// ---- end of foundation routes ------------------------------------------------------------------------------------------
