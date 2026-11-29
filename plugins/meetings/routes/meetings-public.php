<?php

use Illuminate\Support\Facades\Route;
use Lasabro\Meetings\Http\Controllers as V1;

/* The reply page for external guests. Public (the personal link is the credential) and rate limited. Loaded by this plugin's routes/api.php inside the authenticated "org.context" group. */
Route::middleware('throttle:30,1')->group(function () {
    Route::get('public/meeting-rsvp/{token}', [V1\MeetingPublicController::class, 'show']);
    Route::post('public/meeting-rsvp/{token}', [V1\MeetingPublicController::class, 'respond']);
    Route::get('public/meeting-rsvp/{token}/ics', [V1\MeetingPublicController::class, 'ics']);
});
