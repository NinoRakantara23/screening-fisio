<?php

namespace Tests\Feature;

use App\Models\Athlete;
use App\Models\MentalAssessment;
use App\Models\TestResult;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RequiredFieldsTest extends TestCase
{
    use RefreshDatabase;

    private array $identity = [];

    protected function setUp(): void
    {
        parent::setUp();
        $athlete = Athlete::create(['nama' => 'Atlet Tes', 'jenis_kelamin' => 'M']);
        $this->identity = ['atlet_id' => $athlete->id, 'tanggal_tes' => '2026-12-16 10:00:00'];
    }

    public function test_zero_or_empty_measurements_are_not_saved(): void
    {
        $this->actingAs($this->user('fisio'));

        $zeroMeasurements = [
            'daya_tahan' => ['jarak_tempuh' => 0],
            'kecepatan' => ['waktu_tempuh' => 0],
            'kelincahan' => ['hexagonal_waktu1' => 0, 'hexagonal_waktu2' => 0, 'illinois_waktu' => 0],
            'daya_ledak' => ['hasil_terbaik' => 0],
            'reaksi' => ['jarak_jatuh_cm' => 0],
            'keseimbangan' => [
                'panjang_tungkai' => 90, 'kiri_anterior' => 0, 'kiri_posteromedial' => 0, 'kiri_posterolateral' => 0,
                'kanan_anterior' => 0, 'kanan_posteromedial' => 0, 'kanan_posterolateral' => 0,
            ],
        ];

        foreach ($zeroMeasurements as $form => $values) {
            $this->from(route("forms.$form"))
                ->post(route("forms.$form.store"), [...$this->identity, ...$values])
                ->assertRedirect(route("forms.$form"))
                ->assertSessionHasErrors(array_keys(array_diff_key($values, ['panjang_tungkai' => 1])))
                ->assertSessionMissing('success');
            // Kosong sama sekali juga ditolak.
            $this->post(route("forms.$form.store"), $this->identity)->assertSessionHasErrors(array_keys($values));
        }

        $this->assertSame(0, TestResult::count());
    }

    public function test_identity_comes_from_the_athlete_record_and_follows_its_latest_edit(): void
    {
        $this->actingAs($this->user('fisio'));
        $athlete = Athlete::create([
            'nama' => 'Atlet Identitas', 'jenis_kelamin' => 'F', 'posisi' => 'Bek',
            'tanggal_lahir' => '2006-01-01', 'tinggi_badan' => 165, 'berat_badan' => 55, 'no_hp' => '081111',
        ]);
        $post = fn() => $this->post(route('forms.kecepatan.store'), [
            'atlet_id' => $athlete->id, 'tanggal_tes' => '2026-12-16 10:00:00', 'waktu_tempuh' => 8,
            // Isian identitas palsu dari form harus diabaikan.
            'nama' => 'Palsu', 'jenis_kelamin' => 'putra', 'tinggi_badan' => 999,
        ])->assertSessionHasNoErrors();

        $post();
        $first = TestResult::latest('id')->first();
        $this->assertSame(['Atlet Identitas', 'putri', 20, 'Bek', '081111'], [$first->nama, $first->jenis_kelamin, (int) $first->usia, $first->posisi, $first->no_hp]);
        $this->assertEquals(165, $first->tinggi_badan);

        $athlete->update(['tinggi_badan' => 170]);
        $post();
        $this->assertEquals(170, TestResult::latest('id')->value('tinggi_badan'));
        $this->assertEquals(165, $first->fresh()->tinggi_badan, 'riwayat lama tidak berubah');
    }

    public function test_test_requires_a_registered_athlete(): void
    {
        $this->actingAs($this->user('fisio'));

        $this->post(route('forms.daya_tahan.store'), ['tanggal_tes' => '2026-12-16 10:00:00', 'jarak_tempuh' => 800])
            ->assertSessionHasErrors('atlet_id');
        $this->assertSame(0, TestResult::count());
    }

    private function user(string $role): User
    {
        return User::create([
            'nama' => ucfirst($role),
            'email' => "$role@example.test",
            'password' => 'secret',
            'peran' => $role,
        ]);
    }

    public function test_test_forms_without_scores_are_rejected(): void
    {
        $this->actingAs($this->user('fisio'));

        $requiredScores = [
            'kelincahan' => ['hexagonal_waktu1', 'hexagonal_waktu2', 'illinois_waktu'],
            'kekuatan' => ['tekan_tubuh_jumlah', 'duduk_baring_jumlah'],
            'akurasi' => ['tendangan1_keterangan', 'tendangan2_keterangan', 'tendangan3_keterangan'],
            'koordinasi' => ['langkah50', 'langkah100'],
            'keseimbangan' => ['panjang_tungkai', 'kiri_anterior', 'kiri_posteromedial', 'kiri_posterolateral', 'kanan_anterior', 'kanan_posteromedial', 'kanan_posterolateral'],
        ];

        foreach ($requiredScores as $form => $fields) {
            $this->get(route("forms.$form"))->assertSee('wajib diisi');
            $this->post(route("forms.$form.store"), $this->identity)->assertSessionHasErrors($fields);
        }

        $this->assertSame(0, TestResult::count());
    }

    public function test_selected_athlete_name_cannot_be_overridden_by_the_form(): void
    {
        $this->actingAs($this->user('fisio'));
        $athlete = Athlete::create(['nama' => 'Nama Asli', 'jenis_kelamin' => 'putra']);

        $this->post(route('forms.kecepatan.store'), [
            ...$this->identity,
            'atlet_id' => $athlete->id,
            'nama' => 'Nama Diketik Ulang',
            'waktu_tempuh' => 7.1,
        ])->assertSessionHasNoErrors();

        $this->assertSame('Nama Asli', TestResult::latest('id')->value('nama'));
    }

    public function test_athlete_report_history_shows_every_filled_input(): void
    {
        $this->actingAs($this->user('fisio'));
        $athlete = Athlete::create(['nama' => 'Atlet Riwayat', 'jenis_kelamin' => 'putra']);

        $this->post(route('forms.daya_ledak.store'), [
            ...$this->identity,
            'atlet_id' => $athlete->id,
            'vital_nadi' => '72',
            'keluhan' => 'Nyeri lutut kanan',
            'percobaan1' => 180, 'percobaan2' => 195, 'percobaan3' => 188, 'hasil_terbaik' => 195,
        ])->assertSessionHasNoErrors();

        $this->get(route('report.athlete', $athlete->id))
            ->assertOk()
            ->assertSee('Lihat semua isian')
            ->assertSee('Percobaan 1')
            ->assertSee('180 cm')
            ->assertSee('188 cm')
            ->assertSee('72 bpm')
            ->assertSee('Nyeri lutut kanan');
    }

    public function test_mental_assessment_without_scores_is_rejected(): void
    {
        $this->actingAs($this->user('pelatih'));
        $athlete = Athlete::create(['nama' => 'Atlet', 'jenis_kelamin' => 'putra']);

        $this->post(route('mental.store'), [
            'atlet_id' => $athlete->id,
            'tanggal_penilaian' => '2026-12-16 10:00:00',
        ])->assertSessionHasErrors(['kepercayaan_diri', 'konsentrasi', 'kecemasan', 'motivasi', 'semangat_tim', 'penanganan_tekanan']);

        $this->assertSame(0, MentalAssessment::count());
    }
}
