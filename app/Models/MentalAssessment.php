<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class MentalAssessment extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'pengguna_id',
        'atlet_id',
        'nama',
        'tanggal_penilaian',
        'kepercayaan_diri',
        'kepercayaan_diri_catatan',
        'konsentrasi',
        'konsentrasi_catatan',
        'kecemasan',
        'kecemasan_catatan',
        'motivasi',
        'motivasi_catatan',
        'semangat_tim',
        'semangat_tim_catatan',
        'penanganan_tekanan',
        'penanganan_tekanan_catatan',
        'penilaian_keseluruhan',
        'rekomendasi',
    ];

    protected $table = 'penilaian_mental';

    protected $casts = [
        'tanggal_penilaian' => 'datetime',
    ];

    public function athlete()
    {
        return $this->belongsTo(Athlete::class, 'atlet_id');
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'pengguna_id');
    }

    /**
     * Hitung rata-rata skor mental
     */
    public function getAverageScoreAttribute(): float
    {
        $scores = [
            $this->kepercayaan_diri,
            $this->konsentrasi,
            $this->kecemasan,
            $this->motivasi,
            $this->semangat_tim,
            $this->penanganan_tekanan,
        ];

        $validScores = array_filter($scores, fn($score) => $score !== null);
        return count($validScores) > 0 ? round(array_sum($validScores) / count($validScores), 2) : 0;
    }

    /**
     * Kategori mental
     */
    public static function getCategories(): array
    {
        return [
            'kepercayaan_diri' => 'Kepercayaan Diri',
            'konsentrasi' => 'Konsentrasi',
            'kecemasan' => 'Kecemasan',
            'motivasi' => 'Motivasi',
            'semangat_tim' => 'Semangat Tim',
            'penanganan_tekanan' => 'Penanganan Tekanan',
        ];
    }

    public static function getScoreLabels(): array
    {
        $labels = array_fill_keys(array_keys(self::getCategories()), [
            1 => 'Sangat kurang',
            2 => 'Kurang',
            3 => 'Cukup',
            4 => 'Baik',
            5 => 'Sangat baik',
        ]);

        $labels['kecemasan'] = [
            1 => 'Sangat cemas',
            2 => 'Cemas',
            3 => 'Cukup tenang',
            4 => 'Tenang',
            5 => 'Sangat tenang',
        ];

        return $labels;
    }
}
