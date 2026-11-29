<?php

use Illuminate\Support\Facades\Route;
use Lasabro\Meetings\Http\Controllers as V1;

/* Chat and polls for external guests. Public (the personal link is the credential) and rate limited. Loaded by this plugin's routes/api.php inside the authenticated "org.context" group. */
Route::middleware('throttle:90,1')->group(function () {
    Route::get('public/meeting-online/{token}/chat', [V1\MeetingCollabPublicController::class, 'chat']);
    Route::post('public/meeting-online/{token}/chat', [V1\MeetingCollabPublicController::class, 'post']);
    Route::get('public/meeting-online/{token}/polls', [V1\MeetingCollabPublicController::class, 'polls']);
    Route::post('public/meeting-online/{token}/polls/{pollId}/vote', [V1\MeetingCollabPublicController::class, 'vote']);
});
