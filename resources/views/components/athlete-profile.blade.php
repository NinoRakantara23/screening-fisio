{{-- Kartu profil atlet: foto/inisial, nama, posisi, ringkasan, dan data fisik.
     Dipakai di Detail Atlet (fisio & pelatih) dan Profil Pemain.
     Pakai: <x-athlete-profile :athlete="$athlete" badge="30 tes tercatat"> tombol aksi (opsional) </x-athlete-profile> --}}
@props(['athlete', 'badge' => null])

@php
    $facts = [
        'Usia' => $athlete->usia ? $athlete->usia . ' tahun' : null,
        'Jenis Kelamin' => ['M' => 'Laki-laki', 'F' => 'Perempuan'][$athlete->jenis_kelamin] ?? null,
        'Tempat, Tanggal Lahir' => collect([
            $athlete->tempat_lahir,
            $athlete->tanggal_lahir ? \Carbon\Carbon::parse($athlete->tanggal_lahir)->translatedFormat('d M Y') : null,
        ])->filter()->implode(', ') ?: null,
        'Tinggi Badan' => $athlete->tinggi_badan ? number_format($athlete->tinggi_badan, 1, ',', '.') . ' cm' : null,
        'Berat Badan' => $athlete->berat_badan ? number_format($athlete->berat_badan, 1, ',', '.') . ' kg' : null,
        'Nomor HP' => $athlete->no_hp,
    ];
@endphp

<section class="card">
    <div class="flex flex-col gap-6 lg:flex-row lg:items-center">
        {{-- Identitas --}}
        <div class="flex items-center gap-4 lg:w-80 lg:shrink-0">
            <div class="w-20 h-20 shrink-0 rounded-2xl overflow-hidden flex items-center justify-center text-3xl font-bold"
                style="background:#141B22; border:1px solid rgba(0,230,118,0.25); color:#00E676">
                @if($athlete->foto)
                    <img src="{{ asset($athlete->foto) }}" alt="{{ $athlete->nama }}" class="w-full h-full object-cover">
                @else
                    {{ strtoupper(mb_substr($athlete->nama, 0, 1)) }}
                @endif
            </div>
            <div class="min-w-0">
                <h2 class="text-2xl font-bold leading-tight truncate" style="color:#E8F0F7">{{ $athlete->nama }}</h2>
                <div class="mt-2 flex flex-wrap gap-2">
                    <span class="chip" style="color:#8AC7FF; background:rgba(79,195,247,0.12)">
                        {{ $athlete->display_position ?? 'Posisi belum diisi' }}
                    </span>
                    @if($badge)
                        <span class="chip" style="color:#00E676; background:rgba(0,230,118,0.12)">{{ $badge }}</span>
                    @endif
                </div>
            </div>
        </div>

        {{-- Data fisik --}}
        <dl class="grid flex-1 grid-cols-2 gap-3 sm:grid-cols-3" aria-label="Data Fisik">
            @foreach($facts as $label => $value)
                <div class="rounded-xl px-4 py-3" style="background:#141B22">
                    <dt class="text-[11px] uppercase tracking-wider" style="color:#7A8D9E">{{ $label }}</dt>
                    <dd class="mt-1 text-sm font-semibold truncate" style="color:{{ $value ? '#E8F0F7' : '#3D4F5E' }}"
                        title="{{ $value }}">{{ $value ?? '—' }}</dd>
                </div>
            @endforeach
        </dl>
    </div>

    @if(trim($slot) !== '')
        <div class="mt-5 pt-5 flex flex-wrap gap-2" style="border-top:1px solid rgba(0,230,118,0.1)">{{ $slot }}</div>
    @endif
</section>
