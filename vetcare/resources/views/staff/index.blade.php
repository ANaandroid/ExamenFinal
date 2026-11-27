<x-app-layout>
    <x-slot name="title">Personal</x-slot>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">Personal de la clínica</h2>
        <x-link-button :href="route('staff.create')">+ Nuevo miembro</x-link-button>
    </x-slot>

    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <x-card :padding="false">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200 text-sm">
                    <thead class="bg-gray-50 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">
                        <tr>
                            <th class="px-6 py-3">Nombre</th>
                            <th class="px-6 py-3">Rol</th>
                            <th class="px-6 py-3">Contacto</th>
                            <th class="px-6 py-3 text-center">Estado</th>
                            <th class="px-6 py-3"></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @foreach ($members as $member)
                            <tr @class(['opacity-60' => ! $member->active])>
                                <td class="px-6 py-3">
                                    <p class="font-medium text-gray-800">
                                        @if ($member->veterinarian)
                                            <span class="inline-block h-3 w-3 rounded-full align-middle" style="background-color: {{ $member->veterinarian->color }}"></span>
                                        @endif
                                        {{ $member->name }}
                                    </p>
                                    @if ($member->veterinarian?->license_number)
                                        <p class="text-xs text-gray-500">Colegiatura {{ $member->veterinarian->license_number }}{{ $member->veterinarian->specialty ? ' · '.$member->veterinarian->specialty : '' }}</p>
                                    @endif
                                </td>
                                <td class="px-6 py-3">{{ $member->role()?->label() }}</td>
                                <td class="px-6 py-3 text-gray-600">{{ $member->email }}<br>{{ $member->phone }}</td>
                                <td class="px-6 py-3 text-center">
                                    <span class="rounded-full px-2 py-0.5 text-xs {{ $member->active ? 'bg-green-100 text-green-800' : 'bg-gray-100 text-gray-600' }}">
                                        {{ $member->active ? 'Activo' : 'Inactivo' }}
                                    </span>
                                </td>
                                <td class="px-6 py-3 text-right whitespace-nowrap">
                                    @can('manageSchedule', $member)
                                        <a href="{{ route('staff.schedule.edit', $member) }}" class="text-indigo-600 hover:underline">Horario</a>
                                    @endcan
                                    <a href="{{ route('staff.edit', $member) }}" class="ms-3 text-indigo-600 hover:underline">Editar</a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </x-card>
    </div>
</x-app-layout>
