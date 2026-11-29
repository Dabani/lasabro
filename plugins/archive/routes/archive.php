<?php

use Illuminate\Support\Facades\Route;
use Lasabro\Archive\Http\Controllers as V1;

/*
 | Routes of Archive and records. Loaded by this plugin's routes/api.php inside the authenticated "org.context" group.
 | Every route names its permission.
 */

// ---- archive & records ---------------------------------------------------------------------
Route::get('records', [V1\RecordController::class, 'index'])->middleware('perm:archive.view');
Route::post('records', [V1\RecordController::class, 'store'])->middleware('perm:archive.manage');
Route::post('records/import', [V1\RecordController::class, 'import'])->middleware('perm:archive.manage');
Route::get('records/{id}', [V1\RecordController::class, 'show'])->middleware('perm:archive.view');
Route::patch('records/{id}', [V1\RecordController::class, 'update'])->middleware('perm:archive.manage');
Route::post('records/{id}/inactive', [V1\RecordController::class, 'inactive'])->middleware('perm:archive.manage');
Route::post('records/{id}/transfer', [V1\RecordController::class, 'transfer'])->middleware('perm:archive.manage');
Route::post('records/{id}/move', [V1\RecordController::class, 'move'])->middleware('perm:archive.manage');
Route::post('records/{id}/hold', [V1\RecordController::class, 'hold'])->middleware('perm:archive.manage');
Route::post('records/{id}/release', [V1\RecordController::class, 'release'])->middleware('perm:archive.approve_disposal');
Route::get('records/{id}/attachments', [V1\RecordController::class, 'attachments'])->middleware('perm:archive.view');
Route::post('records/{id}/attachments', [V1\RecordController::class, 'attach'])->middleware('perm:archive.manage,file.upload');

Route::get('archive-access', [V1\ArchiveAccessController::class, 'index'])->middleware('perm:archive.view');
Route::post('archive-access', [V1\ArchiveAccessController::class, 'store'])->middleware('perm:archive.view');
Route::post('archive-access/{id}/authorize', [V1\ArchiveAccessController::class, 'authorizeAccess'])->middleware('perm:archive.manage');
Route::post('archive-access/{id}/deny', [V1\ArchiveAccessController::class, 'deny'])->middleware('perm:archive.manage');
Route::post('archive-access/{id}/return', [V1\ArchiveAccessController::class, 'returned'])->middleware('perm:archive.manage');

Route::get('inventory-counts', [V1\InventoryController::class, 'index'])->middleware('perm:archive.manage');
Route::post('inventory-counts', [V1\InventoryController::class, 'store'])->middleware('perm:archive.manage');
Route::get('inventory-counts/{id}', [V1\InventoryController::class, 'show'])->middleware('perm:archive.manage');
Route::get('inventory-counts/{id}/items', [V1\InventoryController::class, 'items'])->middleware('perm:archive.manage');
Route::post('inventory-counts/{id}/items/{itemId}', [V1\InventoryController::class, 'mark'])->middleware('perm:archive.manage');
Route::post('inventory-counts/{id}/complete', [V1\InventoryController::class, 'complete'])->middleware('perm:archive.manage');

Route::get('disposal/eligible', [V1\DisposalController::class, 'eligible'])->middleware('perm:archive.manage,archive.approve_disposal');
Route::get('disposal-batches', [V1\DisposalController::class, 'index'])->middleware('perm:archive.manage,archive.approve_disposal');
Route::post('disposal-batches', [V1\DisposalController::class, 'propose'])->middleware('perm:archive.manage');
Route::get('disposal-batches/{id}', [V1\DisposalController::class, 'show'])->middleware('perm:archive.manage,archive.approve_disposal');
Route::post('disposal-batches/{id}/approve', [V1\DisposalController::class, 'approve'])->middleware('perm:archive.approve_disposal');
Route::post('disposal-batches/{id}/reject', [V1\DisposalController::class, 'reject'])->middleware('perm:archive.approve_disposal');
Route::post('disposal-batches/{id}/execute', [V1\DisposalController::class, 'execute'])->middleware('perm:archive.manage');
Route::get('disposal-batches/{id}/certificate', [V1\DisposalController::class, 'certificate'])->middleware('perm:archive.manage,archive.approve_disposal');

Route::get('retention-rules', [V1\RetentionController::class, 'index'])->middleware('perm:archive.view');
Route::put('retention-rules/{categoryId}', [V1\RetentionController::class, 'upsert'])->middleware('perm:compliance.manage');
Route::delete('retention-rules/{categoryId}', [V1\RetentionController::class, 'destroy'])->middleware('perm:compliance.manage');
Route::put('archive-settings', [V1\RetentionController::class, 'settings'])->middleware('perm:compliance.manage');

Route::get('legal-references', [V1\LegalReferenceController::class, 'index'])->middleware('perm:archive.view,compliance.view');
Route::post('legal-references', [V1\LegalReferenceController::class, 'store'])->middleware('perm:compliance.manage');
Route::patch('legal-references/{id}', [V1\LegalReferenceController::class, 'update'])->middleware('perm:compliance.manage');
Route::post('legal-references/{id}/verify', [V1\LegalReferenceController::class, 'verify'])->middleware('perm:compliance.manage');
