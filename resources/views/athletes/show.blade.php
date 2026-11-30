@extends('layouts.app')

@section('title', $athlete->name . ' - Detail Atlet')
@section('page-title', 'Detail Atlet')

@section('content')
@php
    $role = auth()->user()->role;
    $isPhysio = in_array($role, ['admin', 'fisio'], true);
    $isCoach = $role === 'pelatih';
@endphp

<div class="space-y-6">
    {{-- Navigasi & aksi --}}
    <div class="flex flex-wrap items-center justify-between gap-3">
        <a href="{{ route('athletes.index') }}" class="text-sm font-semibold hover:underline" style="color:#00E676">
            ← Kembali ke Data Atlet
        </a>
        <div class="flex flex-wrap gap-2">
            @if($isPhysio)
                <a href="{{ route('forms.endurance', ['athlete_id' => $athlete->id]) }}" class="btn-sm"
                    style="background:#00E676; color:#080C10">+ Input Tes</a>
                <a href="{{ route('athletes.edit', $athlete) }}" class="btn-sm"
                    style="background:rgba(255,183,0,0.14); color:#FFC94D">Edit Data</a>
                <button type="button" onclick="deleteAthlete({{ $athlete->id }})" class="btn-sm"
                    style="background:rgba(255,68,68,0.14); color:#FF6B6B">Hapus</button>
            @elseif($isCoach)
                <a href="{{ route('mental.create', ['athlete_id' => $athlete->id]) }}" class="btn-sm"
                    style="background:#FFB700; color:#080C10">+ Assessment Mental</a>
                <a href="{{ route('taktik.create', ['athlete_id' => $athlete->id]) }}" class="btn-sm"
                    style="background:#FF6B6B; color:#080C10">+ Assessment Taktik</a>
            @endif
        </div>
    </div>

    <x-athlete-profile :athlete="$athlete"
        :badge="$isCoach
            ? ($mentalAssessments->count() + $taktikAssessments->count()) . ' assessment tercatat'
            : $testResults->count() . ' tes tercatat'" />

    @if($isPhysio)
        @php
            $centerX = 180;
            $centerY = 148;
            $radius = 88;
            $labelRadius = 119;
            $radarAngles = $radarStats->count()
                ? $radarStats->keys()->map(fn($index) => -90 + (360 / $radarStats->count()) * $index)
                : collect();
            $statColors = [
                'Daya tahan' => '#00E676', 'Kecepatan' => '#FFD740', 'Kelincahan' => '#40C4FF',
                'Kekuatan' => '#FF6E6E', 'Daya ledak' => '#FFAB40', 'Fungsional' => '#B39DDB',
            ];
            $radarCoordinates = $radarStats->map(function ($stat, $index) use ($radarAngles, $centerX, $centerY, $radius, $labelRadius) {
                $angle = deg2rad($radarAngles[$index]);
                $valueRadius = $radius * (($stat['score'] ?? 0) / 5);
                $labelX = $centerX + cos($angle) * $labelRadius;
                $labelY = $centerY + sin($angle) * $labelRadius;

                return [
                    'x' => round($centerX + cos($angle) * $valueRadius, 1),
                    'y' => round($centerY + sin($angle) * $valueRadius, 1),
                    'labelX' => round($labelX, 1),
                    'labelY' => round($labelY, 1),
                    'anchor' => $labelX < ($centerX - 14) ? 'end' : ($labelX > ($centerX + 14) ? 'start' : 'middle'),
                    'color' => $stat['color'],
                    'label' => $stat['label'],
                    'score' => $stat['score'],
                ];
            });
            $radarPoints = $radarCoordinates->map(fn($point) => $point['x'] . ',' . $point['y'])->implode(' ');
            $radarSegments = $radarCoordinates->filter(function ($point, $index) use ($radarCoordinates) {
                $next = $radarCoordinates[($index + 1) % $radarCoordinates->count()];
                return $point['score'] !== null && $next['score'] !== null;
            });
            $averageScore = $radarStats->pluck('score')->filter(fn($score) => $score !== null)->avg();
        @endphp

        <div class="grid grid-cols-1 gap-6 xl:grid-cols-5">
            {{-- Radar --}}
            <section class="card xl:col-span-2">
                <div class="mb-2 flex items-start justify-between gap-3">
                    <div>
                        <h3 class="card-title">Radar Performa</h3>
                        <p class="mt-1 text-xs" style="color:#7A8D9E">Skor terbaru tiap tes, skala 1–5</p>
                    </div>
                    <span class="chip" style="color:#00E676; background:rgba(0,230,118,0.12)">{{ $ratedTestCount }}/10 dinilai</span>
                </div>
                <div class="mx-auto w-full max-w-sm">
                    <svg viewBox="0 0 360 300" role="img" aria-label="Radar performa 10 tes atlet pada skala 1 sampai 5"
                        class="h-auto w-full overflow-visible">
                        @foreach([20, 40, 60, 80, 100] as $ring)
                            @php
                                $ringPoints = $radarAngles->map(function ($angle) use ($ring, $centerX, $centerY, $radius) {
                                    $r = $radius * $ring / 100;
                                    return round($centerX + cos(deg2rad($angle)) * $r, 1) . ',' . round($centerY + sin(deg2rad($angle)) * $r, 1);
                                })->implode(' ');
                            @endphp
                            <polygon points="{{ $ringPoints }}" fill="none"
                                stroke="rgba(122,141,158,{{ $ring === 100 ? '0.45' : '0.18' }})" stroke-width="1" />
                        @endforeach
                        @foreach($radarAngles as $angle)
                            <line x1="{{ $centerX }}" y1="{{ $centerY }}"
                                x2="{{ round($centerX + cos(deg2rad($angle)) * $radius, 1) }}"
                                y2="{{ round($centerY + sin(deg2rad($angle)) * $radius, 1) }}"
                                stroke="rgba(122,141,158,0.25)" stroke-width="1" />
                        @endforeach
                        @if($ratedTestCount === $radarStats->count() && $ratedTestCount > 2)
                            <polygon points="{{ $radarPoints }}" fill="rgba(0,230,118,0.12)" stroke="none" />
                        @endif
                        @foreach($radarSegments as $index => $point)
                            @php($nextPoint = $radarCoordinates[($index + 1) % $radarCoordinates->count()])
                            <line x1="{{ $point['x'] }}" y1="{{ $point['y'] }}" x2="{{ $nextPoint['x'] }}"
                                y2="{{ $nextPoint['y'] }}" stroke="{{ $point['color'] }}" stroke-width="2.5"
                                stroke-linecap="round" />
                        @endforeach
                        @foreach($radarCoordinates as $point)
                            @if($point['score'] !== null)
                                <circle cx="{{ $point['x'] }}" cy="{{ $point['y'] }}" r="3.5" fill="#E8F0F7"
                                    stroke="{{ $point['color'] }}" stroke-width="2">
                                    <title>{{ $point['label'] }}: {{ number_format($point['score'], 1) }}/5</title>
                                </circle>
                            @endif
                            <text x="{{ $point['labelX'] }}" y="{{ $point['labelY'] }}" text-anchor="{{ $point['anchor'] }}"
                                dominant-baseline="middle" fill="{{ $point['score'] !== null ? '#C9D4DC' : '#5C6B76' }}"
                                font-size="10">{{ $point['label'] }}</text>
                        @endforeach
                    </svg>
                </div>
                <div class="mt-4 grid grid-cols-2 gap-x-5 gap-y-3 sm:grid-cols-3">
                    @foreach($screeningStats as $stat)
                        @php($color = $statColors[$stat['label']] ?? '#00E676')
                        <div>
                            <div class="mb-1 flex justify-between text-[11px]">
                                <span style="color:#A9B4BE">{{ $stat['label'] }}</span>
                                <span style="color:{{ $color }}">{{ $stat['completed'] }}/{{ $stat['total'] }}</span>
                            </div>
                            <div class="h-1.5 overflow-hidden rounded-full" style="background:#19232B">
                                <div class="h-full rounded-full" style="width:{{ $stat['percentage'] }}%; background:{{ $color }}"></div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </section>

            {{-- Skor per tes --}}
            <section class="card xl:col-span-3">
                <div class="mb-5 flex items-start justify-between gap-3">
                    <div>
                        <h3 class="card-title">Skor per Tes</h3>
                        <p class="mt-1 text-xs" style="color:#7A8D9E">
                            Hasil terakhir{{ $latestTestDate ? ' · ' . $latestTestDate->translatedFormat('d M Y') : '' }}
                        </p>
                    </div>
                    @if($averageScore !== null)
                        <div class="text-right">
                            <div class="text-2xl font-bold" style="color:#00E676">{{ number_format($averageScore, 1, ',', '') }}<span class="text-sm" style="color:#7A8D9E">/5</span></div>
                            <div class="text-[11px]" style="color:#7A8D9E">Rata-rata</div>
                        </div>
                    @endif
                </div>
                <ul class="space-y-3">
                    @foreach($radarStats as $stat)
                        <li class="grid grid-cols-[8rem_1fr_3rem] items-center gap-3 text-sm">
                            <span class="truncate" style="color:#C9D4DC">{{ $stat['label'] }}</span>
                            <span class="h-2 overflow-hidden rounded-full" style="background:#19232B">
                                <span class="block h-full rounded-full"
                                    style="width:{{ ($stat['score'] ?? 0) * 20 }}%; background:{{ $stat['color'] }}"></span>
                            </span>
                            <span class="text-right font-semibold" style="color:{{ $stat['score'] !== null ? '#E8F0F7' : '#3D4F5E' }}">
                                {{ $stat['score'] !== null ? number_format($stat['score'], 1, ',', '') : '—' }}
                            </span>
                        </li>
                    @endforeach
                </ul>
            </section>
        </div>

        {{-- Riwayat tes --}}
        <section class="card">
            <h3 class="card-title mb-5">Riwayat Tes Fisioterapi</h3>
            <x-test-history :results="$testResults">
                <x-slot:emptyAction>
                    <a href="{{ route('forms.endurance', ['athlete_id' => $athlete->id]) }}" class="btn-sm"
                        style="background:#00E676; color:#080C10">Mulai Input Tes</a>
                </x-slot:emptyAction>
            </x-test-history>
        </section>

    @elseif($isCoach)
        @foreach([
            ['title' => 'Assessment Mental', 'items' => $mentalAssessments, 'route' => 'mental', 'color' => '#FFB700'],
            ['title' => 'Assessment Taktik', 'items' => $taktikAssessments, 'route' => 'taktik', 'color' => '#FF6B6B'],
        ] as $group)
            <section class="card">
                <h3 class="card-title mb-5" style="--dot:{{ $group['color'] }}">{{ $group['title'] }}</h3>
                @if($group['items']->isNotEmpty())
                    <div class="overflow-x-auto">
                        <table class="data-table" style="min-width:560px">
                            <thead>
                                <tr>
                                    <th style="width:18%">Tanggal</th>
                                    <th style="width:12%">Rata-rata</th>
                                    <th>Ringkasan</th>
                                    <th style="width:8%"></th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($group['items'] as $assessment)
                                    <tr>
                                        <td class="whitespace-nowrap" style="color:#7A8D9E">
                                            {{ $assessment->assessment_date?->translatedFormat('d M Y') ?? '—' }}</td>
                                        <td class="font-semibold" style="color:{{ $group['color'] }}">
                                            {{ number_format($assessment->average_score, 1, ',', '') }}/5</td>
                                        <td style="color:#AAB7C4">{{ $assessment->overall_assessment ?: '—' }}</td>
                                        <td class="text-right">
                                            <a href="{{ route($group['route'] . '.show', $assessment->id) }}"
                                                class="text-xs font-semibold hover:underline" style="color:{{ $group['color'] }}">Detail</a>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @else
                    <div class="py-10 text-center">
                        <p class="mb-4" style="color:#7A8D9E">Belum ada {{ mb_strtolower($group['title']) }} untuk atlet ini.</p>
                        <a href="{{ route($group['route'] . '.create', ['athlete_id' => $athlete->id]) }}" class="btn-sm"
                            style="background:{{ $group['color'] }}; color:#080C10">Mulai {{ $group['title'] }}</a>
                    </div>
                @endif
            </section>
        @endforeach
    @endif
</div>
@endsection

@push('scripts')
    <script>
        function deleteAthlete(id) {
            if (confirm('Apakah Anda yakin ingin menghapus data atlet ini? Data tidak dapat dipulihkan!')) {
                const form = document.createElement('form');
                form.method = 'POST';
                form.action = `/athletes/${id}`;
                form.innerHTML = `@csrf <input type="hidden" name="_method" value="DELETE">`;
                document.body.appendChild(form);
                form.submit();
            }
        }
    </script>
@endpush
