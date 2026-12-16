@extends('layouts.app')
@section('title', 'Tes Daya Tahan Yo-Yo')
@section('page-title', 'Tes Daya Tahan Yo-Yo')

@section('content')

<a href="{{ route('tests.index') }}" class="inline-flex items-center gap-2 px-4 py-2 rounded-lg text-sm mb-5 transition-all hover:text-white"
   style="background:transparent; border:1px solid rgba(0,230,118,0.2); color:#7A8D9E">
    ← Kembali ke Semua Tes
</a>

<div class="max-w-3xl mx-auto rounded-xl p-7" style="background:#0E1419; border:1px solid rgba(0,230,118,0.15)">

    <x-form-header icon="🏃" title="TES DAYA TAHAN YO-YO"
        subtitle="Tes pemulihan lari bolak-balik Yo-Yo tingkat 1"
        tag="DAYA TAHAN" tagColor="green" />

    <form action="{{ route('forms.daya_tahan.store') }}" method="POST">
        @csrf

        <x-athlete-identity :athletes="$athletes ?? []" />

        <x-section-title title="Hasil Tes Yo-Yo" />

        {{-- Tabel acuan --}}
        <x-norma-table norma="daya_tahan" class="mb-5" />

        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
            <div class="form-group">
                <label>Jarak Tempuh (m) <span class="text-red-400">*</span></label>
                <input type="number" name="jarak_tempuh" value="{{ old('jarak_tempuh') }}"
                       placeholder="meter" required min="1">
            </div>
            <div class="form-group">
                <label>Tingkatan yang Dicapai</label>
                <input type="text" name="tingkatan" value="{{ old('tingkatan') }}" placeholder="cth: 17.3">
            </div>
            <div class="form-group">
                <label>Penilaian Otomatis</label>
                <input type="text" id="enduranceRatingDisplay" value=""
                    placeholder="Terisi otomatis dari jarak tempuh" readonly>
                <input type="hidden" name="penilaian" id="enduranceRating" value="{{ old('penilaian') }}">
            </div>
        </div>
        <p class="text-xs -mt-2 mb-5" style="color:#7A8D9E">
            Penilaian dihitung otomatis berdasarkan jarak tempuh Yo-Yo.
        </p>

        <x-section-title title="Kesimpulan" />
        <div class="rounded-xl p-4" style="background:rgba(0,230,118,0.04); border:1px solid rgba(0,230,118,0.15)">
            <label class="block text-xs uppercase tracking-widest font-mono2 mb-2" style="color:#00E676">💬 Kesimpulan</label>
            <textarea name="kesimpulan" rows="3"
                      class="w-full bg-transparent border-none outline-none text-sm resize-none"
                      placeholder="Tuliskan kesimpulan hasil tes daya tahan atlet...">{{ old('kesimpulan') }}</textarea>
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
            const norma = @json(config('norma_tes.daya_tahan'));
            const distance = document.querySelector('[name="jarak_tempuh"]');
            const update = () => {
                const row = nilaiNorma(norma, distance.value);
                document.getElementById('enduranceRating').value = row?.penilaian ?? '';
                document.getElementById('enduranceRatingDisplay').value = row?.penilaian ?? '';
            };
            distance.addEventListener('input', update);
            update();
        });
    </script>
@endpush
