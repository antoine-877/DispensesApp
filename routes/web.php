<?php

use App\Http\Controllers\CourseController;
use App\Http\Controllers\DispenseRequestController;
use App\Http\Controllers\DispenseRequestOpinionController;
use App\Http\Controllers\DocumentController;
use App\Http\Controllers\SectionController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

// ==================================================
// PAGE D'ACCUEIL
// ==================================================

Route::inertia('/', 'Welcome')->name('home');

// ==================================================
// AUTHENTIFICATION ET REDIRECTION
// ==================================================

Route::middleware(['auth', 'verified'])->group(function () {

    // Route utilisée par Laravel après la connexion
    Route::get('/dashboard', function () {
        return redirect()->route('user.redirect');
    })->name('dashboard');

    // Redirection vers l'espace correspondant au rôle
    Route::get('/espace', function () {
        $user = auth()->user();

        if ($user->isStudent()) {
            return redirect('/student/dispense-requests');
        }

        if ($user->isTeacher()) {
            return redirect('/teacher/dispense-requests');
        }

        if ($user->isCoordinator()) {
            return redirect('/coordinator/dispense-requests');
        }
        if ($user->isAdmin()) {
            return redirect()->route('admin.users.index');
        }

        abort(403);
    })->name('user.redirect');
});

// ==================================================
// GESTION DES UTILISATEURS
// ==================================================

Route::middleware(['auth', 'verified'])
    ->prefix('coordinator')
    ->name('coordinator.')
    ->group(function () {

        Route::get('/users', [UserController::class, 'index'])
            ->name('users.index');

        Route::put('/users/{user}', [UserController::class, 'update'])
            ->name('users.update');
    });

require __DIR__.'/settings.php';

// ==================================================
// GESTION DES SECTIONS
// ==================================================

Route::resource('sections', SectionController::class)
    ->except(['destroy'])
    ->middleware(['auth', 'verified']);

// ==================================================
// GESTION DES COURS
// ==================================================

Route::resource('courses', CourseController::class)
    ->except(['destroy'])
    ->middleware(['auth', 'verified']);

// ==================================================
// DEMANDES DE DISPENSE
// ==================================================

Route::middleware(['auth', 'verified'])->group(function () {

    // --------------------------------------------------
    // ROUTES COMMUNES
    // --------------------------------------------------

    Route::post('/dispense-requests', [DispenseRequestController::class, 'store'])
        ->name('dispense-requests.store');

    Route::put('/dispense-requests/{dispenseRequest}', [DispenseRequestController::class, 'update'])
        ->name('dispense-requests.update');

    // --------------------------------------------------
    // ÉTUDIANT
    // --------------------------------------------------

    Route::prefix('student')->name('student.')->group(function () {

        Route::get('/dispense-requests', [DispenseRequestController::class, 'index'])
            ->name('dispense-requests.index');

        Route::get('/dispense-requests/create', [DispenseRequestController::class, 'create'])
            ->name('dispense-requests.create');

        Route::get('/dispense-requests/{dispenseRequest}', [DispenseRequestController::class, 'show'])
            ->name('dispense-requests.show');

        Route::get('/dispense-requests/{dispenseRequest}/edit', [DispenseRequestController::class, 'edit'])
            ->name('dispense-requests.edit');
    });

    // --------------------------------------------------
    // PROFESSEUR
    // --------------------------------------------------

    Route::prefix('teacher')->name('teacher.')->group(function () {

        Route::get('/dispense-requests', [DispenseRequestController::class, 'index'])
            ->name('dispense-requests.index');

        Route::get('/dispense-requests/{dispenseRequest}', [DispenseRequestController::class, 'show'])
            ->name('dispense-requests.show');
    });

    // --------------------------------------------------
    // COORDINATRICE
    // --------------------------------------------------

    Route::prefix('coordinator')->name('coordinator.')->group(function () {

        Route::get('/dispense-requests', [DispenseRequestController::class, 'index'])
            ->name('dispense-requests.index');

        Route::get('/dispense-requests/{dispenseRequest}', [DispenseRequestController::class, 'show'])
            ->name('dispense-requests.show');
    });

    // ==================================================
    // GESTION DES UTILISATEURS - ADMINISTRATEUR
    // ==================================================

    Route::middleware(['auth', 'verified'])
        ->prefix('admin')
        ->name('admin.')
        ->group(function () {

            Route::get('/users', [UserController::class, 'adminIndex'])
                ->name('users.index');

            Route::put('/users/{user}/role', [UserController::class, 'adminUpdateRole'])
                ->name('users.update-role');
        });

    // --------------------------------------------------
    // ACTIONS SUR LES DEMANDES
    // --------------------------------------------------

    Route::patch('/dispense-requests/{dispenseRequest}/submit',
        [DispenseRequestController::class, 'submit'])
        ->name('dispense-requests.submit');

    Route::patch('/dispense-requests/{dispenseRequest}/incomplete',
        [DispenseRequestController::class, 'markIncomplete'])
        ->name('dispense-requests.incomplete');

    Route::patch('/dispense-requests/{dispenseRequest}/complete',
        [DispenseRequestController::class, 'markComplete'])
        ->name('dispense-requests.complete');

    Route::patch('/dispense-requests/{dispenseRequest}/decide',
        [DispenseRequestController::class, 'decide'])
        ->name('dispense-requests.decide');

    // --------------------------------------------------
    // AVIS DU PROFESSEUR
    // --------------------------------------------------

    Route::patch('/dispense-request-opinions/{opinion}',
        [DispenseRequestOpinionController::class, 'update'])
        ->name('dispense-request-opinions.update');

    // --------------------------------------------------
    // DOCUMENTS
    // --------------------------------------------------

    Route::post('/dispense-requests/{dispenseRequest}/documents',
        [DocumentController::class, 'store'])
        ->name('documents.store');

    Route::get('/documents/{document}/download',
        [DocumentController::class, 'download'])
        ->name('documents.download');

    Route::delete('/documents/{document}',
        [DocumentController::class, 'destroy'])
        ->name('documents.destroy');
});
