<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Athlete;
use App\Models\MentalAssessment;
use Illuminate\Support\Facades\Auth;

class MentalController extends Controller
{
    /**
     * Index page - Daftar mental assessments
     */
    public function index()
    {
        $assessments = MentalAssessment::with('athlete', 'user')
            ->where('pengguna_id', Auth::id())
            ->latest('tanggal_penilaian')
            ->paginate(10);

        return view('mental.index', [
            'assessments' => $assessments,
        ]);
    }

    /**
     * Show form untuk tambah mental assessment
     */
    public function create()
    {
        return view('mental.create', [
            'athletes' => Athlete::orderBy('nama')->get(),
            'categories' => MentalAssessment::getCategories(),
            'scoreLabels' => MentalAssessment::getScoreLabels(),
        ]);
    }

    /**
     * Store mental assessment
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'atlet_id' => 'required|exists:atlet,id',
            'tanggal_penilaian' => 'required|date',
            'kepercayaan_diri' => 'required|integer|min:1|max:5',
            'kepercayaan_diri_catatan' => 'nullable|string|max:255',
            'konsentrasi' => 'required|integer|min:1|max:5',
            'konsentrasi_catatan' => 'nullable|string|max:255',
            'kecemasan' => 'required|integer|min:1|max:5',
            'kecemasan_catatan' => 'nullable|string|max:255',
            'motivasi' => 'required|integer|min:1|max:5',
            'motivasi_catatan' => 'nullable|string|max:255',
            'semangat_tim' => 'required|integer|min:1|max:5',
            'semangat_tim_catatan' => 'nullable|string|max:255',
            'penanganan_tekanan' => 'required|integer|min:1|max:5',
            'penanganan_tekanan_catatan' => 'nullable|string|max:255',
            'penilaian_keseluruhan' => 'nullable|string',
            'rekomendasi' => 'nullable|string',
        ]);

        $athlete = Athlete::findOrFail($validated['atlet_id']);

        MentalAssessment::create(array_merge($validated, [
            'pengguna_id' => Auth::id(),
            'nama' => $athlete->nama,
        ]));

        return redirect()->route('mental.index')
            ->with('success', 'Mental assessment berhasil disimpan!');
    }

    /**
     * Show detail mental assessment
     */
    public function show($id)
    {
        $assessment = MentalAssessment::with('athlete', 'user')
            ->findOrFail($id);

        // Pastikan user hanya bisa lihat assessment miliknya sendiri (kecuali admin)
        if (Auth::user()->peran !== 'admin' && $assessment->pengguna_id !== Auth::id()) {
            abort(403);
        }

        return view('mental.show', [
            'assessment' => $assessment,
            'categories' => MentalAssessment::getCategories(),
            'scoreLabels' => MentalAssessment::getScoreLabels(),
        ]);
    }

    /**
     * Show form edit
     */
    public function edit($id)
    {
        $assessment = MentalAssessment::findOrFail($id);

        if (Auth::user()->peran !== 'admin' && $assessment->pengguna_id !== Auth::id()) {
            abort(403);
        }

        return view('mental.edit', [
            'assessment' => $assessment,
            'athletes' => Athlete::orderBy('nama')->get(),
            'categories' => MentalAssessment::getCategories(),
            'scoreLabels' => MentalAssessment::getScoreLabels(),
        ]);
    }

    /**
     * Update mental assessment
     */
    public function update(Request $request, $id)
    {
        $assessment = MentalAssessment::findOrFail($id);

        if (Auth::user()->peran !== 'admin' && $assessment->pengguna_id !== Auth::id()) {
            abort(403);
        }

        $validated = $request->validate([
            'atlet_id' => 'required|exists:atlet,id',
            'tanggal_penilaian' => 'required|date',
            'kepercayaan_diri' => 'required|integer|min:1|max:5',
            'kepercayaan_diri_catatan' => 'nullable|string|max:255',
            'konsentrasi' => 'required|integer|min:1|max:5',
            'konsentrasi_catatan' => 'nullable|string|max:255',
            'kecemasan' => 'required|integer|min:1|max:5',
            'kecemasan_catatan' => 'nullable|string|max:255',
            'motivasi' => 'required|integer|min:1|max:5',
            'motivasi_catatan' => 'nullable|string|max:255',
            'semangat_tim' => 'required|integer|min:1|max:5',
            'semangat_tim_catatan' => 'nullable|string|max:255',
            'penanganan_tekanan' => 'required|integer|min:1|max:5',
            'penanganan_tekanan_catatan' => 'nullable|string|max:255',
            'penilaian_keseluruhan' => 'nullable|string',
            'rekomendasi' => 'nullable|string',
        ]);

        $athlete = Athlete::findOrFail($validated['atlet_id']);

        $assessment->update(array_merge($validated, [
            'nama' => $athlete->nama,
        ]));

        return redirect()->route('mental.show', $id)
            ->with('success', 'Mental assessment berhasil diperbarui!');
    }

    /**
     * Delete mental assessment
     */
    public function destroy($id)
    {
        $assessment = MentalAssessment::findOrFail($id);

        if (Auth::user()->peran !== 'admin' && $assessment->pengguna_id !== Auth::id()) {
            abort(403);
        }

        $assessment->delete();

        return redirect()->route('mental.index')
            ->with('success', 'Mental assessment berhasil dihapus!');
    }
}
