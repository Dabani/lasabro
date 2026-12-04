<?php

use Illuminate\Support\Facades\Route;
use Lasabro\Rules\Http\Controllers as V1;

/*
 | Routes of Rules and legal parameters. Loaded by this plugin's routes/api.php inside the authenticated "org.context" group.
 | Every route names its permission.
 */

// ---- rules and policy engine -------------------------------------------------------------------------------------------
Route::get('rule-sets', [V1\RuleController::class, 'sets'])->middleware('perm:rules.view');
Route::get('rule-versions/{id}', [V1\RuleController::class, 'showVersion'])->middleware('perm:rules.view');
Route::get('legal-parameters', [V1\RuleController::class, 'legal'])->middleware('perm:rules.view');
Route::middleware('perm:rules.configure')->group(function () {
    Route::post('rule-sets', [V1\RuleController::class, 'storeSet']);
    Route::post('rule-sets/{id}/versions', [V1\RuleController::class, 'storeVersion']);
    Route::put('rule-versions/{id}', [V1\RuleController::class, 'updateVersion']);
    Route::get('rule-versions/{id}/validation', [V1\RuleController::class, 'validateVersion']);
    Route::post('rule-versions/{id}/impact', [V1\RuleController::class, 'impact']);
    Route::post('rule-versions/{id}/submit', [V1\RuleController::class, 'submit']);
    Route::post('legal-parameters', [V1\RuleController::class, 'storeLegal']);
});
Route::post('rule-versions/{id}/signoff', [V1\RuleController::class, 'signOff'])->middleware('perm:rules.signoff');
Route::post('legal-parameters/{id}/verify', [V1\RuleController::class, 'verifyLegal'])->middleware('perm:rules.signoff');
