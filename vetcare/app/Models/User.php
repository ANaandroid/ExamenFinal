<?php

namespace App\Models;

use App\Enums\UserRole;
use Database\Factories\UserFactory;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Spatie\Permission\Traits\HasRoles;

#[Fillable(['name', 'email', 'phone', 'active', 'password'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable implements MustVerifyEmail
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, HasRoles, Notifiable;

    /** Valores por defecto (iguales a los de la migración) para el modelo en memoria. */
    protected $attributes = [
        'active' => true,
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'active' => 'boolean',
        ];
    }

    /** @return HasOne<Veterinarian, $this> */
    public function veterinarian(): HasOne
    {
        return $this->hasOne(Veterinarian::class);
    }

    /** @return HasOne<Client, $this> */
    public function client(): HasOne
    {
        return $this->hasOne(Client::class);
    }

    /** Rol principal del usuario (cada usuario tiene uno solo). */
    public function role(): ?UserRole
    {
        return UserRole::tryFrom((string) $this->getRoleNames()->first());
    }

    /** Personal de la clínica: administrador, veterinario o recepcionista. */
    public function isStaff(): bool
    {
        return $this->hasAnyRole(UserRole::staff());
    }

    /** Administrador o recepcionista. */
    public function isFrontDesk(): bool
    {
        return $this->hasAnyRole(UserRole::frontDesk());
    }

    public function isAdmin(): bool
    {
        return $this->hasRole(UserRole::Admin);
    }

    public function isVeterinarian(): bool
    {
        return $this->hasRole(UserRole::Veterinarian);
    }

    public function isClient(): bool
    {
        return $this->hasRole(UserRole::Client);
    }
}
