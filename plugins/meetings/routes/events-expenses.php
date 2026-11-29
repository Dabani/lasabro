<?php

use Illuminate\Support\Facades\Route;
use Lasabro\Meetings\Http\Controllers as V1;

/* Routes (event expenses). Loaded by this plugin's routes/api.php inside the authenticated "org.context" group. */
Route::middleware('perm:event.view')->group(function () {
    Route::get('events/{id}/expenses/export', [V1\EventExpenseController::class, 'export']);
    Route::get('events/{id}/expenses', [V1\EventExpenseController::class, 'index']);
    Route::post('events/{id}/expenses', [V1\EventExpenseController::class, 'store']);
    Route::patch('event-expenses/{id}', [V1\EventExpenseController::class, 'update']);
    Route::delete('event-expenses/{id}', [V1\EventExpenseController::class, 'destroy']);
    Route::post('event-expenses/{id}/submit', [V1\EventExpenseController::class, 'submit']);
    Route::get('event-expense-files/{id}', [V1\EventExpenseController::class, 'files']);
    Route::post('event-expense-files/{id}', [V1\EventExpenseController::class, 'storeFile']);
});
