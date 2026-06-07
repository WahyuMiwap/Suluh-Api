<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\ProfileController;
use App\Http\Controllers\Api\CareerController;
use App\Http\Controllers\Api\AssessmentController;
use App\Http\Controllers\Api\RoadmapController;
use App\Http\Controllers\Api\ProgressController;
use App\Http\Controllers\Api\PivotController;
use App\Http\Controllers\Api\SkillGapController;
use App\Http\Controllers\Api\ExportController;
use App\Http\Controllers\Api\ImpactController;
use App\Http\Controllers\Api\StateController;
use App\Http\Controllers\Api\OnboardingController;
use App\Http\Controllers\Api\CareerSelectionController;

/*
|--------------------------------------------------------------------------
| Public Routes (no auth)
|--------------------------------------------------------------------------
*/
Route::post('auth/register', [AuthController::class, 'register']);
Route::post('auth/login', [AuthController::class, 'login'])->middleware('basic.auth');

/*
|--------------------------------------------------------------------------
| JWT-Protected Routes — with state machine guards
|--------------------------------------------------------------------------
*/
Route::middleware('auth:api')->group(function () {
    // Always accessible for authenticated user
    Route::post('auth/logout', [AuthController::class, 'logout']);
    Route::get('user/profile', [ProfileController::class, 'show']);
    Route::put('user/profile', [ProfileController::class, 'update']);

    // State & Onboarding — no pre-requisite
    Route::get('me/state', [StateController::class, 'show']);
    Route::get('me/onboarding', [OnboardingController::class, 'show']);
    Route::put('me/onboarding', [OnboardingController::class, 'update']);

    // Requires onboarding completed
    Route::middleware('onboarded.api')->group(function () {
        Route::post('assessment/submit', [AssessmentController::class, 'submit']);

        // Requires assessment completed
        Route::middleware('assessed.api')->group(function () {
            Route::get('assessments/latest', [AssessmentController::class, 'latest']);
            Route::get('assessments/latest/recommendations', [AssessmentController::class, 'recommendations']);
            Route::get('careers/{career}', [CareerController::class, 'show']);
            Route::put('me/career-selection', [CareerSelectionController::class, 'store']);

            // Requires career selected
            Route::middleware('career.selected.api')->group(function () {
                Route::get('roadmap/current', [RoadmapController::class, 'current']);
                Route::patch('progress/update', [ProgressController::class, 'update']);
                Route::get('progress/summary', [ProgressController::class, 'summary']);
                Route::post('roadmap/pivot', [PivotController::class, 'store']);
                Route::get('skill-gap', [SkillGapController::class, 'show']);
                Route::get('export/json', [ExportController::class, 'json']);
                Route::get('export/pdf', [ExportController::class, 'pdf']);
            });
        });
    });
});

/*
|--------------------------------------------------------------------------
| API Key-Protected Routes
|--------------------------------------------------------------------------
*/
Route::middleware('api.key')->group(function () {
    Route::get('careers', [CareerController::class, 'index']);
    Route::get('impact/public', [ImpactController::class, 'show']);
});

/*
|--------------------------------------------------------------------------
| Research API — Fase 3 (Publik, Agregat Anonim)
| Auth: Header X-Research-Key (sama dengan API_KEY di .env)
|--------------------------------------------------------------------------
*/
Route::prefix('research')
    ->middleware('api.key')
    ->name('research.')
    ->group(function () {
        Route::get('summary',              [\App\Http\Controllers\Api\ResearchController::class, 'summary'])->name('summary');
        Route::get('career-distribution',  [\App\Http\Controllers\Api\ResearchController::class, 'careerDistribution'])->name('career-distribution');
        Route::get('crs-trend',            [\App\Http\Controllers\Api\ResearchController::class, 'crsTrend'])->name('crs-trend');
        Route::get('pivot-analysis',       [\App\Http\Controllers\Api\ResearchController::class, 'pivotAnalysis'])->name('pivot-analysis');
    });
