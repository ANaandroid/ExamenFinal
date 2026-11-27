<?php

use App\Http\Controllers\AppointmentController;
use App\Http\Controllers\CashSessionController;
use App\Http\Controllers\ChargeController;
use App\Http\Controllers\ClientController;
use App\Http\Controllers\CounterSaleController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\InvoiceController;
use App\Http\Controllers\MedicalRecordAttachmentController;
use App\Http\Controllers\MedicalRecordController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\PetController;
use App\Http\Controllers\PrescriptionPdfController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\PublicPetProfileController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\ServiceController;
use App\Http\Controllers\StaffController;
use App\Http\Controllers\StaffScheduleController;
use App\Http\Controllers\StockMovementController;
use App\Http\Controllers\VaccinationController;
use App\Http\Controllers\WaitingRoomController;
use Illuminate\Support\Facades\Route;

/*
| Las URLs están en español (las ve el usuario); los nombres de ruta y el
| código, en inglés. Los permisos de cada acción están en app/Policies.
*/

Route::get('/', HomeController::class)->name('home');

// Página pública del código QR (sin iniciar sesión).
Route::get('/m/{pet:uuid}', PublicPetProfileController::class)
    ->middleware('throttle:public-pet')
    ->name('pets.public');

Route::middleware('auth')->group(function () {
    Route::get('/dashboard', DashboardController::class)->name('dashboard');

    Route::controller(WaitingRoomController::class)->prefix('sala-de-espera')->name('waiting-room.')->group(function () {
        Route::get('/', 'index')->name('index');
        Route::get('/tablero', 'board')->name('board');
        Route::post('/{appointment}/llegada', 'checkIn')->name('check-in');
        Route::post('/{appointment}/consulta', 'startConsultation')->name('start');
    });

    Route::controller(AppointmentController::class)->prefix('citas')->name('appointments.')->group(function () {
        Route::get('/calendario', 'calendar')->name('calendar');
        Route::get('/eventos', 'events')->name('events');
        Route::get('/horarios', 'slots')->middleware('throttle:available-slots')->name('slots');
        Route::patch('/{appointment}/estado', 'updateStatus')->name('status');
    });

    // Historia clínica: la consulta se registra desde la cita que se atiende.
    Route::controller(MedicalRecordController::class)->name('medical-records.')->group(function () {
        Route::get('/citas/{appointment}/consulta', 'create')->name('create');
        Route::post('/citas/{appointment}/consulta', 'store')->name('store');
    });

    Route::resource('historia', MedicalRecordController::class)
        ->parameters(['historia' => 'medicalRecord'])
        ->names('medical-records')
        ->only(['show', 'edit', 'update', 'destroy']);

    Route::post('/historia/{medicalRecord}/adjuntos', [MedicalRecordAttachmentController::class, 'store'])->name('attachments.store');
    Route::get('/adjuntos/{attachment}', [MedicalRecordAttachmentController::class, 'show'])->name('attachments.show');
    Route::delete('/adjuntos/{attachment}', [MedicalRecordAttachmentController::class, 'destroy'])->name('attachments.destroy');

    Route::get('/recetas/{prescription}/pdf', PrescriptionPdfController::class)->name('prescriptions.pdf');

    Route::resource('citas', AppointmentController::class)
        ->parameters(['citas' => 'appointment'])
        ->names('appointments');

    Route::get('/mascotas/{pet}/qr', [PetController::class, 'qr'])->name('pets.qr');

    Route::resource('mascotas', PetController::class)
        ->parameters(['mascotas' => 'pet'])
        ->names('pets');

    // Carnet de vacunación: las dosis se registran desde la ficha de la mascota.
    Route::controller(VaccinationController::class)->name('vaccinations.')->group(function () {
        Route::get('/mascotas/{pet}/vacunas/nueva', 'create')->name('create');
        Route::post('/mascotas/{pet}/vacunas', 'store')->name('store');
    });

    Route::resource('vacunas', VaccinationController::class)
        ->parameters(['vacunas' => 'vaccination'])
        ->names('vaccinations')
        ->only(['edit', 'update', 'destroy']);

    Route::resource('clientes', ClientController::class)
        ->parameters(['clientes' => 'client'])
        ->names('clients');

    Route::resource('servicios', ServiceController::class)
        ->parameters(['servicios' => 'service'])
        ->names('services')
        ->except('show');

    // Caja y facturación interna.
    Route::get('/cobros', [ChargeController::class, 'index'])->name('charges.index');
    Route::get('/cobros/clientes/{client}', [ChargeController::class, 'show'])->name('charges.client');
    Route::post('/cobros/clientes/{client}', [ChargeController::class, 'store'])->name('charges.store');
    Route::delete('/cobros/{charge}', [ChargeController::class, 'destroy'])->name('charges.destroy');

    Route::get('/venta-mostrador', [CounterSaleController::class, 'create'])->name('counter-sale.create');
    Route::post('/venta-mostrador', [CounterSaleController::class, 'store'])->name('counter-sale.store');

    Route::controller(InvoiceController::class)->prefix('comprobantes')->name('invoices.')->group(function () {
        Route::get('/', 'index')->name('index');
        Route::post('/', 'store')->name('store');
        Route::get('/{invoice}', 'show')->name('show');
        Route::get('/{invoice}/pdf', 'pdf')->name('pdf');
        Route::patch('/{invoice}/anular', 'void')->name('void');
    });
    Route::post('/comprobantes/{invoice}/pagos', [PaymentController::class, 'store'])->name('invoices.payments.store');

    Route::controller(CashSessionController::class)->prefix('caja')->name('cash.')->group(function () {
        Route::get('/', 'index')->name('index');
        Route::post('/', 'store')->name('open');
        Route::patch('/{session}/cierre', 'close')->name('close');
    });

    Route::resource('inventario', ProductController::class)
        ->parameters(['inventario' => 'product'])
        ->names('products')
        ->except('destroy'); // un producto con movimientos se desactiva

    Route::post('/inventario/{product}/movimientos', [StockMovementController::class, 'store'])->name('products.movements.store');

    Route::resource('personal', StaffController::class)
        ->parameters(['personal' => 'staff'])
        ->names('staff')
        ->except(['show', 'destroy']); // el personal se desactiva, no se borra

    Route::controller(StaffScheduleController::class)->prefix('personal/{staff}/horario')->name('staff.schedule.')->group(function () {
        Route::get('/', 'edit')->name('edit');
        Route::put('/', 'update')->name('update');
    });

    Route::controller(ReportController::class)->prefix('reportes')->name('reports.')->group(function () {
        Route::get('/', 'index')->name('index');
        Route::get('/{report}/csv', 'export')->name('export');
    });

    Route::controller(ProfileController::class)->prefix('profile')->name('profile.')->group(function () {
        Route::get('/', 'edit')->name('edit');
        Route::patch('/', 'update')->name('update');
        Route::delete('/', 'destroy')->name('destroy');
    });
});

require __DIR__.'/auth.php';
