<?php

use App\Http\Controllers\AppointmentController;
use App\Http\Controllers\ClientController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\PetController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ServiceController;
use App\Models\Service;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome', [
        'services' => Service::active()->orderBy('price')->get(),
    ]);
})->name('home');

Route::middleware('auth')->group(function () {
    Route::get('/dashboard', DashboardController::class)->name('dashboard');

    // Citas (todos los roles; el cliente solo ve las de sus mascotas)
    Route::get('/citas/calendario', [AppointmentController::class, 'calendar'])->name('appointments.calendar');
    Route::get('/citas/eventos', [AppointmentController::class, 'events'])->name('appointments.events');
    Route::get('/citas/horarios', [AppointmentController::class, 'slots'])->name('appointments.slots');
    Route::patch('/citas/{appointment}/estado', [AppointmentController::class, 'updateStatus'])->name('appointments.status');
    Route::resource('citas', AppointmentController::class)
        ->parameters(['citas' => 'appointment'])
        ->names('appointments');

    // Mascotas (el cliente gestiona solo las suyas)
    Route::resource('mascotas', PetController::class)
        ->parameters(['mascotas' => 'pet'])
        ->names('pets');

    // Solo personal de la clínica
    Route::middleware('role:admin|recepcionista|veterinario')->group(function () {
        Route::resource('clientes', ClientController::class)
            ->parameters(['clientes' => 'client'])
            ->names('clients');
    });

    // Solo administrador
    Route::middleware('role:admin')->group(function () {
        Route::resource('servicios', ServiceController::class)
            ->parameters(['servicios' => 'service'])
            ->names('services')
            ->except('show');
    });

    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

require __DIR__.'/auth.php';
