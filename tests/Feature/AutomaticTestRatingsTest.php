<?php

namespace Tests\Feature;

use App\Models\Athlete;
use App\Models\TestResult;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AutomaticTestRatingsTest extends TestCase
{
    use RefreshDatabase;

    public function test_all_test_ratings_are_derived_from_measurements_on_the_server(): void
    {
        $physio = User::create([
            'nama' => 'Fisioterapis',
            'email' => 'fisio@example.test',
            'password' => 'secret',
            'peran' => 'fisio',
        ]);
        $this->actingAs($physio);

        $putra = Athlete::create(['nama' => 'Atlet Tes', 'jenis_kelamin' => 'M']);
        $putri = Athlete::create(['nama' => 'Atlet Putri', 'jenis_kelamin' => 'F']);
        $common = [
            'atlet_id' => $putra->id,
            'tanggal_tes' => '2026-11-17 10:00:00',
        ];
        $cases = [
            [
                'route' => 'forms.kecepatan.store',
                'data' => ['waktu_tempuh' => 7.0, 'skor' => 1, 'penilaian' => 'Buruk'],
                'expected' => ['skor' => 4, 'penilaian' => 'Baik'],
            ],
            [
                'route' => 'forms.kelincahan.store',
                'data' => [
                    'hexagonal_waktu1' => 11.2, 'hexagonal_waktu2' => 11.2, 'hexagonal_rata_rata' => 99,
                    'hexagonal_penilaian' => 'Rendah', 'illinois_waktu' => 16.1, 'illinois_penilaian' => 'Poor',
                ],
                'expected' => ['hexagonal_rata_rata' => '11.20', 'hexagonal_penilaian' => 'Di Atas Rata-rata', 'illinois_penilaian' => 'Di Atas Rata-rata'],
            ],
            [
                'route' => 'forms.kekuatan.store',
                'data' => [
                    'tekan_tubuh_jumlah' => 30, 'tekan_tubuh_skor' => 1, 'tekan_tubuh_penilaian' => 'Kurang',
                    'duduk_baring_jumlah' => 95, 'duduk_baring_skor' => 1, 'duduk_baring_penilaian' => 'Kurang',
                ],
                'expected' => ['tekan_tubuh_skor' => 4, 'tekan_tubuh_penilaian' => 'Baik', 'duduk_baring_skor' => 5, 'duduk_baring_penilaian' => 'Sangat Baik'],
            ],
            [
                'route' => 'forms.daya_ledak.store',
                'data' => ['hasil_terbaik' => 245, 'penilaian' => 'Sangat Buruk'],
                'expected' => ['penilaian' => 'Baik Sekali'],
            ],
            [
                'route' => 'forms.akurasi.store',
                'data' => [
                    'tendangan1_keterangan' => 'sasaran', 'tendangan2_keterangan' => 'sasaran', 'tendangan3_keterangan' => 'tali',
                    'tendangan1_skor' => 0, 'tendangan2_skor' => 0, 'tendangan3_skor' => 0, 'total_skor' => 0, 'penilaian' => 'Poor',
                ],
                'expected' => ['tendangan1_skor' => '2.0', 'tendangan2_skor' => '2.0', 'tendangan3_skor' => '1.0', 'total_skor' => '5.0', 'penilaian' => 'Sangat Baik'],
            ],
            [
                'route' => 'forms.reaksi.store',
                'data' => ['jarak_jatuh_cm' => 10, 'penilaian' => 'Poor'],
                'expected' => ['penilaian' => 'Di Atas Rata-rata'],
            ],
            [
                'route' => 'forms.koordinasi.store',
                'data' => ['langkah50' => 30, 'langkah50_hasil' => 'normal', 'langkah100' => 44.9, 'langkah100_hasil' => 'abnormal'],
                'expected' => ['langkah50_hasil' => 'Tidak Normal', 'langkah100_hasil' => 'Normal'],
            ],
            [
                'route' => 'forms.kelenturan.store',
                'data' => ['atlet_id' => $putri->id, 'hasil_terbaik' => 31, 'penilaian' => 'Poor'],
                'expected' => ['penilaian' => 'Baik'],
            ],
            [
                'route' => 'forms.keseimbangan.store',
                'data' => [
                    'panjang_tungkai' => 100,
                    'kiri_anterior' => 50, 'kiri_posteromedial' => 60, 'kiri_posterolateral' => 70,
                    'kanan_anterior' => 49, 'kanan_posteromedial' => 61, 'kanan_posterolateral' => 69,
                    'selisih_anterior' => '999', 'standar_anterior' => 'below', 'standar_gabungan' => 'optimal',
                ],
                'expected' => [
                    'selisih_anterior' => '1.0', 'standar_anterior' => 'Optimal',
                    'gabungan_kiri' => '60.0%', 'gabungan_kanan' => '59.7%',
                    'standar_gabungan' => 'Di Bawah Rata-rata', 'penilaian' => 'Di Bawah Rata-rata',
                ],
            ],
        ];

        foreach ($cases as $case) {
            $this->post(route($case['route']), array_merge($common, $case['data']))
                ->assertRedirect();
            $result = TestResult::latest('id')->firstOrFail();
            foreach ($case['expected'] as $field => $expected) {
                $actual = $result->{$field};
                if (is_numeric($expected) && is_numeric($actual)) {
                    $this->assertEqualsWithDelta((float) $expected, (float) $actual, 0.001, "{$case['route']} {$field}");
                } else {
                    $this->assertSame((string) $expected, (string) $actual, "{$case['route']} {$field}");
                }
            }
        }
    }

    public function test_form_rating_fields_are_read_only_and_calculated_fields_are_not_user_editable(): void
    {
        $physio = User::create([
            'nama' => 'Fisioterapis',
            'email' => 'fisio@example.test',
            'password' => 'secret',
            'peran' => 'fisio',
        ]);

        $this->actingAs($physio)
            ->get(route('forms.kecepatan'))
            ->assertOk()
            ->assertSee('id="speedRating"', false)
            ->assertSee('id="speedScore"', false)
            ->assertSee('readonly', false);

        $this->get(route('forms.keseimbangan'))
            ->assertOk()
            ->assertSee('standar_gabungan_display', false)
            ->assertSee('diperbarui otomatis', false);
    }
}
