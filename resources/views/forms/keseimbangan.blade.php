@extends('layouts.app')
@section('title', 'Tes Keseimbangan Y') @section('page-title', 'Tes Keseimbangan Y')

@section('content')
    <a href="{{ route('tests.index') }}"
        class="inline-flex items-center gap-2 px-4 py-2 rounded-lg text-sm mb-5 hover:text-white"
        style="border:1px solid rgba(0,230,118,0.2); color:#7A8D9E">← Kembali</a>

    <div class="max-w-4xl mx-auto rounded-xl p-7" style="background:#0E1419; border:1px solid rgba(0,230,118,0.15)">
        <x-form-header icon="⚖️" title="TES KESEIMBANGAN Y"
            subtitle="Keseimbangan dinamis dalam tiga arah: depan (A), belakang-dalam (PM), dan belakang-luar (PL)" tag="KESEIMBANGAN"
            tagColor="green" />

        <form action="{{ route('forms.keseimbangan.store') }}" method="POST" id="ybtForm">@csrf
            <x-athlete-identity :athletes="$athletes ?? []" />

            {{-- Leg Length --}}
            <div class="form-group mt-2 max-w-xs">
                <label>Panjang Tungkai (cm) <span class="text-red-400">*</span></label>
                <input type="number" name="panjang_tungkai" id="legLength" value="{{ old('panjang_tungkai') }}" placeholder="cm"
                    step="0.1" min="1" required>
            </div>

            <x-section-title title="Pengukuran Keseimbangan Y" />
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                {{-- Kaki Kiri --}}
                <div class="rounded-xl p-4" style="background:#141B22; border:1px solid rgba(0,230,118,0.12)">
                    <h4 class="text-xs font-mono2 uppercase tracking-widest mb-4" style="color:#00E676">🦵 Kaki Kiri</h4>
                    <div class="form-group"><label>Anterior (cm) <span class="text-red-400">*</span></label><input type="number" name="kiri_anterior" id="kiri_anterior"
                            value="{{ old('kiri_anterior') }}" step="0.1" placeholder="cm" class="ybt-input" min="0.1" required></div>
                    <div class="form-group"><label>Posteromedial (cm) <span class="text-red-400">*</span></label><input type="number" name="kiri_posteromedial"
                            id="kiri_posteromedial" value="{{ old('kiri_posteromedial') }}" step="0.1" placeholder="cm" class="ybt-input" min="0.1" required></div>
                    <div class="form-group"><label>Posterolateral (cm) <span class="text-red-400">*</span></label><input type="number" name="kiri_posterolateral"
                            id="kiri_posterolateral" value="{{ old('kiri_posterolateral') }}" step="0.1" placeholder="cm" class="ybt-input" min="0.1" required></div>
                </div>
                {{-- Kaki Kanan --}}
                <div class="rounded-xl p-4" style="background:#141B22; border:1px solid rgba(0,230,118,0.12)">
                    <h4 class="text-xs font-mono2 uppercase tracking-widest mb-4" style="color:#00E676">🦵 Kaki Kanan</h4>
                    <div class="form-group"><label>Anterior (cm) <span class="text-red-400">*</span></label><input type="number" name="kanan_anterior" id="kanan_anterior"
                            value="{{ old('kanan_anterior') }}" step="0.1" placeholder="cm" class="ybt-input" min="0.1" required></div>
                    <div class="form-group"><label>Posteromedial (cm) <span class="text-red-400">*</span></label><input type="number" name="kanan_posteromedial"
                            id="kanan_posteromedial" value="{{ old('kanan_posteromedial') }}" step="0.1" placeholder="cm" class="ybt-input" min="0.1" required></div>
                    <div class="form-group"><label>Posterolateral (cm) <span class="text-red-400">*</span></label><input type="number" name="kanan_posterolateral"
                            id="kanan_posterolateral" value="{{ old('kanan_posterolateral') }}" step="0.1" placeholder="cm" class="ybt-input" min="0.1" required></div>
                </div>
                {{-- Formula --}}
                <div class="rounded-xl p-4" style="background:rgba(0,230,118,0.04); border:1px solid rgba(0,230,118,0.2)">
                    <h4 class="text-xs font-mono2 uppercase tracking-widest mb-4" style="color:#00E676">📊 Perhitungan</h4>
                    <div class="text-xs leading-relaxed mb-4 p-3 rounded-lg" style="background:#1C252F; color:#7A8D9E">
                        Skor gabungan (%) =<br>
                        (A + PM + PL) ÷<br>
                        (3 × Panjang Tungkai) × 100
                    </div>
                    <p class="text-xs">Hasil dan penilaian akan diperbarui otomatis saat data diisi.</p>
                </div>
            </div>

            <x-section-title title="Hasil Perhitungan" />
            <div class="overflow-x-auto mb-4">
                <table class="w-full text-sm norma-table">
                    <thead>
                        <tr>
                            <th>Arah</th>
                            <th>Kiri</th>
                            <th>Kanan</th>
                            <th>Selisih</th>
                            <th>Standar</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach([['anterior', 'Depan'], ['posteromedial', 'Belakang-dalam'], ['posterolateral', 'Belakang-luar']] as [$k, $label])
                            <tr>
                                <td><strong>{{ $label }}</strong></td>
                                <td><input type="text" name="hasil_kiri_{{ $k }}" id="hasil_kiri_{{ $k }}"
                                        value="{{ old('hasil_kiri_' . $k) }}" placeholder="—" class="table-input" readonly></td>
                                <td><input type="text" name="hasil_kanan_{{ $k }}" id="hasil_kanan_{{ $k }}"
                                        value="{{ old('hasil_kanan_' . $k) }}" placeholder="—" class="table-input" readonly></td>
                                <td><input type="text" name="selisih_{{ $k }}" id="selisih_{{ $k }}"
                                        value="{{ old('selisih_' . $k) }}" placeholder="—" class="table-input" readonly></td>
                                <td>
                                    <input type="text" id="standar_{{ $k }}_display" class="table-input" readonly>
                                    <input type="hidden" name="standar_{{ $k }}" id="standar_{{ $k }}"
                                        value="{{ old('standar_' . $k) }}">
                                </td>
                            </tr>
                        @endforeach
                        <tr style="background:rgba(0,230,118,0.05)">
                            <td><strong>Skor Gabungan (%)</strong></td>
                            <td><input type="text" name="gabungan_kiri" id="gabungan_kiri"
                                    value="{{ old('gabungan_kiri') }}" placeholder="%" class="table-input" readonly></td>
                            <td><input type="text" name="gabungan_kanan" id="gabungan_kanan"
                                    value="{{ old('gabungan_kanan') }}" placeholder="%" class="table-input" readonly></td>
                            <td>—</td>
                            <td>
                                <input type="text" id="standar_gabungan_display" class="table-input" readonly>
                                <input type="hidden" name="standar_gabungan" id="standar_gabungan"
                                    value="{{ old('standar_gabungan') }}">
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <x-norma-table norma="keseimbangan_selisih" />
                <x-norma-table norma="keseimbangan_gabungan" />
            </div>

            <x-section-title title="Kesimpulan" />
            <div class="rounded-xl p-4" style="background:rgba(0,230,118,0.04); border:1px solid rgba(0,230,118,0.15)">
                <label class="block text-xs uppercase tracking-widest font-mono2 mb-2" style="color:#00E676">💬
                    Kesimpulan</label>
                <textarea name="kesimpulan" rows="3"
                    class="w-full bg-transparent border-none outline-none text-sm resize-none"
                    placeholder="Tuliskan kesimpulan hasil tes keseimbangan Y...">{{ old('kesimpulan') }}</textarea>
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
        document.addEventListener('DOMContentLoaded', () => {
            const selisihNorma = @json(config('norma_tes.keseimbangan_selisih'));
            const gabunganNorma = @json(config('norma_tes.keseimbangan_gabungan'));
            const valueOf = id => {
                const value = document.getElementById(id).value;
                return value === '' ? null : Number(value);
            };
            const set = (id, value) => {
                document.getElementById(id).value = value === null ? '' : value;
            };
            const setStandard = (name, value) => {
                set(`standar_${name}`, value);
                set(`standar_${name}_display`, value);
            };
            const directions = ['anterior', 'posteromedial', 'posterolateral'];

            const calculate = () => {
                directions.forEach(direction => {
                    const left = valueOf(`kiri_${direction}`);
                    const right = valueOf(`kanan_${direction}`);
                    const difference = left === null || right === null ? null : Math.abs(left - right);
                    set(`hasil_kiri_${direction}`, left === null ? '' : left.toFixed(1));
                    set(`hasil_kanan_${direction}`, right === null ? '' : right.toFixed(1));
                    set(`selisih_${direction}`, difference === null ? '' : difference.toFixed(1));
                    setStandard(direction, nilaiNorma(selisihNorma, difference)?.penilaian ?? null);
                });

                const leg = valueOf('legLength');
                const composites = ['kiri', 'kanan'].map(side => {
                    const reaches = directions.map(direction => valueOf(`${side}_${direction}`));
                    if (leg === null || leg <= 0 || reaches.includes(null)) return null;
                    return reaches.reduce((sum, value) => sum + value, 0) / (3 * leg) * 100;
                });
                composites.forEach((value, index) =>
                    set(`gabungan_${index === 0 ? 'kiri' : 'kanan'}`, value === null ? '' : `${value.toFixed(1)}%`)
                );
                const standard = composites.includes(null)
                    ? null
                    : nilaiNorma(gabunganNorma, (composites[0] + composites[1]) / 2)?.penilaian ?? null;
                setStandard('gabungan', standard);
            };

            ['legLength', 'kiri_anterior', 'kiri_posteromedial', 'kiri_posterolateral', 'kanan_anterior', 'kanan_posteromedial', 'kanan_posterolateral']
                .forEach(id => document.getElementById(id).addEventListener('input', calculate));
            calculate();
        });
    </script>
@endpush