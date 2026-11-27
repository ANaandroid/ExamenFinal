<?php

namespace Database\Seeders;

use App\Models\Appointment;
use App\Models\Client;
use App\Models\Pet;
use App\Models\Service;
use App\Models\User;
use App\Models\Vaccination;
use App\Models\Veterinarian;
use App\Services\AppointmentScheduler;
use Illuminate\Database\Seeder;

/**
 * Datos de demostración. Todas las cuentas usan la contraseña "password".
 */
class DemoSeeder extends Seeder
{
    public function run(): void
    {
        // --- Personal ---------------------------------------------------
        User::factory()->create([
            'name' => 'Administrador',
            'email' => 'admin@vetcare.test',
        ])->assignRole(User::ROLE_ADMIN);

        User::factory()->create([
            'name' => 'Rosa Recepción',
            'email' => 'recepcion@vetcare.test',
        ])->assignRole(User::ROLE_RECEPTION);

        $vets = collect([
            ['Dra. Lucía Fernández', 'vet@vetcare.test', 'Medicina general', '#4f46e5'],
            ['Dr. Carlos Ramírez', 'vet2@vetcare.test', 'Cirugía', '#059669'],
        ])->map(function ($data) {
            [$name, $email, $specialty, $color] = $data;

            $user = User::factory()->create(['name' => $name, 'email' => $email]);
            $user->assignRole(User::ROLE_VET);

            $vet = Veterinarian::create([
                'user_id' => $user->id,
                'license_number' => 'CMVP-'.fake()->numerify('#####'),
                'specialty' => $specialty,
                'color' => $color,
                'active' => true,
            ]);

            // Lunes a viernes 9:00-13:00 y 15:00-19:00, sábado 9:00-13:00
            foreach (range(1, 5) as $day) {
                $vet->schedules()->createMany([
                    ['day_of_week' => $day, 'start_time' => '09:00', 'end_time' => '13:00'],
                    ['day_of_week' => $day, 'start_time' => '15:00', 'end_time' => '19:00'],
                ]);
            }
            $vet->schedules()->create(['day_of_week' => 6, 'start_time' => '09:00', 'end_time' => '13:00']);

            return $vet;
        });

        // --- Servicios ----------------------------------------------------
        $services = collect([
            ['Consulta general', 'Evaluación clínica completa.', 50, 30],
            ['Vacunación', 'Aplicación de vacuna y registro en el carnet.', 40, 30],
            ['Desparasitación', 'Interna y/o externa.', 30, 30],
            ['Baño y corte', 'Baño medicado, corte de pelo y uñas.', 60, 60],
            ['Cirugía menor', 'Procedimientos quirúrgicos ambulatorios.', 250, 120],
            ['Esterilización', 'Castración u ovariohisterectomía.', 300, 120],
            ['Control de peso / nutrición', 'Plan alimenticio personalizado.', 45, 30],
        ])->map(fn ($s) => Service::create([
            'name' => $s[0], 'description' => $s[1], 'price' => $s[2], 'duration_minutes' => $s[3],
        ]));

        // --- Cliente con acceso al portal ----------------------------------
        $clientUser = User::factory()->create([
            'name' => 'María López',
            'email' => 'cliente@vetcare.test',
            'phone' => '987654321',
        ]);
        $clientUser->assignRole(User::ROLE_CLIENT);

        $maria = Client::create([
            'user_id' => $clientUser->id,
            'first_name' => 'María',
            'last_name' => 'López',
            'document_number' => '45678912',
            'phone' => '987654321',
            'email' => 'cliente@vetcare.test',
            'address' => 'Av. Principal 123',
        ]);

        $maria->pets()->createMany([
            ['name' => 'Firulais', 'species' => 'perro', 'breed' => 'Labrador', 'sex' => 'macho',
                'birth_date' => now()->subYears(3), 'weight' => 28.5, 'color' => 'Dorado', 'sterilized' => true],
            ['name' => 'Michi', 'species' => 'gato', 'breed' => 'Siamés', 'sex' => 'hembra',
                'birth_date' => now()->subMonths(8), 'weight' => 3.2, 'color' => 'Crema', 'allergies' => 'Penicilina'],
        ]);

        // --- Más clientes (sin cuenta) -------------------------------------
        Client::factory(12)->has(Pet::factory()->count(fake()->numberBetween(1, 2)))->create();

        // --- Citas de ejemplo (respetando horarios y sin cruces) -----------
        $scheduler = app(AppointmentScheduler::class);
        $pets = Pet::all();

        for ($dayOffset = 0; $dayOffset <= 10; $dayOffset++) {
            $date = today()->addDays($dayOffset);

            foreach ($vets as $vet) {
                // Se recalculan los horarios libres después de cada cita para que no se crucen.
                foreach (range(1, 3) as $i) {
                    $service = $services->random();
                    $pet = $pets->random();
                    $time = $scheduler->availableSlots($vet, $date, $service)->shuffle()->first();
                    if (! $time) {
                        continue;
                    }

                    $start = $date->copy()->setTimeFromTimeString($time);
                    if ($scheduler->validate($vet, $pet->id, $start, $service)) {
                        continue; // la mascota ya tiene otra cita a esa hora
                    }

                    Appointment::create([
                        'pet_id' => $pet->id,
                        'veterinarian_id' => $vet->id,
                        'service_id' => $service->id,
                        'starts_at' => $start,
                        'ends_at' => $start->copy()->addMinutes($service->duration_minutes),
                        'status' => fake()->randomElement([Appointment::STATUS_PENDING, Appointment::STATUS_CONFIRMED]),
                        'reason' => fake()->randomElement(['Control anual', 'Vómitos', 'Cojera', 'Vacuna pendiente', 'Revisión de piel']),
                        'price' => $service->price,
                    ]);
                }
            }
        }

        // Citas pasadas ya atendidas (para el historial y el dashboard)
        foreach (range(1, 20) as $i) {
            $service = $services->random();
            $start = today()->subDays(fake()->numberBetween(1, 60))->setTime(fake()->randomElement([9, 10, 11, 15, 16, 17]), 0);
            Appointment::create([
                'pet_id' => $pets->random()->id,
                'veterinarian_id' => $vets->random()->id,
                'service_id' => $service->id,
                'starts_at' => $start,
                'ends_at' => $start->copy()->addMinutes($service->duration_minutes),
                'status' => fake()->randomElement([Appointment::STATUS_DONE, Appointment::STATUS_DONE, Appointment::STATUS_DONE, Appointment::STATUS_NO_SHOW, Appointment::STATUS_CANCELLED]),
                'reason' => 'Consulta',
                'price' => $service->price,
            ]);
        }

        // --- Vacunas -------------------------------------------------------
        foreach ($pets as $pet) {
            $applied = today()->subMonths(fake()->numberBetween(1, 11));
            Vaccination::create([
                'pet_id' => $pet->id,
                'veterinarian_id' => $vets->random()->id,
                'type' => 'vacuna',
                'name' => $pet->species === 'gato' ? 'Triple felina' : 'Séxtuple canina',
                'batch_number' => fake()->bothify('L-####'),
                'applied_at' => $applied,
                'next_dose_at' => $applied->copy()->addYear(),
            ]);
        }
    }
}
