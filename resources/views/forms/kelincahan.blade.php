@extends('layouts.app')
@section('title', 'Tes Kelincahan')
@section('page-title', 'Tes Kelincahan')

@section('content')
    <a href="{{ route('tests.index') }}"
        class="inline-flex items-center gap-2 px-4 py-2 rounded-lg text-sm mb-5 transition-all hover:text-white"
        style="border:1px solid rgba(0,230,118,0.2); color:#7A8D9E">← Kembali ke Semua Tes</a>

    <div class="max-w-3xl mx-auto rounded-xl p-7" style="background:#0E1419; border:1px solid rgba(0,230,118,0.15)">
        <x-form-header icon="🔄" title="TES KELINCAHAN"
            subtitle="Tes Hexagonal (3A) dan Tes Illinois (3B)"
            tag="KELINCAHAN" tagColor="blue" />

        <form action="{{ route('forms.kelincahan.store') }}" method="POST">
            @csrf
            <x-athlete-identity :athletes="$athletes ?? []" />

            {{-- === HEXAGONAL === --}}
            <x-section-title title="3A — Tes Kelincahan Hexagonal" />
            <div class="grid grid-cols-2 md:grid-cols-4 gap-4 mb-4">
                <div class="form-group">
                    <label>Waktu Tes 1 (dtk) <span class="text-red-400">*</span></label>
                    <input type="number" name="hexagonal_waktu1" value="{{ old('hexagonal_waktu1') }}" step="0.01" min="0.01" placeholder="detik"
                        id="hexT1" required>
                </div>
                <div class="form-group">
                    <label>Waktu Tes 2 (dtk) <span class="text-red-400">*</span></label>
                    <input type="number" name="hexagonal_waktu2" value="{{ old('hexagonal_waktu2') }}" step="0.01" min="0.01" placeholder="detik"
                        id="hexT2" required>
                </div>
                <div class="form-group">
                    <label>Nilai Rata-rata</label>
                    <input type="number" name="hexagonal_rata_rata" value="{{ old('hexagonal_rata_rata') }}" step="0.01" placeholder="otomatis"
                        id="hexAvg" readonly style="border-color:#00E676; opacity:0.8">
                </div>
                <div class="form-group">
                    <label>Penilaian Otomatis</label>
                    <input type="text" name="hexagonal_penilaian" id="hexRating" value="{{ old('hexagonal_penilaian') }}" readonly>
                </div>
            </div>
            <x-norma-table norma="kelincahan_hexagonal" class="mb-6" />

            {{-- === ILLINOIS === --}}
            <x-section-title title="3B — Tes Kelincahan Illinois" />
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-4">
                <div class="form-group">
                    <label>Waktu Tempuh (detik) <span class="text-red-400">*</span></label>
                    <input type="number" name="illinois_waktu" value="{{ old('illinois_waktu') }}" step="0.01" min="0.01" placeholder="detik" required>
            </div>
                <div class="form-group">
                    <label>Penilaian Otomatis</label>
                    <input type="text" name="illinois_penilaian" id="illRating" value="{{ old('illinois_penilaian') }}" readonly>
                </div>
            </div>




                                <x-norma-table norma="kelincahan_illinois" class="mb-4" />

            <x-section-title title="Kesimpulan" />
            <div class="rounded-xl p-4" style="background:rgba(0,230,118,0.04); border:1px solid rgba(0,230,118,0.15)">
                <label class="block text-xs uppercase tracking-widest font-mono2 mb-2" style="color:#00E676">💬 Kesimpulan</label>
                <textarea name="kesimpulan" rows="3" class="w-full bg-transparent border-none outline-none text-sm resize-none"
                          placeholder="Tuliskan kesimpulan hasil tes kelincahan atlet...">{{ old('kesimpulan') }}</textarea>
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
            const hexNorma = @json(config('norma_tes.kelincahan_hexagonal'));
            const illNorma = @json(config('norma_tes.kelincahan_illinois'));
            const gender = document.querySelector('[name="jenis_kelamin"]');
            const hexT1 = document.getElementById('hexT1');
            const hexT2 = document.getElementById('hexT2');
            const illTime = document.querySelector('[name="illinois_waktu"]');
            const update = () => {
                const average = hexT1.value !== '' && hexT2.value !== ''
                    ? ((Number(hexT1.value) + Number(hexT2.value)) / 2).toFixed(2)
                    : '';
                document.getElementById('hexAvg').value = average;
                document.getElementById('hexRating').value = nilaiNorma(hexNorma, average, gender.value)?.penilaian ?? '';
                document.getElementById('illRating').value = nilaiNorma(illNorma, illTime.value, gender.value)?.penilaian ?? '';
            };
            [hexT1, hexT2, illTime].forEach(input => input.addEventListener('input', update));
            gender.addEventListener('change', update);
            update();
        });
    </script>
@endpush
