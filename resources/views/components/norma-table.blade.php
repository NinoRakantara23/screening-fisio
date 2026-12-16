{{-- Tabel standar penilaian dari config/norma_tes.php — sumber yang sama dengan penilaian otomatis.
     Usage: <x-norma-table norma="kekuatan_duduk_baring" /> --}}
@props(['norma', 'class' => 'mb-4'])

@php
    $tabel = config("norma_tes.$norma");
    $berskor = isset($tabel['baris'][0]['skor']);
    $judul = $tabel['judul_penilaian'] ?? 'Penilaian';
    $kolom = $tabel['kolom'] ?? [];
@endphp

<div class="overflow-x-auto {{ $class }}">
    <table class="w-full text-sm norma-table">
        <thead>
            <tr>
                @if($berskor)
                    {{-- Tata letak tes berskor: Skor | Putra | Penilaian | Putri --}}
                    <th>Skor</th><th>{{ $kolom[0] }}</th><th>{{ $judul }}</th>
                    @foreach(array_slice($kolom, 1) as $k)<th>{{ $k }}</th>@endforeach
                @else
                    <th>{{ $judul }}</th>
                    @foreach($kolom as $k)<th>{{ $k }}</th>@endforeach
                @endif
            </tr>
        </thead>
        <tbody>
            @foreach($tabel['baris'] as $baris)
                <tr>
                    @if($berskor)
                        <td class="font-bold font-mono2" style="color:#00E676">{{ $baris['skor'] }}</td>
                        <td>{{ $baris['teks'][0] }}</td>
                        <td><x-rating-badge :rating="$baris['penilaian']" /></td>
                        @foreach(array_slice($baris['teks'], 1) as $t)<td>{{ $t }}</td>@endforeach
                    @else
                        <td><x-rating-badge :rating="$baris['penilaian']" /></td>
                        @foreach($baris['teks'] as $t)<td>{{ $t }}</td>@endforeach
                    @endif
                </tr>
            @endforeach
        </tbody>
    </table>
</div>
