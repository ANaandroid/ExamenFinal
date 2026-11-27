<?php

namespace App\Http\Requests;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

/**
 * Alta y edición de un miembro del personal (y su perfil de veterinario).
 */
class StaffRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // UserPolicy en el controlador
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['active' => $this->boolean('active')]);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        /** @var User|null $staff */
        $staff = $this->route('staff');
        $isVet = $this->input('role') === UserRole::Veterinarian->value;

        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', Rule::unique(User::class)->ignore($staff)],
            'phone' => ['nullable', 'string', 'max:20'],
            'role' => ['required', Rule::in(array_map(fn (UserRole $r) => $r->value, UserRole::staff()))],
            'password' => [$staff ? 'nullable' : 'required', 'confirmed', Password::defaults()],
            'active' => ['boolean'],
            'license_number' => [Rule::excludeIf(! $isVet), 'nullable', 'string', 'max:30'],
            'specialty' => [Rule::excludeIf(! $isVet), 'nullable', 'string', 'max:100'],
            'color' => [Rule::excludeIf(! $isVet), 'required', 'regex:/^#[0-9a-fA-F]{6}$/'],
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return [
            'role' => 'rol',
            'license_number' => 'colegiatura',
            'specialty' => 'especialidad',
            'color' => 'color',
        ];
    }

    public function role(): UserRole
    {
        return UserRole::from($this->validated('role'));
    }

    /** @return array<string, mixed> */
    public function userAttributes(): array
    {
        return array_filter(
            $this->safe()->only(['name', 'email', 'phone', 'password', 'active']),
            fn ($value, $key) => $key !== 'password' || filled($value),
            ARRAY_FILTER_USE_BOTH,
        );
    }

    /** @return array<string, mixed> */
    public function veterinarianAttributes(): array
    {
        return $this->safe()->only(['license_number', 'specialty', 'color']);
    }
}
