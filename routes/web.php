<?php

use App\Http\Controllers\CourseController;
use App\Http\Controllers\DispenseRequestController;
use App\Http\Controllers\DispenseRequestOpinionController;
use App\Http\Controllers\DocumentController;
use App\Http\Controllers\SectionController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

Route::inertia('/', 'Welcome')->name('home');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::inertia('dashboard', 'Dashboard')->name('dashboard');
});

require __DIR__.'/settings.php';

Route::resource('users', UserController::class)
    ->except(['destroy'])
    ->middleware(['auth', 'verified']);

Route::resource('sections', SectionController::class)
    ->except(['destroy'])
    ->middleware(['auth', 'verified']);

Route::resource('courses', CourseController::class)
    ->except(['destroy'])
    ->middleware(['auth', 'verified']);

Route::middleware(['auth', 'verified'])->group(function () {

    Route::resource('dispense-requests', DispenseRequestController::class)
        ->except(['destroy']);

    Route::patch('dispense-requests/{dispenseRequest}/submit',
        [DispenseRequestController::class, 'submit'])
        ->name('dispense-requests.submit');

    Route::patch('dispense-requests/{dispenseRequest}/incomplete',
        [DispenseRequestController::class, 'markIncomplete'])
        ->name('dispense-requests.incomplete');

    Route::patch('dispense-requests/{dispenseRequest}/complete',
        [DispenseRequestController::class, 'markComplete'])
        ->name('dispense-requests.complete');

    Route::patch('dispense-requests/{dispenseRequest}/decide',
        [DispenseRequestController::class, 'decide'])
        ->name('dispense-requests.decide');

    Route::patch('dispense-request-opinions/{opinion}',
        [DispenseRequestOpinionController::class, 'update'])
        ->name('dispense-request-opinions.update')
        ->middleware(['auth', 'verified']);

    Route::middleware(['auth', 'verified'])->group(function () {

        Route::post('dispense-requests/{dispenseRequest}/documents',
            [DocumentController::class, 'store'])
            ->name('documents.store');

        Route::get('documents/{document}/download',
            [DocumentController::class, 'download'])
            ->name('documents.download');

        Route::delete('documents/{document}',
            [DocumentController::class, 'destroy'])
            ->name('documents.destroy');

    });

});
