<?php

use App\Actions\RunCommands;
use App\Http\Controllers\Admin\DisclosureController;
use App\Http\Controllers\Admin\OverviewController as AdminOverviewController;
use App\Http\Controllers\Admin\ServiceAccountController;
use App\Http\Controllers\Admin\SettingsController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\PasskeyController;
use App\Http\Controllers\Auth\TwoFactorController;
use App\Http\Controllers\CallLogController;
use App\Http\Controllers\CatalogController;
use App\Http\Controllers\LegalSourceController;
use App\Http\Controllers\OperationController;
use App\Http\Controllers\OverviewController;
use App\Http\Controllers\PublicPageController;
use App\Http\Controllers\ResponsibilityController;
use App\Http\Controllers\RunController;
use App\Http\Controllers\SessionController;
use App\Http\Controllers\SubstitutionController;
use App\Http\Controllers\TaskController;
use App\Http\Controllers\TemplateController;
use App\Http\Controllers\TriggerController;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

// ---- Öffentlich: ohne Anmeldung, ohne Personendaten ----------------------------------------------------------------------
foreach (PublicPageController::PAGES as $path => $page) {
    Route::get("/{$path}", [PublicPageController::class, 'show'])->defaults('page', $page)->name("public.{$page}");
}
Route::get('/versionen', [PublicPageController::class, 'versions'])->name('public.versions');
Route::get('/api/docs', [PublicPageController::class, 'api'])->middleware('web')->name('public.api');
Route::get('/openapi/flow-v1.json', [PublicPageController::class, 'openapi'])->name('public.openapi');

// ---- Anmeldung -----------------------------------------------------------------------------------------------------------
Route::middleware('guest')->group(function (): void {
    Route::get('/anmelden', [LoginController::class, 'create'])->name('login');
    Route::post('/anmelden', [LoginController::class, 'store'])->middleware('throttle:20,1');
    Route::get('/anmelden/code', [TwoFactorController::class, 'challenge'])->name('login.code');
    Route::post('/anmelden/code', [TwoFactorController::class, 'verify'])->middleware('throttle:20,1');
    Route::post('/anmelden/abbrechen', [TwoFactorController::class, 'cancel'])->name('login.cancel');
    Route::get('/anmelden/zwei-faktor', [TwoFactorController::class, 'setup'])->name('two-factor.setup');
    Route::post('/anmelden/zwei-faktor', [TwoFactorController::class, 'confirm'])->middleware('throttle:20,1');
    // block(): zwei gleichzeitige Anfragen lesen nie dieselbe Aufgabe aus der Sitzung
    Route::middleware('throttle:20,1')->group(function (): void {
        Route::post('/anmelden/passkey/optionen', [PasskeyController::class, 'loginOptions'])->block();
        Route::post('/anmelden/passkey', [PasskeyController::class, 'login'])->block();
        Route::post('/anmelden/code/passkey/optionen', [PasskeyController::class, 'secondFactorOptions'])->block();
        Route::post('/anmelden/code/passkey', [PasskeyController::class, 'secondFactor'])->block();
    });
});

Route::middleware(['auth', 'two-factor'])->group(function (): void {
    Route::post('/abmelden', [LoginController::class, 'destroy'])->name('logout');
    Route::get('/anmelden/wiederherstellungscodes', [TwoFactorController::class, 'codes'])->name('two-factor.codes');
    Route::get('/bestaetigen', [TwoFactorController::class, 'stepUp'])->name('step-up');
    Route::post('/bestaetigen', [TwoFactorController::class, 'confirmStepUp'])->middleware('throttle:10,1');
    Route::post('/bestaetigen/passkey/optionen', [PasskeyController::class, 'stepUpOptions'])->middleware('throttle:20,1')->block();
    Route::post('/bestaetigen/passkey', [PasskeyController::class, 'stepUp'])->middleware('throttle:10,1')->block();
    Route::get('/konto', [PasskeyController::class, 'index'])->name('account');
    Route::middleware('two-factor.fresh')->group(function (): void {
        Route::post('/konto/passkeys/optionen', [PasskeyController::class, 'registrationOptions'])->middleware('throttle:20,1')->block();
        Route::post('/konto/passkeys', [PasskeyController::class, 'store'])->middleware('throttle:20,1')->block();
        Route::put('/konto/passkeys/{passkey}', [PasskeyController::class, 'update'])->whereUuid('passkey');
        Route::delete('/konto/passkeys/{passkey}', [PasskeyController::class, 'destroy'])->whereUuid('passkey');
    });
    Route::post('/funktion', [SessionController::class, 'function'])->name('function');
    Route::get('/sitemap', fn () => Inertia::render('sitemap'))->name('sitemap');

    // ---- Abläufe ---------------------------------------------------------------------------------------------------------
    Route::middleware('can:runs.read')->group(function (): void {
        Route::get('/', OverviewController::class)->name('overview');
        Route::get('/aufgaben', [TaskController::class, 'index'])->name('tasks');
        Route::get('/ablaeufe', [RunController::class, 'index'])->name('runs.index');
        Route::get('/ablaeufe/{run}', [RunController::class, 'show'])->whereUuid('run')->name('runs.show');
        Route::get('/stellvertretungen', [SubstitutionController::class, 'index'])->name('substitutions.index');
    });
    Route::middleware('can:runs.write')->group(function (): void {
        Route::get('/ablaeufe/neu/{code?}', [RunController::class, 'create'])->name('runs.create');
        Route::post('/ablaeufe/neu/{code}/vorschau', [RunController::class, 'preview'])->middleware('throttle:120,1')->name('runs.preview');
        Route::post('/ablaeufe', [RunController::class, 'store'])->name('runs.store');
        Route::post('/ablaeufe/sammelstart', [RunController::class, 'storeMany'])->name('runs.store-many');
        Route::post('/ablaeufe/{run}/{action}', [RunController::class, 'intervene'])->whereUuid('run')->whereIn('action', RunCommands::RUN_ACTIONS)->name('runs.intervene');
        Route::post('/ablaeufe/{run}/schritte/{step}/{action}', [RunController::class, 'step'])->whereUuid('run')->whereIn('action', RunCommands::STEP_ACTIONS)->name('runs.step');
        Route::post('/testtag', [SessionController::class, 'day'])->name('test-day');
    });
    Route::middleware('can:catalogs.write')->group(function (): void {
        Route::post('/stellvertretungen', [SubstitutionController::class, 'store'])->name('substitutions.store');
        Route::delete('/stellvertretungen/{substitution}', [SubstitutionController::class, 'destroy'])->whereUuid('substitution')->name('substitutions.destroy');
    });

    // ---- Vorlagen und Prozesslenkung -------------------------------------------------------------------------------------
    Route::middleware('can:templates.read')->group(function (): void {
        Route::get('/vorlagen', [TemplateController::class, 'index'])->name('templates.index');
        Route::get('/vorlagen/{template:code}', [TemplateController::class, 'show'])->name('templates.show');
        Route::get('/prozesse', [TemplateController::class, 'map'])->name('templates.map');
        Route::get('/reviews', [TemplateController::class, 'reviews'])->name('templates.reviews');
        Route::get('/bibliothek', [TemplateController::class, 'library'])->name('templates.library');
        Route::get('/rechtsgrundlagen', [LegalSourceController::class, 'index'])->name('sources.index');
        Route::get('/vorgaenge', [OperationController::class, 'index'])->name('operations.index');
        Route::get('/funktionendiagramm', [ResponsibilityController::class, 'index'])->name('responsibilities.index');
        Route::get('/einstellungen/{catalog}', [CatalogController::class, 'index'])->whereIn('catalog', array_keys(CatalogController::CATALOGS))->name('catalogs.index');
    });
    Route::middleware('can:templates.write')->group(function (): void {
        Route::post('/vorlagen', [TemplateController::class, 'store'])->name('templates.store');
        Route::put('/vorlagen/{template:code}/inhalt', [TemplateController::class, 'content'])->name('templates.content');
        Route::put('/vorlagen/{template:code}/prozessblatt', [TemplateController::class, 'process'])->name('templates.process');
        Route::post('/vorlagen/{template:code}/{action}', [TemplateController::class, 'act'])->whereIn('action', ['release', 'copy', 'discard', 'archive', 'restore', 'review'])->name('templates.act');
        Route::post('/bibliothek/{code}', [TemplateController::class, 'adopt'])->name('templates.adopt');
        Route::post('/rechtsgrundlagen', [LegalSourceController::class, 'store'])->name('sources.store');
        Route::put('/rechtsgrundlagen/{source}', [LegalSourceController::class, 'update'])->whereUuid('source')->name('sources.update');
        Route::post('/rechtsgrundlagen/{source}/aenderung', [LegalSourceController::class, 'change'])->whereUuid('source')->name('sources.change');
    });
    Route::middleware('can:catalogs.write')->group(function (): void {
        Route::post('/funktionendiagramm', [ResponsibilityController::class, 'store'])->name('responsibilities.store');
        Route::put('/funktionendiagramm/{task}', [ResponsibilityController::class, 'update'])->whereUuid('task')->name('responsibilities.update');
        Route::delete('/funktionendiagramm/{task}', [ResponsibilityController::class, 'destroy'])->whereUuid('task')->name('responsibilities.destroy');
        Route::prefix('/einstellungen/{catalog}')->whereIn('catalog', array_keys(CatalogController::CATALOGS))->name('catalogs.')->group(function (): void {
            Route::post('/', [CatalogController::class, 'store'])->name('store');
            Route::put('/{id}', [CatalogController::class, 'update'])->whereUuid('id')->name('update');
            Route::delete('/{id}', [CatalogController::class, 'destroy'])->whereUuid('id')->name('destroy');
        });
    });

    // ---- Automatik -------------------------------------------------------------------------------------------------------
    Route::middleware('can:logs.read')->group(function (): void {
        Route::get('/ausloeser', [TriggerController::class, 'index'])->name('triggers.index');
        Route::get('/protokoll', CallLogController::class)->name('calls.index');
    });
    Route::post('/ausloeser/{event:event_key}', [TriggerController::class, 'fire'])->middleware('can:runs.write')->name('triggers.fire');
    Route::post('/vorgaenge/{module}/erreichbar', [OperationController::class, 'toggle'])->whereUuid('module')->middleware('can:runs.write')->name('operations.toggle');

    // ---- Administration --------------------------------------------------------------------------------------------------
    Route::prefix('admin')->name('admin.')->middleware('can:administration.access')->group(function (): void {
        Route::get('/', [AdminOverviewController::class, 'index'])->name('overview');
        Route::get('/system', [AdminOverviewController::class, 'system'])->name('system');
        Route::get('/sicherheitsprotokoll', [AdminOverviewController::class, 'securityLog'])->name('security-log');
        Route::post('/sicherheitsprotokoll', [AdminOverviewController::class, 'securityLogPurpose'])->name('security-log.purpose');
        Route::middleware('can:users.manage')->group(function (): void {
            Route::get('/konten', [UserController::class, 'index'])->name('users');
            Route::get('/modulzugaenge', [ServiceAccountController::class, 'index'])->name('service-accounts');
            Route::middleware('two-factor.fresh')->group(function (): void {
                Route::post('/konten', [UserController::class, 'store'])->name('users.store');
                Route::put('/konten/{user}', [UserController::class, 'update'])->whereUuid('user')->name('users.update');
                Route::post('/konten/{user}/{action}', [UserController::class, 'act'])->whereUuid('user')->whereIn('action', ['reset', 'lock', 'unlock', 'delete'])->name('users.act');
                Route::post('/modulzugaenge', [ServiceAccountController::class, 'store'])->name('service-accounts.store');
                Route::post('/modulzugaenge/{account}/token', [ServiceAccountController::class, 'token'])->whereUuid('account')->name('service-accounts.token');
                Route::post('/modulzugaenge/{account}/status', [ServiceAccountController::class, 'toggle'])->whereUuid('account')->name('service-accounts.toggle');
                Route::delete('/modulzugaenge/{account}/token/{token}', [ServiceAccountController::class, 'revoke'])->whereUuid(['account', 'token'])->name('service-accounts.revoke');
            });
        });
        Route::middleware('can:settings.write')->group(function (): void {
            Route::get('/einstellungen', [SettingsController::class, 'index'])->name('settings');
            Route::put('/einstellungen', [SettingsController::class, 'update'])->middleware('two-factor.fresh')->name('settings.update');
        });
        Route::middleware(['can:persons.read_sensitive', 'two-factor.fresh'])->group(function (): void {
            Route::get('/auskunft', [DisclosureController::class, 'index'])->name('disclosure');
            Route::post('/auskunft', [DisclosureController::class, 'search'])->name('disclosure.search');
        });
    });
});

Route::fallback(fn () => abort(404));
