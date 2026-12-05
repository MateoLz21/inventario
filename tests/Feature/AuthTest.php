<?php

namespace Tests\Feature;

use App\Livewire\Auth\ChangePassword;
use App\Livewire\Auth\Login;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_are_redirected_to_login(): void
    {
        $this->get('/dashboard')->assertRedirect(route('login'));
    }

    public function test_login_page_renders(): void
    {
        $this->get('/login')
            ->assertOk()
            ->assertSee('Iniciar sesión')
            ->assertSee('Acceso restringido');
    }

    public function test_admin_can_login_and_last_access_is_recorded(): void
    {
        $user = User::factory()->create([
            'email' => 'admin@isosgroupsac.com',
            'password' => Hash::make('Admin2027!'),
        ]);

        Livewire::test(Login::class)
            ->set('email', 'admin@isosgroupsac.com')
            ->set('password', 'Admin2027!')
            ->call('entrar')
            ->assertHasNoErrors()
            ->assertRedirect(route('dashboard'));

        $this->assertAuthenticatedAs($user);
        $this->assertNotNull($user->fresh()->ultimo_acceso);
    }

    public function test_login_rejects_invalid_credentials(): void
    {
        User::factory()->create([
            'email' => 'admin@isosgroupsac.com',
            'password' => Hash::make('Admin2027!'),
        ]);

        Livewire::test(Login::class)
            ->set('email', 'admin@isosgroupsac.com')
            ->set('password', 'incorrecta')
            ->call('entrar')
            ->assertHasErrors(['email']);

        $this->assertGuest();
    }

    public function test_user_can_logout(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->post('/logout')
            ->assertRedirect(route('login'));

        $this->assertGuest();
    }

    public function test_session_closes_after_inactivity(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->withSession(['ultima_actividad_at' => now()->subMinutes(31)])
            ->get('/dashboard')
            ->assertRedirect(route('login'));

        $this->assertGuest();
    }

    public function test_user_can_change_password(): void
    {
        $user = User::factory()->create(['password' => Hash::make('Actual2027!')]);

        $this->actingAs($user);

        Livewire::test(ChangePassword::class)
            ->set('actual', 'Actual2027!')
            ->set('password', 'Nueva2027!')
            ->set('password_confirmation', 'Nueva2027!')
            ->call('guardar')
            ->assertHasNoErrors();

        $this->assertTrue(Hash::check('Nueva2027!', $user->fresh()->password));
    }

    public function test_change_password_requires_current_password(): void
    {
        $user = User::factory()->create(['password' => Hash::make('Actual2027!')]);

        $this->actingAs($user);

        Livewire::test(ChangePassword::class)
            ->set('actual', 'incorrecta')
            ->set('password', 'Nueva2027!')
            ->set('password_confirmation', 'Nueva2027!')
            ->call('guardar')
            ->assertHasErrors(['actual']);

        $this->assertTrue(Hash::check('Actual2027!', $user->fresh()->password));
    }
}
