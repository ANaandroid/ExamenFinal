<x-app-layout>
    <x-slot name="title">Inicio</x-slot>
    <x-slot name="header">
        <div>
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">¡Hola, {{ auth()->user()->name }}!</h2>
            <p class="text-sm text-gray-500">Bienvenido a tu portal de VetCare</p>
        </div>
        <div class="flex gap-2">
            <x-link-button variant="secondary" :href="route('pets.create')">+ Registrar mascota</x-link-button>
            <x-link-button :href="route('appointments.create')">Reservar cita</x-link-button>
        </div>
    </x-slot>

    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">
        @unless ($hasClientProfile)
            <div class="rounded-lg border border-indigo-200 bg-indigo-50 p-4 text-sm text-indigo-900">
                <p class="font-semibold">Verifica tu correo electrónico</p>
                <p class="mt-1">La clínica ya tiene una ficha con tu correo. Para ver tus mascotas y citas, abre el enlace que te enviamos por correo.</p>
                <a href="{{ route('verification.notice') }}" class="mt-2 inline-block font-semibold underline">Reenviar el correo de verificación</a>
            </div>
        @endunless

        @if ($dueVaccinations->isNotEmpty())
            <div class="rounded-lg border border-amber-200 bg-amber-50 p-4 text-sm text-amber-900">
                <p class="font-semibold">Recordatorio de vacunas</p>
                <ul class="mt-1 list-disc ps-5">
                    @foreach ($dueVaccinations as $v)
                        <li>{{ $v->pet->name }}: {{ $v->name }} el {{ $v->next_dose_at->format('d/m/Y') }}</li>
                    @endforeach
                </ul>
                <a href="{{ route('appointments.create') }}" class="mt-2 inline-block font-semibold underline">Reservar una cita de vacunación</a>
            </div>
        @endif

        <x-card title="Mis próximas citas" :padding="false">
            <ul class="divide-y divide-gray-100">
                @forelse ($upcoming as $a)
                    <li>
                        <a href="{{ route('appointments.show', $a) }}" class="flex flex-wrap items-center gap-4 px-6 py-4 hover:bg-gray-50">
                            <div class="w-32">
                                <div class="font-semibold text-gray-800">{{ ucfirst($a->starts_at->translatedFormat('l d/m')) }}</div>
                                <div class="text-sm text-gray-500">{{ $a->starts_at->format('H:i') }}</div>
                            </div>
                            <div class="flex-1">
                                <p class="font-medium text-gray-800">{{ $a->pet->name }} — {{ $a->service->name }}</p>
                                <p class="text-sm text-gray-500">{{ $a->veterinarian->name }}</p>
                            </div>
                            <x-status-badge :appointment="$a" />
                        </a>
                    </li>
                @empty
                    <li class="px-6 py-10 text-center text-gray-500">
                        No tienes citas próximas.
                        <a href="{{ route('appointments.create') }}" class="text-indigo-600 hover:underline">Reserva una aquí</a>.
                    </li>
                @endforelse
            </ul>
        </x-card>

        <div>
            <h3 class="mb-3 font-semibold text-gray-800">Mis mascotas</h3>
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                @forelse ($pets as $pet)
                    @include('pets._card', ['pet' => $pet])
                @empty
                    <div class="col-span-full rounded-lg bg-white p-8 text-center text-gray-500 shadow-sm">
                        Aún no registras mascotas. <a href="{{ route('pets.create') }}" class="text-indigo-600 hover:underline">Agregar la primera</a>.
                    </div>
                @endforelse
            </div>
        </div>
    </div>
</x-app-layout>
