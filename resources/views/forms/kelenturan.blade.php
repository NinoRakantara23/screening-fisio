@extends('layouts.app')
@section('title', 'Kelenturan Pergelangan Kaki') @section('page-title', 'Kelenturan Pergelangan Kaki')
@section('content')
    <a href="{{ route('tests.index') }}"
        class="inline-flex items-center gap-2 px-4 py-2 rounded-lg text-sm mb-5 hover:text-white"
        style="border:1px solid rgba(0,230,118,0.2); color:#7A8D9E">← Kembali</a>
    <div class="max-w-3xl mx-auto rounded-xl p-7" style="background:#0E1419; border:1px solid rgba(0,230,118,0.15)">
        <x-form-header icon="🦶" title="TES KELENTURAN PERGELANGAN KAKI"
            subtitle="Mengukur kelenturan sendi pergelangan kaki dan kemampuan menekuk kaki ke atas" tag="KELENTURAN"
            tagColor="yellow" />
        <form action="{{ route('forms.kelenturan.store') }}" method="POST">@csrf
            <x-athlete-identity :athletes="$athletes ?? []" />
            <x-section-title title="Hasil Tes Kelenturan Pergelangan Kaki (3 Percobaan)" />
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4 mb-4">
                <div class="form-group"><label>Percobaan 1 (cm)</label><input type="number" name="percobaan1"
                        value="{{ old('percobaan1') }}" step="0.1" placeholder="cm"></div>
                <div class="form-group"><label>Percobaan 2 (cm)</label><input type="number" name="percobaan2"
                        value="{{ old('percobaan2') }}" step="0.1" placeholder="cm"></div>
                <div class="form-group"><label>Percobaan 3 (cm)</label><input type="number" name="percobaan3"
                        value="{{ old('percobaan3') }}" step="0.1" placeholder="cm"></div>
                <div class="form-group"><label>Jarak Terbaik (cm) <span class="text-red-400">*</span></label><input
                        type="number" name="hasil_terbaik" value="{{ old('hasil_terbaik') }}" step="0.1" min="0" placeholder="cm"
                        style="border-color:#00E676" required></div>
                <div class="form-group"><label>Penilaian Otomatis</label>
                    <input type="text" id="flexibilityRating" name="penilaian" value="{{ old('penilaian') }}" readonly>
                </div>
            </div>
            <x-norma-table norma="kelenturan" class="mb-4" />
            <x-section-title title="Kesimpulan" />
            <div class="rounded-xl p-4" style="background:rgba(0,230,118,0.04); border:1px solid rgba(0,230,118,0.15)">
                <label class="block text-xs uppercase tracking-widest font-mono2 mb-2" style="color:#00E676">💬
                    Kesimpulan</label>
                <textarea name="kesimpulan" rows="3"
                    class="w-full bg-transparent border-none outline-none text-sm resize-none"
                    placeholder="Kesimpulan...">{{ old('kesimpulan') }}</textarea>
            </div>
            <div class="flex justify-end gap-3 mt-6"><a href="{{ route('tests.index') }}" class="btn-ghost">Batal</a><button
                    type="submit" class="btn-primary">💾 Simpan Data</button></div>
        </form>
    </div>
@endsection

@push('scripts')
    <script>
        // Penilaian otomatis dari tabel standar yang sama dengan tabel di atas (config/norma_tes.php).
        document.addEventListener('DOMContentLoaded', () => {
            const norma = @json(config('norma_tes.kelenturan'));
            const best = document.querySelector('[name="hasil_terbaik"]');
            const gender = document.querySelector('[name="jenis_kelamin"]');
            const update = () => {
                document.getElementById('flexibilityRating').value = nilaiNorma(norma, best.value, gender.value)?.penilaian ?? '';
            };
            best.addEventListener('input', update);
            gender.addEventListener('change', update);
            update();
        });
    </script>
@endpush