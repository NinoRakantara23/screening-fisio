<?php
// ============================================================
// app/Http/Controllers/DashboardController.php
// ============================================================
namespace App\Http\Controllers;

use App\Models\Athlete;
use App\Models\MentalAssessment;
use App\Models\TaktikAssessment;
use App\Models\TestResult;
use Carbon\Carbon;

class DashboardController extends Controller
{
    public function index()
    {
        $isAdmin = auth()->user()->peran === 'admin';
        $isCoach = auth()->user()->peran === 'pelatih';
        $includePhysical = in_array(auth()->user()->peran, ['admin', 'fisio'], true);
        $includeCoachAssessments = $isAdmin || $isCoach;

        // Total Atlet Aktif - REAL-TIME
        $totalAthletes = Athlete::count();

        $physicalTestTypes = [
            'daya_tahan' => ['label' => 'Daya Tahan', 'color' => '#00E676'],
            'kecepatan' => ['label' => 'Kecepatan', 'color' => '#FFD740'],
            'kelincahan' => ['label' => 'Kelincahan', 'color' => '#40C4FF'],
            'kekuatan' => ['label' => 'Kekuatan', 'color' => '#FF6E6E'],
            'daya_ledak' => ['label' => 'Daya Ledak', 'color' => '#FFAB40'],
            'akurasi' => ['label' => 'Akurasi', 'color' => '#26C6DA'],
            'reaksi' => ['label' => 'Reaksi', 'color' => '#F06292'],
            'koordinasi' => ['label' => 'Koordinasi', 'color' => '#B39DDB'],
            'kelenturan' => ['label' => 'Fleksibilitas', 'color' => '#AED581'],
            'keseimbangan' => ['label' => 'Keseimbangan', 'color' => '#FF8A65'],
        ];
        $typesOfTests = ($includePhysical ? count($physicalTestTypes) : 0) + ($includeCoachAssessments ? 2 : 0);

        $mentalAssessments = $includeCoachAssessments ? MentalAssessment::all() : collect();
        $taktikAssessments = $includeCoachAssessments ? TaktikAssessment::all() : collect();

        $totalTestsToday = 0;
        $mentalAssessmentsToday = 0;
        $taktikAssessmentsToday = 0;
        if ($includePhysical) {
            $totalTestsToday += TestResult::whereDate('created_at', Carbon::today())->count();
        }
        if ($includeCoachAssessments) {
            $mentalAssessmentsToday = MentalAssessment::whereDate('created_at', Carbon::today())->count();
            $taktikAssessmentsToday = TaktikAssessment::whereDate('created_at', Carbon::today())->count();
            $totalTestsToday += $mentalAssessmentsToday + $taktikAssessmentsToday;
        }

        $allAthletes = Athlete::orderByDesc('updated_at')->get(['id', 'nama', 'posisi', 'updated_at']);
        $athleteIds = $allAthletes->pluck('id');
        $athleteNames = $allAthletes->pluck('nama')->map(fn($name) => mb_strtolower(trim($name)));

        $allPhysicalResults = $includePhysical
            ? TestResult::query()
                ->whereIn('atlet_id', $athleteIds)
                ->orWhere(function ($query) use ($athleteNames) {
                    $query->whereNull('atlet_id')->whereIn('nama', $athleteNames);
                })
                ->get(['atlet_id', 'nama', 'jenis_tes'])
            : collect();
        $physicalById = $allPhysicalResults->whereNotNull('atlet_id')->groupBy('atlet_id');
        $physicalByName = $allPhysicalResults->whereNull('atlet_id')->groupBy(fn($result) => mb_strtolower(trim($result->nama)));
        $mentalById = $mentalAssessments->whereNotNull('atlet_id')->groupBy('atlet_id');
        $mentalByName = $mentalAssessments->whereNull('atlet_id')->groupBy(fn($assessment) => mb_strtolower(trim($assessment->nama)));
        $taktikById = $taktikAssessments->whereNotNull('atlet_id')->groupBy('atlet_id');
        $taktikByName = $taktikAssessments->whereNull('atlet_id')->groupBy(fn($assessment) => mb_strtolower(trim($assessment->nama)));

        $athleteProgress = $allAthletes->map(function ($athlete) use ($physicalById, $physicalByName, $mentalById, $mentalByName, $taktikById, $taktikByName, $isAdmin, $isCoach) {
            $nameKey = mb_strtolower(trim($athlete->nama));
            $physicalResults = collect($physicalById->get($athlete->id, []))
                ->concat($physicalByName->get($nameKey, collect()));
            $physicalTypesCollection = $physicalResults->pluck('jenis_tes')->map(fn($type) => mb_strtolower($type))->unique();
            $physicalTypes = $physicalTypesCollection->count();
            $mentalCount = collect($mentalById->get($athlete->id, []))->concat($mentalByName->get($nameKey, collect()))->count();
            $taktikCount = collect($taktikById->get($athlete->id, []))->concat($taktikByName->get($nameKey, collect()))->count();
            if ($isCoach) {
                $completed = ($mentalCount > 0 ? 1 : 0) + ($taktikCount > 0 ? 1 : 0);
                $moduleCount = 2;
            } else {
                $completed = $physicalTypes + ($isAdmin && $mentalCount > 0 ? 1 : 0) + ($isAdmin && $taktikCount > 0 ? 1 : 0);
                $moduleCount = $isAdmin ? 12 : 10;
            }

            $athlete->physical_test_count = $physicalTypes;
            $athlete->physical_test_types_done = $physicalTypesCollection->values()->all();
            $athlete->mental_assessment_count = $mentalCount;
            $athlete->taktik_assessment_count = $taktikCount;
            $athlete->completed_module_count = $completed;
            $athlete->dashboard_progress = min(100, ($completed / $moduleCount) * 100);
            $athlete->module_count = $moduleCount;

            return $athlete;
        });

        $athletesWithTests = $athleteProgress->where('completed_module_count', '>', 0)->count();
        $completionRate = $totalAthletes > 0 ? round(($athletesWithTests / $totalAthletes) * 100) : 0;
        $recentAthletes = $athleteProgress->take(5)->values();

        // Stats nilai tes - menggunakan field yang sesuai per test type
        $avgYoyo = '—';
        $bestSpeed = '—';
        $avgAgility = '—';
        $maxPushup = '—';
        if ($includePhysical) {
            $avgYoyo = TestResult::whereRaw('LOWER(jenis_tes) = ?', ['daya_tahan'])
                ->whereNotNull('jarak_tempuh')
                ->avg('jarak_tempuh');
            $avgYoyo = $avgYoyo ? number_format($avgYoyo, 0) . 'm' : '—';

            $bestSpeed = TestResult::whereRaw('LOWER(jenis_tes) = ?', ['kecepatan'])
                ->whereNotNull('waktu_tempuh')
                ->min('waktu_tempuh');
            $bestSpeed = $bestSpeed ? number_format($bestSpeed, 2) . 's' : '—';

            $avgAgility = TestResult::whereRaw('LOWER(jenis_tes) = ?', ['kelincahan'])
                ->whereNotNull('hexagonal_rata_rata')
                ->avg('hexagonal_rata_rata');
            $avgAgility = $avgAgility ? number_format($avgAgility, 2) . 's' : '—';

            $maxPushup = TestResult::whereRaw('LOWER(jenis_tes) = ?', ['kekuatan'])
                ->whereNotNull('tekan_tubuh_jumlah')
                ->max('tekan_tubuh_jumlah');
            $maxPushup = $maxPushup ? $maxPushup : '—';
        }

        $trendStart = Carbon::today()->subDays(13);
        $dailyTestCounts = $includePhysical
            ? TestResult::query()
                ->whereDate('tanggal_tes', '>=', $trendStart)
                ->whereDate('tanggal_tes', '<=', Carbon::today())
                ->selectRaw('DATE(tanggal_tes) as test_day, COUNT(*) as total')
                ->groupBy('test_day')
                ->pluck('total', 'test_day')
            : collect();

        $dailyMentalCounts = $includeCoachAssessments
            ? MentalAssessment::query()
                ->whereDate('tanggal_penilaian', '>=', $trendStart)
                ->whereDate('tanggal_penilaian', '<=', Carbon::today())
                ->selectRaw('DATE(tanggal_penilaian) as test_day, COUNT(*) as total')
                ->groupBy('test_day')
                ->pluck('total', 'test_day')
            : collect();
        $dailyTaktikCounts = $includeCoachAssessments
            ? TaktikAssessment::query()
                ->whereDate('tanggal_penilaian', '>=', $trendStart)
                ->whereDate('tanggal_penilaian', '<=', Carbon::today())
                ->selectRaw('DATE(tanggal_penilaian) as test_day, COUNT(*) as total')
                ->groupBy('test_day')
                ->pluck('total', 'test_day')
            : collect();

        $testTrend = collect(range(0, 13))->map(function ($offset) use ($trendStart, $dailyTestCounts, $dailyMentalCounts, $dailyTaktikCounts, $includePhysical, $includeCoachAssessments) {
            $date = $trendStart->copy()->addDays($offset);
            $dateKey = $date->toDateString();
            $physicalCount = $includePhysical ? (int) $dailyTestCounts->get($dateKey, 0) : 0;
            $mentalCount = $includeCoachAssessments ? (int) $dailyMentalCounts->get($dateKey, 0) : 0;
            $taktikCount = $includeCoachAssessments ? (int) $dailyTaktikCounts->get($dateKey, 0) : 0;

            return [
                'date' => $dateKey,
                'label' => $date->format('d M'),
                'weekday' => $date->translatedFormat('D'),
                'physical' => $physicalCount,
                'mental' => $mentalCount,
                'taktik' => $taktikCount,
                'count' => $physicalCount + $mentalCount + $taktikCount,
            ];
        });

        $testTypeStats = collect();
        if ($includePhysical) {
            $physicalTypeCounts = TestResult::query()
                ->selectRaw('LOWER(jenis_tes) as type_key, COUNT(*) as total')
                ->groupBy('type_key')
                ->pluck('total', 'type_key');
            $testTypeStats = collect($physicalTestTypes)->map(function ($type, $key) use ($physicalTypeCounts) {
                return [
                    'key' => $key,
                    'label' => $type['label'],
                    'color' => $type['color'],
                    'count' => (int) $physicalTypeCounts->get($key, 0),
                ];
            })->values();
        }
        if ($includeCoachAssessments) {
            $testTypeStats->push(
                ['key' => 'mental', 'label' => 'Assessment mental', 'color' => '#F06292', 'count' => $mentalAssessments->count()],
                ['key' => 'taktik', 'label' => 'Assessment taktik', 'color' => '#B39DDB', 'count' => $taktikAssessments->count()]
            );
        }

        $averageAssessmentScore = fn($assessments) => $assessments->filter(fn($assessment) => $assessment->average_score > 0)->avg('average_score');
        $avgMentalAssessment = $includeCoachAssessments && $averageAssessmentScore($mentalAssessments) !== null
            ? number_format($averageAssessmentScore($mentalAssessments), 1) . '/5'
            : '—';
        $avgTaktikAssessment = $includeCoachAssessments && $averageAssessmentScore($taktikAssessments) !== null
            ? number_format($averageAssessmentScore($taktikAssessments), 1) . '/5'
            : '—';

        return view('dashboard.index', compact(
            'totalAthletes',
            'typesOfTests',
            'isAdmin',
            'isCoach',
            'includePhysical',
            'includeCoachAssessments',
            'totalTestsToday',
            'mentalAssessmentsToday',
            'taktikAssessmentsToday',
            'completionRate',
            'avgYoyo',
            'bestSpeed',
            'avgAgility',
            'maxPushup',
            'avgMentalAssessment',
            'avgTaktikAssessment',
            'testTrend',
            'testTypeStats',
            'recentAthletes',
            'physicalTestTypes'
        ));
    }
}
