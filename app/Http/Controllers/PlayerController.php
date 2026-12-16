<?php

namespace App\Http\Controllers;

use App\Models\Athlete;
use App\Models\MentalAssessment;
use App\Models\TaktikAssessment;
use App\Models\TestResult;
use App\Models\User;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class PlayerController extends Controller
{
    /* ---------- Helper ---------- */

    private function athlete(): Athlete
    {
        $athlete = auth()->user()->athlete;
        abort_if(!$athlete, 403, 'Akun ini belum terhubung dengan data atlet.');
        return $athlete;
    }

    private function scopeAthlete($query, Athlete $athlete)
    {
        return $athlete->constrainRecords($query);
    }

    private function allResults(Athlete $athlete): Collection
    {
        return $this->scopeAthlete(TestResult::query(), $athlete)->latest('tanggal_tes')->get();
    }

    private function latestByType(Collection $results): Collection
    {
        return $results->groupBy(fn($r) => mb_strtolower($r->jenis_tes))->map->first();
    }

    /** Skor 1–5 dari model TestResult (skala yang sama dengan halaman fisio) diubah ke persen. */
    private function percentOf(TestResult $result): ?int
    {
        $score = $result->rating_score;
        return $score !== null ? (int) round($score / 5 * 100) : null;
    }

    private function gradeFor(?float $percent): string
    {
        return match (true) {
            $percent === null => '—',
            $percent >= 90 => 'A',
            $percent >= 85 => 'A-',
            $percent >= 80 => 'B+',
            $percent >= 75 => 'B',
            $percent >= 70 => 'B-',
            $percent >= 65 => 'C+',
            $percent >= 60 => 'C',
            default        => 'D',
        };
    }

    private function overall(Collection $latest): array
    {
        $percents = $latest->map(fn($r) => $this->percentOf($r))->filter(fn($p) => $p !== null);
        return [$percents, $this->gradeFor($percents->isEmpty() ? null : $percents->avg())];
    }

    /* ---------- Halaman ---------- */

    public function dashboard()
    {
        $athlete = $this->athlete();
        $all = $this->allResults($athlete);
        $latest = $this->latestByType($all);
        [$percents, $grade] = $this->overall($latest);

        $ofType = fn(string $type) => $all->filter(fn($r) => mb_strtolower($r->jenis_tes) === $type);

        $yoyo  = $ofType('daya_tahan')->whereNotNull('jarak_tempuh')->max('jarak_tempuh');
        $kecepatan = $ofType('kecepatan')->whereNotNull('waktu_tempuh')->min('waktu_tempuh');
        $agi   = $latest->get('kelincahan')?->hexagonal_rata_rata;

        $mental = $this->scopeAthlete(MentalAssessment::query(), $athlete)->latest('tanggal_penilaian')->first();
        $taktik = $this->scopeAthlete(TaktikAssessment::query(), $athlete)->latest('tanggal_penilaian')->first();

        $stats = [
            ['value' => $yoyo  !== null ? number_format($yoyo, 0) . 'm' : '—', 'label' => 'YoYo Terbaik', 'color' => '#00E676'],
            ['value' => $kecepatan !== null ? number_format($kecepatan, 1) . 's' : '—', 'label' => 'Lari 50 Meter', 'color' => '#FFD740'],
            ['value' => $agi   !== null ? number_format($agi, 1) . 's'   : '—', 'label' => 'Kelincahan',    'color' => '#40C4FF'],
            ['value' => $mental ? $mental->average_score . '/5' : '—',           'label' => 'Skor Mental', 'color' => '#B39DDB'],
            ['value' => $taktik ? $taktik->average_score . '/5' : '—',           'label' => 'Skor Taktik', 'color' => '#FFAB40'],
        ];

        $progress = collect([
            'daya_tahan' => 'Daya Tahan Yo-Yo', 'kecepatan' => 'Kecepatan (Lari 50 Meter)',
            'kelincahan' => 'Kelincahan', 'kekuatan' => 'Kekuatan',
            'daya_ledak' => 'Daya Ledak (Lompatan)',
        ])->map(fn($label, $type) => ['label' => $label, 'percent' => $percents->get($type)]);

        return view('player.dashboard', [
            'athlete'     => $athlete,
            'firstName'   => Str::before($athlete->nama, ' '),
            'grade'       => $grade,
            'lastTest'    => $all->first()?->tanggal_tes,
            'stats'       => $stats,
            'progress'    => $progress,
            'recentTests' => $all->take(5),
            'mental'      => $mental,
            'taktik'      => $taktik,
        ]);
    }

    public function tests()
    {
        $athlete = $this->athlete();
        $latest = $this->latestByType($this->allResults($athlete));
        [, $grade] = $this->overall($latest);

        $groups = [
            'Endurance & Kecepatan'        => ['daya_tahan', 'kecepatan', 'kelincahan'],
            'Kekuatan & Power'             => ['kekuatan', 'daya_ledak'],
            'Skill, Reaksi & Koordinasi'   => ['akurasi', 'reaksi', 'koordinasi'],
            'Fleksibilitas & Keseimbangan' => ['kelenturan', 'keseimbangan'],
        ];
        $labels = collect($groups)->flatten()->mapWithKeys(
            fn($type) => [$type => (new TestResult(['jenis_tes' => $type]))->test_type_label]
        );

        return view('player.tests', compact('athlete', 'latest', 'grade', 'groups', 'labels'));
    }

    public function mental(Request $request)
    {
        return $this->assessmentPage(MentalAssessment::class, 'mental', 'Assessment Mental', $request);
    }

    public function taktik(Request $request)
    {
        return $this->assessmentPage(TaktikAssessment::class, 'taktik', 'Assessment Taktik', $request);
    }

    private function assessmentPage(string $model, string $type, string $title, Request $request)
    {
        $athlete = $this->athlete();

        // Query dibatasi ke atlet ini, jadi ?id= milik atlet lain otomatis 404.
        $history = $this->scopeAthlete($model::query(), $athlete)->latest('tanggal_penilaian')->get();
        $assessment = $request->filled('id')
            ? $history->firstWhere('id', (int) $request->query('id'))
            : $history->first();
        abort_if($request->filled('id') && !$assessment, 404);

        return view('player.assessment', [
            'athlete'     => $athlete,
            'type'        => $type,
            'title'       => $title,
            'assessment'  => $assessment,
            'history'     => $history,
            'categories'  => $model::getCategories(),
            'scoreLabels' => $model::getScoreLabels(),
        ]);
    }

    public function profile()
    {
        $athlete = $this->athlete();

        return view('player.profile', [
            'athlete' => $athlete,
            'testCount' => $this->allResults($athlete)->count(),
        ]);
    }

    public function updateProfile(Request $request)
    {
        $data = $request->validate([
            'no_hp'  => ['required', 'string', 'max:20', 'regex:/^[0-9+\s().-]+$/'],
            'tinggi_badan' => ['nullable', 'numeric', 'between:100,250'],
            'berat_badan' => ['nullable', 'numeric', 'between:30,200'],
        ]);

        $data['no_hp'] = User::normalizePhone($data['no_hp']);
        Validator::make(
            ['no_hp' => $data['no_hp']],
            [
                'no_hp' => [
                    'required',
                    'regex:/^0[0-9]{8,14}$/',
                    Rule::unique('pengguna', 'no_hp')->ignore($request->user()->id),
                ],
            ],
            [
                'no_hp.regex' => 'Nomor HP harus berupa nomor Indonesia yang valid.',
                'no_hp.unique' => 'Nomor HP tersebut sudah digunakan akun lain.',
            ]
        )->validate();

        $athlete = $this->athlete();
        DB::transaction(function () use ($athlete, $request, $data) {
            $athlete->update($data);
            $request->user()->update(['no_hp' => $data['no_hp']]);
        });

        return back()->with('success', 'Profil berhasil diperbarui.');
    }

    public function pdf()
    {
        $athlete = $this->athlete();
        $results = $this->allResults($athlete);

        if ($results->isEmpty()) {
            return back()->with('error', 'Belum ada data tes untuk diunduh.');
        }

        return Pdf::loadView('report.pdf', [
            'profileResult' => $athlete,
            'testResults'   => $results,
            'printedBy'     => auth()->user()->nama,
        ])->setPaper('a4', 'portrait')
          ->download('laporan-screening-' . Str::slug($athlete->nama) . '.pdf');
    }
}