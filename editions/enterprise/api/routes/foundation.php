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

// ---- end of foundation routes ------------------------------------------------------------------------------------------
