<?php

/*
|--------------------------------------------------------------------------
| Configuración de la clínica
|--------------------------------------------------------------------------
| Reglas de negocio que pueden cambiar según la veterinaria. Se leen con
| config('vetcare.clave') y se pueden sobrescribir desde el archivo .env.
*/

return [
    // Cargar datos de demostración al ejecutar "db:seed" fuera de local (nunca en producción real).
    'seed_demo_data' => (bool) env('VETCARE_SEED_DEMO', false),

    // Datos de la clínica que aparecen en las recetas y los correos.
    'clinic' => [
        'name' => env('VETCARE_CLINIC_NAME', env('APP_NAME', 'VetCare')),
        'address' => env('VETCARE_CLINIC_ADDRESS', 'Av. Principal 123'),
        'phone' => env('VETCARE_CLINIC_PHONE', '(01) 555-0000'),
        'tax_id' => env('VETCARE_CLINIC_TAX_ID'), // RUC
    ],

    // Símbolo de moneda que se muestra en precios y reportes (ej. "S/", "$", "Bs", "Q").
    'currency' => env('VETCARE_CURRENCY', 'S/'),

    // Cada cuántos minutos se ofrece un horario al reservar una cita.
    'slot_minutes' => (int) env('VETCARE_SLOT_MINUTES', 30),

    // Días de anticipación para avisar que una vacuna está por vencer.
    'vaccine_alert_days' => [
        'staff' => 15,
        'client' => 30,
    ],

    // Meses hasta la próxima dosis cuando no se indica una fecha (por tipo de App\Enums\VaccinationType).
    'next_dose_months' => [
        'vacuna' => 12,
        'desparasitacion' => 3,
    ],

    // Adjuntos de la consulta: disco PRIVADO (nunca "public"), tipos y tamaño máximo.
    'attachments' => [
        'disk' => env('VETCARE_ATTACHMENTS_DISK', 'local'),
        'directory' => 'medical-records',
        'mimes' => ['pdf', 'jpg', 'jpeg', 'png'],
        'max_kb' => (int) env('VETCARE_ATTACHMENT_MAX_KB', 10240), // 10 MB
        'max_files' => 10, // por envío
    ],

    // WhatsApp (enlaces wa.me, sin API de pago). Código de país para normalizar teléfonos.
    'whatsapp' => [
        'country_code' => env('VETCARE_WHATSAPP_COUNTRY_CODE', '51'), // Perú
    ],

    // Sala de espera: cada cuántos segundos se actualiza y desde cuándo una espera es larga.
    'waiting_room' => [
        'refresh_seconds' => 30,
        'long_wait_minutes' => 20,
    ],

    // Recordatorios por correo (comandos programados en routes/console.php).
    'reminders' => [
        'appointment_hours_before' => 24,
        'vaccination_days_before' => 7,
    ],

    // Límite de peticiones por minuto (protege contra abuso y registros masivos).
    'rate_limits' => [
        'registration' => 5,   // por IP
        'available_slots' => 60, // por usuario
        'public_pet' => 30,      // página pública del QR, por IP
    ],

    // Reportes del administrador.
    'reports' => [
        'default_months' => 12, // rango por defecto: los últimos N meses
        'top_services' => 10,
    ],

    // Cantidad de registros por página en los listados.
    'per_page' => [
        'appointments' => 15,
        'clients' => 15,
        'pets' => 12,
        'products' => 20,
        'movements' => 20,
        'invoices' => 20,
        'cash_sessions' => 10,
    ],

    // Caja y comprobantes internos (no son comprobantes electrónicos de SUNAT).
    'billing' => [
        'series' => env('VETCARE_INVOICE_SERIES', 'T001'),
        'walk_in_customer' => 'Cliente varios',

        // Número de Yape / Plin donde la clínica recibe pagos (va en .env, no en el código).
        'wallet' => [
            'number' => env('VETCARE_WALLET_NUMBER'),
            'holder' => env('VETCARE_WALLET_HOLDER'),
        ],
    ],

    // Inventario: aviso de lotes por vencer.
    'inventory' => [
        'expiry_alert_days' => 60,
        'dashboard_alerts' => 8, // cuántas alertas se muestran en el panel
    ],
];
