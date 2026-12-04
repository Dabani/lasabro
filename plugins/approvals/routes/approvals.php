<?php

use Illuminate\Support\Facades\Route;
use Lasabro\Approvals\Http\Controllers as V1;

/*
 | Routes of Approvals. Loaded by this plugin's routes/api.php inside the authenticated "org.context" group.
 | Every route names its permission.
 */

// ---- approvals ---------------------------------------------------------------------------------------------------------
Route::get('approvals/inbox', [V1\ApprovalController::class, 'inbox'])->middleware('perm:approval.act');
Route::get('approvals/mine', [V1\ApprovalController::class, 'mine'])->middleware('perm:approval.view,approval.act');
Route::get('approvals', [V1\ApprovalController::class, 'index'])->middleware('perm:approval.view_all');
Route::get('approvals/{id}', [V1\ApprovalController::class, 'show'])->middleware('perm:approval.view,approval.act,approval.view_all');
Route::post('approvals/{id}/act', [V1\ApprovalController::class, 'act'])->middleware('perm:approval.act');
Route::post('approvals/{id}/resubmit', [V1\ApprovalController::class, 'resubmit'])->middleware('perm:approval.view,approval.act');
Route::post('approvals/{id}/cancel', [V1\ApprovalController::class, 'cancel'])->middleware('perm:approval.view,approval.act');
Route::get('approval-delegations', [V1\ApprovalController::class, 'delegations'])->middleware('perm:approval.act');
Route::post('approval-delegations', [V1\ApprovalController::class, 'storeDelegation'])->middleware('perm:approval.act');
Route::delete('approval-delegations/{id}', [V1\ApprovalController::class, 'destroyDelegation'])->middleware('perm:approval.act');

Route::get('approval-flows', [V1\ApprovalFlowController::class, 'index'])->middleware('perm:approval.configure,approval.view_all');
Route::middleware('perm:approval.configure')->group(function () {
    Route::post('approval-flows', [V1\ApprovalFlowController::class, 'store']);
    Route::post('approval-flows/{id}/activate', [V1\ApprovalFlowController::class, 'activate']);
    Route::delete('approval-flows/{id}', [V1\ApprovalFlowController::class, 'destroy']);
});
