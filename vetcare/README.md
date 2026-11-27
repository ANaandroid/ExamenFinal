# VetCare — Sistema de gestión veterinaria

Sistema web en **Laravel** para clínicas veterinarias: reservación de citas en línea,
clientes, mascotas, historia clínica, vacunas y panel de control por rol.

## Tecnologías

- Laravel 13 · PHP 8.3+
- Laravel Breeze (login / registro) con Blade + Tailwind CSS + Alpine.js
- Spatie Laravel Permission (roles)
- FullCalendar (agenda)
- DomPDF (recetas en PDF, próxima etapa)
- SQLite por defecto (se puede usar MySQL)

## Roles

| Rol | Puede |
|---|---|
| **admin** | Todo, incluyendo servicios y precios, y eliminar citas |
| **recepcionista** | Clientes, mascotas, agendar / reprogramar / cancelar citas |
| **veterinario** | Ver su agenda, cambiar el estado de sus citas, ver clientes y mascotas |
| **cliente** | Portal propio: registrar sus mascotas, reservar y cancelar sus citas |

El registro público (`/register`) crea una cuenta de **cliente**. Si la recepción ya había
registrado a esa persona con el mismo correo, la cuenta se vincula automáticamente.

## Módulos implementados (etapa 1)

- **Citas**: calendario semanal/mensual por veterinario, horarios disponibles en tiempo real
  según el horario de atención y la duración del servicio, validación para que no se crucen
  citas, estados (pendiente, confirmada, atendida, cancelada, no asistió).
- **Clientes** y **mascotas** (con foto, alergias, edad calculada).
- **Servicios** con precio y duración.
- **Panel** del personal (citas de hoy, ingresos del mes, vacunas por vencer) y
  **portal del cliente** (próximas citas, recordatorio de vacunas, mis mascotas).
- Base de datos lista para **historia clínica**, **vacunas** y **recetas**.
- Pruebas automatizadas de la lógica de reservas.

## Instalación

```bash
cd vetcare
composer install
npm install
cp .env.example .env
php artisan key:generate
touch database/database.sqlite          # en Windows: crea el archivo vacío a mano
php artisan migrate --seed               # crea tablas + datos de demostración
php artisan storage:link                 # para las fotos de las mascotas
npm run build
php artisan serve
```

Abre <http://localhost:8000>.

### Usar MySQL en lugar de SQLite

En `.env`:

```
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=vetcare
DB_USERNAME=root
DB_PASSWORD=
```

Crea la base de datos `vetcare` y ejecuta `php artisan migrate:fresh --seed`.

### Configuración regional

En `.env`: `APP_TIMEZONE` (por defecto `America/Lima`) y `VETCARE_CURRENCY`
(por defecto `S/`). Cámbialos según tu país.

## Usuarios de demostración

Contraseña de todos: **`password`**

| Rol | Correo |
|---|---|
| Administrador | admin@vetcare.test |
| Recepcionista | recepcion@vetcare.test |
| Veterinaria | vet@vetcare.test |
| Veterinario | vet2@vetcare.test |
| Cliente | cliente@vetcare.test |

## Pruebas

```bash
php artisan test
```

## Estructura principal

```
app/
  Models/            Client, Pet, Veterinarian, Schedule, Service, Appointment,
                     MedicalRecord, Vaccination, Prescription, PrescriptionItem
  Services/AppointmentScheduler.php   Reglas de la agenda (horarios libres y cruces)
  Http/Controllers/  Appointment, Client, Pet, Service, Dashboard
  Http/Requests/AppointmentRequest.php
  Policies/          Permisos de citas y mascotas
database/
  migrations/        Tablas del sistema
  seeders/           Roles y datos de demostración
resources/views/     Vistas Blade (appointments, clients, pets, services)
resources/js/calendar.js   Agenda con FullCalendar
tests/Feature/AppointmentBookingTest.php
```

## Próximas etapas

1. Historia clínica: registrar la consulta al atender la cita
2. Vacunas: registrar dosis y calcular la próxima
3. Recetas en PDF
4. Gestión de veterinarios y sus horarios desde el panel
5. Notificaciones por correo (confirmación y recordatorio 24 h antes)
6. Código QR por mascota
7. Reportes con gráficos
