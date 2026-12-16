<?php

namespace Tests\Feature;

use App\Models\Athlete;
use App\Models\TestResult;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReportFilterTest extends TestCase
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

    public function test_position_and_date_filters_update_rows_summaries_and_export_links(): void
    {
        $date = now()->toDateString();
        $forward = Athlete::create(['nama' => 'Pemain Penyerang', 'posisi' => 'Penyerang']);
        $legacyForward = Athlete::create(['nama' => 'Pemain Striker', 'posisi' => 'Striker']);
        $withoutTest = Athlete::create(['nama' => 'Pemain Tanpa Tes', 'posisi' => 'Penyerang']);
        $midfielder = Athlete::create(['nama' => 'Pemain Gelandang', 'posisi' => 'Gelandang']);

        $this->createResult($forward, 'daya_tahan', 1000, $date . ' 08:00:00');
        $this->createResult($forward, 'daya_tahan', 9000, now()->subDay()->toDateTimeString());
        $this->createResult($legacyForward, 'daya_tahan', 3000, $date . ' 09:00:00');
        $this->createResult($midfielder, 'daya_tahan', 6000, $date . ' 10:00:00');

        $this->get(route('report.index', ['posisi' => 'Penyerang', 'date' => $date]))
            ->assertOk()
            ->assertSee('Pemain Penyerang')
            ->assertSee('Pemain Striker')
            ->assertSee('Pemain Tanpa Tes')
            ->assertDontSee('Pemain Gelandang')
            ->assertSee('2,000m')
            ->assertSee('0/10')
            ->assertSee('value="' . $date . '"', false)
            ->assertSee('href="' . e(route('report.export.pdf', ['posisi' => 'Penyerang', 'date' => $date])) . '"', false)
            ->assertSee('href="' . e(route('report.export.excel', ['posisi' => 'Penyerang', 'date' => $date])) . '"', false);
    }

    public function test_date_filter_without_position_and_empty_position_results_are_supported(): void
    {
        $date = now()->toDateString();
        $goalkeeper = Athlete::create(['nama' => 'Pemain Kiper', 'posisi' => 'Kiper']);
        $this->createResult($goalkeeper, 'kecepatan', null, $date . ' 08:00:00');

        $this->get(route('report.index', ['date' => $date]))
            ->assertOk()
            ->assertSee('Pemain Kiper');

        $this->get(route('report.index', ['posisi' => 'Bek', 'date' => $date]))
            ->assertOk()
            ->assertSee('Tidak ada data untuk filter ini.')
            ->assertSee('Rata-rata Yo-Yo')
            ->assertSee('—');
    }

    private function createResult(Athlete $athlete, string $testType, ?float $distance, string $date): void
    {
        TestResult::create([
            'atlet_id' => $athlete->id,
            'nama' => $athlete->nama,
            'jenis_tes' => $testType,
            'tanggal_tes' => $date,
            'jarak_tempuh' => $distance,
        ]);
    }
}