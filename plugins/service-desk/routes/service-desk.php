<?php

use Illuminate\Support\Facades\Route;
use Lasabro\ServiceDesk\Http\Controllers as V1;

/*
 | Routes of Service desk and IT operations. Loaded by this plugin's routes/api.php inside the authenticated "org.context" group.
 | Every route names its permission.
 */

Route::get('cases', [V1\CaseController::class, 'index'])->middleware('perm:case.view_own,case.view_all');
Route::get('cases/assignees', [V1\CaseController::class, 'assignees'])->middleware('perm:case.assign');
Route::post('cases', [V1\CaseController::class, 'store'])->middleware('perm:case.create');
Route::get('cases/{id}', [V1\CaseController::class, 'show'])->middleware('perm:case.view_own,case.view_all');
Route::patch('cases/{id}', [V1\CaseController::class, 'update'])->middleware('perm:case.update_status,case.assign');
Route::post('cases/{id}/comments', [V1\CaseController::class, 'comment'])->middleware('perm:case.comment');
Route::get('cases/{id}/attachments', [V1\CaseAttachmentController::class, 'index'])->middleware('perm:case.view_own,case.view_all');
Route::post('cases/{id}/attachments', [V1\CaseAttachmentController::class, 'store'])->middleware('perm:file.upload');

Route::middleware('perm:chat.use')->group(function () {
    Route::get('chat/conversation', [V1\ChatController::class, 'mine']);
    Route::post('chat/conversation/messages', [V1\ChatController::class, 'send'])->middleware('throttle:30,1');
    Route::post('chat/conversation/escalate', [V1\ChatController::class, 'escalate']);
    Route::post('chat/conversation/close', [V1\ChatController::class, 'close']);
});
Route::middleware('perm:chat.moderate')->prefix('chat/conversations')->group(function () {
    Route::get('/', [V1\ChatController::class, 'agentIndex']);
    Route::get('{id}', [V1\ChatController::class, 'agentShow']);
    Route::post('{id}/messages', [V1\ChatController::class, 'agentSend'])->middleware('throttle:60,1');
    Route::post('{id}/close', [V1\ChatController::class, 'agentClose']);
});
