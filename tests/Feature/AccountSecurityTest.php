<?php

namespace Tests\Feature;

use App\Models\Athlete;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AccountSecurityTest extends TestCase
{
    use RefreshDatabase;

    private function player(array $attributes = []): User
    {
        $athlete = Athlete::create(['name' => 'Pemain Uji', 'phone' => '081234567890']);

        return User::create($attributes + [
            'name' => $athlete->name,
            'email' => '081234567890@pemain.footscreen.com',
            'phone' => '081234567890',
            'password' => '081234567890',
            'role' => 'pemain',
            'athlete_id' => $athlete->id,
            'must_change_password' => true,
        ]);
    }

    public function test_user_with_initial_password_is_forced_to_change_it(): void
    {
        $player = $this->player();

        $this->actingAs($player)->get(route('player.dashboard'))->assertRedirect(route('password.edit'));
        $this->get(route('password.edit'))->assertOk()->assertSee('kata sandi awal');
        $this->post(route('logout'))->assertRedirect(route('login'));
    }

    public function test_new_password_is_validated(): void
    {
        $player = $this->player();
        $this->actingAs($player);

        $this->put(route('password.update'), [
            'current_password' => 'salah',
            'password' => 'RahasiaBaru123',
            'password_confirmation' => 'RahasiaBaru123',
        ])->assertSessionHasErrors('current_password');

        $this->put(route('password.update'), [
            'current_password' => '081234567890',
            'password' => 'pendek1',
            'password_confirmation' => 'pendek1',
        ])->assertSessionHasErrors('password');

        $this->put(route('password.update'), [
            'current_password' => '081234567890',
            'password' => 'RahasiaBaru123',
            'password_confirmation' => 'BerbedaBaru123',
        ])->assertSessionHasErrors('password');

        $this->assertTrue($player->fresh()->must_change_password);
    }

    public function test_staff_can_change_their_own_password(): void
    {
        $physio = User::create([
            'name' => 'Fisio',
            'email' => 'fisio@example.test',
            'password' => 'password123',
            'role' => 'fisio',
        ]);

        $this->actingAs($physio)->put(route('password.update'), [
            'current_password' => 'password123',
            'password' => 'RahasiaBaru123',
            'password_confirmation' => 'RahasiaBaru123',
        ])->assertRedirect(route('tests.index'));

        $this->assertTrue(Hash::check('RahasiaBaru123', $physio->fresh()->password));
    }

    public function test_physio_can_reset_a_player_password_to_their_phone(): void
    {
        $player = $this->player(['password' => 'KataSandiLupa1', 'must_change_password' => false]);
        $physio = User::create([
            'name' => 'Fisio',
            'email' => 'fisio@example.test',
            'password' => 'password123',
            'role' => 'fisio',
        ]);

        $this->actingAs($physio)
            ->get(route('athletes.edit', $player->athlete_id))
            ->assertOk()
            ->assertSee('Reset Kata Sandi ke Nomor HP');

        $this->post(route('athletes.reset-password', $player->athlete_id))
            ->assertSessionHas('success');

        $player->refresh();
        $this->assertTrue(Hash::check('081234567890', $player->password));
        $this->assertTrue($player->must_change_password);
    }

    public function test_coach_cannot_reset_player_passwords(): void
    {
        $player = $this->player();
        $coach = User::create([
            'name' => 'Pelatih',
            'email' => 'pelatih@example.test',
            'password' => 'password123',
            'role' => 'pelatih',
        ]);

        $this->actingAs($coach)
            ->post(route('athletes.reset-password', $player->athlete_id))
            ->assertForbidden();
    }

    public function test_home_page_redirects_logged_in_users_without_logging_them_out(): void
    {
        $coach = User::create([
            'name' => 'Pelatih',
            'email' => 'pelatih@example.test',
            'password' => 'password123',
            'role' => 'pelatih',
        ]);

        $this->actingAs($coach)->get('/')->assertRedirect(route('mental.index'));
        $this->assertAuthenticatedAs($coach);
    }
}
