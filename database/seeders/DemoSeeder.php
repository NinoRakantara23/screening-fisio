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
        ['name' => 'Ahmad Rizki', 'birth_place' => 'Bandung', 'birth_date' => '2004-03-14', 'gender' => 'M', 'position' => 'Penyerang', 'height' => 175, 'weight' => 68, 'phone' => null, 'q' => 0.78],
        ['name' => 'Budi Santoso', 'birth_place' => 'Surabaya', 'birth_date' => '2006-07-02', 'gender' => 'M', 'position' => 'Gelandang', 'height' => 172, 'weight' => 65, 'phone' => '081200000102', 'q' => 0.62],
        ['name' => 'Candra Putra', 'birth_place' => 'Medan', 'birth_date' => '2002-11-20', 'gender' => 'M', 'position' => 'Bek', 'height' => 180, 'weight' => 72, 'phone' => '081200000103', 'q' => 0.55],
        ['name' => 'Deni Kurniawan', 'birth_place' => 'Malang', 'birth_date' => '2003-01-09', 'gender' => 'M', 'position' => 'Kiper', 'height' => 183, 'weight' => 80, 'phone' => '081200000104', 'q' => 0.45],
        ['name' => 'Eko Prasetyo', 'birth_place' => 'Semarang', 'birth_date' => '2005-05-27', 'gender' => 'M', 'position' => 'Penyerang', 'height' => 170, 'weight' => 63, 'phone' => '081200000105', 'q' => 0.85],
        ['name' => 'Fajar Nugroho', 'birth_place' => 'Yogyakarta', 'birth_date' => '2005-09-18', 'gender' => 'M', 'position' => 'Gelandang', 'height' => 174, 'weight' => 66, 'phone' => '081200000106', 'q' => 0.35],
        ['name' => 'Gilang Ramadhan', 'birth_place' => 'Makassar', 'birth_date' => '2004-12-01', 'gender' => 'M', 'position' => 'Bek', 'height' => 178, 'weight' => 74, 'phone' => null, 'q' => 0.68],
        ['name' => 'Hendra Wijaya', 'birth_place' => 'Palembang', 'birth_date' => '2003-06-23', 'gender' => 'M', 'position' => 'Bek', 'height' => 181, 'weight' => 76, 'phone' => null, 'q' => 0.25],
        ['name' => 'Intan Permata', 'birth_place' => 'Bogor', 'birth_date' => '2006-02-11', 'gender' => 'F', 'position' => 'Gelandang', 'height' => 162, 'weight' => 52, 'phone' => '081200000109', 'q' => 0.72],
        ['name' => 'Jihan Aulia', 'birth_place' => 'Denpasar', 'birth_date' => '2005-08-30', 'gender' => 'F', 'position' => 'Penyerang', 'height' => 160, 'weight' => 50, 'phone' => null, 'q' => 0.5],
    ];

    /** Rentang hasil ukur [terburuk, terbaik] per jenis kelamin (putra / putri). */
    private const RANGES = [
        'distance' => ['putra' => [800, 2600], 'putri' => [600, 2000]],      // Yo-Yo, meter
        'sprint' => ['putra' => [9.6, 6.3], 'putri' => [10.8, 7.3]],         // 50 m, detik
        'hex' => ['putra' => [17.5, 10.8], 'putri' => [20.0, 11.8]],         // detik
        'illinois' => ['putra' => [18.9, 14.8], 'putri' => [22.5, 16.8]],    // detik
        'pushup' => ['putra' => [14, 42], 'putri' => [7, 23]],               // kali
        'situp' => ['putra' => [35, 95], 'putri' => [32, 90]],               // kali
        'jump' => ['putra' => [185, 260], 'putri' => [140, 205]],            // cm
        'reaction' => ['putra' => [30, 6], 'putri' => [30, 6]],              // cm
        'steps50' => ['putra' => [42, 8], 'putri' => [42, 8]],               // derajat
        'steps100' => ['putra' => [62, 18], 'putri' => [62, 18]],            // derajat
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

        $physio = User::where('role', 'fisio')->first();
        $coach = User::where('role', 'pelatih')->first();
        mt_srand(2026);

        // unguarded: agar created_at bisa diisi tanggal tes, bukan hari ini (dipakai statistik "hari ini" di dashboard)
        Model::unguarded(fn() => DB::transaction(function () use ($physio, $coach) {
            foreach (self::ATHLETES as $profile) {
                $quality = $profile['q'];
                unset($profile['q']);

                $profile['age'] = CarbonImmutable::parse($profile['birth_date'])->age;
                $athlete = Athlete::updateOrCreate(['name' => $profile['name']], $profile);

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
        $gender = $athlete->gender === 'F' ? 'putri' : 'putra';
        $measure = fn(string $key, int $decimals = 1) => $this->measure($key, $gender, $quality, $decimals);

        $data = match ($type) {
            'endurance' => ['distance' => round($measure('distance', 0) / 40) * 40],
            'speed' => ['time_seconds' => $measure('sprint', 2)],
            'agility' => [
                'hex_time1' => $hex = $measure('hex', 2),
                'hex_time2' => round($hex + $this->noise(0.4), 2),
                'ill_time' => $measure('illinois', 2),
            ],
            'strength' => ['pushup_count' => (int) $measure('pushup', 0), 'situp_count' => (int) $measure('situp', 0)],
            'power', 'flexibility' => $this->threeTries($measure($type === 'power' ? 'jump' : 'ankle', 1)),
            'accuracy' => $this->shots($quality),
            'reaction' => ['value_cm' => $measure('reaction', 1)],
            'coordination' => $this->steps($measure('steps50', 0), $measure('steps100', 0)),
            'balance' => $this->reaches($athlete, $quality),
        };

        $data = $this->calculator->apply($type, $data + ['gender' => $gender]);
        $score = (new TestResult(['test_type' => $type] + $data))->rating_score;

        TestResult::create($data + [
            'user_id' => $physio?->id,
            'athlete_id' => $athlete->id,
            'test_type' => $type,
            'name' => $athlete->name,
            'age' => $athlete->age,
            'position' => $athlete->position,
            'height' => $athlete->height,
            'weight' => $athlete->weight,
            'phone' => $athlete->phone,
            'test_date' => $date,
            'created_at' => $date,
            'updated_at' => $date,
            'vital_td' => (110 + mt_rand(0, 20)) . '/' . (70 + mt_rand(0, 10)),
            'vital_suhu' => number_format(36.3 + mt_rand(0, 6) / 10, 1),
            'vital_nadi' => (string) mt_rand(62, 84),
            'vital_respirasi' => (string) mt_rand(14, 20),
            'complaint' => $quality < 0.4 && $type === 'endurance' ? 'Nyeri ringan pada lutut kanan setelah latihan.' : null,
            'conclusion' => match (true) {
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

        return ['try1' => $tries[0], 'try2' => $tries[1], 'try3' => $tries[2], 'best' => $best];
    }

    private function shots(float $quality): array
    {
        $data = [];
        foreach ([1, 2, 3] as $attempt) {
            $roll = mt_rand(0, 100) / 100;
            $data['shot' . $attempt . '_note'] = match (true) {
                $roll < $quality => 'sasaran',
                $roll < $quality + 0.25 => 'tali',
                default => 'gagal',
            };
            $data['shot' . $attempt . '_time'] = round(1.0 + mt_rand(0, 150) / 100, 2);
        }

        return $data;
    }

    private function steps(float $steps50, float $steps100): array
    {
        return [
            'steps50' => $steps50,
            'steps100' => $steps100,
            'rotation_direction' => $steps100 < 45
                ? 'Tidak ada rotasi signifikan'
                : (mt_rand(0, 1) ? 'Kanan' : 'Kiri'),
        ];
    }

    private function reaches(Athlete $athlete, float $quality): array
    {
        $legLength = round($athlete->height * 0.53, 1);
        $ratio = $this->measure('reach', 'putra', $quality, 3);
        $asymmetry = $quality >= 0.5 ? 1.5 : 5.5; // selisih kiri-kanan (cm)
        $data = ['leg_length' => $legLength];

        // Proporsi khas Y-Balance: anterior lebih pendek dari posteromedial & posterolateral.
        foreach (['a' => 0.70, 'pm' => 1.15, 'pl' => 1.10] as $direction => $factor) {
            $reach = $legLength * $ratio * $factor;
            $data['left_' . $direction] = round($reach + $this->noise(1), 1);
            $data['right_' . $direction] = round($reach - $asymmetry + $this->noise(1), 1);
        }

        return $data;
    }

    private function createMentalAssessment(Athlete $athlete, ?User $coach, CarbonImmutable $date, float $quality): void
    {
        $scores = $this->scores(array_keys(MentalAssessment::getCategories()), $quality);
        $average = array_sum($scores) / count($scores);

        MentalAssessment::create($scores + [
            'user_id' => $coach?->id,
            'athlete_id' => $athlete->id,
            'name' => $athlete->name,
            'assessment_date' => $date,
            'created_at' => $date,
            'updated_at' => $date,
            'focus_note' => $scores['focus'] <= 2 ? 'Mudah kehilangan fokus di babak kedua.' : null,
            'anxiety_note' => $scores['anxiety'] <= 2 ? 'Terlihat tegang menjelang pertandingan penting.' : null,
            'overall_assessment' => $average >= 4
                ? 'Mental bertanding kuat, menjadi contoh bagi rekan setim.'
                : ($average >= 3 ? 'Mental cukup stabil, masih bisa ditingkatkan saat berada di bawah tekanan.'
                    : 'Perlu pendampingan untuk membangun kepercayaan diri dan mengelola tekanan.'),
            'recommendations' => $average >= 4
                ? 'Libatkan sebagai pemimpin di lapangan.'
                : 'Latihan simulasi pertandingan dan sesi diskusi rutin dengan pelatih.',
        ]);
    }

    private function createTaktikAssessment(Athlete $athlete, ?User $coach, CarbonImmutable $date, float $quality): void
    {
        $scores = $this->scores(array_keys(TaktikAssessment::getCategories()), $quality);
        $average = array_sum($scores) / count($scores);

        TaktikAssessment::create($scores + [
            'user_id' => $coach?->id,
            'athlete_id' => $athlete->id,
            'name' => $athlete->name,
            'assessment_date' => $date,
            'created_at' => $date,
            'updated_at' => $date,
            'positioning_note' => $scores['positioning'] <= 2 ? 'Sering terlambat kembali ke posisi saat transisi bertahan.' : null,
            'overall_assessment' => $average >= 4
                ? 'Pemahaman taktik sangat baik dan cepat beradaptasi dengan instruksi.'
                : ($average >= 3 ? 'Pemahaman taktik cukup, eksekusi masih perlu konsistensi.'
                    : 'Pemahaman taktik masih dasar, perlu banyak latihan situasional.'),
            'recommendations' => 'Fokus pada latihan ' . ($scores['passing'] < 3 ? 'passing satu-dua sentuhan' : 'transisi menyerang-bertahan') . '.',
            'formation_notes' => 'Dicoba di posisi ' . mb_strtolower($athlete->position) . ' dalam formasi 4-3-3.',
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
