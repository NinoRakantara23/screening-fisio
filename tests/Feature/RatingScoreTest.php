<?php

namespace Tests\Feature;

use App\Models\Athlete;
use App\Models\TestResult;
use App\Models\User;
use App\Services\TestRatingCalculator;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RatingScoreTest extends TestCase
{
    use RefreshDatabase;

    public function test_every_rating_label_produced_by_the_forms_gets_a_score(): void
    {
        $cases = [
            // [jenis_tes, atribut, skor yang diharapkan]
            ['daya_tahan', ['penilaian' => 'Elite'], 5.0],
            ['daya_tahan', ['penilaian' => 'Very Poor'], 1.0],
            ['kecepatan', ['skor' => 4, 'penilaian' => 'Baik'], 4.0],
            ['kecepatan', ['penilaian' => 'Buruk'], 1.0],
            ['kelincahan', ['hexagonal_penilaian' => 'Diatas Rata-rata', 'illinois_penilaian' => 'Above Average'], 4.0],
            ['kekuatan', ['tekan_tubuh_penilaian' => 'Baik', 'duduk_baring_penilaian' => 'Sangat Baik'], 4.5],
            ['daya_ledak', ['penilaian' => 'Di Atas Rata-rata'], 3.7],
            ['daya_ledak', ['penilaian' => 'Sangat Buruk'], 1.0],
            ['akurasi', ['penilaian' => 'Weak'], 2.0],
            ['reaksi', ['penilaian' => 'Below Average'], 2.0],
            ['kelenturan', ['penilaian' => 'Fair'], 2.0],
            ['koordinasi', ['langkah50_hasil' => 'normal', 'langkah100_hasil' => 'abnormal'], 3.0],
            ['keseimbangan', ['standar_gabungan' => 'optimal'], 5.0],
            ['kecepatan', [], null],
        ];

        foreach ($cases as [$type, $attributes, $expected]) {
            $result = new TestResult(['jenis_tes' => $type] + $attributes);
            $this->assertSame($expected, $result->rating_score, "Skor salah untuk {$type}: " . json_encode($attributes));
        }
    }

    public function test_scored_tests_follow_the_table_ranges_including_boundaries(): void
    {
        $calculator = new TestRatingCalculator();
        $strength = fn(string $gender, ?int $pushups, ?int $situps) => $calculator->apply('kekuatan', [
            'jenis_kelamin' => $gender, 'tekan_tubuh_jumlah' => $pushups, 'duduk_baring_jumlah' => $situps,
        ]);

        // [jenis kelamin, kolom, repetisi, skor, penilaian]
        $cases = [
            ['putra', 'duduk_baring', 1, 1, 'Buruk'],
            ['putra', 'duduk_baring', 10, 1, 'Buruk'],
            ['putra', 'duduk_baring', 29, 1, 'Buruk'],
            ['putra', 'duduk_baring', 30, 2, 'Di Bawah Rata-rata'],
            ['putra', 'duduk_baring', 49, 2, 'Di Bawah Rata-rata'],
            ['putra', 'duduk_baring', 50, 3, 'Rata-rata'],
            ['putra', 'duduk_baring', 69, 3, 'Rata-rata'],
            ['putra', 'duduk_baring', 70, 4, 'Baik'],
            ['putra', 'duduk_baring', 90, 4, 'Baik'],
            ['putra', 'duduk_baring', 91, 5, 'Sangat Baik'],
            ['putra', 'duduk_baring', 92, 5, 'Sangat Baik'],
            ['putri', 'duduk_baring', 28, 1, 'Buruk'],
            ['putri', 'duduk_baring', 29, 2, 'Di Bawah Rata-rata'],
            ['putri', 'duduk_baring', 48, 3, 'Rata-rata'],
            ['putri', 'duduk_baring', 69, 4, 'Baik'],
            ['putri', 'duduk_baring', 88, 4, 'Baik'],
            ['putri', 'duduk_baring', 89, 5, 'Sangat Baik'],
            ['putra', 'tekan_tubuh', 0, 1, 'Buruk'],
            ['putra', 'tekan_tubuh', 11, 1, 'Buruk'],
            ['putra', 'tekan_tubuh', 12, 2, 'Di Bawah Rata-rata'],
            ['putra', 'tekan_tubuh', 19, 2, 'Di Bawah Rata-rata'],
            ['putra', 'tekan_tubuh', 20, 3, 'Rata-rata'],
            ['putra', 'tekan_tubuh', 29, 4, 'Baik'],
            ['putra', 'tekan_tubuh', 37, 4, 'Baik'],
            ['putra', 'tekan_tubuh', 38, 5, 'Sangat Baik'],
            ['putri', 'tekan_tubuh', 4, 1, 'Buruk'],
            ['putri', 'tekan_tubuh', 5, 2, 'Di Bawah Rata-rata'],
            ['putri', 'tekan_tubuh', 10, 3, 'Rata-rata'],
            ['putri', 'tekan_tubuh', 16, 4, 'Baik'],
            ['putri', 'tekan_tubuh', 21, 5, 'Sangat Baik'],
        ];
        foreach ($cases as [$gender, $exercise, $count, $score, $label]) {
            $result = $strength($gender, $exercise === 'tekan_tubuh' ? $count : null, $exercise === 'duduk_baring' ? $count : null);
            $this->assertSame([$score, $label], [$result["{$exercise}_skor"], $result["{$exercise}_penilaian"]], "$exercise $gender $count");
        }

        // Kecepatan (detik, makin kecil makin baik).
        $speed = [
            ['putra', 6.7, 5, 'Sangat Baik'], ['putra', 6.8, 4, 'Baik'], ['putra', 7.6, 4, 'Baik'],
            ['putra', 7.7, 3, 'Rata-rata'], ['putra', 8.7, 3, 'Rata-rata'], ['putra', 8.8, 2, 'Di Bawah Rata-rata'],
            ['putra', 10.3, 2, 'Di Bawah Rata-rata'], ['putra', 10.4, 1, 'Buruk'],
            ['putri', 7.7, 5, 'Sangat Baik'], ['putri', 7.8, 4, 'Baik'], ['putri', 9.9, 3, 'Rata-rata'],
            ['putri', 11.9, 2, 'Di Bawah Rata-rata'], ['putri', 12.0, 1, 'Buruk'],
        ];
        foreach ($speed as [$gender, $seconds, $score, $label]) {
            $result = $calculator->apply('kecepatan', ['jenis_kelamin' => $gender, 'waktu_tempuh' => $seconds]);
            $this->assertSame([$score, $label], [$result['skor'], $result['penilaian']], "kecepatan $gender $seconds");
        }
    }

    public function test_multi_level_tests_follow_the_table_ranges_including_boundaries(): void
    {
        $calculator = new TestRatingCalculator();
        $rate = fn(string $type, array $data) => $calculator->apply($type, $data);

        $power = [
            ['putra', 251, 'Luar Biasa'], ['putra', 250, 'Baik Sekali'], ['putra', 241, 'Baik Sekali'],
            ['putra', 240, 'Di Atas Rata-rata'], ['putra', 231, 'Di Atas Rata-rata'], ['putra', 230, 'Rata-rata'],
            ['putra', 221, 'Rata-rata'], ['putra', 220, 'Di Bawah Rata-rata'], ['putra', 211, 'Di Bawah Rata-rata'],
            ['putra', 210, 'Buruk'], ['putra', 191, 'Buruk'], ['putra', 190, 'Sangat Buruk'],
            ['putri', 201, 'Luar Biasa'], ['putri', 200, 'Baik Sekali'], ['putri', 141, 'Buruk'], ['putri', 140, 'Sangat Buruk'],
        ];
        foreach ($power as [$gender, $cm, $label]) {
            $this->assertSame($label, $rate('daya_ledak', ['jenis_kelamin' => $gender, 'hasil_terbaik' => $cm])['penilaian'], "daya_ledak $gender $cm");
        }

        $flexibility = [
            ['putra', 35.01, 'Sangat Baik'], ['putra', 35, 'Baik'], ['putra', 32.51, 'Baik'], ['putra', 32.5, 'Rata-rata'],
            ['putra', 29.51, 'Rata-rata'], ['putra', 29.5, 'Cukup'], ['putra', 26.5, 'Cukup'], ['putra', 26.49, 'Buruk'],
            ['putri', 32.01, 'Sangat Baik'], ['putri', 32, 'Baik'], ['putri', 30.5, 'Rata-rata'], ['putri', 26.5, 'Cukup'],
            ['putri', 24.25, 'Cukup'], ['putri', 24.24, 'Buruk'],
        ];
        foreach ($flexibility as [$gender, $cm, $label]) {
            $this->assertSame($label, $rate('kelenturan', ['jenis_kelamin' => $gender, 'hasil_terbaik' => $cm])['penilaian'], "kelenturan $gender $cm");
        }

        foreach ([[7.4, 'Sangat Baik'], [7.5, 'Di Atas Rata-rata'], [15.9, 'Di Atas Rata-rata'], [16, 'Rata-rata'],
                     [20.4, 'Rata-rata'], [20.5, 'Di Bawah Rata-rata'], [28, 'Di Bawah Rata-rata'], [28.1, 'Buruk']] as [$cm, $label]) {
            $this->assertSame($label, $rate('reaksi', ['jarak_jatuh_cm' => $cm])['penilaian'], "reaksi $cm");
        }

        $agility = fn(string $gender, float $hex, float $illinois) => $rate('kelincahan', [
            'jenis_kelamin' => $gender, 'hexagonal_waktu1' => $hex, 'hexagonal_waktu2' => $hex, 'illinois_waktu' => $illinois,
        ]);
        foreach ([[11.1, 15.1, 'Luar Biasa', 'Sangat Baik'], [11.2, 15.2, 'Di Atas Rata-rata', 'Di Atas Rata-rata'],
                     [13.3, 16.1, 'Di Atas Rata-rata', 'Di Atas Rata-rata'], [13.4, 16.2, 'Rata-rata', 'Rata-rata'],
                     [15.5, 18.1, 'Rata-rata', 'Rata-rata'], [15.6, 18.2, 'Di Bawah Rata-rata', 'Di Bawah Rata-rata'],
                     [17.8, 18.3, 'Di Bawah Rata-rata', 'Buruk'], [17.9, 19, 'Rendah', 'Buruk']] as [$hex, $ill, $hexLabel, $illLabel]) {
            $result = $agility('putra', $hex, $ill);
            $this->assertSame([$hexLabel, $illLabel], [$result['hexagonal_penilaian'], $result['illinois_penilaian']], "kelincahan putra $hex / $ill");
        }
        $result = $agility('putri', 12.2, 17.0);
        $this->assertSame(['Di Atas Rata-rata', 'Di Atas Rata-rata'], [$result['hexagonal_penilaian'], $result['illinois_penilaian']]);

        foreach ([[2401, 'Elit'], [2400, 'Sangat Baik'], [2000, 'Sangat Baik'], [1999, 'Baik'], [519, 'Sangat Buruk']] as [$m, $label]) {
            $this->assertSame($label, $rate('daya_tahan', ['jarak_tempuh' => $m])['penilaian'], "daya_tahan $m");
        }
    }

    public function test_every_standard_table_row_is_reached_exactly_at_its_boundaries(): void
    {
        $calculator = new TestRatingCalculator();

        foreach (config('norma_tes') as $norm => $table) {
            $rows = $table['baris'];
            foreach (['putra', 'putri'] as $gender) {
                foreach ($rows as $i => $row) {
                    if (!isset($row['batas'])) {
                        continue;
                    }
                    [$op, $limit] = $row['batas'][$gender] ?? $row['batas']['semua'];
                    // Nilai tepat di batas (>= / <=) atau sedikit melewatinya (> / <) masuk baris ini…
                    $inside = match ($op) { '>=', '<=' => $limit, '>' => $limit + 0.01, '<' => $limit - 0.01 };
                    // …dan nilai tepat di luar batas jatuh ke baris berikutnya.
                    $outside = match ($op) { '>' => $limit, '<' => $limit, '>=' => $limit - 0.01, '<=' => $limit + 0.01 };
                    $this->assertSame($row['penilaian'], $calculator->row($norm, $inside, $gender)['penilaian'], "$norm $gender $inside");
                    $this->assertNotSame($row['penilaian'], $calculator->row($norm, $outside, $gender)['penilaian'], "$norm $gender $outside");
                    if (isset($row['skor'])) {
                        $this->assertSame($row['skor'], $calculator->row($norm, $inside, $gender)['skor']);
                    }
                }
            }
            // Baris terakhir menampung semua nilai sisanya (di luar rentang terendah tabel).
            $this->assertArrayNotHasKey('batas', end($rows), "$norm harus diakhiri baris tanpa batas");
        }
    }

    public function test_every_form_shows_its_own_standard_table_and_previews_from_it(): void
    {
        $this->actingAs(User::create(['nama' => 'Fisio', 'email' => 'f@example.test', 'password' => 'secret', 'peran' => 'fisio']));
        $forms = [
            'daya_tahan' => ['daya_tahan'], 'kecepatan' => ['kecepatan'],
            'kelincahan' => ['kelincahan_hexagonal', 'kelincahan_illinois'],
            'kekuatan' => ['kekuatan_tekan_tubuh', 'kekuatan_duduk_baring'], 'daya_ledak' => ['daya_ledak'],
            'akurasi' => ['akurasi'], 'reaksi' => ['reaksi'], 'koordinasi' => ['koordinasi_langkah50', 'koordinasi_langkah100'],
            'kelenturan' => ['kelenturan'], 'keseimbangan' => ['keseimbangan_selisih', 'keseimbangan_gabungan'],
        ];

        foreach ($forms as $form => $norms) {
            $page = $this->get(route("forms.$form"))->assertOk();
            foreach ($norms as $norm) {
                $rows = config("norma_tes.$norm.baris");
                $page->assertSeeInOrder(array_column($rows, 'penilaian'))
                    ->assertSee(json_encode(config("norma_tes.$norm"), 15), false); // @json: data pratinjau = data tabel
                // Fukuda hanya menampilkan batas normal di tabel isiannya.
                foreach (str_starts_with($norm, 'koordinasi') ? [$rows[0]] : $rows as $row) {
                    $page->assertSee($row['teks'][0]);
                }
            }
        }
    }

    public function test_player_grade_uses_the_same_scale_as_the_physio_page(): void
    {
        $athlete = Athlete::create(['nama' => 'Atlet Elit']);
        $player = User::create([
            'nama' => $athlete->nama,
            'email' => 'elit@example.test',
            'password' => 'secret',
            'peran' => 'pemain',
            'atlet_id' => $athlete->id,
        ]);

        // Label-label ini dulu tidak dikenali di halaman pemain, sehingga grade kosong.
        TestResult::create(['atlet_id' => $athlete->id, 'nama' => $athlete->nama, 'jenis_tes' => 'daya_tahan', 'penilaian' => 'Elite', 'tanggal_tes' => now()]);
        TestResult::create(['atlet_id' => $athlete->id, 'nama' => $athlete->nama, 'jenis_tes' => 'daya_ledak', 'penilaian' => 'Luar Biasa', 'tanggal_tes' => now()]);

        $this->actingAs($player)
            ->get(route('player.dashboard'))
            ->assertOk()
            ->assertViewHas('grade', 'A')
            ->assertViewHas('progress', fn($progress) => $progress['daya_tahan']['percent'] === 100
                && $progress['daya_ledak']['percent'] === 100);
    }
}
