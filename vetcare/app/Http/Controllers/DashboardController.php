<?php

namespace App\Http\Controllers;

use App\Enums\AppointmentStatus;
use App\Models\Appointment;
use App\Models\Client;
use App\Models\Payment;
use App\Models\Pet;
use App\Models\Product;
use App\Models\ProductBatch;
use App\Models\User;
use App\Models\Vaccination;
use App\Services\Messaging\WhatsAppLinkBuilder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    /** Cantidad de vacunas por vencer que se muestran en el panel del personal. */
    private const DUE_VACCINATIONS_LIMIT = 8;

    public function __invoke(Request $request): View
    {
        $user = $request->user();

        return $user->isClient() ? $this->clientDashboard($user) : $this->staffDashboard($user);
    }

    private function staffDashboard(User $user): View
    {
        $vet = $user->veterinarian;

        $todayAppointments = Appointment::query()
            ->with(['pet.client', 'service', 'veterinarian.user'])
            ->forVeterinarian($vet)
            ->whereDate('starts_at', today())
            ->orderBy('starts_at')
            ->get();

        $stats = [
            'today' => $todayAppointments->where('status', '!=', AppointmentStatus::Cancelled)->count(),
            'pending' => Appointment::query()->where('status', AppointmentStatus::Pending)->where('starts_at', '>=', now())->count(),
            'clients' => Client::count(),
            'pets' => Pet::count(),
            // Ingresos cobrados (pagos menos devoluciones) del mes.
            'month_income' => Payment::query()
                ->whereBetween('created_at', [now()->startOfMonth(), now()->endOfMonth()])
                ->sum('amount'),
        ];

        $alertDays = (int) config('vetcare.vaccine_alert_days.staff');

        $dueVaccinations = Vaccination::query()
            ->with('pet.client')
            ->dueWithin($alertDays)
            ->limit(self::DUE_VACCINATIONS_LIMIT)
            ->get();
        $whatsapp = app(WhatsAppLinkBuilder::class);
        $vaccinationLinks = $dueVaccinations->mapWithKeys(fn (Vaccination $v) => [$v->id => $whatsapp->vaccinationDue($v)]);

        $alertsLimit = (int) config('vetcare.inventory.dashboard_alerts');

        $lowStockProducts = Product::query()->active()->lowStock()->withStock()->orderBy('name')->limit($alertsLimit)->get();
        $expiringBatches = ProductBatch::query()
            ->with('product')
            ->withStock()
            ->expiringWithin((int) config('vetcare.inventory.expiry_alert_days'))
            ->limit($alertsLimit)
            ->get();

        return view('dashboard', compact('todayAppointments', 'stats', 'dueVaccinations', 'vaccinationLinks', 'vet', 'alertDays', 'lowStockProducts', 'expiringBatches'));
    }

    private function clientDashboard(User $user): View
    {
        $hasClientProfile = $user->client !== null;
        $pets = $user->client?->pets()->orderBy('name')->get() ?? new Collection;

        $upcoming = Appointment::query()
            ->visibleTo($user)
            ->with(['pet', 'service', 'veterinarian.user'])
            ->upcoming()
            ->get();

        $dueVaccinations = Vaccination::query()
            ->whereIn('pet_id', $pets->modelKeys())
            ->with('pet')
            ->dueWithin((int) config('vetcare.vaccine_alert_days.client'))
            ->get();

        return view('dashboard-client', compact('pets', 'upcoming', 'dueVaccinations', 'hasClientProfile'));
    }
}
