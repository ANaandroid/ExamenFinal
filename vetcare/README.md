# VetCare — Sistema de gestión veterinaria

Sistema web en **Laravel** para clínicas veterinarias: reservación de citas en línea,
clientes y mascotas, historia clínica (SOAP) con adjuntos y recetas en PDF, vacunas, inventario,
caja y facturación interna, sala de espera, reportes y portal del cliente, con permisos por rol.

## Tecnologías

- Laravel 13 · PHP 8.3+
- Laravel Breeze (login / registro) con Blade + Tailwind CSS + Alpine.js; iconos Heroicons (inline, sin paquete)
- Spatie Laravel Permission (roles)
- FullCalendar (agenda), Chart.js (gráficos) y qrcode (códigos QR, en el navegador)
- DomPDF (recetas en PDF)
- SQLite por defecto (se puede usar MySQL)

## Roles

| Rol | Puede |
|---|---|
| **admin** | Todo, incluyendo servicios y precios, el personal y sus horarios, y eliminar citas |
| **recepcionista** | Clientes (incluidos sus datos de contacto), mascotas, agendar / reprogramar / cancelar citas |
| **veterinario** | Ver su agenda, cambiar el estado de sus citas, historia clínica y vacunas, editar los datos clínicos de las mascotas; ve a los clientes pero no edita sus datos de contacto |
| **cliente** | Portal propio: registrar sus mascotas, reservar y cancelar sus citas |

El registro público (`/register`) crea una cuenta de **cliente**. Si la recepción ya había
registrado a esa persona con el mismo correo, la ficha se vincula **cuando verifica su correo**
(así nadie accede a mascotas ajenas solo por conocer un correo). En desarrollo el correo de
verificación queda en `storage/logs/laravel.log` (`MAIL_MAILER=log`).

## Módulos implementados

- **Interfaz**: panel administrativo con **menú lateral** agrupado por secciones (Atención,
  Pacientes, Gestión y Configuración) que se contrae en escritorio y se abre como cajón en el
  celular; cada enlace se muestra según la Policy del usuario (`App\Support\Navigation`) y el
  cliente ve un menú reducido. Incluye **modo oscuro** (botón en la barra superior; la preferencia
  se guarda en el navegador y se respeta `prefers-color-scheme`), migas de pan, avisos flotantes,
  pantallas vacías con una acción, tablas con desplazamiento en el celular y gráficos y calendario
  adaptados al modo oscuro. Componentes Blade reutilizables en `resources/views/components`
  (`x-card`, `x-icon`, `x-breadcrumbs`, `x-toasts`, `x-empty-state`, `x-theme-toggle`…).
- **Citas**: calendario semanal/mensual por veterinario, horarios disponibles en tiempo real
  según el horario de atención y la duración del servicio, validación para que no se crucen
  citas, estados (pendiente, confirmada, atendida, cancelada, no asistió).
- **Clientes** y **mascotas** (con foto, alergias, edad calculada).
- **Servicios** con precio y duración.
- **Historia clínica en formato SOAP**: el veterinario asignado (o el administrador) registra la
  consulta desde la cita en cuatro secciones: **S**ubjetivo (motivo, síntomas, anamnesis),
  **O**bjetivo (peso, temperatura, frecuencia cardiaca, examen físico), **E**valuación (diagnóstico)
  y **P**lan (tratamiento, receta, próxima visita) — ver `App\Enums\SoapSection`; al guardarla la cita queda *atendida* y el peso pasa a la ficha de la mascota.
  El cliente solo lee la historia de sus mascotas.
- **Curva de peso**: gráfico (Chart.js) en la ficha de la mascota con el peso de cada consulta.
- **Adjuntos de la consulta**: radiografías, análisis y fotos (PDF, JPG, PNG; tamaño máximo en
  `config/vetcare.php` → `attachments`). Se guardan en un **disco privado** con nombre aleatorio y
  solo se descargan por una ruta protegida por Policy (personal o dueño de la mascota). Borrar el
  adjunto o la consulta (solo admin) borra también el archivo.
- **Recetas**: al registrar o editar la consulta se agregan medicamentos (dosis, frecuencia,
  duración, notas) e indicaciones; se descargan en **PDF** (DomPDF) con los datos de la clínica
  (`config/vetcare.php` → `clinic`), la mascota, el dueño y la firma del veterinario con su
  colegiatura. La ven el personal y el dueño de la mascota.
- **Personal y horarios** (solo admin): crear, editar y desactivar administradores,
  veterinarios y recepcionistas; perfil del veterinario (colegiatura, especialidad, color en la
  agenda) y horario semanal con varios bloques por día que no se cruzan. Un usuario desactivado no
  puede iniciar sesión (y si estaba conectado, se cierra su sesión). No se puede desactivar uno
  mismo ni dejar a la clínica sin administrador activo.
- **Notificaciones por correo** (Laravel Notifications, en cola y después de confirmar la
  transacción) al dueño de la mascota: cita reservada, reprogramada o cancelada; recordatorio
  24 h antes de la cita y aviso de vacuna por vencer (`config/vetcare.php` → `reminders`). Los dos
  recordatorios son comandos programados (`routes/console.php`) que no se envían dos veces
  (`reminder_sent_at`).
- **Código QR por mascota**: página pública `/m/{uuid}` (sin iniciar sesión, `noindex`) que solo
  muestra nombre, foto, especie y el nombre y teléfono del dueño, para que lo contacten si se pierde;
  nada clínico ni la dirección. Desde la ficha se imprime el QR (librería `qrcode` en el navegador).
- **Reportes** (solo admin): ingresos por mes, citas por estado, servicios más pedidos y especies
  atendidas, con gráficos (Chart.js), filtro por rango de fechas (por defecto los últimos 12 meses)
  y exportación a CSV (compatible con Excel).
- **Inventario y farmacia**: productos (medicamento, vacuna, insumo, producto de venta) con precio,
  unidad y stock mínimo; lotes con fecha de vencimiento; movimientos de stock (entrada, salida,
  ajuste, con motivo y usuario) que son la **única fuente del stock** (no hay columna de stock).
  Alertas de stock bajo y de lotes por vencer en el panel. Una vacunación puede indicar el producto
  y lote usado: descuenta 1 unidad, y borrarla la devuelve. Todo cambio de stock pasa por
  `StockService`; cada consumo descuenta **una sola vez** (índice único por origen del movimiento).
- **Caja y facturación interna** (sin SUNAT): *cobro automático* — al atender una cita se genera
  su cargo pendiente con el precio congelado, y la vacuna aplicada con producto genera el suyo; la
  recepción agrega productos usados o vendidos y agrupa los cargos del cliente en un **comprobante
  interno** con numeración correlativa (serie en `config/vetcare.php` → `billing`), descuento y
  pagos parciales o totales (efectivo, tarjeta, transferencia, Yape/Plin). Comprobante en PDF.
  **Venta de mostrador** sin cita. **Caja diaria** con apertura y cierre (efectivo esperado vs.
  contado). **Anular** (solo admin) devuelve el dinero en la caja abierta, devuelve el stock de lo
  vendido y deja rastro: nada se borra. Los reportes y el panel usan los **ingresos cobrados**.
  La facturación electrónica se conectará implementando `App\Contracts\TaxDocumentGateway`.
- **Recordatorios por WhatsApp sin costo**: botones que abren `https://wa.me/<número>?text=…` con
  el mensaje ya escrito (recordatorio de cita, vacuna por vencer y receta). Los teléfonos se
  normalizan con el código de país de `config/vetcare.php` → `whatsapp` (Perú: 51). Sin API de pago.
- **Sala de espera**: tablero del día con columnas *Por llegar*, *En espera*, *En consulta* y
  *Atendida*, deducidas de marcas de tiempo de la cita (`checked_in_at`, `consultation_started_at`)
  sin agregar estados. Botones "Llegó" (recepción) e "Iniciar consulta" (veterinario asignado o
  admin) según la Policy; muestra el tiempo de espera y se actualiza solo cada 30 s.
- **Carnet de vacunación**: el veterinario o el administrador registra vacunas y
  desparasitaciones; si no se indica la próxima dosis se calcula según el tipo
  (`config/vetcare.php` → `next_dose_months`: vacuna 12 meses, desparasitación 3) o se marca como
  dosis final. Al aplicar una nueva dosis de la misma vacuna, la anterior queda *cumplida* y deja
  de aparecer en los recordatorios.
- **Panel** del personal (citas de hoy, ingresos del mes, vacunas por vencer) y
  **portal del cliente** (próximas citas, recordatorio de vacunas, mis mascotas).
- Pruebas automatizadas de reservas, permisos, caja, inventario, correos y todas las pantallas
  por rol.

## Instalación

Rápida: `composer setup` (instala todo, crea la base de datos con datos de demostración y compila los assets).

Paso a paso:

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

Los correos se envían en cola y los recordatorios con el programador de Laravel. En desarrollo:

```bash
php artisan queue:work      # procesa los correos (en local quedan en storage/logs/laravel.log)
php artisan schedule:work   # ejecuta los recordatorios programados
```

En el servidor: un *worker* de colas (Supervisor) y el cron
`* * * * * php /ruta/a/vetcare/artisan schedule:run`.

### Producción (resumen)

En `.env`: `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL`, la base de datos, el correo
(`MAIL_*`) y los datos de la clínica (`VETCARE_CLINIC_NAME`, `VETCARE_CLINIC_ADDRESS`,
`VETCARE_CLINIC_PHONE`, `VETCARE_CLINIC_TAX_ID`), que salen en las recetas y los correos.

```bash
composer install --no-dev --optimize-autoloader
npm ci && npm run build
php artisan migrate --force
php artisan db:seed --force          # en producción solo crea los roles (sin usuarios demo)
php artisan vetcare:create-admin     # pide nombre, correo y contraseña del primer administrador
php artisan storage:link
php artisan optimize
```

Además: un *worker* de colas (`php artisan queue:work`, con Supervisor) y el cron del programador.
Los datos de demostración solo se cargan en `APP_ENV=local` o con `VETCARE_SEED_DEMO=true`.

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

## Pruebas y calidad

```bash
php artisan test     # 191 pruebas automatizadas
composer lint        # revisa el formato del código (Laravel Pint, estilo PSR-12)
composer format      # corrige el formato automáticamente
```

En GitHub, cada push que cambie `vetcare/` ejecuta el formato, las pruebas y la compilación
de los assets (`.github/workflows/vetcare.yml`).

## Arquitectura

```
Petición HTTP
   │
   ▼
routes/web.php ──► Form Request (valida los datos)
   │
   ▼
Controller (delgado) ──► Policy (¿tiene permiso?)
   │
   ▼
Service (reglas de negocio) ──► Model + Scopes (consultas) ──► Base de datos
   │
   ▼
Vista Blade / JSON (Resource)
```

```
app/
  Enums/             UserRole, AppointmentStatus, PetSpecies, PetSex, VaccinationType, SoapSection, ReportType, ProductType, StockMovementType, PaymentMethod, InvoiceStatus, WaitingRoomColumn
  Data/              AppointmentData, PrescriptionData (DTO: datos ya validados)
  Services/
    AppointmentScheduler.php       Disponibilidad: horarios libres y cruces (solo lectura)
    AppointmentBookingService.php  Reservar, reprogramar y cambiar estado (con transacción)
    ClientRegistrationService.php  Registro de clientes desde el portal
    PetProfileService.php          Alta y edición de mascotas con su foto
    ServiceCatalogService.php      Eliminar o desactivar servicios del catálogo
    MedicalRecordService.php       Registrar la consulta (y cerrar la cita) y corregirla
    MedicalRecordAttachmentService.php  Adjuntos de la consulta en el disco privado
    VaccinationService.php         Dosis del carnet y cálculo de la próxima
    StaffService.php               Altas, roles y desactivación del personal
    VeterinarianScheduleService.php  Horario semanal de cada veterinario
    Reports/ClinicReportService.php  Agregaciones de los reportes (en SQL)
    Inventory/StockService.php     Único punto que cambia el stock (consumo idempotente)
    Billing/ChargeService.php      Cargos pendientes (cobro automático, productos vendidos)
    Billing/InvoiceService.php     Comprobantes: emitir, venta de mostrador y anular
    Billing/PaymentService.php     Pagos parciales o totales en la caja abierta
    Billing/CashRegisterService.php  Apertura y cierre de caja
    WaitingRoomService.php         Tablero del día, llegada e inicio de consulta
    Messaging/WhatsAppLinkBuilder.php  Enlaces wa.me y normalización de teléfonos
  Contracts/         TaxDocumentGateway (punto de conexión con SUNAT; hoy NullTaxDocumentGateway)
  Support/           Money (montos en céntimos, sin errores de redondeo) y Navigation (menú lateral por Policy)
  Http/
    Controllers/     Delgados: autorizan, delegan y responden
    Requests/        Validación de cada formulario
    Resources/       CalendarEventResource (formato JSON para FullCalendar)
  Policies/          Permisos por modelo: Appointment, CashSession, Charge, Client, Invoice, MedicalRecord, MedicalRecordAttachment, Pet, Product, Prescription, Service, User, Vaccination
  Models/            Relaciones, casts a enums y scopes de consulta reutilizables
config/vetcare.php   Reglas configurables (clínica, moneda, turnos, alertas, recordatorios, caja, WhatsApp, etc.)
database/
  migrations/        Tablas del sistema
  factories/         Datos falsos para pruebas
  seeders/           Roles y datos de demostración
resources/views/     Vistas Blade y componentes reutilizables
resources/js/        calendar.js (agenda), reports.js y weight-chart.js (Chart.js), chart-theme.js
                     (colores de los gráficos según el modo), pet-qr.js (QR) y theme.js (modo oscuro)
tests/
  Feature/           Pruebas de reservas, permisos, historia clínica, caja, inventario, correos y pantallas
  Unit/              Pruebas de reglas puras (enums, servicios sin pantalla)
```

## Buenas prácticas aplicadas

- **Responsabilidad única:** el controlador no contiene reglas de negocio; validación en
  *Form Requests*, permisos en *Policies*, lógica en *Services* y consultas en *scopes*.
- **Sin valores mágicos:** estados, roles, especies, etc. son **enums** de PHP con su etiqueta
  y su lógica (`AppointmentStatus::isOpen()`, `blocking()`…). Los números de negocio son
  constantes con nombre o están en `config/vetcare.php`.
- **No repetir código (DRY):** formularios parciales (`_form`), componentes Blade
  (`x-card`, `x-status-badge`, `x-select`…), scopes reutilizables (`visibleTo`, `search`,
  `blocking`, `upcoming`…) y un *trait* de ayuda para las pruebas.
- **Seguridad:**
  - Cada acción pasa por una *Policy*.
  - El cliente solo ve y modifica lo suyo; aunque envíe el id de otro dueño, se ignora.
  - Una cita cerrada (atendida, cancelada, no asistió) no se reabre: las transiciones válidas
    están en `AppointmentStatus::nextStatuses()`, así no se saltan la validación de horario.
  - Las consultas usan Eloquent, así que no hay SQL armado a mano.
  - CSRF en todos los formularios; Blade escapa automáticamente lo que se muestra.
  - Contraseñas encriptadas y política de contraseñas más estricta en producción.
  - Límite de peticiones en el inicio de sesión, el registro público y la consulta de horarios
    (`config/vetcare.php` → `rate_limits`).
- **Integridad de datos:**
  - Reservas dentro de una transacción con bloqueo del veterinario: dos personas no pueden tomar el mismo horario a la vez.
  - Se guarda el precio vigente al reservar.
  - Clientes y mascotas usan borrado lógico.
  - Un servicio con citas se desactiva en lugar de borrarse.
  - **Una sola caja abierta**: lo garantiza un índice único en la base de datos, no solo el código; los pagos y las devoluciones bloquean la caja mientras se registran, así que no pueden caer en una caja que se cierra al mismo tiempo.
  - Las cantidades de venta y de stock admiten como máximo 2 decimales (igual que las columnas), para que el total siempre coincida con lo descontado.
  - Una dosis ya cobrada no se puede borrar del carnet (primero se anula el comprobante), para no devolver al inventario un producto que ya se consumió.
  - Los archivos adjuntos se guardan "todo o nada": si uno falla no quedan registros a medias ni archivos huérfanos, y la consulta no se pierde.
  - El CSV de los reportes neutraliza las celdas que Excel evaluaría como fórmula.
- **Modo estricto de Eloquent** en desarrollo: detecta consultas N+1 y atributos inexistentes.
- **Fechas inmutables** (`CarbonImmutable`): evitan modificar una fecha por accidente.
- **Código en inglés y textos en español:** las clases y variables siguen las convenciones de
  Laravel, y lo que ve el usuario está en español (`lang/es`).
- **Pruebas automatizadas** y **formato estándar** verificados en integración continua.
