{{-- Identitas atlet di form tes: pilih atlet terdaftar, identitas tampil otomatis dan tidak bisa diubah di sini.
     Identitas hanya dikelola lewat menu Data Atlet (Tambah/Edit Atlet); server selalu mengambilnya dari database.
     Usage: <x-athlete-identity :athletes="$athletes" /> --}}

@props(['athletes' => [], 'selected' => null, 'withVitals' => true])

@php
    $selected = $selected ?? old('atlet_id', request()->query('atlet_id'));
    $current = collect($athletes)->firstWhere('id', (int) $selected);
    $fields = [
        'nama' => 'Nama Lengkap',
        'posisi' => 'Posisi',
        'tanggal-lahir' => 'Tanggal Lahir',
        'usia' => 'Usia',
        'jenis-kelamin' => 'Jenis Kelamin',
        'tinggi' => 'Tinggi Badan',
        'berat' => 'Berat Badan',
        'hp' => 'Nomor HP',
    ];
    $identity = fn($athlete) => $athlete ? [
        'nama' => $athlete->nama,
        'posisi' => $athlete->display_position,
        'tanggal-lahir' => $athlete->tanggal_lahir ? \Carbon\Carbon::parse($athlete->tanggal_lahir)->translatedFormat('d F Y') : null,
        'usia' => $athlete->usiaPada() !== null ? $athlete->usiaPada() . ' tahun' : null,
        'jenis-kelamin' => $athlete->jenis_kelamin_label,
        'tinggi' => $athlete->tinggi_badan ? $athlete->tinggi_badan . ' cm' : null,
        'berat' => $athlete->berat_badan ? $athlete->berat_badan . ' kg' : null,
        'hp' => $athlete->no_hp,
    ] : [];
    $now = $identity($current);
@endphp

<x-section-title title="Identitas Atlet" />

@if(count($athletes) === 0)
    <div class="rounded-xl p-4 mb-4 text-sm" role="alert"
        style="background:rgba(255,183,0,0.08); border:1px solid rgba(255,183,0,0.3); color:#FFB700">
        Belum ada atlet terdaftar. Tambahkan atlet dulu di menu
        <a href="{{ route('athletes.index') }}" class="underline font-semibold">Data Atlet</a>, lalu kembali ke form ini.
    </div>
@endif

<div class="form-group mb-4">
    <label for="pilihAtlet">Pilih Atlet <span class="text-red-400">*</span></label>
    <select name="atlet_id" id="pilihAtlet" required onchange="fillAthleteData(this)">
        <option value="">-- Pilih Atlet --</option>
        @foreach($athletes as $athlete)
            <option value="{{ $athlete->id }}" {{ $current?->id === $athlete->id ? 'selected' : '' }}
                @foreach($identity($athlete) as $key => $value) data-{{ $key }}="{{ $value }}" @endforeach
                data-norma="{{ $athlete->jenis_kelamin_norma }}"
                data-foto="{{ $athlete->foto_url }}"
                data-edit="{{ route('athletes.edit', $athlete) }}">
                {{ $athlete->nama }} — {{ $athlete->display_position ?? 'Tanpa posisi' }}
            </option>
        @endforeach
    </select>
</div>

{{-- Data identitas (read-only). Tidak punya atribut name, jadi tidak ikut terkirim. --}}
<div id="identitasAtlet" class="rounded-xl p-4 mb-2 {{ $current ? '' : 'hidden' }}"
    style="background:#0B1115; border:1px solid rgba(0,230,118,0.12)">
    <div class="flex flex-col sm:flex-row gap-4">
        {{-- Foto hanya tampil bila atlet punya foto. --}}
        <img id="identitas-foto" src="{{ $current?->foto_url }}" alt="Foto atlet"
            class="w-24 h-24 rounded-xl object-cover shrink-0 {{ $current?->foto_url ? '' : 'hidden' }}">
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 flex-1">
            @foreach($fields as $key => $label)
                <div class="form-group">
                    <label for="identitas-{{ $key }}">{{ $label }}</label>
                    <input type="text" id="identitas-{{ $key }}" value="{{ $now[$key] ?? '' }}" placeholder="—" readonly
                        tabindex="-1">
                </div>
            @endforeach
        </div>
    </div>
    <p id="identitas-peringatan" class="text-xs mt-3 {{ $current && !$current->jenis_kelamin_norma ? '' : 'hidden' }}"
        style="color:#FFB700">
        ⚠️ Jenis kelamin atlet ini belum diisi, padahal dibutuhkan untuk menghitung penilaian. Lengkapi lewat Edit Atlet.
    </p>
    <p class="text-xs mt-3" style="color:#7A8D9E">
        🔒 Identitas diambil dari Data Atlet dan tidak bisa diubah di form tes.
        <a id="identitas-edit" href="{{ $current ? route('athletes.edit', $current) : '#' }}" class="underline font-semibold"
            style="color:#00E676">Ubah lewat Edit Atlet</a>
    </p>
    {{-- Kategori norma (putra/putri) untuk pratinjau penilaian di browser; server tetap memakai data atlet. --}}
    <input type="hidden" id="identitas-norma" name="jenis_kelamin" value="{{ $current?->jenis_kelamin_norma }}">
</div>

<div class="grid grid-cols-1 md:grid-cols-2 gap-4 mt-4">
    <div class="form-group">
        <label for="tanggalTes">Hari, Tanggal & Jam Tes <span class="text-red-400">*</span></label>
        <input type="datetime-local" id="tanggalTes" name="tanggal_tes"
            value="{{ old('tanggal_tes', now()->format('Y-m-d\TH:i')) }}" required>
    </div>
</div>

@if($withVitals)
    <x-section-title title="Vital Sign & Riwayat Keluhan" />
    <div class="grid grid-cols-2 md:grid-cols-4 gap-3">
        <div class="form-group">
            <label>TD / Tekanan Darah</label>
            <input type="text" name="vital_td" value="{{ old('vital_td') }}" placeholder="mmHg">
        </div>
        <div class="form-group">
            <label>Suhu</label>
            <input type="text" name="vital_suhu" value="{{ old('vital_suhu') }}" placeholder="°C">
        </div>
        <div class="form-group">
            <label>Nadi</label>
            <input type="text" name="vital_nadi" value="{{ old('vital_nadi') }}" placeholder="bpm">
        </div>
        <div class="form-group">
            <label>Respirasi</label>
            <input type="text" name="vital_respirasi" value="{{ old('vital_respirasi') }}" placeholder="/mnt">
        </div>
    </div>
    <div class="form-group">
        <label>Riwayat Keluhan</label>
        <textarea name="keluhan" rows="2"
            placeholder="Tuliskan riwayat keluhan atau cedera sebelumnya...">{{ old('keluhan') }}</textarea>
    </div>
@endif
