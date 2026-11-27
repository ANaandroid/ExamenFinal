<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesClinicData;
use Tests\TestCase;

class StaffManagementTest extends TestCase
{
    use CreatesClinicData, RefreshDatabase;

    /** @return array<string, mixed> */
    private function staffData(array $overrides = []): array
    {
        return [
            'name' => 'Dra. Rosa Quispe',
            'email' => 'rosa@vetcare.test',
            'phone' => '987654321',
            'role' => UserRole::Veterinarian->value,
            'password' => 'secreto123',
            'password_confirmation' => 'secreto123',
            'active' => '1',
            'license_number' => '12345',
            'specialty' => 'Felinos',
            'color' => '#10b981',
            ...$overrides,
        ];
    }

    public function test_only_admin_manages_staff(): void
    {
        foreach ([UserRole::Receptionist, UserRole::Veterinarian] as $role) {
            $user = $this->userWithRole($role);
            $this->actingAs($user)->get(route('staff.index'))->assertForbidden();
            $this->actingAs($user)->post(route('staff.store'), $this->staffData())->assertForbidden();
        }

        $this->actingAs($this->userWithRole(UserRole::Admin))->get(route('staff.index'))->assertOk();
    }

    public function test_admin_creates_veterinarian_with_profile(): void
    {
        $this->actingAs($this->userWithRole(UserRole::Admin))
            ->post(route('staff.store'), $this->staffData())
            ->assertRedirect();

        $vet = User::where('email', 'rosa@vetcare.test')->sole();
        $this->assertTrue($vet->isVeterinarian());
        $this->assertTrue($vet->hasVerifiedEmail());
        $this->assertSame('12345', $vet->veterinarian->license_number);
        $this->assertSame('#10b981', $vet->veterinarian->color);
        $this->assertTrue($vet->veterinarian->active);
    }

    public function test_receptionist_gets_no_veterinarian_profile(): void
    {
        $this->actingAs($this->userWithRole(UserRole::Admin))
            ->post(route('staff.store'), $this->staffData(['role' => UserRole::Receptionist->value, 'color' => '']))
            ->assertRedirect(route('staff.index'));

        $this->assertNull(User::where('email', 'rosa@vetcare.test')->sole()->veterinarian);
    }

    public function test_client_role_cannot_be_assigned_from_staff_screen(): void
    {
        $this->actingAs($this->userWithRole(UserRole::Admin))
            ->post(route('staff.store'), $this->staffData(['role' => UserRole::Client->value]))
            ->assertSessionHasErrors('role');
    }

    public function test_deactivated_user_cannot_log_in_and_vet_leaves_the_agenda(): void
    {
        $vet = $this->veterinarian();

        $this->actingAs($this->userWithRole(UserRole::Admin))
            ->put(route('staff.update', $vet->user), $this->staffData(['email' => $vet->user->email, 'password' => '', 'password_confirmation' => '', 'active' => '0']))
            ->assertRedirect(route('staff.index'));

        $this->assertFalse($vet->user->fresh()->active);
        $this->assertFalse($vet->fresh()->active);

        auth()->logout();
        $this->post(route('login'), ['email' => $vet->user->email, 'password' => 'password'])->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_deactivated_user_with_open_session_is_logged_out(): void
    {
        $receptionist = $this->userWithRole(UserRole::Receptionist);
        $receptionist->update(['active' => false]);

        $this->actingAs($receptionist)->get(route('dashboard'))->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_admin_cannot_deactivate_themselves_or_remove_the_last_admin(): void
    {
        $admin = $this->userWithRole(UserRole::Admin);
        $base = ['name' => $admin->name, 'email' => $admin->email, 'role' => UserRole::Admin->value, 'active' => '1'];

        $this->actingAs($admin)
            ->put(route('staff.update', $admin), [...$base, 'active' => '0'])
            ->assertSessionHasErrors('active');

        $this->actingAs($admin)
            ->put(route('staff.update', $admin), [...$base, 'role' => UserRole::Receptionist->value])
            ->assertSessionHasErrors('role');

        $this->assertTrue($admin->fresh()->isAdmin());
        $this->assertTrue($admin->fresh()->active);

        // Con otro administrador activo, sí puede cambiar su propio rol.
        $this->userWithRole(UserRole::Admin);
        $this->actingAs($admin)
            ->put(route('staff.update', $admin), [...$base, 'role' => UserRole::Receptionist->value])
            ->assertSessionHasNoErrors();
    }

    public function test_admin_cannot_edit_clients_from_staff_screen(): void
    {
        $this->actingAs($this->userWithRole(UserRole::Admin))
            ->get(route('staff.edit', $this->clientUser()))
            ->assertForbidden();
    }

    public function test_admin_sets_weekly_schedule_with_several_blocks_per_day(): void
    {
        $vet = $this->veterinarian();
        $admin = $this->userWithRole(UserRole::Admin);

        $this->actingAs($admin)->get(route('staff.schedule.edit', $vet->user))->assertOk();

        $this->actingAs($admin)
            ->put(route('staff.schedule.update', $vet->user), ['blocks' => [
                ['day_of_week' => 1, 'start_time' => '09:00', 'end_time' => '13:00'],
                ['day_of_week' => 1, 'start_time' => '15:00', 'end_time' => '19:00'],
                ['day_of_week' => 6, 'start_time' => '09:00', 'end_time' => '12:00'],
            ]])
            ->assertRedirect(route('staff.index'));

        $this->assertSame(3, $vet->schedules()->count());
        $this->assertSame(2, $vet->schedules()->where('day_of_week', 1)->count());
    }

    public function test_overlapping_or_inverted_blocks_are_rejected(): void
    {
        $vet = $this->veterinarian();
        $admin = $this->userWithRole(UserRole::Admin);

        $this->actingAs($admin)
            ->put(route('staff.schedule.update', $vet->user), ['blocks' => [
                ['day_of_week' => 2, 'start_time' => '09:00', 'end_time' => '13:00'],
                ['day_of_week' => 2, 'start_time' => '12:00', 'end_time' => '16:00'],
            ]])
            ->assertSessionHasErrors('blocks');

        $this->actingAs($admin)
            ->put(route('staff.schedule.update', $vet->user), ['blocks' => [
                ['day_of_week' => 2, 'start_time' => '13:00', 'end_time' => '09:00'],
            ]])
            ->assertSessionHasErrors('blocks.0.end_time');

        $this->assertSame(6, $vet->schedules()->count()); // no cambió
    }

    public function test_schedule_screen_is_only_for_veterinarians(): void
    {
        $this->actingAs($this->userWithRole(UserRole::Admin))
            ->get(route('staff.schedule.edit', $this->userWithRole(UserRole::Receptionist)))
            ->assertForbidden();
    }
}
