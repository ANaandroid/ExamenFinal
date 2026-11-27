<?php

namespace App\Support;

use App\Models\Appointment;
use App\Models\Client;
use App\Models\Invoice;
use App\Models\Product;
use App\Models\Service;
use App\Models\User;

/**
 * Menú lateral agrupado por secciones. Cada enlace se muestra según la
 * Policy del usuario; el cliente ve su propio menú reducido.
 */
final class Navigation
{
    /**
     * @return list<array{label: string, items: list<array{label: string, route: string, match: string, icon: string}>}>
     */
    public static function sections(User $user): array
    {
        if ($user->isClient()) {
            return [[
                'label' => 'Mi portal',
                'items' => [
                    self::item('Inicio', 'dashboard', 'dashboard', 'home'),
                    self::item('Mis citas', 'appointments.index', 'appointments.*', 'clipboard'),
                    self::item('Mis mascotas', 'pets.index', 'pets.*|medical-records.*|vaccinations.*', 'heart'),
                ],
            ]];
        }

        $sections = [
            'Atención' => [
                self::item('Panel', 'dashboard', 'dashboard', 'home'),
                $user->can('viewWaitingRoom', Appointment::class) ? self::item('Sala de espera', 'waiting-room.index', 'waiting-room.*', 'clock') : null,
                $user->can('viewCalendar', Appointment::class) ? self::item('Agenda', 'appointments.calendar', 'appointments.calendar', 'calendar') : null,
                self::item('Citas', 'appointments.index', 'appointments.index|appointments.show|appointments.create|appointments.edit|medical-records.*', 'clipboard'),
            ],
            'Pacientes' => [
                $user->can('viewAny', Client::class) ? self::item('Clientes', 'clients.index', 'clients.*', 'users') : null,
                self::item('Mascotas', 'pets.index', 'pets.*|vaccinations.*', 'heart'),
            ],
            'Gestión' => [
                $user->can('viewAny', Invoice::class) ? self::item('Caja', 'cash.index', 'cash.*|charges.*|invoices.*|counter-sale.*', 'banknotes') : null,
                $user->can('viewAny', Product::class) ? self::item('Inventario', 'products.index', 'products.*', 'archive') : null,
                $user->can('viewReports') ? self::item('Reportes', 'reports.index', 'reports.*', 'chart') : null,
            ],
            'Configuración' => [
                $user->can('viewAny', User::class) ? self::item('Personal', 'staff.index', 'staff.*', 'user-group') : null,
                $user->can('viewAny', Service::class) ? self::item('Servicios', 'services.index', 'services.*', 'tag') : null,
            ],
        ];

        return collect($sections)
            ->map(fn (array $items, string $label) => ['label' => $label, 'items' => array_values(array_filter($items))])
            ->filter(fn (array $section) => $section['items'] !== [])
            ->values()
            ->all();
    }

    public static function isActive(string $match): bool
    {
        return collect(explode('|', $match))->contains(fn (string $pattern) => request()->routeIs($pattern));
    }

    /**
     * Migas de pan automáticas: Inicio › sección › módulo › página actual.
     *
     * @return list<array{label: string, url: ?string}>
     */
    public static function breadcrumbs(User $user, ?string $title): array
    {
        $crumbs = [['label' => 'Inicio', 'url' => route('dashboard')]];

        foreach (self::sections($user) as $section) {
            foreach ($section['items'] as $item) {
                if ($item['route'] !== 'dashboard' && self::isActive($item['match'])) {
                    $crumbs[] = ['label' => $section['label'], 'url' => null];
                    $crumbs[] = ['label' => $item['label'], 'url' => route($item['route'])];
                    break 2;
                }
            }
        }

        $title = trim((string) $title);
        if ($title !== '' && ! in_array($title, array_column($crumbs, 'label'), true)) {
            $crumbs[] = ['label' => $title, 'url' => null];
        }

        return $crumbs;
    }

    /** @return array{label: string, route: string, match: string, icon: string} */
    private static function item(string $label, string $route, string $match, string $icon): array
    {
        return compact('label', 'route', 'match', 'icon');
    }
}
