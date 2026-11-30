{{-- Grafik radar multi-seri (gaya: cincin tebal, label nilai di sumbu atas, titik besar, area transparan).
     $labels : daftar nama sumbu, mis. ['YoYo', 'Lari 50 meter', ...]
     $series : [['label' => '27 Nov 2026', 'color' => '#60A5FA', 'scores' => [5.0, 4.5, null, ...]], ...]
               urut dari lama ke baru; seri terakhir digambar paling atas.
     $max    : nilai maksimum skala (default 5). --}}
@props(['labels', 'series', 'max' => 5])

@php
    $id = 'radar-' . substr(md5(json_encode($series)), 0, 8);
    $cx = 300;
    $cy = 242;
    $radius = 182;
    $labelRadius = 210;
    $count = count($labels);
    $angle = fn(int $index) => deg2rad(-90 + 360 / max($count, 1) * $index);
    $point = fn(int $index, float $value) => [
        round($cx + cos($angle($index)) * $radius * $value / $max, 1),
        round($cy + sin($angle($index)) * $radius * $value / $max, 1),
    ];
    $ring = fn(float $value) => collect(range(0, $count - 1))
        ->map(fn($index) => implode(',', $point($index, $value)))->implode(' ');
@endphp

<div id="{{ $id }}">
    <svg viewBox="0 0 600 480" role="img" class="h-auto w-full overflow-visible"
        aria-label="Grafik radar {{ $count }} tes, skala 1 sampai {{ $max }}, {{ count($series) }} sesi">
        {{-- Cincin skala --}}
        @foreach(range(1, $max) as $level)
            <polygon points="{{ $ring($level) }}" fill="none"
                stroke="{{ $level === $max ? '#55626C' : '#2F3B44' }}"
                stroke-width="{{ $level === $max ? 2.5 : 1.75 }}" stroke-linejoin="round" />
        @endforeach

        {{-- Jari-jari --}}
        @foreach(range(0, $count - 1) as $index)
            @php
                $edge = $point($index, $max);
            @endphp
            <line x1="{{ $cx }}" y1="{{ $cy }}" x2="{{ $edge[0] }}" y2="{{ $edge[1] }}"
                stroke="{{ $index === 0 ? '#3A4751' : '#26313A' }}" stroke-width="{{ $index === 0 ? 2 : 1.25 }}" />
        @endforeach

        {{-- Seri data (lama → baru) --}}
        @foreach($series as $s => $item)
            @php
                $scores = array_values($item['scores']);
                $complete = !in_array(null, $scores, true);
                $points = collect($scores)->map(fn($score, $index) => $score === null ? null : $point($index, $score));
            @endphp
            <g data-series="{{ $s }}" class="transition-opacity duration-200">
                @if($complete)
                    <polygon points="{{ $points->map(fn($p) => implode(',', $p))->implode(' ') }}"
                        fill="{{ $item['color'] }}" fill-opacity="0.12"
                        stroke="{{ $item['color'] }}" stroke-width="3.5" stroke-linejoin="round" />
                @else
                    {{-- Ada tes yang belum dinilai: hanya hubungkan titik yang berdampingan --}}
                    @foreach($points as $index => $p)
                        @php
                            $next = $points[($index + 1) % $count];
                        @endphp
                        @if($p && $next)
                            <line x1="{{ $p[0] }}" y1="{{ $p[1] }}" x2="{{ $next[0] }}" y2="{{ $next[1] }}"
                                stroke="{{ $item['color'] }}" stroke-width="3.5" stroke-linecap="round" />
                        @endif
                    @endforeach
                @endif
                @foreach($points as $index => $p)
                    @if($p)
                        <circle cx="{{ $p[0] }}" cy="{{ $p[1] }}" r="7" fill="{{ $item['color'] }}"
                            stroke="#0E1419" stroke-width="2">
                            <title>{{ $labels[$index] }} · {{ $item['label'] }}: {{ number_format($scores[$index], 1, ',', '') }}/{{ $max }}</title>
                        </circle>
                    @endif
                @endforeach
            </g>
        @endforeach

        {{-- Label nilai di sumbu atas (dengan "halo" agar terbaca di atas garis) --}}
        @foreach(range(1, $max) as $level)
            <text x="{{ $cx }}" y="{{ $cy - $radius * $level / $max + 16 }}" text-anchor="middle"
                font-size="15" font-weight="700" fill="#7A8D9E"
                stroke="#0E1419" stroke-width="5" paint-order="stroke">{{ $level }}</text>
        @endforeach

        {{-- Nama sumbu --}}
        @foreach($labels as $index => $label)
            @php
                $lx = $cx + cos($angle($index)) * $labelRadius;
                $ly = $cy + sin($angle($index)) * $labelRadius;
                $anchor = $lx < $cx - 12 ? 'end' : ($lx > $cx + 12 ? 'start' : 'middle');
            @endphp
            <text x="{{ round($lx, 1) }}" y="{{ round($ly, 1) }}" text-anchor="{{ $anchor }}"
                dominant-baseline="middle" font-size="17" fill="#D6E0E7">{{ $label }}</text>
        @endforeach
    </svg>

    {{-- Legenda: klik untuk menyembunyikan/menampilkan seri --}}
    @if(count($series) > 0)
        <div class="mt-3 flex flex-wrap justify-center gap-2">
            @foreach($series as $s => $item)
                <button type="button" data-toggle="{{ $s }}" aria-pressed="true"
                    class="inline-flex items-center gap-2 rounded-full px-3 py-1.5 text-xs font-semibold transition-opacity"
                    style="background:#141B22; border:1px solid {{ $item['color'] }}55; color:#D6E0E7">
                    <span class="h-2.5 w-2.5 rounded-full" style="background:{{ $item['color'] }}"></span>
                    {{ $item['label'] }}
                    @if(!empty($item['latest']))<span style="color:#7A8D9E">(terbaru)</span>@endif
                    @if(isset($item['average']))
                        <span style="color:{{ $item['color'] }}">{{ number_format($item['average'], 1, ',', '') }}</span>
                    @endif
                </button>
            @endforeach
        </div>
    @endif
</div>

@once
    @push('scripts')
        <script>
            document.addEventListener('click', (event) => {
                const button = event.target.closest('[data-toggle]');
                if (!button) return;
                const chart = button.closest('[id^="radar-"]');
                const group = chart?.querySelector(`[data-series="${button.dataset.toggle}"]`);
                if (!group) return;
                const visible = button.getAttribute('aria-pressed') !== 'true';
                button.setAttribute('aria-pressed', String(visible));
                button.style.opacity = visible ? '1' : '0.4';
                group.style.opacity = visible ? '1' : '0';
            });
        </script>
    @endpush
@endonce
