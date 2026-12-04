<?php

use Illuminate\Support\Facades\Route;
use Lasabro\Reports\Http\Controllers as V1;

/*
 | Routes of Reports. Loaded by this plugin's routes/api.php inside the authenticated "org.context" group.
 | Every route names its permission.
 */

// ---- Reports (view and export are separate permissions; each report also needs its module permission) ----
Route::get('reports', [V1\ReportController::class, 'index'])->middleware('perm:report.view,report.receive');
Route::get('reports/{code}', [V1\ReportController::class, 'show'])->middleware(['perm:report.view,report.receive', 'throttle:reports']);
Route::get('reports/{code}/export', [V1\ReportController::class, 'export'])->middleware(['perm:report.export', 'throttle:report-export']);
