<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Athlete;
use App\Models\TestResult;
use App\Services\TestRatingCalculator;
use Illuminate\Validation\ValidationException;

class TestController extends Controller
{
    public function __construct(private TestRatingCalculator $calculator)
    {
    }

    /** Tes yang normanya dibedakan per jenis kelamin. */
    private const GENDER_BASED = ['kecepatan', 'kelincahan', 'kekuatan', 'daya_ledak', 'kelenturan'];

    /**
     * Aturan validasi pilihan atlet & tanda vital — dipakai semua form tes.
     * Identitas (nama, usia, jenis kelamin, dst.) tidak diterima dari form; diambil dari Data Atlet.
     */
    private array $identityRules = [
        'atlet_id' => 'required|integer|exists:atlet,id,deleted_at,NULL',
        'vital_td' => 'nullable|string',
        'vital_suhu' => 'nullable|string',
        'vital_nadi' => 'nullable|string',
        'vital_respirasi' => 'nullable|string',
        'keluhan' => 'nullable|string',
    ];

    /**
     * Semua Tes — index page
     */
    public function index()
    {
        return view('tests.index');
    }

    /**
     * Helper: ambil daftar atlet untuk dropdown form
     */
    private function athletes()
    {
        return Athlete::orderBy('nama')->get();
    }

    /**
     * Salin identitas terbaru atlet terpilih ke hasil tes. Disimpan sebagai potret saat tes,
     * jadi riwayat lama tetap menunjukkan data ketika tes dilakukan.
     */
    private function withAthlete(array $validated, string $testType): array
    {
        $athlete = Athlete::findOrFail($validated['atlet_id']);

        if (in_array($testType, self::GENDER_BASED, true) && !$athlete->jenis_kelamin_norma) {
            throw ValidationException::withMessages([
                'atlet_id' => 'Jenis kelamin atlet belum diisi. Lengkapi lewat Edit Atlet sebelum menyimpan tes ini.',
            ]);
        }

        return array_merge($validated, [
            'nama' => $athlete->nama,
            'usia' => $athlete->usiaPada($validated['tanggal_tes'] ?? null),
            'jenis_kelamin' => $athlete->jenis_kelamin_norma,
            'posisi' => $athlete->display_position,
            'tinggi_badan' => $athlete->tinggi_badan,
            'berat_badan' => $athlete->berat_badan,
            'no_hp' => $athlete->no_hp,
        ]);
    }

    private function saveTestResult(Request $request, array $validated, string $testType): TestResult
    {
        return TestResult::create(array_merge($validated, [
            'pengguna_id' => auth()->id(),
            'jenis_tes' => $testType,
        ]));
    }

    // ================================================================
    //  1. ENDURANCE — YoYo Test
    // ================================================================
    public function form_daya_tahan()
    {
        return view('forms.daya_tahan', ['athletes' => $this->athletes()]);
    }

    public function store_daya_tahan(Request $request)
    {
        $validated = $request->validate([
            ...$this->identityRules,
            'tanggal_tes' => 'required|date',
            'jarak_tempuh' => 'required|numeric|gt:0',
            'tingkatan' => 'nullable|string',
            'kesimpulan' => 'nullable|string',
        ]);

        $validated = $this->calculator->apply('daya_tahan', $this->withAthlete($validated, 'daya_tahan'));
        $this->saveTestResult($request, $validated, 'daya_tahan');

        return redirect()->route('forms.daya_tahan')
            ->with('success', 'Data tes Yo-Yo berhasil disimpan!');
    }

    // ================================================================
    //  2. SPEED — 50 Meter
    // ================================================================
    public function form_kecepatan()
    {
        return view('forms.kecepatan', ['athletes' => $this->athletes()]);
    }

    public function store_kecepatan(Request $request)
    {
        $validated = $request->validate([
            ...$this->identityRules,
            'tanggal_tes' => 'required|date',
            'waktu_tempuh' => 'required|numeric|gt:0',
            'kesimpulan' => 'nullable|string',
        ]);

        $validated = $this->calculator->apply('kecepatan', $this->withAthlete($validated, 'kecepatan'));
        $this->saveTestResult($request, $validated, 'kecepatan');

        return redirect()->route('forms.kecepatan')
            ->with('success', 'Data tes kecepatan berhasil disimpan!');
    }

    // ================================================================
    //  3. AGILITY — Hexagonal + Illinois
    // ================================================================
    public function form_kelincahan()
    {
        return view('forms.kelincahan', ['athletes' => $this->athletes()]);
    }

    public function store_kelincahan(Request $request)
    {
        $validated = $request->validate([
            ...$this->identityRules,
            'tanggal_tes' => 'required|date',
            'hexagonal_waktu1' => 'required|numeric|gt:0',
            'hexagonal_waktu2' => 'required|numeric|gt:0',
            'illinois_waktu' => 'required|numeric|gt:0',
            'kesimpulan' => 'nullable|string',
        ]);

        $validated = $this->calculator->apply('kelincahan', $this->withAthlete($validated, 'kelincahan'));
        $this->saveTestResult($request, $validated, 'kelincahan');

        return redirect()->route('forms.kelincahan')
            ->with('success', 'Data tes kelincahan berhasil disimpan!');
    }

    // ================================================================
    //  4. STRENGTH — Push Up & Sit Up
    // ================================================================
    public function form_kekuatan()
    {
        return view('forms.kekuatan', ['athletes' => $this->athletes()]);
    }

    public function store_kekuatan(Request $request)
    {
        $validated = $request->validate([
            ...$this->identityRules,
            'tanggal_tes' => 'required|date',
            'tekan_tubuh_jumlah' => 'required|integer|min:0',
            'tekan_tubuh_catatan' => 'nullable|string',
            'duduk_baring_jumlah' => 'required|integer|min:0',
            'duduk_baring_catatan' => 'nullable|string',
            'kesimpulan' => 'nullable|string',
        ]);

        $validated = $this->calculator->apply('kekuatan', $this->withAthlete($validated, 'kekuatan'));
        $this->saveTestResult($request, $validated, 'kekuatan');

        return redirect()->route('forms.kekuatan')
            ->with('success', 'Data tes kekuatan berhasil disimpan!');
    }

    // ================================================================
    //  5. POWER — Standing Long Jump
    // ================================================================
    public function form_daya_ledak()
    {
        return view('forms.daya_ledak', ['athletes' => $this->athletes()]);
    }

    public function store_daya_ledak(Request $request)
    {
        $validated = $request->validate([
            ...$this->identityRules,
            'tanggal_tes' => 'required|date',
            'percobaan1' => 'nullable|numeric|min:0',
            'percobaan2' => 'nullable|numeric|min:0',
            'percobaan3' => 'nullable|numeric|min:0',
            'hasil_terbaik' => 'required|numeric|gt:0',
            'kesimpulan' => 'nullable|string',
        ]);

        $validated = $this->calculator->apply('daya_ledak', $this->withAthlete($validated, 'daya_ledak'));
        $this->saveTestResult($request, $validated, 'daya_ledak');

        return redirect()->route('forms.daya_ledak')
            ->with('success', 'Data tes daya ledak berhasil disimpan!');
    }

    // ================================================================
    //  6. ACCURACY — Shooting
    // ================================================================
    public function form_akurasi()
    {
        return view('forms.akurasi', ['athletes' => $this->athletes()]);
    }

    public function store_akurasi(Request $request)
    {
        $validated = $request->validate([
            ...$this->identityRules,
            'tanggal_tes' => 'required|date',
            'tendangan1_waktu' => 'nullable|numeric|min:0',
            'tendangan1_keterangan' => 'required|in:sasaran,tali,gagal',
            'tendangan2_waktu' => 'nullable|numeric|min:0',
            'tendangan2_keterangan' => 'required|in:sasaran,tali,gagal',
            'tendangan3_waktu' => 'nullable|numeric|min:0',
            'tendangan3_keterangan' => 'required|in:sasaran,tali,gagal',
            'kesimpulan' => 'nullable|string',
        ]);

        $validated = $this->calculator->apply('akurasi', $this->withAthlete($validated, 'akurasi'));
        $this->saveTestResult($request, $validated, 'akurasi');

        return redirect()->route('forms.akurasi')
            ->with('success', 'Data Akurasi Tendangan berhasil disimpan!');
    }

    // ================================================================
    //  7. REACTION — Ruler Drop Test
    // ================================================================
    public function form_reaksi()
    {
        return view('forms.reaksi', ['athletes' => $this->athletes()]);
    }

    public function store_reaksi(Request $request)
    {
        $validated = $request->validate([
            ...$this->identityRules,
            'tanggal_tes' => 'required|date',
            'jarak_jatuh_cm' => 'required|numeric|gt:0',
            'kesimpulan' => 'nullable|string',
        ]);

        $validated = $this->calculator->apply('reaksi', $this->withAthlete($validated, 'reaksi'));
        $this->saveTestResult($request, $validated, 'reaksi');

        return redirect()->route('forms.reaksi')
            ->with('success', 'Data Kecepatan Reaksi berhasil disimpan!');
    }

    // ================================================================
    //  8. COORDINATION — Fukuda Step Test
    // ================================================================
    public function form_koordinasi()
    {
        return view('forms.koordinasi', ['athletes' => $this->athletes()]);
    }

    public function store_koordinasi(Request $request)
    {
        $validated = $request->validate([
            ...$this->identityRules,
            'tanggal_tes' => 'required|date',
            'langkah50' => 'required|numeric',
            'langkah100' => 'required|numeric',
            'arah_putaran' => 'nullable|string',
            'kesimpulan' => 'nullable|string',
        ]);

        $validated = $this->calculator->apply('koordinasi', $this->withAthlete($validated, 'koordinasi'));
        $this->saveTestResult($request, $validated, 'koordinasi');

        return redirect()->route('forms.koordinasi')
            ->with('success', 'Data Koordinasi berhasil disimpan!');
    }

    // ================================================================
    //  9. FLEXIBILITY — Ankle Test
    // ================================================================
    public function form_kelenturan()
    {
        return view('forms.kelenturan', ['athletes' => $this->athletes()]);
    }

    public function store_kelenturan(Request $request)
    {
        $validated = $request->validate([
            ...$this->identityRules,
            'tanggal_tes' => 'required|date',
            'percobaan1' => 'nullable|numeric',
            'percobaan2' => 'nullable|numeric',
            'percobaan3' => 'nullable|numeric',
            'hasil_terbaik' => 'required|numeric|min:0',
            'kesimpulan' => 'nullable|string',
        ]);

        $validated = $this->calculator->apply('kelenturan', $this->withAthlete($validated, 'kelenturan'));
        $this->saveTestResult($request, $validated, 'kelenturan');

        return redirect()->route('forms.kelenturan')
            ->with('success', 'Data Fleksibilitas Ankle berhasil disimpan!');
    }

    // ================================================================
    //  10. BALANCE — Y Balance Test
    // ================================================================
    public function form_keseimbangan()
    {
        return view('forms.keseimbangan', ['athletes' => $this->athletes()]);
    }

    public function store_keseimbangan(Request $request)
    {
        $validated = $request->validate([
            ...$this->identityRules,
            'tanggal_tes' => 'required|date',
            'panjang_tungkai' => 'required|numeric|min:1',
            'kiri_anterior' => 'required|numeric|gt:0',
            'kiri_posteromedial' => 'required|numeric|gt:0',
            'kiri_posterolateral' => 'required|numeric|gt:0',
            'kanan_anterior' => 'required|numeric|gt:0',
            'kanan_posteromedial' => 'required|numeric|gt:0',
            'kanan_posterolateral' => 'required|numeric|gt:0',
            'kesimpulan' => 'nullable|string',
        ]);

        $validated = $this->calculator->apply('keseimbangan', $this->withAthlete($validated, 'keseimbangan'));
        $this->saveTestResult($request, $validated, 'keseimbangan');

        return redirect()->route('forms.keseimbangan')
            ->with('success', 'Data tes keseimbangan Y berhasil disimpan!');
    }
}
