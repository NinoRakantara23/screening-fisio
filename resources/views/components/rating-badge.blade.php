@props(['rating'])

@php
    // Warna per tingkat: hijau (terbaik) → biru → kuning (rata-rata) → oranye → merah (terburuk).
    $tones = [
        'top' => ['bg' => 'rgba(0,230,118,0.15)', 'color' => '#00E676'],
        'good' => ['bg' => 'rgba(79,195,247,0.14)', 'color' => '#4FC3F7'],
        'above' => ['bg' => 'rgba(0,188,212,0.15)', 'color' => '#26C6DA'],
        'mid' => ['bg' => 'rgba(255,214,0,0.12)', 'color' => '#FFD740'],
        'low' => ['bg' => 'rgba(255,171,64,0.16)', 'color' => '#FFAB40'],
        'bad' => ['bg' => 'rgba(255,68,68,0.12)', 'color' => '#FF5A5A'],
        'info' => ['bg' => 'rgba(179,157,219,0.15)', 'color' => '#B39DDB'],
        'none' => ['bg' => 'rgba(120,120,120,0.15)', 'color' => '#AAB7C4'],
    ];
    $toneOf = [
        'excellent' => 'top', 'elite' => 'top', 'sempurna' => 'top', 'luar biasa' => 'top',
        'baik sekali' => 'top', 'optimal' => 'top', 'normal' => 'top', 'elit' => 'top', 'sangat baik' => 'top',
        'lemah' => 'low', 'tidak normal' => 'low',
        'good' => 'good', 'baik' => 'good',
        'above average' => 'above', 'diatas rata-rata' => 'above', 'di atas rata-rata' => 'above',
        'average' => 'mid', 'rata-rata' => 'mid', 'cukup' => 'mid',
        'fair' => 'low', 'kurang' => 'low', 'weak' => 'low', 'below average' => 'low', 'below' => 'low',
        'di bawah rata-rata' => 'low', 'dibawah rata-rata' => 'low', 'abnormal' => 'low',
        'poor' => 'bad', 'very poor' => 'bad', 'rendah' => 'bad', 'kurang sekali' => 'bad',
        'buruk' => 'bad', 'sangat buruk' => 'bad', 'miskin' => 'bad', 'sangat miskin' => 'bad',
        'tersimpan' => 'info',
    ];
    $labels = [
        'elite' => 'Elit', 'excellent' => 'Sangat Baik', 'very good' => 'Sangat Baik', 'good' => 'Baik',
        'above average' => 'Di Atas Rata-rata', 'diatas rata-rata' => 'Di Atas Rata-rata',
        'average' => 'Rata-rata', 'fair' => 'Cukup', 'weak' => 'Lemah',
        'below average' => 'Di Bawah Rata-rata', 'below' => 'Di Bawah Rata-rata',
        'dibawah rata-rata' => 'Di Bawah Rata-rata', 'poor' => 'Buruk', 'very poor' => 'Sangat Buruk',
        'normal' => 'Normal', 'abnormal' => 'Tidak Normal', 'optimal' => 'Optimal',
    ];

    $key = preg_replace('/\s+/', ' ', str_replace('rata rata', 'rata-rata', mb_strtolower(trim((string) $rating))));
    $style = $tones[$toneOf[$key] ?? 'none'];
    $label = $labels[$key] ?? ucfirst((string) $rating);
@endphp

<span {{ $attributes->merge(['class' => 'inline-block whitespace-nowrap px-2.5 py-1 rounded-full text-xs font-bold leading-none']) }}
    style="background:{{ $style['bg'] }}; color:{{ $style['color'] }}">{{ $label }}</span>
