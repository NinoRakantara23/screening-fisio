<?php

namespace Database\Seeders;

use App\Models\Athlete;
use App\Models\MentalAssessment;
use App\Models\TaktikAssessment;
use App\Models\TestResult;
use App\Models\User;
use App\Services\TestRatingCalculator;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Data contoh untuk demo: 10 atlet, 3 sesi screening (10 tes per sesi), serta assessment
 * mental & taktik. Rating dihitung oleh TestRatingCalculator, sama seperti saat fisio mengisi form.
 *
 * Angka acak memakai seed tetap, jadi `php artisan migrate:fresh --seed` selalu menghasilkan data yang sama.
 * Nomor HP memakai pola 0812000001xx dan bukan nomor sungguhan.
 */
class DemoSeeder extends Seeder
{
    /**
     * Profil atlet demo. 'q' = tingkat kemampuan 0 (lemah) s/d 1 (sangat baik), menentukan hasil tes.
     * Ahmad Rizki sengaja tanpa nomor HP: ia terhubung ke akun demo pemain@footscreen.com.
     */
    private const ATHLETES = [
        ['nama' => 'Ahmad Rizki', 'tempat_lahir' => 'Bandung', 'tanggal_lahir' => '2004-03-14', 'jenis_kelamin' => 'M', 'posisi' => 'Penyerang', 'tinggi_badan' => 175, 'berat_badan' => 68, 'no_hp' => null, 'q' => 0.78],
        ['nama' => 'Budi Santoso', 'tempat_lahir' => 'Surabaya', 'tanggal_lahir' => '2006-07-02', 'jenis_kelamin' => 'M', 'posisi' => 'Gelandang', 'tinggi_badan' => 172, 'berat_badan' => 65, 'no_hp' => '081200000102', 'q' => 0.62],
        ['nama' => 'Candra Putra', 'tempat_lahir' => 'Medan', 'tanggal_lahir' => '2002-11-20', 'jenis_kelamin' => 'M', 'posisi' => 'Bek', 'tinggi_badan' => 180, 'berat_badan' => 72, 'no_hp' => '081200000103', 'q' => 0.55],
        ['nama' => 'Deni Kurniawan', 'tempat_lahir' => 'Malang', 'tanggal_lahir' => '2003-01-09', 'jenis_kelamin' => 'M', 'posisi' => 'Kiper', 'tinggi_badan' => 183, 'berat_badan' => 80, 'no_hp' => '081200000104', 'q' => 0.45],
        ['nama' => 'Eko Prasetyo', 'tempat_lahir' => 'Semarang', 'tanggal_lahir' => '2005-05-27', 'jenis_kelamin' => 'M', 'posisi' => 'Penyerang', 'tinggi_badan' => 170, 'berat_badan' => 63, 'no_hp' => '081200000105', 'q' => 0.85],
        ['nama' => 'Fajar Nugroho', 'tempat_lahir' => 'Yogyakarta', 'tanggal_lahir' => '2005-09-18', 'jenis_kelamin' => 'M', 'posisi' => 'Gelandang', 'tinggi_badan' => 174, 'berat_badan' => 66, 'no_hp' => '081200000106', 'q' => 0.35],
        ['nama' => 'Gilang Ramadhan', 'tempat_lahir' => 'Makassar', 'tanggal_lahir' => '2004-12-01', 'jenis_kelamin' => 'M', 'posisi' => 'Bek', 'tinggi_badan' => 178, 'berat_badan' => 74, 'no_hp' => null, 'q' => 0.68],
        ['nama' => 'Hendra Wijaya', 'tempat_lahir' => 'Palembang', 'tanggal_lahir' => '2003-06-23', 'jenis_kelamin' => 'M', 'posisi' => 'Bek', 'tinggi_badan' => 181, 'berat_badan' => 76, 'no_hp' => null, 'q' => 0.25],
        ['nama' => 'Intan Permata', 'tempat_lahir' => 'Bogor', 'tanggal_lahir' => '2006-02-11', 'jenis_kelamin' => 'F', 'posisi' => 'Gelandang', 'tinggi_badan' => 162, 'berat_badan' => 52, 'no_hp' => '081200000109', 'q' => 0.72],
        ['nama' => 'Jihan Aulia', 'tempat_lahir' => 'Denpasar', 'tanggal_lahir' => '2005-08-30', 'jenis_kelamin' => 'F', 'posisi' => 'Penyerang', 'tinggi_badan' => 160, 'berat_badan' => 50, 'no_hp' => null, 'q' => 0.5],
    ];

    /** Rentang hasil ukur [terburuk, terbaik] per jenis kelamin (putra / putri). */
    private const RANGES = [
        'jarak_tempuh' => ['putra' => [800, 2600], 'putri' => [600, 2000]],      // Yo-Yo, meter
        'sprint' => ['putra' => [9.6, 6.3], 'putri' => [10.8, 7.3]],         // 50 m, detik
        'hex' => ['putra' => [17.5, 10.8], 'putri' => [20.0, 11.8]],         // detik
        'illinois' => ['putra' => [18.9, 14.8], 'putri' => [22.5, 16.8]],    // detik
        'pushup' => ['putra' => [14, 42], 'putri' => [7, 23]],               // kali
        'situp' => ['putra' => [35, 95], 'putri' => [32, 90]],               // kali
        'jump' => ['putra' => [185, 260], 'putri' => [140, 205]],            // cm
        'reaksi' => ['putra' => [30, 6], 'putri' => [30, 6]],              // cm
        'langkah50' => ['putra' => [42, 8], 'putri' => [42, 8]],               // derajat
        'langkah100' => ['putra' => [62, 18], 'putri' => [62, 18]],            // derajat
        'ankle' => ['putra' => [24, 37], 'putri' => [22, 34]],               // cm
        'reach' => ['putra' => [0.80, 1.02], 'putri' => [0.80, 1.02]],       // rasio jangkauan / panjang tungkai
    ];

    /** Bulan sebelum hari ini untuk tiap sesi screening; hasil membaik sedikit tiap sesi. */
    private const SESSIONS_MONTHS_AGO = [4, 2, 0];

    public function __construct(private TestRatingCalculator $calculator)
    {
    }

    public function run(): void
    {
        if (TestResult::exists() || MentalAssessment::exists() || TaktikAssessment::exists()) {
            $this->command->warn('DemoSeeder dilewati: sudah ada data tes/assessment. Jalankan `php artisan migrate:fresh --seed` untuk data demo bersih.');
            return;
        }

        $physio = User::where('peran', 'fisio')->first();
        $coach = User::where('peran', 'pelatih')->first();
        mt_srand(2026);

        // unguarded: agar created_at bisa diisi tanggal tes, bukan hari ini (dipakai statistik "hari ini" di dashboard)
        Model::unguarded(fn() => DB::transaction(function () use ($physio, $coach) {
            foreach (self::ATHLETES as $profile) {
                $quality = $profile['q'];
                unset($profile['q']);

                $profile['usia'] = CarbonImmutable::parse($profile['tanggal_lahir'])->age;
                $athlete = Athlete::updateOrCreate(['nama' => $profile['nama']], $profile);

                foreach (self::SESSIONS_MONTHS_AGO as $session => $monthsAgo) {
                    $date = CarbonImmutable::today()->subMonths($monthsAgo)->subDays(3)->setTime(8, 0);
                    $sessionQuality = $quality + $session * 0.06;

                    foreach (TestRatingCalculator::TYPES as $index => $type) {
                        $this->createTestResult($athlete, $physio, $type, $date->addMinutes($index * 20), $sessionQuality);
                    }
                }

                foreach ([2, 0] as $assessmentIndex => $monthsAgo) {
                    $date = CarbonImmutable::today()->subMonths($monthsAgo)->subDays(1)->setTime(16, 0);
                    $assessmentQuality = $quality + $assessmentIndex * 0.06;
                    $this->createMentalAssessment($athlete, $coach, $date, $assessmentQuality);
                    $this->createTaktikAssessment($athlete, $coach, $date->addMinutes(30), $assessmentQuality);
                }
            }
        }));

        $this->command->info('🧪 Data demo: ' . count(self::ATHLETES) . ' atlet, ' . TestResult::count() . ' hasil tes, '
            . MentalAssessment::count() . ' assessment mental, ' . TaktikAssessment::count() . ' assessment taktik.');
    }

    private function createTestResult(Athlete $athlete, ?User $physio, string $type, CarbonImmutable $date, float $quality): void
    {
        $gender = $athlete->jenis_kelamin === 'F' ? 'putri' : 'putra';
        $measure = fn(string $key, int $decimals = 1) => $this->measure($key, $gender, $quality, $decimals);

        $data = match ($type) {
            'daya_tahan' => ['jarak_tempuh' => round($measure('jarak_tempuh', 0) / 40) * 40],
            'kecepatan' => ['waktu_tempuh' => $measure('sprint', 2)],
            'kelincahan' => [
                'hexagonal_waktu1' => $hex = $measure('hex', 2),
                'hexagonal_waktu2' => round($hex + $this->noise(0.4), 2),
                'illinois_waktu' => $measure('illinois', 2),
            ],
            'kekuatan' => ['tekan_tubuh_jumlah' => (int) $measure('pushup', 0), 'duduk_baring_jumlah' => (int) $measure('situp', 0)],
            'daya_ledak', 'kelenturan' => $this->threeTries($measure($type === 'daya_ledak' ? 'jump' : 'ankle', 1)),
            'akurasi' => $this->shots($quality),
            'reaksi' => ['jarak_jatuh_cm' => $measure('reaksi', 1)],
            'koordinasi' => $this->steps($measure('langkah50', 0), $measure('langkah100', 0)),
            'keseimbangan' => $this->reaches($athlete, $quality),
        };

        $data = $this->calculator->apply($type, $data + ['jenis_kelamin' => $gender]);
        $score = (new TestResult(['jenis_tes' => $type] + $data))->rating_score;

        TestResult::create($data + [
            'pengguna_id' => $physio?->id,
            'atlet_id' => $athlete->id,
            'jenis_tes' => $type,
            'nama' => $athlete->nama,
            'usia' => $athlete->usia,
            'posisi' => $athlete->posisi,
            'tinggi_badan' => $athlete->tinggi_badan,
            'berat_badan' => $athlete->berat_badan,
            'no_hp' => $athlete->no_hp,
            'tanggal_tes' => $date,
            'created_at' => $date,
            'updated_at' => $date,
            'vital_td' => (110 + mt_rand(0, 20)) . '/' . (70 + mt_rand(0, 10)),
            'vital_suhu' => number_format(36.3 + mt_rand(0, 6) / 10, 1),
            'vital_nadi' => (string) mt_rand(62, 84),
            'vital_respirasi' => (string) mt_rand(14, 20),
            'keluhan' => $quality < 0.4 && $type === 'daya_tahan' ? 'Nyeri ringan pada lutut kanan setelah latihan.' : null,
            'kesimpulan' => match (true) {
                $score === null => null,
                $score >= 4 => 'Hasil sangat baik. Pertahankan program latihan saat ini.',
                $score >= 3 => 'Hasil cukup. Tingkatkan intensitas latihan secara bertahap.',
                default => 'Hasil di bawah standar. Perlu program latihan khusus dan evaluasi ulang.',
            },
        ]);
    }

    /** Nilai antara terburuk dan terbaik sesuai kualitas, ditambah sedikit variasi acak. */
    private function measure(string $key, string $gender, float $quality, int $decimals): float
    {
        [$worst, $best] = self::RANGES[$key][$gender];
        $quality = max(0.0, min(1.0, $quality + $this->noise(0.08)));

        return round($worst + ($best - $worst) * $quality, $decimals);
    }

    private function noise(float $spread): float
    {
        return (mt_rand(-1000, 1000) / 1000) * $spread;
    }

    private function threeTries(float $best): array
    {
        $tries = [round($best - mt_rand(2, 9), 1), $best, round($best - mt_rand(1, 6), 1)];
        shuffle($tries);

        return ['percobaan1' => $tries[0], 'percobaan2' => $tries[1], 'percobaan3' => $tries[2], 'hasil_terbaik' => $best];
    }

    private function shots(float $quality): array
    {
        $data = [];
        foreach ([1, 2, 3] as $attempt) {
            $roll = mt_rand(0, 100) / 100;
            $data['tendangan' . $attempt . '_keterangan'] = match (true) {
                $roll < $quality => 'sasaran',
                $roll < $quality + 0.25 => 'tali',
                default => 'gagal',
            };
            $data['tendangan' . $attempt . '_waktu'] = round(1.0 + mt_rand(0, 150) / 100, 2);
        }

        return $data;
    }

    private function steps(float $langkah50, float $langkah100): array
    {
        return [
            'langkah50' => $langkah50,
            'langkah100' => $langkah100,
            'arah_putaran' => $langkah100 < 45
                ? 'Tidak ada rotasi signifikan'
                : (mt_rand(0, 1) ? 'Kanan' : 'Kiri'),
        ];
    }

    private function reaches(Athlete $athlete, float $quality): array
    {
        $legLength = round($athlete->tinggi_badan * 0.53, 1);
        $ratio = $this->measure('reach', 'putra', $quality, 3);
        $asymmetry = $quality >= 0.5 ? 1.5 : 5.5; // selisih kiri-kanan (cm)
        $data = ['panjang_tungkai' => $legLength];

        // Proporsi khas Y-Balance: anterior lebih pendek dari posteromedial & posterolateral.
        foreach (['anterior' => 0.70, 'posteromedial' => 1.15, 'posterolateral' => 1.10] as $direction => $factor) {
            $reach = $legLength * $ratio * $factor;
            $data['kiri_' . $direction] = round($reach + $this->noise(1), 1);
            $data['kanan_' . $direction] = round($reach - $asymmetry + $this->noise(1), 1);
        }

        return $data;
    }

    private function createMentalAssessment(Athlete $athlete, ?User $coach, CarbonImmutable $date, float $quality): void
    {
        $scores = $this->scores(array_keys(MentalAssessment::getCategories()), $quality);
        $average = array_sum($scores) / count($scores);

        MentalAssessment::create($scores + [
            'pengguna_id' => $coach?->id,
            'atlet_id' => $athlete->id,
            'nama' => $athlete->nama,
            'tanggal_penilaian' => $date,
            'created_at' => $date,
            'updated_at' => $date,
            'konsentrasi_catatan' => $scores['konsentrasi'] <= 2 ? 'Mudah kehilangan fokus di babak kedua.' : null,
            'kecemasan_catatan' => $scores['kecemasan'] <= 2 ? 'Terlihat tegang menjelang pertandingan penting.' : null,
            'penilaian_keseluruhan' => $average >= 4
                ? 'Mental bertanding kuat, menjadi contoh bagi rekan setim.'
                : ($average >= 3 ? 'Mental cukup stabil, masih bisa ditingkatkan saat berada di bawah tekanan.'
                    : 'Perlu pendampingan untuk membangun kepercayaan diri dan mengelola tekanan.'),
            'rekomendasi' => $average >= 4
                ? 'Libatkan sebagai pemimpin di lapangan.'
                : 'Latihan simulasi pertandingan dan sesi diskusi rutin dengan pelatih.',
        ]);
    }

    private function createTaktikAssessment(Athlete $athlete, ?User $coach, CarbonImmutable $date, float $quality): void
    {
        $scores = $this->scores(array_keys(TaktikAssessment::getCategories()), $quality);
        $average = array_sum($scores) / count($scores);

        TaktikAssessment::create($scores + [
            'pengguna_id' => $coach?->id,
            'atlet_id' => $athlete->id,
            'nama' => $athlete->nama,
            'tanggal_penilaian' => $date,
            'created_at' => $date,
            'updated_at' => $date,
            'positioning_catatan' => $scores['positioning'] <= 2 ? 'Sering terlambat kembali ke posisi saat transisi bertahan.' : null,
            'penilaian_keseluruhan' => $average >= 4
                ? 'Pemahaman taktik sangat baik dan cepat beradaptasi dengan instruksi.'
                : ($average >= 3 ? 'Pemahaman taktik cukup, eksekusi masih perlu konsistensi.'
                    : 'Pemahaman taktik masih dasar, perlu banyak latihan situasional.'),
            'rekomendasi' => 'Fokus pada latihan ' . ($scores['passing'] < 3 ? 'passing satu-dua sentuhan' : 'transisi menyerang-bertahan') . '.',
            'catatan_formasi' => 'Dicoba di posisi ' . mb_strtolower($athlete->posisi) . ' dalam formasi 4-3-3.',
        ]);
    }

    /** Skor 1–5 per kategori sesuai kualitas atlet. */
    private function scores(array $categories, float $quality): array
    {
        $scores = [];
        foreach ($categories as $category) {
            $scores[$category] = max(1, min(5, (int) round(1 + 4 * $quality + $this->noise(0.9))));
        }

        return $scores;
    }
}
