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
            ['phone' => $phone],
            [
                'phone' => [
                    'required',
                    'regex:/^0[0-9]{8,14}$/',
                    Rule::unique('users', 'phone')->ignore($player?->id),
                ],
            ],
            [
                'phone.regex' => 'Nomor HP harus berupa nomor Indonesia yang valid.',
                'phone.unique' => 'Nomor HP tersebut sudah digunakan akun lain.',
            ]
        )->validate();

        return $phone;
    }

    private function syncPlayerAccount(Athlete $athlete): void
    {
        if (!$athlete->phone) {
            return;
        }

        $player = User::firstOrNew(['athlete_id' => $athlete->id]);
        $isNewPlayer = !$player->exists;
        $player->fill([
            'name' => $athlete->name,
            'phone' => $athlete->phone,
            'role' => 'pemain',
        ]);

        if ($isNewPlayer) {
            $player->email = $athlete->phone . '@pemain.footscreen.com';
            $player->password = $athlete->phone; // kata sandi awal, wajib diganti saat login pertama
            $player->must_change_password = true;
        }

        $player->save();
    }

    /** Kembalikan kata sandi akun pemain ke nomor HP-nya (untuk pemain yang lupa kata sandi). */
    public function resetPlayerPassword(Athlete $athlete)
    {
        $player = User::where('athlete_id', $athlete->id)->where('role', 'pemain')->first();

        if (!$player || !$player->phone) {
            return back()->with('error', 'Atlet ini belum memiliki akun pemain dengan nomor HP.');
        }

        $player->update([
            'password' => $player->phone,
            'must_change_password' => true,
        ]);

        return back()->with('success', "Kata sandi akun {$player->name} dikembalikan ke nomor HP {$player->phone}. Pemain wajib menggantinya saat login.");
    }

    public function index()
    {
        $athletes = Athlete::orderBy('name')->paginate(15);
        return view('athletes.index', compact('athletes'));
    }

    public function edit(Athlete $athlete)
    {
        $player = User::where('athlete_id', $athlete->id)->where('role', 'pemain')->first();

        return view('athletes.edit', compact('athlete', 'player'));
    }

    public function store(Request $request)
    {
        try {
            $data = $request->validate([
                'name' => 'required|string|max:100',
                'birth_place' => 'nullable|string|max:100',
                'birth_date' => 'nullable|date|before_or_equal:today',
                'age' => 'nullable|integer',
                'gender' => 'nullable|string',
                'position' => 'nullable|in:' . implode(',', Athlete::POSITIONS),
                'height' => 'nullable|numeric',
                'weight' => 'nullable|numeric',
                'phone' => ['nullable', 'string', 'max:20', 'regex:/^[0-9+\s().-]+$/'],
                'photo' => 'nullable|image|mimes:jpeg,png,jpg,gif|max:2048',
            ], [
                'name.required' => 'Nama lengkap wajib diisi.',
                'name.max' => 'Nama lengkap maksimal 100 karakter.',
                'birth_place.max' => 'Tempat lahir maksimal 100 karakter.',
                'birth_date.date' => 'Format tanggal lahir tidak valid.',
                'birth_date.before_or_equal' => 'Tanggal lahir tidak boleh melewati hari ini.',
                'age.integer' => 'Usia harus berupa angka bulat.',
                'height.numeric' => 'Tinggi badan harus berupa angka.',
                'weight.numeric' => 'Berat badan harus berupa angka.',
                'phone.regex' => 'Format nomor HP tidak valid.',
                'photo.image' => 'Foto harus berupa file gambar.',
                'photo.mimes' => 'Foto harus berformat JPG, JPEG, PNG, atau GIF.',
                'photo.max' => 'Ukuran foto maksimal 2 MB.',
            ]);

            $data['phone'] = $this->normalizedPhone($data['phone'] ?? null);

            // Handle photo upload
            if ($request->hasFile('photo')) {
                $photo = $request->file('photo');
                $photoName = Str::uuid() . '.' . $photo->extension();
                $photo->move(public_path('uploads/athletes'), $photoName);
                $data['photo'] = 'uploads/athletes/' . $photoName;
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
                    'player_account_created' => (bool) $athlete->phone,
                ]);
            }

            $message = 'Atlet berhasil ditambahkan!';
            if ($athlete->phone) {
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
        $testResults = $athlete->constrainRecords(TestResult::query())->latest('test_date')->get();
        $mentalAssessments = $athlete->constrainRecords(MentalAssessment::query())->latest('assessment_date')->get();
        $taktikAssessments = $athlete->constrainRecords(TaktikAssessment::query())->latest('assessment_date')->get();

        $latestByType = $testResults->groupBy('test_type')->map(fn($results) => $results->first());
        $radarDefinitions = [
            'endurance' => ['label' => 'YoYo', 'color' => '#00E676'],
            'speed' => ['label' => 'Lari 50 meter', 'color' => '#FFD740'],
            'agility' => ['label' => 'Kelincahan', 'color' => '#40C4FF'],
            'strength' => ['label' => 'Kekuatan', 'color' => '#FF6E6E'],
            'power' => ['label' => 'Daya ledak', 'color' => '#FFAB40'],
            'accuracy' => ['label' => 'Akurasi', 'color' => '#26C6DA'],
            'reaction' => ['label' => 'Reaksi', 'color' => '#F06292'],
            'coordination' => ['label' => 'Koordinasi', 'color' => '#B39DDB'],
            'flexibility' => ['label' => 'Fleksibilitas', 'color' => '#AED581'],
            'balance' => ['label' => 'Keseimbangan', 'color' => '#FF8A65'],
        ];
        $radarStats = collect($radarDefinitions)
            ->map(fn($definition, $type) => $definition + ['score' => $latestByType->get($type)?->rating_score])
            ->values();
        $ratedTestCount = $radarStats->whereNotNull('score')->count();

        // Seri radar: kondisi atlet pada 3 tanggal tes terakhir (lama → baru). Tiap seri memakai skor
        // terbaru setiap tes sampai tanggal tersebut, sehingga tes yang diambil di hari berbeda tetap terhitung.
        $seriesColors = ['#4ADE80', '#F87171', '#60A5FA']; // hijau, merah, biru (terbaru)
        $seriesDates = $testResults->pluck('test_date')->filter()
            ->map(fn($date) => $date->format('Y-m-d'))->unique()->sortDesc()->take(3)->sort()->values();
        $radarSeries = $seriesDates->map(function ($date, $index) use ($testResults, $radarDefinitions, $seriesColors, $seriesDates) {
            $snapshot = $testResults
                ->filter(fn($result) => $result->test_date && $result->test_date->format('Y-m-d') <= $date)
                ->groupBy('test_type')
                ->map(fn($results) => $results->sortByDesc('test_date')->first()->rating_score);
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
            'Daya tahan' => ['endurance'],
            'Kecepatan' => ['speed', 'reaction'],
            'Kelincahan' => ['agility'],
            'Kekuatan' => ['strength'],
            'Daya ledak' => ['power'],
            'Fungsional' => ['accuracy', 'coordination', 'flexibility', 'balance'],
        ];
        $completedTypes = $testResults->pluck('test_type')->unique();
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
        $latestTestDate = $testResults->first()?->test_date;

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
            $player = User::where('athlete_id', $athlete->id)->first();
            $data = $request->validate([
                'name' => 'required|string|max:255',
                'birth_place' => 'nullable|string|max:100',
                'birth_date' => 'nullable|date|before_or_equal:today',
                'age' => 'nullable|integer|min:0|max:100',
                'gender' => 'nullable|in:M,F',
                'position' => ['required', Rule::in(Athlete::POSITIONS)],
                'height' => 'nullable|numeric|min:0',
                'weight' => 'nullable|numeric|min:0',
                'phone' => [
                    $player ? 'required' : 'nullable',
                    'string',
                    'max:20',
                    'regex:/^[0-9+\s().-]+$/',
                ],
                'photo' => 'nullable|image|mimes:jpeg,png,jpg,gif|max:2048',
            ], [
                'name.required' => 'Nama lengkap wajib diisi.',
                'name.max' => 'Nama lengkap maksimal 255 karakter.',
                'birth_place.max' => 'Tempat lahir maksimal 100 karakter.',
                'birth_date.date' => 'Format tanggal lahir tidak valid.',
                'birth_date.before_or_equal' => 'Tanggal lahir tidak boleh melewati hari ini.',
                'age.integer' => 'Usia harus berupa angka bulat.',
                'position.required' => 'Posisi wajib dipilih.',
                'position.in' => 'Posisi yang dipilih tidak valid.',
                'height.numeric' => 'Tinggi badan harus berupa angka.',
                'height.min' => 'Tinggi badan tidak boleh kurang dari 0.',
                'weight.numeric' => 'Berat badan harus berupa angka.',
                'weight.min' => 'Berat badan tidak boleh kurang dari 0.',
                'phone.max' => 'Nomor telepon maksimal 20 karakter.',
                'phone.required' => 'Nomor HP wajib diisi untuk akun pemain.',
                'phone.regex' => 'Format nomor HP tidak valid.',
                'photo.image' => 'Foto harus berupa file gambar.',
                'photo.mimes' => 'Foto harus berformat JPG, JPEG, PNG, atau GIF.',
                'photo.max' => 'Ukuran foto maksimal 2 MB.',
            ]);

            $data['phone'] = $this->normalizedPhone($data['phone'] ?? null, $player);

            if ($request->hasFile('photo')) {
                if ($athlete->photo && str_starts_with($athlete->photo, 'uploads/athletes/') && file_exists(public_path($athlete->photo))) {
                    unlink(public_path($athlete->photo));
                }

                $photo = $request->file('photo');
                $photoName = Str::uuid() . '.' . $photo->extension();
                $photo->move(public_path('uploads/athletes'), $photoName);
                $data['photo'] = 'uploads/athletes/' . $photoName;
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
        $athlete->delete();

        return redirect()->route('athletes.index')->with('success', 'Atlet dihapus!');
    }
}
