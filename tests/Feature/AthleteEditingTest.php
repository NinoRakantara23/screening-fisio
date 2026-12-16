<?php

namespace Tests\Feature;

use App\Models\Athlete;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AthleteEditingTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->actingAs(User::create([
            'nama' => 'Fisioterapis Test',
            'email' => 'fisio@example.test',
            'password' => 'password',
            'peran' => 'fisio',
        ]));
    }

    public function test_edit_page_shows_current_athlete_data(): void
    {
        $athlete = Athlete::create([
            'nama' => 'Pemain Awal',
            'posisi' => 'Striker',
            'jenis_kelamin' => 'M',
            'tempat_lahir' => 'Bandung',
            'tanggal_lahir' => '2000-05-10',
            'usia' => 26,
        ]);

        $this->get(route('athletes.edit', $athlete))
            ->assertOk()
            ->assertSee('value="Pemain Awal"', false)
            ->assertSee('value="Bandung"', false)
            ->assertSee('name="_method" value="PUT"', false);

        $this->get(route('athletes.index'))
            ->assertOk()
            ->assertSee('href="' . route('athletes.edit', $athlete) . '"', false);
    }

    public function test_athlete_can_be_updated_and_redirects_to_detail(): void
    {
        $athlete = Athlete::create([
            'nama' => 'Pemain Awal',
            'posisi' => 'Striker',
        ]);

        $this->put(route('athletes.update', $athlete), [
            'nama' => 'Pemain Baru',
            'posisi' => 'Gelandang',
            'jenis_kelamin' => 'F',
            'tempat_lahir' => 'Jakarta',
            'tanggal_lahir' => '2001-04-12',
            'usia' => 25,
            'tinggi_badan' => 170.5,
            'berat_badan' => 62.3,
            'no_hp' => '081234567890',
        ])
            ->assertRedirect(route('athletes.show', $athlete))
            ->assertSessionHas('success', 'Data atlet berhasil diperbarui');

        $this->assertDatabaseHas('atlet', [
            'id' => $athlete->id,
            'nama' => 'Pemain Baru',
            'posisi' => 'Gelandang',
            'jenis_kelamin' => 'F',
            'tempat_lahir' => 'Jakarta',
            'tanggal_lahir' => '2001-04-12',
            'usia' => 25,
            'tinggi_badan' => 170.5,
            'berat_badan' => 62.3,
            'no_hp' => '081234567890',
        ]);

        $this->get(route('athletes.show', $athlete))
            ->assertOk()
            ->assertSee('Data atlet berhasil diperbarui')
            ->assertSee('Pemain Baru')
            ->assertSee('Perempuan')
            ->assertSee('Jakarta')
            ->assertSee('href="' . route('athletes.edit', $athlete) . '"', false);
    }

    public function test_invalid_athlete_update_returns_to_edit_with_errors_and_input(): void
    {
        $athlete = Athlete::create([
            'nama' => 'Pemain Awal',
            'posisi' => 'Striker',
        ]);

        $this->from(route('athletes.edit', $athlete))
            ->put(route('athletes.update', $athlete), [
                'nama' => '',
                'posisi' => 'Gelandang',
                'no_hp' => '081234567890',
            ])
            ->assertRedirect(route('athletes.edit', $athlete))
            ->assertSessionHasErrors('nama')
            ->assertSessionHas('_old_input.no_hp', '081234567890');
    }

    public function test_athlete_validation_uses_the_custom_indonesian_messages(): void
    {
        $athlete = Athlete::create(['nama' => 'Pemain', 'posisi' => 'Striker']);

        $this->put(route('athletes.update', $athlete), [
            'nama' => '', 'posisi' => '', 'usia' => 'abc', 'tinggi_badan' => -1,
            'berat_badan' => 'x', 'no_hp' => 'nomor!', 'jenis_kelamin' => 'X',
        ])->assertSessionHasErrors([
            'nama' => 'Nama lengkap wajib diisi.',
            'posisi' => 'Posisi wajib dipilih.',
            'usia' => 'Usia harus berupa angka bulat.',
            'tinggi_badan' => 'Tinggi badan tidak boleh kurang dari 0.',
            'berat_badan' => 'Berat badan harus berupa angka.',
            'no_hp' => 'Format nomor HP tidak valid.',
            'jenis_kelamin' => 'Jenis Kelamin yang dipilih tidak valid.',
        ]);

        $this->post(route('athletes.store'), ['nama' => '', 'no_hp' => 'nomor!'])
            ->assertSessionHasErrors(['nama' => 'Nama lengkap wajib diisi.', 'no_hp' => 'Format nomor HP tidak valid.']);
    }
}