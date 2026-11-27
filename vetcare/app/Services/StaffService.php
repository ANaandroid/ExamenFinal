<?php

namespace App\Services;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Altas, cambios de rol y desactivación del personal de la clínica.
 */
class StaffService
{
    /**
     * @param  array<string, mixed>  $attributes  datos del usuario
     * @param  array<string, mixed>  $vetAttributes  perfil profesional (solo veterinarios)
     */
    public function create(array $attributes, UserRole $role, array $vetAttributes = []): User
    {
        return DB::transaction(function () use ($attributes, $role, $vetAttributes) {
            $user = User::create($attributes);
            $user->markEmailAsVerified(); // lo registra el administrador
            $user->assignRole($role);

            $this->syncVeterinarianProfile($user, $role, $vetAttributes);

            return $user;
        });
    }

    /**
     * @param  array<string, mixed>  $attributes
     * @param  array<string, mixed>  $vetAttributes
     *
     * @throws ValidationException si deja a la clínica sin administrador o se desactiva a sí mismo
     */
    public function update(User $staff, array $attributes, UserRole $role, User $editor, array $vetAttributes = []): User
    {
        return DB::transaction(function () use ($staff, $attributes, $role, $editor, $vetAttributes) {
            $deactivating = array_key_exists('active', $attributes) && ! $attributes['active'];

            if ($deactivating && $staff->is($editor)) {
                throw ValidationException::withMessages(['active' => 'No puedes desactivar tu propia cuenta.']);
            }

            if ($staff->isAdmin() && ($deactivating || $role !== UserRole::Admin) && $this->isLastActiveAdmin($staff)) {
                throw ValidationException::withMessages(['role' => 'Debe quedar al menos un administrador activo.']);
            }

            $staff->update($attributes);
            $staff->syncRoles([$role]);

            $this->syncVeterinarianProfile($staff, $role, $vetAttributes);

            return $staff;
        });
    }

    /**
     * El perfil de veterinario no se borra (tiene citas e historia clínica):
     * se desactiva si el usuario deja de atender.
     *
     * @param  array<string, mixed>  $vetAttributes
     */
    private function syncVeterinarianProfile(User $user, UserRole $role, array $vetAttributes): void
    {
        $profile = $user->veterinarian()->first();
        $attends = $role === UserRole::Veterinarian && $user->active;

        if ($role === UserRole::Veterinarian) {
            $user->veterinarian()->updateOrCreate([], [...$vetAttributes, 'active' => $attends]);
        } elseif ($profile !== null) {
            $profile->update(['active' => false]);
        }
    }

    private function isLastActiveAdmin(User $admin): bool
    {
        return ! User::query()->role(UserRole::Admin->value)
            ->where('active', true)
            ->whereKeyNot($admin->id)
            ->exists();
    }
}
