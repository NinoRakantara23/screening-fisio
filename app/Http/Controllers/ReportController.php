<?php
// app/Http/Controllers/ReportController.php
namespace App\Http\Controllers;

use App\Models\Athlete;
use App\Models\TestResult;
use App\Exports\ScreeningExcelExport;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Barryvdh\DomPDF\Facade\Pdf;

class ReportController extends Controller
{
    public function index(Request $request)
    {
        [$athletes, $testResults, $position, $date] = $this->filteredReportData($request);

        $resultsByAthleteId = $testResults->filter(fn($result) => $result->atlet_id)
            ->groupBy('atlet_id');
        $resultsByLegacyName = $testResults->filter(fn($result) => !$result->atlet_id)
            ->groupBy(fn($result) => mb_strtolower(trim($result->nama)));

        $reportResults = collect();
        $reports = $athletes->map(function ($athlete) use ($resultsByAthleteId, $resultsByLegacyName, &$reportResults) {
            $matchedResults = collect($resultsByAthleteId->get($athlete->id, []))
                ->concat($resultsByLegacyName->get(mb_strtolower(trim($athlete->nama)), collect()))
                ->sortByDesc('tanggal_tes');
            $latestResults = $matchedResults
                ->groupBy(fn($result) => mb_strtolower($result->jenis_tes))
                ->map(fn($results) => $results->first());

            $reportResults = $reportResults->merge($latestResults->values());
            $ratingFor = function (string $type, array $fields = ['penilaian']) use ($latestResults) {
                $result = $latestResults->get($type);
                if (!$result) {
                    return null;
                }

                foreach ($fields as $field) {
                    if ($result->{$field}) {
                        return $result->{$field};
                    }
                }

                return 'Tersimpan';
            };

            return (object) [
                'atlet_id' => $athlete->id,
                'athlete_name' => $athlete->nama,
                'posisi' => $athlete->display_position,
                'yoyo_rating' => $ratingFor('daya_tahan'),
                'speed_rating' => $ratingFor('kecepatan'),
                'agility_rating' => $ratingFor('kelincahan', ['hexagonal_penilaian', 'illinois_penilaian', 'penilaian']),
                'strength_rating' => $ratingFor('kekuatan', ['tekan_tubuh_penilaian', 'duduk_baring_penilaian', 'penilaian']),
                'power_rating' => $ratingFor('daya_ledak'),
                'accuracy_rating' => $ratingFor('akurasi'),
                'reaction_rating' => $ratingFor('reaksi'),
                'coordination_rating' => $ratingFor('koordinasi'),
                'flexibility_rating' => $ratingFor('kelenturan'),
                'balance_rating' => $ratingFor('keseimbangan'),
                'test_count' => $latestResults->count(),
            ];
        })->values();

        $average = fn($field, $suffix, $decimals = 1) => $reportResults->pluck($field)
            ->filter(fn($value) => is_numeric($value))
            ->isNotEmpty()
            ? number_format((float) $reportResults->pluck($field)->filter(fn($value) => is_numeric($value))->avg(), $decimals) . $suffix
            : '—';

        $summaryStats = [
            ['value' => $average('jarak_tempuh', 'm', 0), 'label' => 'Rata-rata Yo-Yo', 'color' => '#00E676'],
            ['value' => $average('waktu_tempuh', 's', 2), 'label' => 'Rata-rata kecepatan', 'color' => '#FFD600'],
            ['value' => $average('hexagonal_rata_rata', 's', 2), 'label' => 'Rata-rata kelincahan', 'color' => '#4FC3F7'],
            ['value' => $average('hasil_terbaik', 'cm', 1), 'label' => 'Rata-rata lompatan', 'color' => '#FF9800'],
            ['value' => $average('jarak_jatuh_cm', 'cm', 1), 'label' => 'Rata-rata reaksi', 'color' => '#FF4444'],
        ];

        return view('report.index', compact('reports', 'position', 'date', 'summaryStats'));
    }

    private function filteredReportData(Request $request): array
    {
        $filters = $request->validate([
            'posisi' => ['nullable', 'string', 'in:' . implode(',', Athlete::POSITIONS)],
            'date' => ['nullable', 'date_format:Y-m-d'],
        ]);
        $position = $filters['posisi'] ?? null;
        $date = $filters['date'] ?? null;

        $athletesQuery = Athlete::query();
        if ($position) {
            $positionAliases = match ($position) {
                'Penyerang' => ['Penyerang', 'Striker', 'Forward', 'Winger', 'Sayap'],
                'Gelandang' => ['Gelandang', 'Playmaker', 'Midfielder'],
                'Bek' => ['Bek', 'Defender'],
                default => [$position],
            };
            $athletesQuery->whereIn('posisi', $positionAliases);
        }
        $athletes = $athletesQuery->orderBy('nama')->get();

        $athleteIds = $athletes->pluck('id');
        $athleteNames = $athletes->pluck('nama');
        $testResultsQuery = TestResult::query()
            ->where(function ($query) use ($athleteIds, $athleteNames) {
                $query->whereIn('atlet_id', $athleteIds)
                    ->orWhere(function ($legacyQuery) use ($athleteNames) {
                        $legacyQuery->whereNull('atlet_id')
                            ->whereIn('nama', $athleteNames);
                    });
            })
            ->latest('tanggal_tes');

        if ($date) {
            $testResultsQuery->whereDate('tanggal_tes', $date);
        }

        return [$athletes, $testResultsQuery->get(), $position, $date];
    }

    public function exportPdf(Request $request)
    {
        // ?athlete=<id> → PDF satu atlet; tanpa parameter → semua atlet sesuai filter.
        if ($request->filled('athlete')) {
            return $this->exportSingleAthletePdf(Athlete::findOrFail((int) $request->query('athlete')));
        }

        [$athletes, $testResults] = $this->filteredReportData($request);
        return $this->exportAllAthletesPdf($athletes, $testResults);
    }

    private function exportSingleAthletePdf(Athlete $athlete)
    {
        // Dicari lewat ID atlet (sama seperti halaman laporan), jadi tetap benar walau nama diganti atau kembar.
        $results = $athlete->constrainRecords(TestResult::query())->latest('tanggal_tes')->get();

        if ($results->isEmpty()) {
            return redirect()->back()->with('error', 'Belum ada hasil tes untuk atlet ini.');
        }

        $pdf = Pdf::loadView('report.pdf', [
            'profileResult' => $athlete,
            'testResults' => $results,
            'printedBy' => auth()->user()->nama ?? 'Fisioterapis',
        ])->setPaper('a4', 'portrait');

        return $pdf->download('laporan-screening-' . Str::slug($athlete->nama) . '.pdf');
    }

    private function exportAllAthletesPdf(Collection $athletes, Collection $allResults)
    {
        // Kelompokkan per atlet: lewat atlet_id, data lama tanpa atlet_id lewat nama (sama seperti index()).
        $athletesData = $athletes->map(fn($athlete) => [
            'profileResult' => $athlete,
            'testResults' => $allResults->filter(fn($result) => $result->atlet_id
                ? (int) $result->atlet_id === $athlete->id
                : mb_strtolower(trim($result->nama)) === mb_strtolower(trim($athlete->nama))),
        ])->filter(fn($data) => $data['testResults']->isNotEmpty())->values()->all();

        if (empty($athletesData)) {
            return redirect()->back()->with('error', 'Tidak ada data atlet untuk diexport');
        }

        // Generate PDF with all athletes
        $pdf = Pdf::loadView('report.all_pdf', [
            'athletes' => $athletesData,
            'printedBy' => auth()->user()->nama ?? 'Fisioterapis',
        ])
            ->setPaper('a4', 'portrait');

        return $pdf->download("laporan-screening-semua-atlet.pdf");
    }

    public function exportExcel(Request $request)
    {
        [, $results] = $this->filteredReportData($request);
        $xlsxPath = app(ScreeningExcelExport::class)->create($results);
        $filename = 'laporan-screening-' . now()->format('Y-m-d') . '.xlsx';

        return response()->download(
            $xlsxPath,
            $filename,
            ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet']
        )->deleteFileAfterSend(true);
    }

    public function athleteReport($id)
    {
        $athlete = Athlete::findOrFail($id);
        $results = $athlete->constrainRecords(TestResult::query())->latest('tanggal_tes')->get();

        return view('report.athlete', [
            'athlete' => $athlete,
            'results' => $results,
        ]);
    }
}

