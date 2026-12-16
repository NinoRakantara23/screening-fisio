@php
    $profile = $profileResult ?? $testResults->first();
    // Urutan tes di setiap sesi mengikuti urutan ini, supaya sesi mudah dibandingkan.
    $palette = [
        'daya_tahan' => ['accent' => '#17864B', 'nama' => 'Daya Tahan', 'subtitle' => 'Yo-Yo Intermittent Recovery'],
        'kecepatan' => ['accent' => '#C88F00', 'nama' => 'Kecepatan', 'subtitle' => 'Lari sprint 50 meter'],
        'kelincahan' => ['accent' => '#2789B8', 'nama' => 'Kelincahan', 'subtitle' => 'Hexagonal dan Illinois'],
        'kekuatan' => ['accent' => '#C94F4F', 'nama' => 'Kekuatan', 'subtitle' => 'Tekan tubuh dan duduk-baring'],
        'daya_ledak' => ['accent' => '#D67520', 'nama' => 'Daya Ledak', 'subtitle' => 'Lompat jauh tanpa awalan'],
        'akurasi' => ['accent' => '#247B70', 'nama' => 'Akurasi', 'subtitle' => 'Akurasi tendangan'],
        'reaksi' => ['accent' => '#B64343', 'nama' => 'Reaksi', 'subtitle' => 'Tes jatuh penggaris'],
        'koordinasi' => ['accent' => '#7059A6', 'nama' => 'Koordinasi', 'subtitle' => 'Tes langkah Fukuda'],
        'kelenturan' => ['accent' => '#BD741A', 'nama' => 'Kelenturan', 'subtitle' => 'Pergelangan kaki'],
        'keseimbangan' => ['accent' => '#17864B', 'nama' => 'Keseimbangan', 'subtitle' => 'Y-Balance'],
    ];
    $order = array_flip(array_keys($palette));

    // Label & warna rating, sama dengan komponen rating-badge di aplikasi (versi terang untuk cetak).
    $toneOf = [
        'excellent' => 'top', 'elite' => 'top', 'sempurna' => 'top', 'luar biasa' => 'top',
        'baik sekali' => 'top', 'optimal' => 'top', 'normal' => 'top', 'elit' => 'top', 'sangat baik' => 'top',
        'good' => 'good', 'baik' => 'good',
        'above average' => 'above', 'diatas rata-rata' => 'above', 'di atas rata-rata' => 'above',
        'average' => 'mid', 'rata-rata' => 'mid', 'cukup' => 'mid',
        'fair' => 'low', 'kurang' => 'low', 'weak' => 'low', 'below average' => 'low', 'below' => 'low',
        'di bawah rata-rata' => 'low', 'dibawah rata-rata' => 'low', 'abnormal' => 'low',
        'lemah' => 'low', 'tidak normal' => 'low',
        'poor' => 'bad', 'very poor' => 'bad', 'rendah' => 'bad', 'kurang sekali' => 'bad',
        'buruk' => 'bad', 'sangat buruk' => 'bad',
    ];
    $labels = [
        'elite' => 'Elit', 'excellent' => 'Sangat Baik', 'very good' => 'Sangat Baik', 'good' => 'Baik',
        'above average' => 'Di Atas Rata-rata', 'diatas rata-rata' => 'Di Atas Rata-rata',
        'average' => 'Rata-rata', 'fair' => 'Cukup', 'weak' => 'Lemah',
        'below average' => 'Di Bawah Rata-rata', 'below' => 'Di Bawah Rata-rata',
        'dibawah rata-rata' => 'Di Bawah Rata-rata', 'poor' => 'Buruk', 'very poor' => 'Sangat Buruk',
        'normal' => 'Normal', 'abnormal' => 'Tidak Normal', 'optimal' => 'Optimal',
    ];
    $ratingKey = fn($r) => preg_replace('/\s+/', ' ', str_replace('rata rata', 'rata-rata', mb_strtolower(trim((string) $r))));

    $gender = ['m' => 'Laki-laki', 'putra' => 'Laki-laki', 'l' => 'Laki-laki', 'f' => 'Perempuan', 'putri' => 'Perempuan', 'p' => 'Perempuan'][mb_strtolower((string) ($profile->jenis_kelamin ?? ''))] ?? ($profile->jenis_kelamin ?: '-');
    $fmtNum = fn($n, $dec = 1) => rtrim(rtrim(number_format((float) $n, $dec, ',', '.'), '0'), ',');
    // Angka di teks hasil ukur ("2440.00 m", "6.48 detik") ditulis gaya Indonesia: "2.440 m", "6,48 detik".
    $fmtText = fn($text) => preg_replace_callback('/\d+(\.\d+)?/', fn($m) => $fmtNum($m[0], 2), (string) $text);

    $first = $testResults->min('tanggal_tes');
    $last = $testResults->max('tanggal_tes');
    $sessions = $testResults->sortByDesc('tanggal_tes')
        ->groupBy(fn($r) => $r->tanggal_tes?->format('Y-m-d') ?? 'tanpa-tanggal')
        ->map(fn($items) => $items->sortBy(fn($r) => $order[$r->jenis_tes] ?? 99));
@endphp

<style>
    @page { margin: 34px 38px 50px; }

    body {
        margin: 0;
        color: #1c2a23;
        font-family: DejaVu Sans, sans-serif;
        font-size: 10px;
        line-height: 1.45;
    }

    .page-footer {
        position: fixed;
        left: 0;
        right: 0;
        bottom: -30px;
        height: 14px;
        color: #7b8a82;
        font-size: 8px;
    }

    .page-footer .num { float: right; }
    .page-footer .num:after { content: "Halaman " counter(page); }

    /* Kop laporan: terang dan tipis, cukup satu garis hijau sebagai penanda merek. */
    .masthead { width: 100%; border-collapse: collapse; border-bottom: 2px solid #12784a; }
    .masthead td { padding: 0 0 12px; vertical-align: bottom; }
    .title { color: #10231a; font-size: 20px; font-weight: bold; }
    .meta { color: #66756d; font-size: 8.5px; text-align: right; line-height: 1.6; }
    .meta b { color: #12784a; }

    .athlete { width: 100%; border-collapse: collapse; margin-top: 16px; }
    .athlete td { padding: 0 12px 10px 0; vertical-align: top; width: 25%; }
    .athlete-name { color: #10231a; font-size: 15px; font-weight: bold; }
    .athlete-sub { color: #66756d; font-size: 9.5px; margin-top: 1px; }

    .label { color: #7b8a82; display: block; font-size: 8px; }
    .value { color: #1c2a23; display: block; font-size: 10px; font-weight: bold; margin-top: 1px; }

    .facts { width: 100%; border-collapse: collapse; border-top: 1px solid #e3e9e5; border-bottom: 1px solid #e3e9e5; }
    .facts td { padding: 8px 12px 8px 0; vertical-align: top; width: 25%; }

    .session { width: 100%; border-collapse: collapse; table-layout: fixed; }

    .session-title { margin-top: 22px; padding-bottom: 8px; page-break-after: avoid; }
    .session-date { color: #10231a; font-size: 12px; font-weight: bold; }
    .session-meta { color: #7b8a82; font-size: 9px; }

    .session th {
        padding: 0 10px 6px 0;
        border-bottom: 1px solid #c9d6ce;
        color: #66756d;
        font-size: 8px;
        font-weight: normal;
        text-align: left;
    }

    .session td.cell {
        padding: 9px 10px 9px 0;
        border-bottom: 1px solid #e8eeea;
        vertical-align: top;
    }

    .session tr.test { page-break-inside: avoid; }

    .dot { display: inline-block; width: 7px; height: 7px; margin-right: 6px; border-radius: 4px; }
    .test-name { color: #10231a; font-size: 10.5px; font-weight: bold; }
    .test-sub { color: #7b8a82; display: block; font-size: 8.5px; margin: 1px 0 0 13px; }

    .measure { width: 100%; border-collapse: collapse; }
    .measure td { padding: 0 0 2px; vertical-align: top; }
    .measure .k { color: #66756d; white-space: nowrap; }
    .measure .v { color: #10231a; font-weight: bold; text-align: right; padding-left: 8px; }

    .rating { display: block; margin-bottom: 3px; }
    .rating-k { color: #7b8a82; font-size: 8px; }
    .chip { display: inline-block; padding: 1px 7px; border-radius: 8px; font-size: 8.5px; font-weight: bold; }

    .tone-top { background: #e3f3e9; color: #11613a; }
    .tone-good { background: #e5eff7; color: #1d5a85; }
    .tone-above { background: #e0f1f2; color: #0e636c; }
    .tone-mid { background: #fbf2d3; color: #735400; }
    .tone-low { background: #fce8d7; color: #8f4306; }
    .tone-bad { background: #fae4e1; color: #9b2f25; }
    .tone-none { background: #eef1ef; color: #46544c; }

    .conclusion { color: #34453c; }
    .muted { color: #a3aea8; }

    .no-results { margin-top: 22px; padding: 22px; border: 1px dashed #c9d6ce; color: #66756d; text-align: center; }
</style>

{{-- Footer tetap muncul di setiap halaman; cukup sekali walau laporan berisi banyak atlet. --}}
@if(($pageNumber ?? 1) == 1)
    <div class="page-footer">
        FootScreen Pro · Laporan Hasil Screening Fisioterapi
        <span class="num"></span>
    </div>
@endif

<table class="masthead">
    <tr>
        <td>
            <div class="title">Laporan Hasil Screening</div>
        </td>
        <td class="meta">
            <b>FootScreen Pro</b><br>
            Dicetak {{ now()->translatedFormat('d F Y, H:i') }} WIB<br>
            oleh {{ $printedBy ?? (auth()->user()->nama ?? 'Fisioterapis') }}
            @if(($pageCount ?? 1) > 1)<br>Atlet {{ $pageNumber }} dari {{ $pageCount }}@endif
        </td>
    </tr>
</table>

<table class="athlete">
    <tr>
        <td style="width:100%">
            <div class="athlete-name">{{ $profile->nama ?? '-' }}</div>
            <div class="athlete-sub">{{ $profile->posisi ?: 'Posisi belum diisi' }} · {{ $gender }} · {{ $profile->usia ? $profile->usia . ' tahun' : 'usia belum diisi' }}</div>
        </td>
    </tr>
</table>

<table class="facts">
    <tr>
        <td><span class="label">Tinggi / berat</span><span class="value">{{ $profile->tinggi_badan ? $fmtNum($profile->tinggi_badan) . ' cm' : '-' }} / {{ $profile->berat_badan ? $fmtNum($profile->berat_badan) . ' kg' : '-' }}</span></td>
        <td><span class="label">Nomor HP</span><span class="value">{{ $profile->no_hp ?: '-' }}</span></td>
        <td><span class="label">Periode tes</span><span class="value">
            @if($first)
                {{ \Carbon\Carbon::parse($first)->translatedFormat('d M Y') }}@if(!\Carbon\Carbon::parse($first)->isSameDay($last)) – {{ \Carbon\Carbon::parse($last)->translatedFormat('d M Y') }}@endif
            @else - @endif
        </span></td>
        <td><span class="label">Catatan</span><span class="value">{{ $testResults->count() }} tes · {{ $sessions->count() }} sesi</span></td>
    </tr>
</table>

@forelse($sessions as $date => $items)
    <div class="session-title">
        <span class="session-date">{{ $date === 'tanpa-tanggal' ? 'Tanpa tanggal' : \Carbon\Carbon::parse($date)->translatedFormat('l, d F Y') }}</span>
        <span class="session-meta">&nbsp; {{ $items->count() }} tes{{ $loop->first && $sessions->count() > 1 ? ' · sesi terbaru' : '' }}</span>
    </div>
    <table class="session">
        <thead>
            <tr>
                <th style="width:25%">Tes</th>
                <th style="width:27%">Hasil ukur</th>
                <th style="width:20%">Rating</th>
                <th style="width:28%">Kesimpulan</th>
            </tr>
        </thead>
        <tbody>
            @foreach($items as $result)
                @php
                    $style = $palette[$result->jenis_tes] ?? ['accent' => '#17864B', 'nama' => $result->test_type_label, 'subtitle' => ''];
                    $ratings = $result->display_ratings;
                @endphp
                <tr class="test">
                    <td class="cell">
                        <span class="dot" style="background:{{ $style['accent'] }}"></span><span class="test-name">{{ $style['nama'] }}</span>
                        <span class="test-sub">{{ $style['subtitle'] }} · {{ $result->tanggal_tes?->format('H:i') ?? '-' }}</span>
                    </td>
                    <td class="cell">
                        @if(count($result->display_measurements))
                            <table class="measure">
                                @foreach($result->display_measurements as $k => $v)
                                    <tr><td class="k">{{ $k }}</td><td class="v">{{ $fmtText($v) }}</td></tr>
                                @endforeach
                            </table>
                        @else
                            <span class="muted">Belum ada nilai</span>
                        @endif
                    </td>
                    <td class="cell">
                        @forelse($ratings as $k => $r)
                            <span class="penilaian">
                                @if(count($ratings) > 1)<span class="rating-k">{{ $k }}</span><br>@endif
                                <span class="chip tone-{{ $toneOf[$ratingKey($r)] ?? 'none' }}">{{ $labels[$ratingKey($r)] ?? ucfirst((string) $r) }}</span>
                            </span>
                        @empty
                            <span class="muted">—</span>
                        @endforelse
                    </td>
                    <td class="cell">
                        @if($result->kesimpulan)
                            <span class="kesimpulan">{{ $result->kesimpulan }}</span>
                        @else
                            <span class="muted">—</span>
                        @endif
                    </td>
                </tr>
            @endforeach
        </tbody>
    </table>
@empty
    <div class="no-results">Belum ada hasil tes yang tercatat untuk atlet ini.</div>
@endforelse
