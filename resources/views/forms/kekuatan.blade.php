{{-- ============================================================
     resources/views/forms/kekuatan.blade.php
     ============================================================ --}}
@extends('layouts.app')
@section('title', 'Tes Kekuatan')
@section('page-title', 'Tes Kekuatan')

@section('content')
<a href="{{ route('tests.index') }}" class="inline-flex items-center gap-2 px-4 py-2 rounded-lg text-sm mb-5 transition-all hover:text-white"
   style="border:1px solid rgba(0,230,118,0.2); color:#7A8D9E">← Kembali ke Semua Tes</a>

<div class="max-w-3xl mx-auto rounded-xl p-7" style="background:#0E1419; border:1px solid rgba(0,230,118,0.15)">
    <x-form-header icon="💪" title="TES KEKUATAN — TEKAN TUBUH & DUDUK-BARING"
        subtitle="Mengukur kekuatan otot dada, bahu, lengan, dan otot inti"
        tag="KEKUATAN" tagColor="red" />

    <form action="{{ route('forms.kekuatan.store') }}" method="POST">
        @csrf
        <x-athlete-identity :athletes="$athletes ?? []" />

        {{-- Tekan tubuh --}}
        <x-section-title title="Tekan Tubuh" />
        <x-norma-table norma="kekuatan_tekan_tubuh" class="mb-4" />
        <div class="grid grid-cols-1 md:grid-cols-3 gap-4 mb-2">
            <div class="form-group"><label>Jumlah Tekan Tubuh (repetisi) <span class="text-red-400">*</span></label><input type="number" id="pushupCount" name="tekan_tubuh_jumlah" value="{{ old('tekan_tubuh_jumlah') }}" min="0" placeholder="repetisi" required></div>
            <div class="form-group"><label>Skor (1–5)</label><input type="number" name="tekan_tubuh_skor" id="pushupScore" value="{{ old('tekan_tubuh_skor') }}" readonly></div>
            <div class="form-group"><label>Penilaian Otomatis</label>
                <input type="text" name="tekan_tubuh_penilaian" id="pushupRating" value="{{ old('tekan_tubuh_penilaian') }}" readonly>
            </div>
        </div>
        <div class="form-group mb-2"><label>Catatan Tekan Tubuh</label><textarea name="tekan_tubuh_catatan" rows="2" placeholder="Catatan teknis...">{{ old('tekan_tubuh_catatan') }}</textarea></div>

        {{-- Duduk-baring --}}
        <x-section-title title="Duduk-Baring" />
        <x-norma-table norma="kekuatan_duduk_baring" class="mb-4" />
        <div class="grid grid-cols-1 md:grid-cols-3 gap-4 mb-2">
            <div class="form-group"><label>Jumlah Duduk-Baring (repetisi) <span class="text-red-400">*</span></label><input type="number" id="situpCount" name="duduk_baring_jumlah" value="{{ old('duduk_baring_jumlah') }}" min="0" placeholder="repetisi" required></div>
            <div class="form-group"><label>Skor (1–5)</label><input type="number" name="duduk_baring_skor" id="situpScore" value="{{ old('duduk_baring_skor') }}" readonly></div>
            <div class="form-group"><label>Penilaian Otomatis</label>
                <input type="text" name="duduk_baring_penilaian" id="situpRating" value="{{ old('duduk_baring_penilaian') }}" readonly>
            </div>
        </div>
        <div class="form-group mb-2"><label>Catatan Duduk-Baring</label><textarea name="duduk_baring_catatan" rows="2" placeholder="Catatan teknis...">{{ old('duduk_baring_catatan') }}</textarea></div>

        <x-section-title title="Kesimpulan" />
        <div class="rounded-xl p-4" style="background:rgba(0,230,118,0.04); border:1px solid rgba(0,230,118,0.15)">
            <label class="block text-xs uppercase tracking-widest font-mono2 mb-2" style="color:#00E676">💬 Kesimpulan</label>
            <textarea name="kesimpulan" rows="3" class="w-full bg-transparent border-none outline-none text-sm resize-none" placeholder="Kesimpulan...">{{ old('kesimpulan') }}</textarea>
        </div>
        <div class="flex justify-end gap-3 mt-6">
            <a href="{{ route('tests.index') }}" class="btn-ghost">Batal</a>
            <button type="submit" class="btn-primary">💾 Simpan Data</button>
        </div>
    </form>
</div>
@endsection

@push('scripts')
    <script>
        // Penilaian otomatis dari tabel standar yang sama dengan tabel di atas (config/norma_tes.php).
        document.addEventListener('DOMContentLoaded', () => {
            const gender = document.querySelector('[name="jenis_kelamin"]');
            const exercises = [
                [@json(config('norma_tes.kekuatan_tekan_tubuh')), 'pushupCount', 'pushupScore', 'pushupRating'],
                [@json(config('norma_tes.kekuatan_duduk_baring')), 'situpCount', 'situpScore', 'situpRating'],
            ];
            const update = () => exercises.forEach(([norma, countId, scoreId, ratingId]) => {
                const row = nilaiNorma(norma, document.getElementById(countId).value, gender.value);
                document.getElementById(scoreId).value = row?.skor ?? '';
                document.getElementById(ratingId).value = row?.penilaian ?? '';
            });
            exercises.forEach(([, countId]) => document.getElementById(countId).addEventListener('input', update));
            gender.addEventListener('change', update);
            update();
        });
    </script>
@endpush
