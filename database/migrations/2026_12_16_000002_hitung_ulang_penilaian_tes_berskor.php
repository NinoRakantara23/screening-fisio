<?php

use App\Services\TestRatingCalculator;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Tes berskor 1–5 (kecepatan, kekuatan) kini memakai kategori tabel: Sangat Baik, Baik, Rata-rata,
 * Di Bawah Rata-rata, Buruk; duduk-baring skor 5 mulai > 90 (putra) / > 88 (putri).
 * Hanya kolom skor & penilaian yang dihitung ulang dari hasil ukur yang tersimpan; nilai ukur tidak diubah.
 */
return new class extends Migration
{
    private const DERIVED = [
        'kecepatan' => ['skor', 'penilaian'],
        'kekuatan' => ['tekan_tubuh_skor', 'tekan_tubuh_penilaian', 'duduk_baring_skor', 'duduk_baring_penilaian'],
    ];

    public function up(): void
    {
        $calculator = new TestRatingCalculator();

        foreach (self::DERIVED as $type => $columns) {
            DB::table('hasil_tes')->where('jenis_tes', $type)->whereIn('jenis_kelamin', ['putra', 'putri'])
                ->orderBy('id')->get()
                ->each(function ($row) use ($calculator, $type, $columns) {
                    $data = (array) $row;
                    if ($type === 'kecepatan' && $data['waktu_tempuh'] === null) {
                        return;
                    }
                    $result = $calculator->apply($type, $data);
                    // Latihan tanpa jumlah repetisi dibiarkan apa adanya.
                    $columns = array_filter($columns, fn($column) => $type !== 'kekuatan'
                        || $data[str_replace(['_skor', '_penilaian'], '_jumlah', $column)] !== null);
                    if ($columns) {
                        DB::table('hasil_tes')->where('id', $row->id)
                            ->update(array_intersect_key($result, array_flip($columns)));
                    }
                });
        }
    }

    public function down(): void
    {
        // shortcut: label lama tidak dipulihkan otomatis; pakai storage/app/backup/hasil_tes-sebelum-penilaian-skor.sql bila perlu.
    }
};
