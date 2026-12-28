<?php

use App\Http\Controllers\ProfileController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return redirect()->route('dashboard');
})->middleware('auth');

Route::get('/dashboard', \App\Http\Controllers\DashboardController::class)
    ->middleware(['auth', 'verified'])->name('dashboard');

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
Route::get('/organizations', [\App\Http\Controllers\OrganizationController::class, 'index'])
    ->middleware('auth')->name('organizations.index');
    Route::middleware('auth')->group(function () {
    Route::get('/organizations/create', [\App\Http\Controllers\OrganizationController::class, 'create'])->name('organizations.create');
    Route::post('/organizations', [\App\Http\Controllers\OrganizationController::class, 'store'])->name('organizations.store');
});
Route::middleware('auth')->whereNumber('organization')->group(function () {
    Route::get('/organizations/{organization}', [\App\Http\Controllers\OrganizationController::class, 'show'])->name('organizations.show');
    Route::get('/organizations/{organization}/edit', [\App\Http\Controllers\OrganizationController::class, 'edit'])->name('organizations.edit');
    Route::put('/organizations/{organization}', [\App\Http\Controllers\OrganizationController::class, 'update'])->name('organizations.update');
});
Route::delete('/organizations/{organization}', [\App\Http\Controllers\OrganizationController::class, 'destroy'])
    ->whereNumber('organization')->middleware(['auth', 'can:delete-records'])->name('organizations.destroy');
    Route::middleware('auth')->whereNumber('event')->group(function () {
    Route::post('/events/{event}/registration', [\App\Http\Controllers\RegistrationController::class, 'store'])->name('registrations.store');
    Route::patch('/events/{event}/registration', [\App\Http\Controllers\RegistrationController::class, 'cancel'])->name('registrations.cancel');
});
Route::middleware('auth')->group(function () {
    Route::get('/registrations', [\App\Http\Controllers\RegistrationController::class, 'index'])->name('registrations.index');
    Route::patch('/registrations/{registration}', [\App\Http\Controllers\RegistrationController::class, 'update'])->name('registrations.update');
    Route::delete('/registrations/{registration}', [\App\Http\Controllers\RegistrationController::class, 'destroy'])->middleware('can:delete-records')->name('registrations.destroy');
});
Route::resource('users', \App\Http\Controllers\UserController::class)
    ->except('show')->middleware(['auth', 'can:delete-records']); // admin-only gate
    Route::middleware('auth')->group(function () {
    Route::get('/registrations/create', [\App\Http\Controllers\RegistrationController::class, 'create'])->name('registrations.create');
    Route::post('/registrations', [\App\Http\Controllers\RegistrationController::class, 'add'])->name('registrations.add');
    Route::get('/registrations/{registration}/edit', [\App\Http\Controllers\RegistrationController::class, 'edit'])->name('registrations.edit');
});