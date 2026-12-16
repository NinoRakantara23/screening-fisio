@extends('layouts.app')
@section('title', 'Lompat Jauh Tanpa Awalan') @section('page-title', 'Lompat Jauh Tanpa Awalan')
@section('content')
    <a href="{{ route('tests.index') }}"
        class="inline-flex items-center gap-2 px-4 py-2 rounded-lg text-sm mb-5 hover:text-white"
        style="border:1px solid rgba(0,230,118,0.2); color:#7A8D9E">← Kembali</a>
    <div class="max-w-3xl mx-auto rounded-xl p-7" style="background:#0E1419; border:1px solid rgba(0,230,118,0.15)">
        <x-form-header icon="🦵" title="DAYA LEDAK — LOMPAT JAUH TANPA AWALAN"
            subtitle="Mengukur daya ledak otot tungkai melalui lompatan tanpa awalan" tag="DAYA LEDAK" tagColor="orange" />
        <form action="{{ route('forms.daya_ledak.store') }}" method="POST">@csrf
            <x-athlete-identity :athletes="$athletes ?? []" />
            <x-section-title title="Hasil Lompat Jauh Tanpa Awalan (3 Percobaan)" />
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4 mb-4">
                <div class="form-group"><label>Percobaan 1 (cm)</label><input type="number" name="percobaan1"
                        value="{{ old('percobaan1') }}" placeholder="cm" step="0.1" min="0"></div>
                <div class="form-group"><label>Percobaan 2 (cm)</label><input type="number" name="percobaan2"
                        value="{{ old('percobaan2') }}" placeholder="cm" step="0.1" min="0"></div>
                <div class="form-group"><label>Percobaan 3 (cm)</label><input type="number" name="percobaan3"
                        value="{{ old('percobaan3') }}" placeholder="cm" step="0.1" min="0"></div>
                <div class="form-group"><label>Hasil Terbaik (cm) <span class="text-red-400">*</span></label><input
                        type="number" name="hasil_terbaik" value="{{ old('hasil_terbaik') }}" placeholder="cm" step="0.1" min="0.1" style="border-color:#00E676"
                        required></div>
                <div class="form-group"><label>Kategori Otomatis</label>
                    <input type="text" name="penilaian" id="powerRating" value="{{ old('penilaian') }}" readonly>
                </div>
            </div>
            <x-norma-table norma="daya_ledak" class="mb-4" />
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
            const norma = @json(config('norma_tes.daya_ledak'));
            const best = document.querySelector('[name="hasil_terbaik"]');
            const gender = document.querySelector('[name="jenis_kelamin"]');
            const update = () => {
                document.getElementById('powerRating').value = nilaiNorma(norma, best.value, gender.value)?.penilaian ?? '';
            };
            best.addEventListener('input', update);
            gender.addEventListener('change', update);
            update();
        });
    </script>
@endpush