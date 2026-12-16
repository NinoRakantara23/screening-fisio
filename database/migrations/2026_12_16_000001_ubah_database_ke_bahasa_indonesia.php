<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Nama tabel, kolom, dan isi nilai (jenis tes & penilaian) diubah ke bahasa Indonesia
 * agar sama dengan yang tampil di aplikasi. Data lama ikut dipindahkan, tidak dihapus.
 *
 * Yang sengaja TIDAK diubah karena dipakai langsung oleh Laravel:
 * id, created_at, updated_at, deleted_at, email, password, remember_token,
 * serta tabel sistem (cache, jobs, sessions, migrations, password_reset_tokens, failed_jobs).
 */
return new class extends Migration
{
    public const TABLES = [
        'athletes' => 'atlet',
        'users' => 'pengguna',
        'test_results' => 'hasil_tes',
        'mental_assessments' => 'penilaian_mental',
        'taktik_assessments' => 'penilaian_taktik',
    ];

    /** Kunci memakai nama tabel lama. */
    public const COLUMNS = [
        'athletes' => [
            'name' => 'nama',
            'birth_place' => 'tempat_lahir',
            'birth_date' => 'tanggal_lahir',
            'age' => 'usia',
            'gender' => 'jenis_kelamin',
            'position' => 'posisi',
            'height' => 'tinggi_badan',
            'weight' => 'berat_badan',
            'phone' => 'no_hp',
            'photo' => 'foto',
            'notes' => 'catatan',
            'is_active' => 'aktif',
        ],
        'users' => [
            'name' => 'nama',
            'phone' => 'no_hp',
            'must_change_password' => 'wajib_ganti_sandi',
            'role' => 'peran',
            'athlete_id' => 'atlet_id',
        ],
        'test_results' => [
            'user_id' => 'pengguna_id',
            'athlete_id' => 'atlet_id',
            'test_type' => 'jenis_tes',
            'name' => 'nama',
            'age' => 'usia',
            'gender' => 'jenis_kelamin',
            'position' => 'posisi',
            'height' => 'tinggi_badan',
            'weight' => 'berat_badan',
            'phone' => 'no_hp',
            'test_date' => 'tanggal_tes',
            'complaint' => 'keluhan',
            'distance' => 'jarak_tempuh',
            'level' => 'tingkatan',
            'time_seconds' => 'waktu_tempuh',
            'score' => 'skor',
            'hex_time1' => 'hexagonal_waktu1',
            'hex_time2' => 'hexagonal_waktu2',
            'hex_avg' => 'hexagonal_rata_rata',
            'hex_rating' => 'hexagonal_penilaian',
            'ill_time' => 'illinois_waktu',
            'ill_rating' => 'illinois_penilaian',
            'pushup_count' => 'tekan_tubuh_jumlah',
            'pushup_score' => 'tekan_tubuh_skor',
            'pushup_rating' => 'tekan_tubuh_penilaian',
            'pushup_note' => 'tekan_tubuh_catatan',
            'situp_count' => 'duduk_baring_jumlah',
            'situp_score' => 'duduk_baring_skor',
            'situp_rating' => 'duduk_baring_penilaian',
            'situp_note' => 'duduk_baring_catatan',
            'try1' => 'percobaan1',
            'try2' => 'percobaan2',
            'try3' => 'percobaan3',
            'best' => 'hasil_terbaik',
            'shot1_score' => 'tendangan1_skor',
            'shot1_time' => 'tendangan1_waktu',
            'shot1_note' => 'tendangan1_keterangan',
            'shot2_score' => 'tendangan2_skor',
            'shot2_time' => 'tendangan2_waktu',
            'shot2_note' => 'tendangan2_keterangan',
            'shot3_score' => 'tendangan3_skor',
            'shot3_time' => 'tendangan3_waktu',
            'shot3_note' => 'tendangan3_keterangan',
            'total_score' => 'total_skor',
            'value_cm' => 'jarak_jatuh_cm',
            'steps50' => 'langkah50',
            'steps50_result' => 'langkah50_hasil',
            'steps100' => 'langkah100',
            'steps100_result' => 'langkah100_hasil',
            'rotation_direction' => 'arah_putaran',
            'leg_length' => 'panjang_tungkai',
            'left_a' => 'kiri_anterior',
            'left_pm' => 'kiri_posteromedial',
            'left_pl' => 'kiri_posterolateral',
            'right_a' => 'kanan_anterior',
            'right_pm' => 'kanan_posteromedial',
            'right_pl' => 'kanan_posterolateral',
            'res_left_anterior' => 'hasil_kiri_anterior',
            'res_right_anterior' => 'hasil_kanan_anterior',
            'res_diff_anterior' => 'selisih_anterior',
            'res_left_pm' => 'hasil_kiri_posteromedial',
            'res_right_pm' => 'hasil_kanan_posteromedial',
            'res_diff_pm' => 'selisih_posteromedial',
            'res_left_pl' => 'hasil_kiri_posterolateral',
            'res_right_pl' => 'hasil_kanan_posterolateral',
            'res_diff_pl' => 'selisih_posterolateral',
            'composite_left' => 'gabungan_kiri',
            'composite_right' => 'gabungan_kanan',
            'std_anterior' => 'standar_anterior',
            'std_pm' => 'standar_posteromedial',
            'std_pl' => 'standar_posterolateral',
            'std_composite' => 'standar_gabungan',
            'rating' => 'penilaian',
            'conclusion' => 'kesimpulan',
        ],
        'mental_assessments' => [
            'user_id' => 'pengguna_id',
            'athlete_id' => 'atlet_id',
            'name' => 'nama',
            'assessment_date' => 'tanggal_penilaian',
            'confidence' => 'kepercayaan_diri',
            'confidence_note' => 'kepercayaan_diri_catatan',
            'focus' => 'konsentrasi',
            'focus_note' => 'konsentrasi_catatan',
            'anxiety' => 'kecemasan',
            'anxiety_note' => 'kecemasan_catatan',
            'motivation' => 'motivasi',
            'motivation_note' => 'motivasi_catatan',
            'team_spirit' => 'semangat_tim',
            'team_spirit_note' => 'semangat_tim_catatan',
            'pressure_handling' => 'penanganan_tekanan',
            'pressure_handling_note' => 'penanganan_tekanan_catatan',
            'overall_assessment' => 'penilaian_keseluruhan',
            'recommendations' => 'rekomendasi',
        ],
        'taktik_assessments' => [
            'user_id' => 'pengguna_id',
            'athlete_id' => 'atlet_id',
            'name' => 'nama',
            'assessment_date' => 'tanggal_penilaian',
            'dribbling_note' => 'dribbling_catatan',
            'passing_note' => 'passing_catatan',
            'shooting_note' => 'shooting_catatan',
            'positioning_note' => 'positioning_catatan',
            'game_reading' => 'pembacaan_permainan',
            'game_reading_note' => 'pembacaan_permainan_catatan',
            'decision_making' => 'pengambilan_keputusan',
            'decision_making_note' => 'pengambilan_keputusan_catatan',
            'defensive_skill' => 'pertahanan',
            'defensive_skill_note' => 'pertahanan_catatan',
            'set_pieces_note' => 'set_pieces_catatan',
            'overall_assessment' => 'penilaian_keseluruhan',
            'recommendations' => 'rekomendasi',
            'formation_notes' => 'catatan_formasi',
        ],
    ];

    public const TEST_TYPES = [
        'endurance' => 'daya_tahan',
        'speed' => 'kecepatan',
        'agility' => 'kelincahan',
        'strength' => 'kekuatan',
        'power' => 'daya_ledak',
        'accuracy' => 'akurasi',
        'reaction' => 'reaksi',
        'coordination' => 'koordinasi',
        'flexibility' => 'kelenturan',
        'balance' => 'keseimbangan',
    ];

    /** Label penilaian lama (huruf kecil) → label yang tampil di aplikasi. */
    public const RATINGS = [
        'elite' => 'Elit',
        'excellent' => 'Sangat Baik',
        'very good' => 'Sangat Baik',
        'good' => 'Baik',
        'above average' => 'Di Atas Rata-rata',
        'diatas rata-rata' => 'Di Atas Rata-rata',
        'average' => 'Rata-rata',
        'fair' => 'Cukup',
        'below average' => 'Di Bawah Rata-rata',
        'di bawah rata-rata' => 'Di Bawah Rata-rata',
        'below' => 'Di Bawah Rata-rata',
        'weak' => 'Lemah',
        'poor' => 'Buruk',
        'very poor' => 'Sangat Buruk',
        'normal' => 'Normal',
        'abnormal' => 'Tidak Normal',
        'optimal' => 'Optimal',
    ];

    /** Kolom berisi label penilaian (nama lama). */
    private const RATING_COLUMNS = [
        'rating', 'hex_rating', 'ill_rating', 'pushup_rating', 'situp_rating',
        'steps50_result', 'steps100_result', 'std_anterior', 'std_pm', 'std_pl', 'std_composite',
    ];

    /** [tabel lama, kolom lama, tabel induk lama] */
    private const FOREIGN_KEYS = [
        ['users', 'athlete_id', 'athletes'],
        ['test_results', 'user_id', 'users'],
        ['test_results', 'athlete_id', 'athletes'],
        ['mental_assessments', 'user_id', 'users'],
        ['mental_assessments', 'athlete_id', 'athletes'],
        ['taktik_assessments', 'user_id', 'users'],
        ['taktik_assessments', 'athlete_id', 'athletes'],
    ];

    public function up(): void
    {
        $this->convertValues(self::TEST_TYPES, array_change_key_case(self::RATINGS));

        Schema::disableForeignKeyConstraints();
        foreach (self::FOREIGN_KEYS as [$table, $column]) {
            Schema::table($table, fn(Blueprint $t) => $t->dropForeign([$column]));
        }

        foreach (self::COLUMNS as $table => $columns) {
            Schema::table($table, function (Blueprint $t) use ($columns) {
                foreach ($columns as $old => $new) {
                    $t->renameColumn($old, $new);
                }
            });
        }
        foreach (self::TABLES as $old => $new) {
            Schema::rename($old, $new);
        }

        foreach (self::FOREIGN_KEYS as [$table, $column, $parent]) {
            Schema::table(self::TABLES[$table], fn(Blueprint $t) => $t
                ->foreign(self::COLUMNS[$table][$column])
                ->references('id')->on(self::TABLES[$parent])
                ->nullOnDelete());
        }
        Schema::enableForeignKeyConstraints();
    }

    public function down(): void
    {
        Schema::disableForeignKeyConstraints();
        foreach (self::FOREIGN_KEYS as [$table, $column]) {
            Schema::table(self::TABLES[$table], fn(Blueprint $t) => $t->dropForeign([self::COLUMNS[$table][$column]]));
        }

        foreach (self::TABLES as $old => $new) {
            Schema::rename($new, $old);
        }
        foreach (self::COLUMNS as $table => $columns) {
            Schema::table($table, function (Blueprint $t) use ($columns) {
                foreach ($columns as $old => $new) {
                    $t->renameColumn($new, $old);
                }
            });
        }

        foreach (self::FOREIGN_KEYS as [$table, $column, $parent]) {
            Schema::table($table, fn(Blueprint $t) => $t
                ->foreign($column)->references('id')->on($parent)->nullOnDelete());
        }
        Schema::enableForeignKeyConstraints();

        // shortcut: label penilaian dikembalikan ke bentuk Inggris umum; asal-usul per skala lama
        // (mis. 'Diatas Rata-rata' vs 'Above Average') tidak bisa dipulihkan. Pakai backup jika perlu persis.
        $ratings = array_flip(array_reverse(self::RATINGS, true));
        $ratings = array_map('ucwords', $ratings);
        $this->convertValues(array_flip(self::TEST_TYPES), array_change_key_case($ratings));
    }

    /** Ubah isi jenis tes & label penilaian di tabel test_results (nama lama). */
    private function convertValues(array $types, array $ratings): void
    {
        foreach ($types as $from => $to) {
            DB::table('test_results')->where('test_type', $from)->update(['test_type' => $to]);
        }
        foreach (self::RATING_COLUMNS as $column) {
            foreach ($ratings as $from => $to) {
                DB::table('test_results')
                    ->whereRaw("LOWER(TRIM($column)) = ?", [$from])
                    ->update([$column => $to]);
            }
        }
    }
};
