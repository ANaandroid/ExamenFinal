<?php

namespace App\Providers;

use App\Contracts\TaxDocumentGateway;
use App\Models\User;
use App\Services\Billing\NullTaxDocumentGateway;
use Carbon\CarbonImmutable;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // Facturación electrónica: hoy solo comprobantes internos (ver App\Contracts\TaxDocumentGateway).
        $this->app->bind(TaxDocumentGateway::class, NullTaxDocumentGateway::class);
    }

    public function boot(): void
    {
        // Fechas inmutables: evita modificar una fecha por accidente al calcular otra.
        Date::use(CarbonImmutable::class);

        // En desarrollo y pruebas, Eloquent avisa de consultas N+1, de atributos
        // inexistentes y de campos que no se pueden asignar masivamente.
        Model::shouldBeStrict(! $this->app->isProduction());

        // Reportes de gestión (no dependen de un modelo, por eso es un Gate).
        Gate::define('viewReports', fn (User $user) => $user->isAdmin());

        // Límites de peticiones (config/vetcare.php → rate_limits).
        RateLimiter::for('registration', fn (Request $request) => Limit::perMinute((int) config('vetcare.rate_limits.registration'))->by($request->ip()));
        RateLimiter::for('public-pet', fn (Request $request) => Limit::perMinute((int) config('vetcare.rate_limits.public_pet'))->by($request->ip()));
        RateLimiter::for('available-slots', fn (Request $request) => Limit::perMinute((int) config('vetcare.rate_limits.available_slots'))->by($request->user()?->id ?: $request->ip()));

        // Contraseñas más seguras en producción.
        Password::defaults(fn () => $this->app->isProduction()
            ? Password::min(8)->letters()->numbers()->uncompromised()
            : Password::min(8));
    }
}
