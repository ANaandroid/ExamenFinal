<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Siempre crea los roles. Los datos de demostración (con usuarios de
     * contraseña conocida) solo en local o si se piden de forma explícita
     * con VETCARE_SEED_DEMO=true; nunca por defecto en producción.
     */
    public function run(): void
    {
        $this->call(RoleSeeder::class);

        if ($this->shouldSeedDemoData()) {
            $this->call(DemoSeeder::class);
        } else {
            $this->command?->info('Datos de demostración omitidos. Crea el administrador con: php artisan vetcare:create-admin');
        }
    }

    private function shouldSeedDemoData(): bool
    {
        return app()->environment('local') || (bool) config('vetcare.seed_demo_data');
    }
}
