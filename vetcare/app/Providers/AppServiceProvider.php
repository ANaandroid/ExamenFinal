<?php

namespace App\Providers;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        // Fechas inmutables: evita modificar una fecha por accidente al calcular otra.
        Date::use(CarbonImmutable::class);

        // En desarrollo y pruebas, Eloquent avisa de consultas N+1, de atributos
        // inexistentes y de campos que no se pueden asignar masivamente.
        Model::shouldBeStrict(! $this->app->isProduction());

        // Contraseñas más seguras en producción.
        Password::defaults(fn () => $this->app->isProduction()
            ? Password::min(8)->letters()->numbers()->uncompromised()
            : Password::min(8));
    }
}
