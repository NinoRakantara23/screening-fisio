<?php

namespace Tests\Feature;

use App\Models\Athlete;
use App\Models\TestResult;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Temuan audit: PDF dicari lewat nama, dan akun pemain tertinggal saat atlet dihapus. */
class AthleteRecordsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->actingAs(User::create([
            'nama' => 'Fisio Uji', 'email' => 'fisio@uji.test', 'password' => 'password123', 'peran' => 'fisio',
        ]));
    }

    private function addResult(Athlete $athlete, string $name): void
    {
        TestResult::create([
            'atlet_id' => $athlete->id, 'nama' => $name, 'jenis_tes' => 'daya_tahan',
            'tanggal_tes' => now(), 'jarak_tempuh' => 1200,
        ]);
    }

    public function test_athlete_pdf_uses_the_athlete_id_even_after_rename_or_with_twin_names(): void
    {
        $athlete = Athlete::create(['nama' => 'Budi / Kiper']);
        $this->addResult($athlete, 'Nama Lama');                     // tes tersimpan sebelum nama diganti
        $twin = Athlete::create(['nama' => 'Budi / Kiper']);
        $this->addResult($twin, 'Budi / Kiper');

        $response = $this->get(route('report.export.pdf', ['athlete' => $athlete->id]))->assertOk();

        $this->assertStringContainsString('laporan-screening-budi-kiper.pdf', $response->headers->get('Content-Disposition'));
        $this->assertStringContainsString('href="' . e(route('report.export.pdf', ['athlete' => $athlete->id])) . '"',
            $this->get(route('report.athlete', $athlete->id))->getContent());
    }

    public function test_all_athletes_pdf_downloads_with_results_linked_by_id(): void
    {
        $this->addResult(Athlete::create(['nama' => 'Atlet A']), 'Nama Lain');

        $this->get(route('report.export.pdf'))->assertOk()->assertHeader('Content-Type', 'application/pdf');
    }

    public function test_deleting_an_athlete_removes_the_player_account_so_the_phone_can_be_reused(): void
    {
        $this->post(route('athletes.store'), ['nama' => 'Atlet Hapus', 'no_hp' => '081277770001'])->assertRedirect();
        $athlete = Athlete::where('nama', 'Atlet Hapus')->firstOrFail();
        $this->assertDatabaseHas('pengguna', ['atlet_id' => $athlete->id, 'no_hp' => '081277770001']);

        $this->delete(route('athletes.destroy', $athlete->id))->assertRedirect(route('athletes.index'));
        $this->assertDatabaseMissing('pengguna', ['no_hp' => '081277770001']);

        $this->post(route('athletes.store'), ['nama' => 'Atlet Hapus', 'no_hp' => '081277770001'])
            ->assertSessionHasNoErrors();
        $this->assertDatabaseHas('pengguna', ['no_hp' => '081277770001', 'peran' => 'pemain']);
    }
}
