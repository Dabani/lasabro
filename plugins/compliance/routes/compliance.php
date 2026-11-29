<?php

use Illuminate\Support\Facades\Route;
use Lasabro\Compliance\Http\Controllers as V1;

/*
 | Routes of Compliance. Loaded by this plugin's routes/api.php inside the authenticated "org.context" group.
 | Every route names its permission.
 */

// ---- compliance: backups, training, calendar, audits, management reports ----------------
Route::get('backup-verifications', [V1\BackupController::class, 'index'])->middleware('perm:backup.manage,compliance.view');
Route::get('backup-verifications/summary', [V1\BackupController::class, 'summary'])->middleware('perm:backup.manage,compliance.view');
Route::post('backup-verifications', [V1\BackupController::class, 'store'])->middleware('perm:backup.manage');
Route::get('backup-verifications/{id}/attachments', [V1\BackupController::class, 'attachments'])->middleware('perm:backup.manage,compliance.view');
Route::post('backup-verifications/{id}/attachments', [V1\BackupController::class, 'attach'])->middleware('perm:backup.manage');

Route::get('training-sessions', [V1\TrainingController::class, 'index'])->middleware('perm:training.view,training.manage');
Route::post('training-sessions', [V1\TrainingController::class, 'store'])->middleware('perm:training.manage');
Route::get('training-sessions/{id}', [V1\TrainingController::class, 'show'])->middleware('perm:training.view,training.manage');
Route::patch('training-sessions/{id}', [V1\TrainingController::class, 'update'])->middleware('perm:training.manage');
Route::put('training-sessions/{id}/attendees', [V1\TrainingController::class, 'setAttendees'])->middleware('perm:training.manage');
Route::post('training-sessions/{id}/attendance', [V1\TrainingController::class, 'mark'])->middleware('perm:training.manage');
Route::post('training-sessions/{id}/confirm', [V1\TrainingController::class, 'confirm'])->middleware('perm:training.view,training.manage');
Route::post('training-sessions/{id}/complete', [V1\TrainingController::class, 'complete'])->middleware('perm:training.manage');
Route::post('training-sessions/{id}/cancel', [V1\TrainingController::class, 'cancel'])->middleware('perm:training.manage');
Route::get('training-attendance', [V1\TrainingController::class, 'register'])->middleware('perm:training.view,training.manage,compliance.view');
Route::get('training-report', [V1\TrainingController::class, 'report'])->middleware('perm:training.manage,compliance.view');
Route::post('training-report/submit', [V1\TrainingController::class, 'submitReport'])->middleware('perm:training.manage,compliance.manage');

Route::get('obligations', [V1\ObligationController::class, 'index'])->middleware('perm:compliance.view');
Route::post('obligations', [V1\ObligationController::class, 'store'])->middleware('perm:compliance.manage');
Route::patch('obligations/{id}', [V1\ObligationController::class, 'update'])->middleware('perm:compliance.manage');
Route::post('obligations/{id}/complete', [V1\ObligationController::class, 'complete'])->middleware('perm:compliance.view');
Route::get('obligations/{id}/completions', [V1\ObligationController::class, 'completions'])->middleware('perm:compliance.view');

Route::get('audits', [V1\AuditController::class, 'index'])->middleware('perm:compliance.view');
Route::post('audits', [V1\AuditController::class, 'store'])->middleware('perm:compliance.manage');
Route::get('audits/{id}', [V1\AuditController::class, 'show'])->middleware('perm:compliance.view');
Route::patch('audits/{id}', [V1\AuditController::class, 'update'])->middleware('perm:compliance.manage');
Route::post('audits/{id}/start', [V1\AuditController::class, 'start'])->middleware('perm:compliance.manage');
Route::post('audits/{id}/complete', [V1\AuditController::class, 'complete'])->middleware('perm:compliance.manage');
Route::post('audits/{id}/report', [V1\AuditController::class, 'report'])->middleware('perm:compliance.manage');
Route::post('audits/{id}/findings', [V1\AuditController::class, 'addFinding'])->middleware('perm:compliance.manage');
Route::patch('audit-findings/{id}', [V1\AuditController::class, 'updateFinding'])->middleware('perm:compliance.view');
Route::get('management-reports', [V1\ManagementReportController::class, 'index'])->middleware('perm:report.receive,compliance.view');
