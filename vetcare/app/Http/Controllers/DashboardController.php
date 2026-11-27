<?php

namespace App\Http\Controllers;

use App\Models\Appointment;
use App\Models\Client;
use App\Models\Pet;
use App\Models\Vaccination;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(Request $request): View
    {
        $user = $request->user();

        if ($user->isClient()) {
            return $this->clientDashboard($request);
        }

        $vet = $user->veterinarian;

        $todayAppointments = Appointment::query()
            ->with(['pet.client', 'service', 'veterinarian.user'])
            ->whereDate('starts_at', today())
            ->when($vet, fn ($q) => $q->where('veterinarian_id', $vet->id))
            ->orderBy('starts_at')
            ->get();

        $monthIncome = Appointment::query()
            ->where('status', Appointment::STATUS_DONE)
            ->whereBetween('starts_at', [now()->startOfMonth(), now()->endOfMonth()])
            ->sum('price');

        $stats = [
            'today' => $todayAppointments->whereNotIn('status', [Appointment::STATUS_CANCELLED])->count(),
            'pending' => Appointment::where('status', Appointment::STATUS_PENDING)->where('starts_at', '>=', now())->count(),
            'clients' => Client::count(),
            'pets' => Pet::count(),
            'month_income' => $monthIncome,
        ];

        $dueVaccinations = Vaccination::query()
            ->with('pet.client')
            ->dueWithin(15)
            ->orderBy('next_dose_at')
            ->limit(8)
            ->get();

        return view('dashboard', compact('todayAppointments', 'stats', 'dueVaccinations', 'vet'));
    }

    private function clientDashboard(Request $request): View
    {
        $client = $request->user()->client;

        $pets = $client?->pets()->orderBy('name')->get() ?? collect();

        $upcoming = Appointment::query()
            ->visibleTo($request->user())
            ->with(['pet', 'service', 'veterinarian.user'])
            ->where('starts_at', '>=', now())
            ->whereIn('status', [Appointment::STATUS_PENDING, Appointment::STATUS_CONFIRMED])
            ->orderBy('starts_at')
            ->get();

        $dueVaccinations = Vaccination::query()
            ->whereIn('pet_id', $pets->pluck('id'))
            ->with('pet')
            ->dueWithin(30)
            ->orderBy('next_dose_at')
            ->get();

        return view('dashboard-client', compact('pets', 'upcoming', 'dueVaccinations'));
    }
}
