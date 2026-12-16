@extends('layouts.app')
@section('title', 'Kecepatan Reaksi') @section('page-title', 'Kecepatan Reaksi')
@section('content')
    <a href="{{ route('tests.index') }}"
        class="inline-flex items-center gap-2 px-4 py-2 rounded-lg text-sm mb-5 hover:text-white"
        style="border:1px solid rgba(0,230,118,0.2); color:#7A8D9E">← Kembali</a>
    <div class="max-w-3xl mx-auto rounded-xl p-7" style="background:#0E1419; border:1px solid rgba(0,230,118,0.15)">
        <x-form-header icon="👁️" title="TES KECEPATAN REAKSI"
            subtitle="Mengukur waktu reaksi terhadap rangsangan visual dengan tes jatuh penggaris" tag="REAKSI" tagColor="red" />
        <form action="{{ route('forms.reaksi.store') }}" method="POST">@csrf
            <x-athlete-identity :athletes="$athletes ?? []" />
            <x-section-title title="Hasil Tes Kecepatan Reaksi" />
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-4">
                <div class="form-group"><label>Jarak Jatuh Penggaris (cm) <span class="text-red-400">*</span></label><input
                        type="number" name="jarak_jatuh_cm" value="{{ old('jarak_jatuh_cm') }}" step="0.1" min="0.1" placeholder="cm" required>
                </div>
                <div class="form-group"><label>Penilaian Otomatis</label>
                    <input type="text" id="reactionRating" name="penilaian" value="{{ old('penilaian') }}" readonly>
                </div>
            </div>
            <x-norma-table norma="reaksi" class="mb-4" />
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
            const norma = @json(config('norma_tes.reaksi'));
            const distance = document.querySelector('[name="jarak_jatuh_cm"]');
            const update = () => {
                document.getElementById('reactionRating').value = nilaiNorma(norma, distance.value)?.penilaian ?? '';
            };
            distance.addEventListener('input', update);
            update();
        });
    </script>
@endpush