<?php

use App\Http\Controllers\ProfileController;
use App\Http\Controllers\RegistrationController;
use App\Http\Controllers\AttendanceController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

Route::get('/dashboard', function () {
    return view('dashboard');
})->middleware(['auth', 'verified'])->name('dashboard');

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
});

require __DIR__.'/auth.php';

Route::get('/events', [\App\Http\Controllers\EventController::class, 'index'])
    ->middleware('auth')
    ->name('events.index');

    Route::middleware('auth')->group(function () {
    Route::get('/events/create', [\App\Http\Controllers\EventController::class, 'create'])->name('events.create');
    Route::post('/events', [\App\Http\Controllers\EventController::class, 'store'])->name('events.store');
});
Route::get('/events/{id}', [\App\Http\Controllers\EventController::class, 'show'])
    ->whereNumber('id')->middleware('auth')->name('events.show');

Route::middleware('auth')->group(function () {
    Route::get('/events/{id}/edit', [\App\Http\Controllers\EventController::class, 'edit'])->whereNumber('id')->name('events.edit');
    Route::put('/events/{id}', [\App\Http\Controllers\EventController::class, 'update'])->whereNumber('id')->name('events.update');
});
Route::delete('/events/{event}', [\App\Http\Controllers\EventController::class, 'destroy'])
    ->whereNumber('event')->middleware(['auth', 'can:delete-records'])->name('events.destroy');
Route::post('/events/{event}/review', [\App\Http\Controllers\EventController::class, 'review'])
    ->whereNumber('event')->middleware(['auth', 'can:review-events'])->name('events.review');


Route::middleware('auth')->group(function () {

    Route::get('/registrations', [RegistrationController::class, 'index'])
        ->name('registrations.index');

    Route::get('/registrations/create', [RegistrationController::class, 'create'])
        ->name('registrations.create');

    Route::post('/registrations', [RegistrationController::class, 'storeFromForm'])
        ->name('registrations.storeFromForm');

    Route::get('/registrations/{registration}/edit', [RegistrationController::class, 'edit'])
        ->name('registrations.edit');

    Route::put('/registrations/{registration}', [RegistrationController::class, 'update'])
        ->name('registrations.update');

    Route::delete('/registrations/{registration}', [RegistrationController::class, 'destroy'])
        ->name('registrations.destroy');

     Route::post('/events/{event}/register', [RegistrationController::class, 'store'])
        ->name('registrations.store');

    Route::resource('attendances', AttendanceController::class)
        ->except(['show']);

});