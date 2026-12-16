{{-- Riwayat tes fisik dikelompokkan per sesi (tanggal tes). Sesi terbaru terbuka, sesi lama bisa dibuka-tutup.
     Pakai: <x-test-history :results="$testResults" /> --}}
@props(['results', 'emptyAction' => null])

@php
    $sessions = $results->sortByDesc('tanggal_tes')->groupBy(fn($result) => $result->tanggal_tes?->format('Y-m-d') ?? 'tanpa-tanggal');
@endphp

@if($sessions->isEmpty())
    <div class="py-10 text-center">
        <p class="mb-4" style="color:#7A8D9E">Belum ada hasil tes untuk atlet ini.</p>
        @if($emptyAction){{ $emptyAction }}@endif
    </div>
@else
    <div class="space-y-3">
        @foreach($sessions as $date => $sessionResults)
            <details class="group rounded-xl overflow-hidden" style="background:#0B1115; border:1px solid rgba(0,230,118,0.1)"
                @if($loop->first) open @endif>
                <summary class="flex cursor-pointer list-none items-center justify-between gap-3 px-4 py-3 select-none">
                    <span class="flex items-center gap-3">
                        <span class="text-sm font-semibold" style="color:#E8F0F7">
                            {{ $date === 'tanpa-tanggal' ? 'Tanpa tanggal' : \Carbon\Carbon::parse($date)->translatedFormat('l, d M Y') }}
                        </span>
                        @if($loop->first)
                            <span class="chip" style="color:#00E676; background:rgba(0,230,118,0.12)">Terbaru</span>
                        @endif
                    </span>
                    <span class="flex items-center gap-3 text-xs" style="color:#7A8D9E">
                        {{ $sessionResults->count() }} tes
                        <span class="transition-transform group-open:rotate-180">▾</span>
                    </span>
                </summary>

                {{-- Laptop: 4 kolom seperti tabel. HP: tiap tes menjadi kartu bertumpuk. --}}
                @php($columns = 'md:grid md:grid-cols-[minmax(9rem,1.1fr)_2.4fr_minmax(10rem,1.2fr)_3.5rem] md:gap-4')
                <div style="border-top:1px solid rgba(0,230,118,0.08)">
                    <div class="hidden {{ $columns }} px-4 py-2.5 text-[11px] font-semibold uppercase tracking-wider"
                        style="color:#7A8D9E; border-bottom:1px solid rgba(0,230,118,0.08)">
                        <span>Jenis Tes</span><span>Hasil</span><span>Penilaian</span><span class="text-right">Jam</span>
                    </div>
                    @foreach($sessionResults as $result)
                        <div class="{{ $columns }} space-y-2 px-4 py-3.5 md:space-y-0 hover:bg-[rgba(0,230,118,0.025)]"
                            @unless($loop->last) style="border-bottom:1px solid rgba(0,230,118,0.07)" @endunless>
                            <div class="flex items-start justify-between gap-3 md:block">
                                <span class="text-sm font-semibold" style="color:#E8F0F7">{{ $result->test_type_label }}</span>
                                <span class="text-xs md:hidden" style="color:#7A8D9E">{{ $result->tanggal_tes?->format('H:i') }}</span>
                            </div>
                            <div class="text-sm">
                                <div class="flex flex-wrap gap-x-4 gap-y-1">
                                    @forelse($result->display_measurements as $label => $value)
                                        <span>
                                            <span style="color:#7A8D9E">{{ $label }}</span>
                                            <strong class="ml-1 whitespace-nowrap" style="color:#E8F0F7">{{ $value }}</strong>
                                        </span>
                                    @empty
                                        <span style="color:#7A8D9E">—</span>
                                    @endforelse
                                </div>
                                @if($result->kesimpulan)
                                    <p class="mt-1.5 text-xs" style="color:#7A8D9E">{{ $result->kesimpulan }}</p>
                                @endif
                                @if($allInputs = $result->all_inputs)
                                    <details class="group/isian mt-2">
                                        <summary class="inline-flex cursor-pointer list-none items-center gap-1 text-xs font-semibold select-none"
                                            style="color:#00E676">
                                            Lihat semua isian
                                            <span class="transition-transform group-open/isian:rotate-180">▾</span>
                                        </summary>
                                        <div class="mt-2 space-y-3 rounded-lg p-3" style="background:#141B22">
                                            @foreach($allInputs as $group => $rows)
                                                <div>
                                                    <p class="mb-1 text-[11px] font-semibold uppercase tracking-wider" style="color:#7A8D9E">{{ $group }}</p>
                                                    <dl class="grid grid-cols-1 gap-x-4 gap-y-1 sm:grid-cols-2">
                                                        @foreach($rows as $label => $value)
                                                            <div class="flex justify-between gap-3 text-xs">
                                                                <dt style="color:#7A8D9E">{{ $label }}</dt>
                                                                <dd class="text-right font-semibold" style="color:#E8F0F7">{{ $value }}</dd>
                                                            </div>
                                                        @endforeach
                                                    </dl>
                                                </div>
                                            @endforeach
                                        </div>
                                    </details>
                                @endif
                            </div>
                            <div class="flex flex-wrap items-start gap-x-3 gap-y-1.5 md:flex-col">
                                @forelse($result->display_ratings as $label => $rating)
                                    <span class="flex items-center gap-2">
                                        <x-rating-badge :rating="$rating" />
                                        @if($label !== 'Rating')
                                            <span class="text-xs whitespace-nowrap" style="color:#7A8D9E">{{ $label }}</span>
                                        @endif
                                    </span>
                                @empty
                                    <span class="text-sm" style="color:#7A8D9E">—</span>
                                @endforelse
                            </div>
                            <span class="hidden text-right text-sm md:block" style="color:#7A8D9E">
                                {{ $result->tanggal_tes?->format('H:i') ?? '—' }}</span>
                        </div>
                    @endforeach
                </div>
            </details>
        @endforeach
    </div>
@endif
