<?php
// app/Models/TestResult.php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class TestResult extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'pengguna_id',
        'atlet_id',
        'jenis_tes',
        'nama',
        'usia',
        'jenis_kelamin',
        'posisi',
        'tinggi_badan',
        'berat_badan',
        'no_hp',
        'tanggal_tes',
        'vital_td',
        'vital_suhu',
        'vital_nadi',
        'vital_respirasi',
        'keluhan',
        // Endurance
        'jarak_tempuh',
        'tingkatan',
        // Speed
        'waktu_tempuh',
        'skor',
        // Agility
        'hexagonal_waktu1',
        'hexagonal_waktu2',
        'hexagonal_rata_rata',
        'hexagonal_penilaian',
        'illinois_waktu',
        'illinois_penilaian',
        // Strength
        'tekan_tubuh_jumlah',
        'tekan_tubuh_skor',
        'tekan_tubuh_penilaian',
        'tekan_tubuh_catatan',
        'duduk_baring_jumlah',
        'duduk_baring_skor',
        'duduk_baring_penilaian',
        'duduk_baring_catatan',
        // Power & Flexibility (share columns)
        'percobaan1',
        'percobaan2',
        'percobaan3',
        'hasil_terbaik',
        // Accuracy
        'tendangan1_skor',
        'tendangan1_waktu',
        'tendangan1_keterangan',
        'tendangan2_skor',
        'tendangan2_waktu',
        'tendangan2_keterangan',
        'tendangan3_skor',
        'tendangan3_waktu',
        'tendangan3_keterangan',
        'total_skor',
        // Reaction
        'jarak_jatuh_cm',
        // Coordination
        'langkah50',
        'langkah50_hasil',
        'langkah100',
        'langkah100_hasil',
        'arah_putaran',
        // Balance
        'panjang_tungkai',
        'kiri_anterior',
        'kiri_posteromedial',
        'kiri_posterolateral',
        'kanan_anterior',
        'kanan_posteromedial',
        'kanan_posterolateral',
        'hasil_kiri_anterior',
        'hasil_kanan_anterior',
        'selisih_anterior',
        'hasil_kiri_posteromedial',
        'hasil_kanan_posteromedial',
        'selisih_posteromedial',
        'hasil_kiri_posterolateral',
        'hasil_kanan_posterolateral',
        'selisih_posterolateral',
        'gabungan_kiri',
        'gabungan_kanan',
        'standar_anterior',
        'standar_posteromedial',
        'standar_posterolateral',
        'standar_gabungan',
        // Shared
        'penilaian',
        'kesimpulan',
    ];

    protected $table = 'hasil_tes';

    protected $casts = ['tanggal_tes' => 'datetime'];

    public function athlete()
    {
        return $this->belongsTo(Athlete::class, 'atlet_id');
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'pengguna_id');
    }

    /**
     * Scope: filter by test type
     */
    public function scopeOfType($query, string $type)
    {
        return $query->where('jenis_tes', $type);
    }

    public function getTestTypeLabelAttribute(): string
    {
        return [
            'daya_tahan' => 'Daya Tahan Yo-Yo',
            'kecepatan' => 'Lari Sprint 50 Meter',
            'kelincahan' => 'Kelincahan',
            'kekuatan' => 'Kekuatan Otot',
            'daya_ledak' => 'Daya Ledak (Lompat Jauh)',
            'akurasi' => 'Akurasi Tendangan',
            'reaksi' => 'Kecepatan Reaksi',
            'koordinasi' => 'Koordinasi Gerak',
            'kelenturan' => 'Kelenturan Pergelangan Kaki',
            'keseimbangan' => 'Keseimbangan Y',
        ][$this->jenis_tes] ?? ucfirst((string) $this->jenis_tes);
    }

    /** Hasil ukur + rating (teks), dipakai PDF dan halaman yang tidak menampilkan badge terpisah. */
    public function getDisplayResultsAttribute(): array
    {
        $values = $this->display_measurements;

        if ($this->jenis_tes === 'kecepatan') {
            $values['Kriteria'] = $this->ratingLabel($this->penilaian);
        } else {
            foreach ($this->display_ratings as $label => $nilai) {
                $values[$label === 'Rating' ? 'Rating' : $label . ' (rating)'] = $this->ratingLabel($nilai);
            }
        }

        return array_filter($values, fn($value) => $value !== null && $value !== '');
    }

    /** Hasil ukur saja (tanpa rating), untuk halaman yang menampilkan rating sebagai badge. */
    public function getDisplayMeasurementsAttribute(): array
    {
        $values = match ($this->jenis_tes) {
            'daya_tahan' => ['Jarak tempuh' => $this->jarak_tempuh !== null ? $this->jarak_tempuh . ' m' : null, 'Tingkatan' => $this->tingkatan],
            'kecepatan' => ['Waktu' => $this->waktu_tempuh !== null ? $this->waktu_tempuh . ' detik' : null, 'Skor' => $this->skor !== null ? $this->skor . '/5' : null],
            'kelincahan' => ['Rata-rata Hexagonal' => $this->hexagonal_rata_rata !== null ? $this->hexagonal_rata_rata . ' detik' : null, 'Waktu Illinois' => $this->illinois_waktu !== null ? $this->illinois_waktu . ' detik' : null],
            'kekuatan' => ['Tekan tubuh' => $this->tekan_tubuh_jumlah !== null ? $this->tekan_tubuh_jumlah . ' kali' : null, 'Duduk-baring' => $this->duduk_baring_jumlah !== null ? $this->duduk_baring_jumlah . ' kali' : null],
            'daya_ledak', 'kelenturan' => ['Hasil terbaik' => $this->hasil_terbaik !== null ? $this->hasil_terbaik . ' cm' : null],
            'akurasi' => ['Total poin' => $this->total_skor],
            'reaksi' => ['Jarak jatuh penggaris' => $this->jarak_jatuh_cm !== null ? $this->jarak_jatuh_cm . ' cm' : null],
            'koordinasi' => ['50 langkah' => $this->langkah50 !== null ? $this->langkah50 . '°' : null, '100 langkah' => $this->langkah100 !== null ? $this->langkah100 . '°' : null, 'Arah putaran' => $this->arah_putaran],
            'keseimbangan' => ['Skor gabungan kiri' => $this->gabungan_kiri, 'Skor gabungan kanan' => $this->gabungan_kanan],
            default => [],
        };

        return array_filter($values, fn($value) => $value !== null && $value !== '');
    }

    public function getDisplayRatingsAttribute(): array
    {
        $ratings = match ($this->jenis_tes) {
            'kelincahan' => ['Tes Hexagonal' => $this->hexagonal_penilaian, 'Tes Illinois' => $this->illinois_penilaian],
            'kekuatan' => ['Tekan tubuh' => $this->tekan_tubuh_penilaian, 'Duduk-baring' => $this->duduk_baring_penilaian],
            'koordinasi' => ['50 langkah' => $this->langkah50_hasil, '100 langkah' => $this->langkah100_hasil],
            'keseimbangan' => ['Keseimbangan' => $this->standar_gabungan],
            default => ['Rating' => $this->penilaian],
        };

        return array_filter($ratings, fn($rating) => $rating !== null && $rating !== '');
    }

    /**
     * Semua isian form yang terisi, dikelompokkan untuk ditampilkan di riwayat tes.
     * Kolom kosong dilewati agar riwayat tidak dipenuhi tanda "—".
     */
    public function getAllInputsAttribute(): array
    {
        $unit = fn($value, string $suffix) => $value !== null && $value !== '' ? $value . $suffix : null;
        $shot = fn(int $i) => [
            "Percobaan $i · waktu" => $unit($this->{"tendangan{$i}_waktu"}, ' detik'),
            "Percobaan $i · keterangan" => ['sasaran' => 'Mengenai sasaran', 'tali' => 'Mengenai tali', 'gagal' => 'Gagal/Meleset'][$this->{"tendangan{$i}_keterangan"}] ?? $this->{"tendangan{$i}_keterangan"},
            "Percobaan $i · poin" => $this->{"tendangan{$i}_skor"},
        ];

        $results = match ($this->jenis_tes) {
            'daya_tahan' => ['Jarak tempuh' => $unit($this->jarak_tempuh, ' m'), 'Tingkatan' => $this->tingkatan],
            'kecepatan' => ['Waktu tempuh' => $unit($this->waktu_tempuh, ' detik'), 'Skor' => $unit($this->skor, '/5')],
            'kelincahan' => [
                'Hexagonal · waktu 1' => $unit($this->hexagonal_waktu1, ' detik'),
                'Hexagonal · waktu 2' => $unit($this->hexagonal_waktu2, ' detik'),
                'Hexagonal · rata-rata' => $unit($this->hexagonal_rata_rata, ' detik'),
                'Illinois · waktu' => $unit($this->illinois_waktu, ' detik'),
            ],
            'kekuatan' => [
                'Tekan tubuh · jumlah' => $unit($this->tekan_tubuh_jumlah, ' kali'),
                'Tekan tubuh · skor' => $unit($this->tekan_tubuh_skor, '/5'),
                'Tekan tubuh · catatan' => $this->tekan_tubuh_catatan,
                'Duduk-baring · jumlah' => $unit($this->duduk_baring_jumlah, ' kali'),
                'Duduk-baring · skor' => $unit($this->duduk_baring_skor, '/5'),
                'Duduk-baring · catatan' => $this->duduk_baring_catatan,
            ],
            'daya_ledak', 'kelenturan' => [
                'Percobaan 1' => $unit($this->percobaan1, ' cm'),
                'Percobaan 2' => $unit($this->percobaan2, ' cm'),
                'Percobaan 3' => $unit($this->percobaan3, ' cm'),
                'Hasil terbaik' => $unit($this->hasil_terbaik, ' cm'),
            ],
            'akurasi' => [...$shot(1), ...$shot(2), ...$shot(3), 'Total poin' => $this->total_skor],
            'reaksi' => ['Jarak jatuh penggaris' => $unit($this->jarak_jatuh_cm, ' cm')],
            'koordinasi' => [
                '50 langkah' => $unit($this->langkah50, '°'),
                '100 langkah' => $unit($this->langkah100, '°'),
                'Arah putaran' => $this->arah_putaran,
            ],
            'keseimbangan' => [
                'Panjang tungkai' => $unit($this->panjang_tungkai, ' cm'),
                'Kiri · anterior' => $unit($this->kiri_anterior, ' cm'),
                'Kiri · posteromedial' => $unit($this->kiri_posteromedial, ' cm'),
                'Kiri · posterolateral' => $unit($this->kiri_posterolateral, ' cm'),
                'Kanan · anterior' => $unit($this->kanan_anterior, ' cm'),
                'Kanan · posteromedial' => $unit($this->kanan_posteromedial, ' cm'),
                'Kanan · posterolateral' => $unit($this->kanan_posterolateral, ' cm'),
                'Skor gabungan kiri' => $unit($this->gabungan_kiri, '%'),
                'Skor gabungan kanan' => $unit($this->gabungan_kanan, '%'),
            ],
            default => [],
        };

        foreach ($this->display_ratings as $label => $rating) {
            $results['Penilaian' . ($label === 'Rating' ? '' : ' · ' . $label)] = $this->ratingLabel($rating);
        }

        $groups = [
            'Identitas & tanda vital' => [
                'Usia' => $unit($this->usia, ' tahun'),
                'Jenis kelamin' => $this->jenis_kelamin ? ucfirst($this->jenis_kelamin) : null,
                'Posisi' => $this->posisi,
                'Tinggi badan' => $unit($this->tinggi_badan, ' cm'),
                'Berat badan' => $unit($this->berat_badan, ' kg'),
                'Tekanan darah' => $unit($this->vital_td, ' mmHg'),
                'Suhu' => $unit($this->vital_suhu, ' °C'),
                'Nadi' => $unit($this->vital_nadi, ' bpm'),
                'Respirasi' => $unit($this->vital_respirasi, ' /mnt'),
                'Riwayat keluhan' => $this->keluhan,
            ],
            'Hasil tes' => $results,
            'Kesimpulan' => ['Kesimpulan' => $this->kesimpulan],
        ];

        return array_filter(array_map(
            fn($rows) => array_filter($rows, fn($value) => $value !== null && $value !== ''),
            $groups
        ));
    }

    /**
     * Skala → tabel standar di config/norma_tes.php. Urutan baris tabel (terbaik ke terburuk)
     * menentukan skor 5 (terbaik) s/d 1.
     */
    private const RATING_SCALES = [
        'daya_tahan' => 'daya_tahan',
        'kecepatan' => 'kecepatan',
        'hexagonal' => 'kelincahan_hexagonal',
        'illinois' => 'kelincahan_illinois',
        'kekuatan' => 'kekuatan_tekan_tubuh',
        'daya_ledak' => 'daya_ledak',
        'akurasi' => 'akurasi',
        'reaksi' => 'reaksi',
        'kelenturan' => 'kelenturan',
    ];

    /** Skor tes ini pada skala 1–5 (rata-rata sub-tes), atau null jika belum ada rating. */
    public function getRatingScoreAttribute(): ?float
    {
        $scores = match ($this->jenis_tes) {
            'kecepatan' => [$this->skor ?? $this->scaleScore('kecepatan', $this->penilaian)],
            'kelincahan' => [
                $this->scaleScore('hexagonal', $this->hexagonal_penilaian),
                $this->scaleScore('illinois', $this->illinois_penilaian),
            ],
            'kekuatan' => [
                $this->tekan_tubuh_skor ?? $this->scaleScore('kekuatan', $this->tekan_tubuh_penilaian),
                $this->duduk_baring_skor ?? $this->scaleScore('kekuatan', $this->duduk_baring_penilaian),
            ],
            'koordinasi' => array_map(
                fn($result) => match (mb_strtolower(trim((string) $result))) {
                    'normal' => 4.0,
                    'tidak normal', 'abnormal' => 2.0,
                    default => null,
                },
                [$this->langkah50_hasil, $this->langkah100_hasil]
            ),
            'keseimbangan' => [match (mb_strtolower(trim((string) ($this->standar_gabungan ?? $this->penilaian)))) {
                'optimal' => 5.0,
                'di bawah rata-rata', 'below' => 2.0,
                default => null,
            }],
            default => [$this->scaleScore($this->jenis_tes, $this->penilaian)],
        };

        $scores = array_filter($scores, fn($score) => $score !== null);

        return $scores ? round(array_sum($scores) / count($scores), 1) : null;
    }

    private function scaleScore(?string $scale, ?string $rating): ?float
    {
        if ($rating === null || trim($rating) === '') {
            return null;
        }

        $normalize = fn(string $label) => preg_replace('/[\s-]+/', ' ', mb_strtolower(trim($label)));
        $norm = self::RATING_SCALES[$scale] ?? null;
        $labels = array_map($normalize, $norm ? array_column(config("norma_tes.$norm.baris"), 'penilaian') : []);
        $index = array_search($normalize($rating), $labels, true);

        if ($index === false) {
            return self::legacyRatingScore($normalize($rating));
        }

        return round(5 - $index * 4 / (count($labels) - 1), 1);
    }

    /** Cadangan untuk data lama yang labelnya tidak ada di skala sekarang. */
    private static function legacyRatingScore(string $rating): ?float
    {
        return match (true) {
            str_contains($rating, 'kurang sekali'),
            str_contains($rating, 'sangat buruk'),
            str_contains($rating, 'very poor'),
            str_contains($rating, 'abnormal') => 1.0,
            str_contains($rating, 'elite'),
            str_contains($rating, 'excellent'),
            str_contains($rating, 'luar biasa'),
            str_contains($rating, 'sempurna'),
            str_contains($rating, 'optimal') => 5.0,
            str_contains($rating, 'above'),
            str_contains($rating, 'di atas'),
            str_contains($rating, 'diatas'),
            str_contains($rating, 'good'),
            str_contains($rating, 'baik') => 4.0,
            str_contains($rating, 'below'),
            str_contains($rating, 'di bawah'),
            str_contains($rating, 'dibawah'),
            str_contains($rating, 'kurang'),
            str_contains($rating, 'weak'),
            str_contains($rating, 'fair') => 2.0,
            str_contains($rating, 'average'),
            str_contains($rating, 'rata rata'),
            str_contains($rating, 'cukup') => 3.0,
            str_contains($rating, 'poor'),
            str_contains($rating, 'buruk'),
            str_contains($rating, 'miskin'),
            str_contains($rating, 'rendah') => 1.0,
            default => null,
        };
    }

    private function ratingLabel(?string $rating): ?string
    {
        if ($rating === null) {
            return null;
        }

        return [
            'elite' => 'Elit',
            'excellent' => 'Sangat Baik',
            'very good' => 'Sangat Baik',
            'good' => 'Baik',
            'above average' => 'Di Atas Rata-rata',
            'average' => 'Rata-rata',
            'fair' => 'Cukup',
            'below average' => 'Di Bawah Rata-rata',
            'below' => 'Di Bawah Rata-rata',
            'weak' => 'Lemah',
            'poor' => 'Buruk',
            'very poor' => 'Sangat Buruk',
            'normal' => 'Normal',
            'abnormal' => 'Tidak Normal',
            'optimal' => 'Optimal',
        ][mb_strtolower(trim($rating))] ?? $rating;
    }
}
