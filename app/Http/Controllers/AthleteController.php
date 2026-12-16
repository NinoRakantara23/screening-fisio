<?php
// app/Http/Controllers/AthleteController.php
namespace App\Http\Controllers;
use App\Models\Athlete;
use App\Models\MentalAssessment;
use App\Models\TaktikAssessment;
use App\Models\TestResult;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class AthleteController extends Controller
{
    private function normalizedPhone(?string $phone, ?User $player = null): ?string
    {
        if ($phone === null || trim($phone) === '') {
            return null;
        }

        $phone = User::normalizePhone($phone);
        Validator::make(
            ['no_hp' => $phone],
            [
                'no_hp' => [
                    'required',
                    'regex:/^0[0-9]{8,14}$/',
                    Rule::unique('pengguna', 'no_hp')->ignore($player?->id),
                ],
            ],
            [
                'no_hp.regex' => 'Nomor HP harus berupa nomor Indonesia yang valid.',
                'no_hp.unique' => 'Nomor HP tersebut sudah digunakan akun lain.',
            ]
        )->validate();

        return $phone;
    }

    private function syncPlayerAccount(Athlete $athlete): void
    {
        if (!$athlete->no_hp) {
            return;
        }

        $player = User::firstOrNew(['atlet_id' => $athlete->id]);
        $isNewPlayer = !$player->exists;
        $player->fill([
            'nama' => $athlete->nama,
            'no_hp' => $athlete->no_hp,
            'peran' => 'pemain',
        ]);

        if ($isNewPlayer) {
            $player->email = $athlete->no_hp . '@pemain.footscreen.com';
            $player->password = $athlete->no_hp; // kata sandi awal, wajib diganti saat login pertama
            $player->wajib_ganti_sandi = true;
        }

        $player->save();
    }

    /** Kembalikan kata sandi akun pemain ke nomor HP-nya (untuk pemain yang lupa kata sandi). */
    public function resetPlayerPassword(Athlete $athlete)
    {
        $player = User::where('atlet_id', $athlete->id)->where('peran', 'pemain')->first();

        if (!$player || !$player->no_hp) {
            return back()->with('error', 'Atlet ini belum memiliki akun pemain dengan nomor HP.');
        }

        $player->update([
            'password' => $player->no_hp,
            'wajib_ganti_sandi' => true,
        ]);

        return back()->with('success', "Kata sandi akun {$player->nama} dikembalikan ke nomor HP {$player->no_hp}. Pemain wajib menggantinya saat login.");
    }

    public function index()
    {
        $athletes = Athlete::orderBy('nama')->paginate(15);
        return view('athletes.index', compact('athletes'));
    }

    public function edit(Athlete $athlete)
    {
        $player = User::where('atlet_id', $athlete->id)->where('peran', 'pemain')->first();

        return view('athletes.edit', compact('athlete', 'player'));
    }

    public function store(Request $request)
    {
        try {
            $data = $request->validate([
                'nama' => 'required|string|max:100',
                'tempat_lahir' => 'nullable|string|max:100',
                'tanggal_lahir' => 'nullable|date|before_or_equal:today',
                'usia' => 'nullable|integer',
                'jenis_kelamin' => 'nullable|in:M,F',
                'posisi' => 'nullable|in:' . implode(',', Athlete::POSITIONS),
                'tinggi_badan' => 'nullable|numeric',
                'berat_badan' => 'nullable|numeric',
                'no_hp' => ['nullable', 'string', 'max:20', 'regex:/^[0-9+\s().-]+$/'],
                'foto' => 'nullable|image|mimes:jpeg,png,jpg,gif|max:2048',
            ], [
                'nama.required' => 'Nama lengkap wajib diisi.',
                'nama.max' => 'Nama lengkap maksimal 100 karakter.',
                'tempat_lahir.max' => 'Tempat lahir maksimal 100 karakter.',
                'tanggal_lahir.date' => 'Format tanggal lahir tidak valid.',
                'tanggal_lahir.before_or_equal' => 'Tanggal lahir tidak boleh melewati hari ini.',
                'usia.integer' => 'Usia harus berupa angka bulat.',
                'tinggi_badan.numeric' => 'Tinggi badan harus berupa angka.',
                'berat_badan.numeric' => 'Berat badan harus berupa angka.',
                'no_hp.regex' => 'Format nomor HP tidak valid.',
                'foto.image' => 'Foto harus berupa file gambar.',
                'foto.mimes' => 'Foto harus berformat JPG, JPEG, PNG, atau GIF.',
                'foto.max' => 'Ukuran foto maksimal 2 MB.',
            ]);

            $data['no_hp'] = $this->normalizedPhone($data['no_hp'] ?? null);

            // Handle photo upload
            if ($request->hasFile('foto')) {
                $photo = $request->file('foto');
                $photoName = Str::uuid() . '.' . $photo->extension();
                $photo->move(public_path('uploads/athletes'), $photoName);
                $data['foto'] = 'uploads/athletes/' . $photoName;
            }

            $athlete = DB::transaction(function () use ($data) {
                $athlete = Athlete::create($data);
                $this->syncPlayerAccount($athlete);

                return $athlete;
            });

            if ($request->wantsJson()) {
                return response()->json([
                    'success' => true,
                    'athlete' => $athlete,
                    'player_account_created' => (bool) $athlete->no_hp,
                ]);
            }

            $message = 'Atlet berhasil ditambahkan!';
            if ($athlete->no_hp) {
                $message .= ' Akun pemain dibuat; kata sandi awal sama dengan nomor HP dan wajib diganti saat login pertama.';
            }

            return redirect()->route('athletes.index')->with('success', $message);
        } catch (\Illuminate\Validation\ValidationException $e) {
            if ($request->wantsJson()) {
                return response()->json(['success' => false, 'errors' => $e->errors()], 422);
            }
            return back()->withErrors($e->errors())->withInput();
        }
    }
    public function show($id)
    {
        $athlete = Athlete::findOrFail($id);
        $testResults = $athlete->constrainRecords(TestResult::query())->latest('tanggal_tes')->get();
        $mentalAssessments = $athlete->constrainRecords(MentalAssessment::query())->latest('tanggal_penilaian')->get();
        $taktikAssessments = $athlete->constrainRecords(TaktikAssessment::query())->latest('tanggal_penilaian')->get();

        $latestByType = $testResults->groupBy('jenis_tes')->map(fn($results) => $results->first());
        $radarDefinitions = [
            'daya_tahan' => ['label' => 'YoYo', 'color' => '#00E676'],
            'kecepatan' => ['label' => 'Lari 50 meter', 'color' => '#FFD740'],
            'kelincahan' => ['label' => 'Kelincahan', 'color' => '#40C4FF'],
            'kekuatan' => ['label' => 'Kekuatan', 'color' => '#FF6E6E'],
            'daya_ledak' => ['label' => 'Daya ledak', 'color' => '#FFAB40'],
            'akurasi' => ['label' => 'Akurasi', 'color' => '#26C6DA'],
            'reaksi' => ['label' => 'Reaksi', 'color' => '#F06292'],
            'koordinasi' => ['label' => 'Koordinasi', 'color' => '#B39DDB'],
            'kelenturan' => ['label' => 'Fleksibilitas', 'color' => '#AED581'],
            'keseimbangan' => ['label' => 'Keseimbangan', 'color' => '#FF8A65'],
        ];
        $radarStats = collect($radarDefinitions)
            ->map(fn($definition, $type) => $definition + ['skor' => $latestByType->get($type)?->rating_score])
            ->values();
        $ratedTestCount = $radarStats->whereNotNull('skor')->count();

        // Seri radar: kondisi atlet pada 3 tanggal tes terakhir (lama → baru). Tiap seri memakai skor
        // terbaru setiap tes sampai tanggal tersebut, sehingga tes yang diambil di hari berbeda tetap terhitung.
        $seriesColors = ['#4ADE80', '#F87171', '#60A5FA']; // hijau, merah, biru (terbaru)
        $seriesDates = $testResults->pluck('tanggal_tes')->filter()
            ->map(fn($date) => $date->format('Y-m-d'))->unique()->sortDesc()->take(3)->sort()->values();
        $radarSeries = $seriesDates->map(function ($date, $index) use ($testResults, $radarDefinitions, $seriesColors, $seriesDates) {
            $snapshot = $testResults
                ->filter(fn($result) => $result->tanggal_tes && $result->tanggal_tes->format('Y-m-d') <= $date)
                ->groupBy('jenis_tes')
                ->map(fn($results) => $results->sortByDesc('tanggal_tes')->first()->rating_score);
            $scores = collect(array_keys($radarDefinitions))->map(fn($type) => $snapshot->get($type))->all();
            $rated = array_filter($scores, fn($score) => $score !== null);

            return [
                'label' => \Carbon\Carbon::parse($date)->translatedFormat('d M Y'),
                'color' => $seriesColors[3 - $seriesDates->count() + $index],
                'scores' => $scores,
                'average' => $rated ? round(array_sum($rated) / count($rated), 1) : null,
                'latest' => $index === $seriesDates->count() - 1,
            ];
        });

        $testGroups = [
            'Daya tahan' => ['daya_tahan'],
            'Kecepatan' => ['kecepatan', 'reaksi'],
            'Kelincahan' => ['kelincahan'],
            'Kekuatan' => ['kekuatan'],
            'Daya ledak' => ['daya_ledak'],
            'Fungsional' => ['akurasi', 'koordinasi', 'kelenturan', 'keseimbangan'],
        ];
        $completedTypes = $testResults->pluck('jenis_tes')->unique();
        $screeningStats = collect($testGroups)->map(function ($types, $label) use ($completedTypes) {
            $completed = $completedTypes->intersect($types)->count();

            return [
                'label' => $label,
                'completed' => $completed,
                'total' => count($types),
                'percentage' => (int) round(($completed / count($types)) * 100),
            ];
        })->values();
        $completedTestTypes = $completedTypes->count();
        $latestTestDate = $testResults->first()?->tanggal_tes;

        // Return JSON if requested via AJAX
        if (request()->wantsJson()) {
            return response()->json($athlete);
        }

        return view('athletes.show', compact(
            'athlete',
            'testResults',
            'mentalAssessments',
            'taktikAssessments',
            'radarStats',
            'radarSeries',
            'ratedTestCount',
            'screeningStats',
            'completedTestTypes',
            'latestTestDate'
        ));
    }
    public function update(Request $request, Athlete $athlete)
    {
        try {
            $player = User::where('atlet_id', $athlete->id)->first();
            $data = $request->validate([
                'nama' => 'required|string|max:255',
                'tempat_lahir' => 'nullable|string|max:100',
                'tanggal_lahir' => 'nullable|date|before_or_equal:today',
                'usia' => 'nullable|integer|min:0|max:100',
                'jenis_kelamin' => 'nullable|in:M,F',
                'posisi' => ['required', Rule::in(Athlete::POSITIONS)],
                'tinggi_badan' => 'nullable|numeric|min:0',
                'berat_badan' => 'nullable|numeric|min:0',
                'no_hp' => [
                    $player ? 'required' : 'nullable',
                    'string',
                    'max:20',
                    'regex:/^[0-9+\s().-]+$/',
                ],
                'foto' => 'nullable|image|mimes:jpeg,png,jpg,gif|max:2048',
            ], [
                'nama.required' => 'Nama lengkap wajib diisi.',
                'nama.max' => 'Nama lengkap maksimal 255 karakter.',
                'tempat_lahir.max' => 'Tempat lahir maksimal 100 karakter.',
                'tanggal_lahir.date' => 'Format tanggal lahir tidak valid.',
                'tanggal_lahir.before_or_equal' => 'Tanggal lahir tidak boleh melewati hari ini.',
                'usia.integer' => 'Usia harus berupa angka bulat.',
                'posisi.required' => 'Posisi wajib dipilih.',
                'posisi.in' => 'Posisi yang dipilih tidak valid.',
                'tinggi_badan.numeric' => 'Tinggi badan harus berupa angka.',
                'tinggi_badan.min' => 'Tinggi badan tidak boleh kurang dari 0.',
                'berat_badan.numeric' => 'Berat badan harus berupa angka.',
                'berat_badan.min' => 'Berat badan tidak boleh kurang dari 0.',
                'no_hp.max' => 'Nomor telepon maksimal 20 karakter.',
                'no_hp.required' => 'Nomor HP wajib diisi untuk akun pemain.',
                'no_hp.regex' => 'Format nomor HP tidak valid.',
                'foto.image' => 'Foto harus berupa file gambar.',
                'foto.mimes' => 'Foto harus berformat JPG, JPEG, PNG, atau GIF.',
                'foto.max' => 'Ukuran foto maksimal 2 MB.',
            ]);

            $data['no_hp'] = $this->normalizedPhone($data['no_hp'] ?? null, $player);

            if ($request->hasFile('foto')) {
                if ($athlete->foto && str_starts_with($athlete->foto, 'uploads/athletes/') && file_exists(public_path($athlete->foto))) {
                    unlink(public_path($athlete->foto));
                }

                $photo = $request->file('foto');
                $photoName = Str::uuid() . '.' . $photo->extension();
                $photo->move(public_path('uploads/athletes'), $photoName);
                $data['foto'] = 'uploads/athletes/' . $photoName;
            }

            DB::transaction(function () use ($athlete, $data) {
                $athlete->update($data);
                $this->syncPlayerAccount($athlete);
            });

            if ($request->wantsJson()) {
                return response()->json(['success' => true, 'athlete' => $athlete]);
            }

            return redirect()->route('athletes.show', $athlete)
                ->with('success', 'Data atlet berhasil diperbarui');
        } catch (\Illuminate\Validation\ValidationException $e) {
            if ($request->wantsJson()) {
                return response()->json(['success' => false, 'errors' => $e->errors()], 422);
            }
            return back()->withErrors($e->errors())->withInput();
        }
    }
    public function destroy($id)
    {
        $athlete = Athlete::findOrFail($id);

        // Akun pemain ikut dihapus: kalau tidak, ia masih bisa login (lalu 403 di semua halaman)
        // dan nomor HP-nya tetap terpakai sehingga atlet tidak bisa didaftarkan ulang.
        DB::transaction(function () use ($athlete) {
            User::where('atlet_id', $athlete->id)->where('peran', 'pemain')->delete();
            $athlete->delete();
        });

        return redirect()->route('athletes.index')->with('success', 'Atlet dihapus!');
    }
}
