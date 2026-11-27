<?php

use App\Http\Controllers\AppointmentController;
use App\Http\Controllers\ClientController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\PetController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ServiceController;
use Illuminate\Support\Facades\Route;

/*
| Las URLs están en español (las ve el usuario); los nombres de ruta y el
| código, en inglés. Los permisos de cada acción están en app/Policies.
*/

Route::get('/', HomeController::class)->name('home');

Route::middleware('auth')->group(function () {
    Route::get('/dashboard', DashboardController::class)->name('dashboard');

    Route::controller(AppointmentController::class)->prefix('citas')->name('appointments.')->group(function () {
        Route::get('/calendario', 'calendar')->name('calendar');
        Route::get('/eventos', 'events')->name('events');
        Route::get('/horarios', 'slots')->name('slots');
        Route::patch('/{appointment}/estado', 'updateStatus')->name('status');
    });

    Route::resource('citas', AppointmentController::class)
        ->parameters(['citas' => 'appointment'])
        ->names('appointments');

    Route::resource('mascotas', PetController::class)
        ->parameters(['mascotas' => 'pet'])
        ->names('pets');

    Route::resource('clientes', ClientController::class)
        ->parameters(['clientes' => 'client'])
        ->names('clients');

    Route::resource('servicios', ServiceController::class)
        ->parameters(['servicios' => 'service'])
        ->names('services')
        ->except('show');

    Route::controller(ProfileController::class)->prefix('profile')->name('profile.')->group(function () {
        Route::get('/', 'edit')->name('edit');
        Route::patch('/', 'update')->name('update');
        Route::delete('/', 'destroy')->name('destroy');
    });
});

require __DIR__.'/auth.php';
