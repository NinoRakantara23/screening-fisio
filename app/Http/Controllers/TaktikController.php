<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Athlete;
use App\Models\TaktikAssessment;
use Illuminate\Support\Facades\Auth;

class TaktikController extends Controller
{
    /**
     * Index page - Daftar taktik assessments
     */
    public function index()
    {
        $assessments = TaktikAssessment::with('athlete', 'user')
            ->where('pengguna_id', Auth::id())
            ->latest('tanggal_penilaian')
            ->paginate(10);

        return view('taktik.index', [
            'assessments' => $assessments,
        ]);
    }

    /**
     * Show form untuk tambah taktik assessment
     */
    public function create()
    {
        return view('taktik.create', [
            'athletes' => Athlete::orderBy('nama')->get(),
            'categories' => TaktikAssessment::getCategories(),
            'scoreLabels' => TaktikAssessment::getScoreLabels(),
        ]);
    }

    /**
     * Store taktik assessment
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'atlet_id' => 'required|exists:atlet,id',
            'tanggal_penilaian' => 'required|date',
            'dribbling' => 'required|integer|min:1|max:5',
            'dribbling_catatan' => 'nullable|string|max:255',
            'passing' => 'required|integer|min:1|max:5',
            'passing_catatan' => 'nullable|string|max:255',
            'shooting' => 'required|integer|min:1|max:5',
            'shooting_catatan' => 'nullable|string|max:255',
            'positioning' => 'required|integer|min:1|max:5',
            'positioning_catatan' => 'nullable|string|max:255',
            'pembacaan_permainan' => 'required|integer|min:1|max:5',
            'pembacaan_permainan_catatan' => 'nullable|string|max:255',
            'pengambilan_keputusan' => 'required|integer|min:1|max:5',
            'pengambilan_keputusan_catatan' => 'nullable|string|max:255',
            'pertahanan' => 'required|integer|min:1|max:5',
            'pertahanan_catatan' => 'nullable|string|max:255',
            'set_pieces' => 'required|integer|min:1|max:5',
            'set_pieces_catatan' => 'nullable|string|max:255',
            'penilaian_keseluruhan' => 'nullable|string',
            'rekomendasi' => 'nullable|string',
            'catatan_formasi' => 'nullable|string',
        ]);

        $athlete = Athlete::findOrFail($validated['atlet_id']);

        TaktikAssessment::create(array_merge($validated, [
            'pengguna_id' => Auth::id(),
            'nama' => $athlete->nama,
        ]));

        return redirect()->route('taktik.index')
            ->with('success', 'Taktik assessment berhasil disimpan!');
    }

    /**
     * Show detail taktik assessment
     */
    public function show($id)
    {
        $assessment = TaktikAssessment::with('athlete', 'user')
            ->findOrFail($id);

        // Pastikan user hanya bisa lihat assessment miliknya sendiri (kecuali admin)
        if (Auth::user()->peran !== 'admin' && $assessment->pengguna_id !== Auth::id()) {
            abort(403);
        }

        return view('taktik.show', [
            'assessment' => $assessment,
            'categories' => TaktikAssessment::getCategories(),
            'scoreLabels' => TaktikAssessment::getScoreLabels(),
        ]);
    }

    /**
     * Show form edit
     */
    public function edit($id)
    {
        $assessment = TaktikAssessment::findOrFail($id);

        if (Auth::user()->peran !== 'admin' && $assessment->pengguna_id !== Auth::id()) {
            abort(403);
        }

        return view('taktik.edit', [
            'assessment' => $assessment,
            'athletes' => Athlete::orderBy('nama')->get(),
            'categories' => TaktikAssessment::getCategories(),
            'scoreLabels' => TaktikAssessment::getScoreLabels(),
        ]);
    }

    /**
     * Update taktik assessment
     */
    public function update(Request $request, $id)
    {
        $assessment = TaktikAssessment::findOrFail($id);

        if (Auth::user()->peran !== 'admin' && $assessment->pengguna_id !== Auth::id()) {
            abort(403);
        }

        $validated = $request->validate([
            'atlet_id' => 'required|exists:atlet,id',
            'tanggal_penilaian' => 'required|date',
            'dribbling' => 'required|integer|min:1|max:5',
            'dribbling_catatan' => 'nullable|string|max:255',
            'passing' => 'required|integer|min:1|max:5',
            'passing_catatan' => 'nullable|string|max:255',
            'shooting' => 'required|integer|min:1|max:5',
            'shooting_catatan' => 'nullable|string|max:255',
            'positioning' => 'required|integer|min:1|max:5',
            'positioning_catatan' => 'nullable|string|max:255',
            'pembacaan_permainan' => 'required|integer|min:1|max:5',
            'pembacaan_permainan_catatan' => 'nullable|string|max:255',
            'pengambilan_keputusan' => 'required|integer|min:1|max:5',
            'pengambilan_keputusan_catatan' => 'nullable|string|max:255',
            'pertahanan' => 'required|integer|min:1|max:5',
            'pertahanan_catatan' => 'nullable|string|max:255',
            'set_pieces' => 'required|integer|min:1|max:5',
            'set_pieces_catatan' => 'nullable|string|max:255',
            'penilaian_keseluruhan' => 'nullable|string',
            'rekomendasi' => 'nullable|string',
            'catatan_formasi' => 'nullable|string',
        ]);

        $athlete = Athlete::findOrFail($validated['atlet_id']);

        $assessment->update(array_merge($validated, [
            'nama' => $athlete->nama,
        ]));

        return redirect()->route('taktik.show', $id)
            ->with('success', 'Taktik assessment berhasil diperbarui!');
    }

    /**
     * Delete taktik assessment
     */
    public function destroy($id)
    {
        $assessment = TaktikAssessment::findOrFail($id);

        if (Auth::user()->peran !== 'admin' && $assessment->pengguna_id !== Auth::id()) {
            abort(403);
        }

        $assessment->delete();

        return redirect()->route('taktik.index')
            ->with('success', 'Taktik assessment berhasil dihapus!');
    }
}
