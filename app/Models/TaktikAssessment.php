<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class TaktikAssessment extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'pengguna_id',
        'atlet_id',
        'nama',
        'tanggal_penilaian',
        'dribbling',
        'dribbling_catatan',
        'passing',
        'passing_catatan',
        'shooting',
        'shooting_catatan',
        'positioning',
        'positioning_catatan',
        'pembacaan_permainan',
        'pembacaan_permainan_catatan',
        'pengambilan_keputusan',
        'pengambilan_keputusan_catatan',
        'pertahanan',
        'pertahanan_catatan',
        'set_pieces',
        'set_pieces_catatan',
        'penilaian_keseluruhan',
        'rekomendasi',
        'catatan_formasi',
    ];

    protected $table = 'penilaian_taktik';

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
     * Hitung rata-rata skor taktik
     */
    public function getAverageScoreAttribute(): float
    {
        $scores = [
            $this->dribbling,
            $this->passing,
            $this->shooting,
            $this->positioning,
            $this->pembacaan_permainan,
            $this->pengambilan_keputusan,
            $this->pertahanan,
            $this->set_pieces,
        ];

        $validScores = array_filter($scores, fn($score) => $score !== null);
        return count($validScores) > 0 ? round(array_sum($validScores) / count($validScores), 2) : 0;
    }

    /**
     * Kategori taktik
     */
    public static function getCategories(): array
    {
        return [
            'dribbling' => 'Dribbling',
            'passing' => 'Passing',
            'shooting' => 'Shooting',
            'positioning' => 'Positioning',
            'pembacaan_permainan' => 'Pembacaan Permainan',
            'pengambilan_keputusan' => 'Pengambilan Keputusan',
            'pertahanan' => 'Pertahanan',
            'set_pieces' => 'Set Pieces',
        ];
    }

    public static function getScoreLabels(): array
    {
        return array_fill_keys(array_keys(self::getCategories()), [
            1 => 'Sangat kurang',
            2 => 'Kurang',
            3 => 'Cukup',
            4 => 'Baik',
            5 => 'Sangat baik',
        ]);
    }
}
