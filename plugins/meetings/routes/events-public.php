<?php

use Illuminate\Support\Facades\Route;
use Lasabro\Meetings\Http\Controllers as V1;

/* Registration and ticket pages for people without an account. Public (the personal links are the credentials) and rate limited. Loaded by this plugin's routes/api.php inside the authenticated "org.context" group. */
Route::middleware('throttle:30,1')->group(function () {
    Route::get('public/event/{token}', [V1\EventPublicController::class, 'show']);
    Route::post('public/event/{token}/register', [V1\EventPublicController::class, 'register']);
    Route::get('public/event-ticket/{ticket}', [V1\EventPublicController::class, 'ticketShow']);
    Route::delete('public/event-ticket/{ticket}', [V1\EventPublicController::class, 'ticketCancel']);
});
