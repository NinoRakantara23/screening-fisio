<?php
// app/Models/Athlete.php
namespace App\Models;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Athlete extends Model
{
    use HasFactory, SoftDeletes;

    public const POSITIONS = ['Penyerang', 'Gelandang', 'Bek', 'Kiper'];

    protected $fillable = [
        'nama',
        'tempat_lahir',
        'tanggal_lahir',
        'usia',
        'jenis_kelamin',
        'posisi',
        'tinggi_badan',
        'berat_badan',
        'no_hp',
        'foto',
        'catatan',
        'aktif',
    ];

    protected $table = 'atlet';

    protected $casts = ['aktif' => 'boolean'];

    public function getDisplayPositionAttribute(): ?string
    {
        return match (mb_strtolower(trim((string) $this->posisi))) {
            'penyerang', 'striker', 'forward', 'winger', 'sayap' => 'Penyerang',
            'gelandang', 'playmaker', 'midfielder' => 'Gelandang',
            'bek', 'defender' => 'Bek',
            'kiper', 'goalkeeper' => 'Kiper',
            default => $this->posisi,
        };
    }

    /** Kategori norma tes ('putra'/'putri') dari jenis kelamin atlet (M/F atau data lama). */
    public function getJenisKelaminNormaAttribute(): ?string
    {
        return match (mb_strtolower(trim((string) $this->jenis_kelamin))) {
            'm', 'l', 'putra', 'pria', 'laki-laki' => 'putra',
            'f', 'p', 'putri', 'wanita', 'perempuan' => 'putri',
            default => null,
        };
    }

    public function getJenisKelaminLabelAttribute(): ?string
    {
        return ['putra' => 'Laki-laki', 'putri' => 'Perempuan'][$this->jenis_kelamin_norma] ?? null;
    }

    /** Usia pada tanggal tertentu (default hari ini); dihitung dari tanggal lahir bila ada. */
    public function usiaPada($date = null): ?int
    {
        if (!$this->tanggal_lahir) {
            return $this->usia;
        }

        return (int) \Carbon\Carbon::parse($this->tanggal_lahir)->diffInYears($date ?? now());
    }

    public function getFotoUrlAttribute(): ?string
    {
        return $this->foto ? asset($this->foto) : null;
    }

    public function testResults()
    {
        return $this->hasMany(TestResult::class, 'atlet_id');
    }

    public function mentalAssessments()
    {
        return $this->hasMany(MentalAssessment::class, 'atlet_id');
    }

    public function taktikAssessments()
    {
        return $this->hasMany(TaktikAssessment::class, 'atlet_id');
    }

    /**
     * Batasi query tes/assessment ke atlet ini.
     * Data lama tanpa atlet_id hanya dicocokkan lewat nama jika nama itu
     * tidak dipakai atlet lain, supaya data atlet bernama sama tidak tercampur.
     *
     * @template TModel of Model
     * @param  Builder<TModel>  $query
     * @return Builder<TModel>
     */
    public function constrainRecords(Builder $query): Builder
    {
        $hasDuplicateName = static::withTrashed()
            ->where('nama', $this->nama)
            ->where('id', '!=', $this->id)
            ->exists();

        return $query->where(function (Builder $query) use ($hasDuplicateName) {
            $query->where('atlet_id', $this->id);

            if (!$hasDuplicateName) {
                $query->orWhere(fn(Builder $legacy) => $legacy
                    ->whereNull('atlet_id')
                    ->where('nama', $this->nama));
            }
        });
    }

    /**
     * Hitung progress screening (berapa jenis_tes unik sudah diisi)
     */
    public function getProgressAttribute(): int
    {
        $done = $this->testResults()->distinct('jenis_tes')->count('jenis_tes');
        return (int) min(100, ($done / 10) * 100);
    }
}
