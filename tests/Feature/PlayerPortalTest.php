<?php

namespace Tests\Feature;

use App\Models\Athlete;
use App\Models\TestResult;
use App\Models\User;
use Database\Seeders\PlayerSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class PlayerPortalTest extends TestCase
{
    use RefreshDatabase;

    public function test_adding_an_athlete_with_a_phone_creates_a_player_login(): void
    {
        $physio = User::create([
            'nama' => 'Fisioterapis',
            'email' => 'fisio@example.test',
            'password' => 'secret',
            'peran' => 'fisio',
        ]);

        $this->actingAs($physio)
            ->post(route('athletes.store'), [
                'nama' => 'Aldo Pratama',
                'tempat_lahir' => 'Ntt',
                'tanggal_lahir' => '2002-12-25',
                'usia' => 23,
                'jenis_kelamin' => 'M',
                'tinggi_badan' => 160,
                'berat_badan' => 50,
                'no_hp' => '+62 812-3456-7890',
            ])
            ->assertRedirect(route('athletes.index'));

        $athlete = Athlete::where('nama', 'Aldo Pratama')->firstOrFail();
        $player = User::where('atlet_id', $athlete->id)->firstOrFail();

        $this->assertSame('pemain', $player->peran);
        $this->assertSame('081234567890', $player->no_hp);
        $this->assertTrue(Hash::check('081234567890', $player->password));

        $this->post(route('logout'))->assertRedirect(route('login'));
        $this->post(route('login'), [
            'login' => '+62 812-3456-7890',
            'password' => '081234567890',
        ])->assertRedirect(route('player.dashboard'));

        // Kata sandi awal (nomor HP) wajib diganti sebelum membuka halaman lain.
        $this->assertTrue($player->wajib_ganti_sandi);
        $this->get(route('player.tests'))->assertRedirect(route('password.edit'));
        $this->put(route('password.update'), [
            'current_password' => '081234567890',
            'password' => 'RahasiaBaru123',
            'password_confirmation' => 'RahasiaBaru123',
        ])->assertRedirect(route('player.dashboard'));
        $this->assertFalse($player->fresh()->wajib_ganti_sandi);

        $this->get(route('player.tests'))->assertOk();
        $this->get(route('player.profile'))
            ->assertOk()
            ->assertSee('Data Fisik')
            ->assertSee('Tempat, Tanggal Lahir')
            ->assertSee('Ntt')
            ->assertSee('23 tahun')
            ->assertSee('Laki-laki')
            ->assertSee('160,0 cm')
            ->assertSee('50,0 kg')
            ->assertSee('0 tes tercatat')
            ->assertDontSee('Edit Data')
            ->assertDontSee('Hapus');

        $this->put(route('player.profile.update'), [
            'no_hp' => '081398765432',
            'tinggi_badan' => null,
            'berat_badan' => null,
        ])->assertSessionHasNoErrors();

        $this->assertDatabaseHas('atlet', [
            'id' => $athlete->id,
            'no_hp' => '081398765432',
        ]);
        $this->assertDatabaseHas('pengguna', [
            'id' => $player->id,
            'no_hp' => '081398765432',
        ]);

        $this->post(route('logout'));
        $this->post(route('login'), [
            'login' => '081398765432',
            'password' => 'RahasiaBaru123',
        ])->assertRedirect(route('player.dashboard'));
    }

    public function test_player_only_sees_test_results_linked_to_their_athlete_id(): void
    {
        $athlete = Athlete::create(['nama' => 'Pemain Sama']);
        $otherAthlete = Athlete::create(['nama' => 'Pemain Sama']);
        $player = User::create([
            'nama' => $athlete->nama,
            'email' => '081234567890@pemain.footscreen.com',
            'no_hp' => '081234567890',
            'password' => 'secret',
            'peran' => 'pemain',
            'atlet_id' => $athlete->id,
        ]);

        TestResult::create([
            'atlet_id' => $athlete->id,
            'jenis_tes' => 'kecepatan',
            'nama' => $athlete->nama,
            'tanggal_tes' => '2026-11-17 10:00:00',
        ]);
        TestResult::create([
            'atlet_id' => $otherAthlete->id,
            'jenis_tes' => 'kekuatan',
            'nama' => $otherAthlete->nama,
            'tanggal_tes' => '2026-11-17 11:00:00',
        ]);
        TestResult::create([
            'jenis_tes' => 'kelincahan',
            'nama' => $athlete->nama,
            'tanggal_tes' => '2026-11-17 12:00:00',
        ]);

        $this->actingAs($player)
            ->get(route('player.tests'))
            ->assertOk()
            ->assertViewHas('latest', function ($latest) {
                return $latest->has('kecepatan')
                    && !$latest->has('kekuatan')
                    && !$latest->has('kelincahan');
            });
    }

    public function test_unambiguous_legacy_test_results_remain_visible(): void
    {
        $athlete = Athlete::create(['nama' => 'Atlet Lama']);
        $player = User::create([
            'nama' => $athlete->nama,
            'email' => '081234567890@pemain.footscreen.com',
            'no_hp' => '081234567890',
            'password' => 'secret',
            'peran' => 'pemain',
            'atlet_id' => $athlete->id,
        ]);

        TestResult::create([
            'jenis_tes' => 'kecepatan',
            'nama' => $athlete->nama,
            'tanggal_tes' => '2026-11-17 10:00:00',
        ]);

        $this->actingAs($player)
            ->get(route('player.tests'))
            ->assertOk()
            ->assertViewHas('latest', fn($latest) => $latest->has('kecepatan'));
    }

    public function test_player_seeder_creates_logins_for_existing_athletes_with_phones(): void
    {
        $athlete = Athlete::create([
            'nama' => 'Atlet Lama',
            'no_hp' => '+62 812-3456-7890',
        ]);

        $this->seed(PlayerSeeder::class);

        $player = User::where('atlet_id', $athlete->id)->firstOrFail();

        $this->assertSame('pemain', $player->peran);
        $this->assertSame('081234567890', $player->no_hp);
        $this->assertTrue(Hash::check('081234567890', $player->password));
        $this->assertTrue($player->wajib_ganti_sandi);
    }
}
