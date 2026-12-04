<?php

use Illuminate\Support\Facades\Route;
use Lasabro\Clients\Http\Controllers as V1;

/*
 | Routes of Clients. Loaded by this plugin's routes/api.php inside the authenticated "org.context" group.
 | Every route names its permission.
 */

// ---- clients ------------------------------------------------------------------------------------------------------------------
Route::get('clients', [V1\ClientController::class, 'index'])->middleware('perm:client.view');
Route::get('clients/{id}', [V1\ClientController::class, 'show'])->middleware('perm:client.view');
Route::middleware('perm:client.manage')->group(function () {
    Route::post('clients', [V1\ClientController::class, 'store']);
    Route::patch('clients/{id}', [V1\ClientController::class, 'update']);
    Route::delete('clients/{id}', [V1\ClientController::class, 'destroy']);
    Route::post('clients/{id}/contacts', [V1\ClientController::class, 'storeContact']);
    Route::delete('clients/{id}/contacts/{contactId}', [V1\ClientController::class, 'destroyContact']);
});
