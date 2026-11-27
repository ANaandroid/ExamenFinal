<?php

namespace Database\Seeders;

use App\Enums\AppointmentStatus;
use App\Enums\PetSex;
use App\Enums\PetSpecies;
use App\Enums\ProductType;
use App\Enums\StockMovementType;
use App\Enums\UserRole;
use App\Models\Appointment;
use App\Models\Client;
use App\Models\Pet;
use App\Models\Product;
use App\Models\Service;
use App\Models\User;
use App\Models\Vaccination;
use App\Models\Veterinarian;
use App\Services\AppointmentScheduler;
use App\Services\Billing\ChargeService;
use App\Services\Inventory\StockService;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Seeder;

/**
 * Datos de demostración. Todas las cuentas usan la contraseña "password".
 */
class DemoSeeder extends Seeder
{
    private const FUTURE_DAYS = 10;

    private const APPOINTMENTS_PER_VET_PER_DAY = 3;

    private const PAST_APPOINTMENTS = 20;

    public function __construct(private readonly AppointmentScheduler $scheduler) {}

    public function run(): void
    {
        $this->seedStaff();
        $vets = $this->seedVeterinarians();
        $services = $this->seedServices();
        $this->seedPortalClient();
        Client::factory(12)->has(Pet::factory())->create();

        $pets = Pet::all();
        $this->seedUpcomingAppointments($vets, $services, $pets);
        $this->seedPastAppointments($vets, $services, $pets);
        $this->seedVaccinations($vets, $pets);
        $this->seedInventory();

        // Cobro automático: las citas ya atendidas quedan como cargos pendientes.
        Appointment::query()->where('status', AppointmentStatus::Completed)->with(['pet', 'service'])->get()
            ->each(fn (Appointment $appointment) => app(ChargeService::class)->chargeAppointment($appointment));
    }

    /** Productos con stock inicial; uno queda bajo el mínimo y un lote por vencer. */
    private function seedInventory(): void
    {
        $stock = app(StockService::class);
        $admin = User::where('email', 'admin@vetcare.test')->first();

        $items = [
            ['Antirrábica', ProductType::Vaccine, 'dosis', 35, 10, 25, 'AR-2401', now()->addMonths(8)],
            ['Séxtuple canina', ProductType::Vaccine, 'dosis', 60, 10, 4, 'SX-118', now()->addDays(20)],
            ['Meloxicam 1 mg', ProductType::Medication, 'tableta', 2.5, 30, 120, null, null],
            ['Jeringa 3 ml', ProductType::Supply, 'unidad', 1, 50, 200, null, null],
            ['Collar antipulgas', ProductType::Retail, 'unidad', 45, 5, 12, null, null],
        ];

        foreach ($items as [$name, $type, $unit, $price, $min, $qty, $batchNumber, $expires]) {
            $product = Product::create(['name' => $name, 'type' => $type, 'unit' => $unit, 'sale_price' => $price, 'min_stock' => $min]);
            $batch = $batchNumber ? $stock->findOrCreateBatch($product, $batchNumber, $expires) : null;
            $stock->record($product, StockMovementType::Entry, $qty, 'Inventario inicial', $admin, $batch);
        }
    }

    private function seedStaff(): void
    {
        User::factory()->create(['name' => 'Administrador', 'email' => 'admin@vetcare.test'])
            ->assignRole(UserRole::Admin);

        User::factory()->create(['name' => 'Rosa Recepción', 'email' => 'recepcion@vetcare.test'])
            ->assignRole(UserRole::Receptionist);
    }

    /** @return Collection<int, Veterinarian> */
    private function seedVeterinarians(): Collection
    {
        $vets = new Collection;

        foreach ([
            ['Dra. Lucía Fernández', 'vet@vetcare.test', 'Medicina general', '#4f46e5'],
            ['Dr. Carlos Ramírez', 'vet2@vetcare.test', 'Cirugía', '#059669'],
        ] as [$name, $email, $specialty, $color]) {
            $user = User::factory()->create(['name' => $name, 'email' => $email]);
            $user->assignRole(UserRole::Veterinarian);

            $vet = Veterinarian::factory()->for($user)->create(['specialty' => $specialty, 'color' => $color]);

            // Lunes a viernes 9:00-13:00 y 15:00-19:00; sábado 9:00-13:00
            foreach (range(1, 5) as $day) {
                $vet->schedules()->createMany([
                    ['day_of_week' => $day, 'start_time' => '09:00', 'end_time' => '13:00'],
                    ['day_of_week' => $day, 'start_time' => '15:00', 'end_time' => '19:00'],
                ]);
            }
            $vet->schedules()->create(['day_of_week' => 6, 'start_time' => '09:00', 'end_time' => '13:00']);

            $vets->push($vet);
        }

        return $vets;
    }

    /** @return Collection<int, Service> */
    private function seedServices(): Collection
    {
        $services = new Collection;

        foreach ([
            ['Consulta general', 'Evaluación clínica completa.', 50, 30],
            ['Vacunación', 'Aplicación de vacuna y registro en el carnet.', 40, 30],
            ['Desparasitación', 'Interna y/o externa.', 30, 30],
            ['Baño y corte', 'Baño medicado, corte de pelo y uñas.', 60, 60],
            ['Cirugía menor', 'Procedimientos quirúrgicos ambulatorios.', 250, 120],
            ['Esterilización', 'Castración u ovariohisterectomía.', 300, 120],
            ['Control de peso / nutrición', 'Plan alimenticio personalizado.', 45, 30],
        ] as [$name, $description, $price, $minutes]) {
            $services->push(Service::create([
                'name' => $name, 'description' => $description, 'price' => $price, 'duration_minutes' => $minutes,
            ]));
        }

        return $services;
    }

    /** Cliente con cuenta para probar el portal. */
    private function seedPortalClient(): void
    {
        $user = User::factory()->create([
            'name' => 'María López',
            'email' => 'cliente@vetcare.test',
            'phone' => '987654321',
        ]);
        $user->assignRole(UserRole::Client);

        $client = Client::factory()->for($user)->create([
            'first_name' => 'María',
            'last_name' => 'López',
            'document_number' => '45678912',
            'phone' => '987654321',
            'email' => 'cliente@vetcare.test',
            'address' => 'Av. Principal 123',
        ]);

        Pet::factory()->for($client)->create([
            'name' => 'Firulais', 'species' => PetSpecies::Dog, 'breed' => 'Labrador', 'sex' => PetSex::Male,
            'birth_date' => now()->subYears(3), 'weight' => 28.5, 'color' => 'Dorado', 'sterilized' => true,
        ]);
        Pet::factory()->for($client)->create([
            'name' => 'Michi', 'species' => PetSpecies::Cat, 'breed' => 'Siamés', 'sex' => PetSex::Female,
            'birth_date' => now()->subMonths(8), 'weight' => 3.2, 'color' => 'Crema', 'allergies' => 'Penicilina',
        ]);
    }

    /**
     * Citas futuras que respetan los horarios y no se cruzan entre sí.
     *
     * @param  Collection<int, Veterinarian>  $vets
     * @param  Collection<int, Service>  $services
     * @param  Collection<int, Pet>  $pets
     */
    private function seedUpcomingAppointments(Collection $vets, Collection $services, Collection $pets): void
    {
        foreach (range(0, self::FUTURE_DAYS) as $offset) {
            $date = today()->addDays($offset);

            foreach ($vets as $vet) {
                foreach (range(1, self::APPOINTMENTS_PER_VET_PER_DAY) as $ignored) {
                    $service = $services->random();
                    $pet = $pets->random();

                    // Se recalculan los horarios libres después de cada cita.
                    $time = $this->scheduler->availableSlots($vet, $date, $service)->shuffle()->first();
                    if ($time === null) {
                        continue;
                    }

                    $start = $date->setTimeFromTimeString($time);
                    if ($this->scheduler->rejectionReason($vet, $pet->id, $start, $service) !== null) {
                        continue;
                    }

                    Appointment::factory()->create([
                        'pet_id' => $pet->id,
                        'veterinarian_id' => $vet->id,
                        'service_id' => $service->id,
                        'starts_at' => $start,
                        'ends_at' => $start->addMinutes($service->duration_minutes),
                        'status' => fake()->randomElement(AppointmentStatus::open()),
                        'price' => $service->price,
                    ]);
                }
            }
        }
    }

    /**
     * Citas pasadas (para el historial y los ingresos del panel).
     *
     * @param  Collection<int, Veterinarian>  $vets
     * @param  Collection<int, Service>  $services
     * @param  Collection<int, Pet>  $pets
     */
    private function seedPastAppointments(Collection $vets, Collection $services, Collection $pets): void
    {
        foreach (range(1, self::PAST_APPOINTMENTS) as $ignored) {
            $service = $services->random();
            $start = today()->subDays(fake()->numberBetween(1, 60))->setTime(fake()->randomElement([9, 10, 11, 15, 16, 17]), 0);

            Appointment::factory()->create([
                'pet_id' => $pets->random()->id,
                'veterinarian_id' => $vets->random()->id,
                'service_id' => $service->id,
                'starts_at' => $start,
                'ends_at' => $start->addMinutes($service->duration_minutes),
                'status' => fake()->randomElement([
                    AppointmentStatus::Completed, AppointmentStatus::Completed, AppointmentStatus::Completed,
                    AppointmentStatus::NoShow, AppointmentStatus::Cancelled,
                ]),
                'reason' => 'Consulta',
                'price' => $service->price,
            ]);
        }
    }

    /**
     * @param  Collection<int, Veterinarian>  $vets
     * @param  Collection<int, Pet>  $pets
     */
    private function seedVaccinations(Collection $vets, Collection $pets): void
    {
        foreach ($pets as $pet) {
            Vaccination::factory()->for($pet)->create([
                'veterinarian_id' => $vets->random()->id,
                'name' => $pet->species === PetSpecies::Cat ? 'Triple felina' : 'Séxtuple canina',
            ]);
        }
    }
}
