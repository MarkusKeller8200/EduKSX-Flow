<?php

use App\Actions\RunCommands;
use App\Http\Controllers\Api\ModuleApiController;
use App\Http\Controllers\Api\RunApiController;
use App\Http\Controllers\Api\TemplateApiController;
use Illuminate\Support\Facades\Route;

/*
| API von EduKSX-Flow: nur /api/v1 (API-Standard A1), beschrieben in openapi/flow-v1.json. Personen nutzen sie mit ihrer
| Sitzung, andere Module mit einem Servicekonto. Der Empfang signierter Ereignisse (/api/v1/platform-events) kommt aus eduksx/core.
*/
Route::prefix('v1')->group(function (): void {
    Route::middleware(['web', 'auth', 'two-factor', 'throttle:240,1'])->group(function (): void {
        Route::middleware('can:runs.read')->group(function (): void {
            Route::get('/me/tasks', [RunApiController::class, 'tasks']);
            Route::get('/org/overview', [RunApiController::class, 'overview']);
            Route::get('/runs', [RunApiController::class, 'index']);
            Route::get('/runs/{run}', [RunApiController::class, 'show'])->whereUuid('run');
        });
        Route::middleware('can:runs.write')->group(function (): void {
            Route::post('/runs', [RunApiController::class, 'store']);
            Route::post('/runs/preview', [RunApiController::class, 'preview']);
            foreach (RunCommands::RUN_ACTIONS as $action) {
                Route::post("/runs/{run}/{$action}", [RunApiController::class, 'act'])->whereUuid('run');
            }
            foreach (RunCommands::STEP_ACTIONS as $action) {
                Route::post("/runs/{run}/steps/{step}/{$action}", [RunApiController::class, 'step'])->whereUuid('run');
            }
        });
        Route::middleware('can:templates.read')->group(function (): void {
            Route::get('/templates', [TemplateApiController::class, 'index']);
            Route::get('/templates/{template:code}', [TemplateApiController::class, 'show']);
            Route::get('/templates/{template:code}/diagram', [TemplateApiController::class, 'diagram']);
            Route::get('/modules', [ModuleApiController::class, 'index']);
        });
        Route::middleware('can:templates.write')->group(function (): void {
            Route::post('/templates/{template:code}/release', [TemplateApiController::class, 'release']);
            Route::post('/templates/{template:code}/copy', [TemplateApiController::class, 'copy']);
            Route::post('/source-changes', [TemplateApiController::class, 'sourceChange']);
        });
        Route::get('/trigger-events', [TemplateApiController::class, 'triggerEvents'])->middleware('can:logs.read');
    });

    Route::post('/modules/{key}/registration', [ModuleApiController::class, 'register'])->where('key', '[a-z][a-z0-9]{1,15}')->middleware('eduksx.service-token:flow:modules.write');
    Route::get('/operation-calls/{call}', [ModuleApiController::class, 'call'])->whereUuid('call')->middleware('eduksx.service-token:flow:operation_calls.write');
    Route::post('/operation-calls/callback', [ModuleApiController::class, 'callback'])->middleware('eduksx.service-token:flow:operation_calls.write');
    Route::get('/deadlines', [RunApiController::class, 'deadlines'])->middleware('eduksx.service-token:flow:deadlines.read');
});
