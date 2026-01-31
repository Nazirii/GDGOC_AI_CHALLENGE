<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\JobController;
use App\Http\Controllers\SkillTagController;
use App\Http\Controllers\CandidateController;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
*/

// Jobs
Route::prefix('jobs')->group(function () {
    Route::get('/', [JobController::class, 'index']);
    Route::post('/', [JobController::class, 'store']);
    Route::get('/{id}', [JobController::class, 'show']);
    Route::put('/{id}', [JobController::class, 'update']);
    Route::delete('/{id}', [JobController::class, 'destroy']);
});

// Skill Tags (nested under jobs)
Route::prefix('jobs/{jobId}/skill-tags')->group(function () {
    Route::get('/', [SkillTagController::class, 'index']);
    Route::post('/', [SkillTagController::class, 'store']);
    Route::post('/generate', [SkillTagController::class, 'generateFromLLM']);
    Route::get('/{id}', [SkillTagController::class, 'show']);
    Route::put('/{id}', [SkillTagController::class, 'update']);
    Route::delete('/{id}', [SkillTagController::class, 'destroy']);
});

// Candidates (nested under jobs)
Route::prefix('jobs/{jobId}/candidates')->group(function () {
    Route::get('/', [CandidateController::class, 'index']);
    Route::post('/', [CandidateController::class, 'store']);
    Route::get('/{id}', [CandidateController::class, 'show']);
    Route::post('/compare', [CandidateController::class, 'compare']);
});

// Candidates (utility endpoints)
Route::prefix('candidates')->group(function () {
    Route::patch('/{id}/status', [CandidateController::class, 'updateStatus']);
    Route::post('/{id}/re-evaluate', [CandidateController::class, 'reEvaluate']);
    Route::delete('/{id}', [CandidateController::class, 'destroy']);
});
