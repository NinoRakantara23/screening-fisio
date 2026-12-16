@extends('layouts.app')
@section('title', 'Lari Sprint 50 Meter')
@section('page-title', 'Lari Sprint 50 Meter')

@section('content')
<a href="{{ route('tests.index') }}" class="inline-flex items-center gap-2 px-4 py-2 rounded-lg text-sm mb-5 transition-all hover:text-white"
   style="border:1px solid rgba(0,230,118,0.2); color:#7A8D9E">← Kembali ke Semua Tes</a>

<div class="max-w-3xl mx-auto rounded-xl p-7" style="background:#0E1419; border:1px solid rgba(0,230,118,0.15)">
    <x-form-header icon="⚡" title="TES LARI SPRINT 50 METER"
        subtitle="Mengukur kecepatan dan kemampuan mempercepat lari"
        tag="KECEPATAN" tagColor="yellow" />

    <form action="{{ route('forms.kecepatan.store') }}" method="POST">
        @csrf
        <x-athlete-identity :athletes="$athletes ?? []" />

        <x-section-title title="Hasil Tes Lari 50 Meter" />
        <x-norma-table norma="kecepatan" class="mb-5" />

        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
            <div class="form-group">
                <label>Waktu Tempuh (detik) <span class="text-red-400">*</span></label>
                <input type="number" name="waktu_tempuh" value="{{ old('waktu_tempuh') }}"
                       step="0.01" min="0.01" placeholder="detik" required>
            </div>
            <div class="form-group">
                <label>Skor (1–5)</label>
                <input type="number" id="speedScore" name="skor" value="{{ old('skor') }}" readonly>
            </div>
            <div class="form-group">
                <label>Penilaian Otomatis</label>
                <input type="text" id="speedRating" name="penilaian" value="{{ old('penilaian') }}" readonly>
            </div>
        </div>

        <x-section-title title="Kesimpulan" />
        <div class="rounded-xl p-4" style="background:rgba(0,230,118,0.04); border:1px solid rgba(0,230,118,0.15)">
            <label class="block text-xs uppercase tracking-widest font-mono2 mb-2" style="color:#00E676">💬 Kesimpulan</label>
            <textarea name="kesimpulan" rows="3" class="w-full bg-transparent border-none outline-none text-sm resize-none"
                      placeholder="Tuliskan kesimpulan hasil tes kecepatan atlet...">{{ old('kesimpulan') }}</textarea>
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
            const norma = @json(config('norma_tes.kecepatan'));
            const time = document.querySelector('[name="waktu_tempuh"]');
            const gender = document.querySelector('[name="jenis_kelamin"]');
            const update = () => {
                const row = nilaiNorma(norma, time.value, gender.value);
                document.getElementById('speedScore').value = row?.skor ?? '';
                document.getElementById('speedRating').value = row?.penilaian ?? '';
            };
            time.addEventListener('input', update);
            gender.addEventListener('change', update);
            update();
        });
    </script>
@endpush
