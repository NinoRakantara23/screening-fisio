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
            $statColors = [
                'Daya tahan' => '#00E676', 'Kecepatan' => '#FFD740', 'Kelincahan' => '#40C4FF',
                'Kekuatan' => '#FF6E6E', 'Daya ledak' => '#FFAB40', 'Fungsional' => '#B39DDB',
            ];
            $averageScore = $radarStats->pluck('score')->filter(fn($score) => $score !== null)->avg();
        @endphp

        <div class="grid grid-cols-1 gap-6 xl:grid-cols-5">
            {{-- Radar --}}
            <section class="card xl:col-span-3">
                <div class="mb-2 flex items-start justify-between gap-3">
                    <div>
                        <h3 class="card-title">Radar Performa</h3>
                        <p class="mt-1 text-xs" style="color:#7A8D9E">
                            Perbandingan {{ $radarSeries->count() }} sesi tes terakhir · skala 1–5 · klik legenda untuk menyembunyikan sesi
                        </p>
                    </div>
                    <span class="chip" style="color:#00E676; background:rgba(0,230,118,0.12)">{{ $ratedTestCount }}/10 dinilai</span>
                </div>
                @if($radarSeries->isNotEmpty())
                    <div class="mx-auto w-full max-w-2xl">
                        <x-radar-chart :labels="$radarStats->pluck('label')->all()" :series="$radarSeries->all()" />
                    </div>
                @else
                    <p class="py-16 text-center text-sm" style="color:#7A8D9E">Belum ada hasil tes untuk ditampilkan.</p>
                @endif
            </section>

            {{-- Skor per tes --}}
            <section class="card flex flex-col xl:col-span-2">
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

                {{-- Cakupan tes per kelompok --}}
                <div class="mt-auto pt-6">
                    <p class="mb-3 pt-5 text-[11px] font-semibold uppercase tracking-wider"
                        style="color:#7A8D9E; border-top:1px solid rgba(0,230,118,0.08)">Cakupan tes per kelompok</p>
                    <div class="grid grid-cols-2 gap-x-5 gap-y-3">
                        @foreach($screeningStats as $stat)
                            @php
                                $color = $statColors[$stat['label']] ?? '#00E676';
                            @endphp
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
                </div>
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
