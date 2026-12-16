<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\MentalAssessment;
use App\Models\TaktikAssessment;
use Barryvdh\Dompdf\Facade\Pdf;
use Illuminate\Support\Str;

class ReportsController extends Controller
{
    public function index()
    {
        $mentalAssessments = MentalAssessment::with('athlete', 'user')
            ->where('pengguna_id', auth()->id())
            ->latest()
            ->get();

        $taktikAssessments = TaktikAssessment::with('athlete', 'user')
            ->where('pengguna_id', auth()->id())
            ->latest()
            ->get();

        return view('reports.index', compact('mentalAssessments', 'taktikAssessments'));
    }

    public function exportPdf()
    {
        $mentalAssessments = MentalAssessment::with('athlete', 'user')
            ->where('pengguna_id', auth()->id())
            ->latest()
            ->get();

        $taktikAssessments = TaktikAssessment::with('athlete', 'user')
            ->where('pengguna_id', auth()->id())
            ->latest()
            ->get();

        $pdf = Pdf::loadView('reports.pdf', compact('mentalAssessments', 'taktikAssessments'));

        return $pdf->download('laporan_assessment_pelatih_' . auth()->user()->nama . '_' . now()->format('Y-m-d') . '.pdf');
    }

    public function exportExcel()
    {
        $mentalAssessments = MentalAssessment::with('athlete')
            ->where('pengguna_id', auth()->id())
            ->latest()
            ->get();

        $taktikAssessments = TaktikAssessment::with('athlete')
            ->where('pengguna_id', auth()->id())
            ->latest()
            ->get();

        $filename = 'laporan_assessment_pelatih_' . Str::slug(auth()->user()->nama, '_') . '_' . now()->format('Y-m-d') . '.csv';

        // Kolom aspek diambil dari daftar resmi di model, sehingga selalu sama dengan form assessment.
        $sections = [
            ['Assessment Mental', MentalAssessment::getCategories(), $mentalAssessments, []],
            ['Assessment Taktik', TaktikAssessment::getCategories(), $taktikAssessments, ['catatan_formasi' => 'Catatan Formasi']],
        ];

        $callback = function () use ($sections) {
            $handle = fopen('php://output', 'w');
            fwrite($handle, "\xEF\xBB\xBF"); // BOM agar huruf Indonesia tampil benar di Excel
            $put = fn(array $row) => fputcsv($handle, array_map([self::class, 'csvCell'], $row));

            foreach ($sections as $index => [$title, $aspects, $assessments, $extra]) {
                if ($index > 0) {
                    $put([]);
                }
                $put([$title]);
                $put(['Atlet', 'Tanggal Assessment', ...array_values($aspects), 'Rata-rata Skor',
                    'Penilaian Keseluruhan', 'Rekomendasi', ...array_values($extra)]);

                foreach ($assessments as $assessment) {
                    $put([
                        $assessment->athlete?->nama ?? $assessment->nama ?? '-',
                        $assessment->tanggal_penilaian?->format('d M Y H:i') ?? '-',
                        ...array_map(fn($field) => $assessment->{$field}, array_keys($aspects)),
                        number_format($assessment->average_score, 2, ',', ''),
                        $assessment->penilaian_keseluruhan,
                        $assessment->rekomendasi,
                        ...array_map(fn($field) => $assessment->{$field}, array_keys($extra)),
                    ]);
                }
            }

            fclose($handle);
        };

        return response()->streamDownload($callback, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    /**
     * Cegah "formula injection": teks yang diawali = + - @ (atau tab/enter) akan dijalankan
     * sebagai rumus oleh Excel. Tambahkan tanda kutip satu agar dibaca sebagai teks biasa.
     * Angka (mis. skor -1 atau 4.5) tidak diubah.
     */
    public static function csvCell($value)
    {
        if (is_string($value) && $value !== '' && !is_numeric($value)
            && in_array($value[0], ['=', '+', '-', '@', "\t", "\r"], true)) {
            return "'" . $value;
        }

        return $value;
    }
}