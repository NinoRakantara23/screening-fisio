@extends('layouts.app')
@section('title', 'Laporan ' . $athlete->name)
@section('page-title', 'Laporan per Atlet')

@section('content')
<div class="space-y-6">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <a href="{{ route('report.index') }}" class="text-sm font-semibold hover:underline" style="color:#00E676">
            ← Kembali ke Laporan
        </a>
        <a href="{{ route('report.export.pdf', ['athlete' => $athlete->name]) }}" target="_blank" class="btn-sm"
            style="background:#00E676; color:#080C10">📄 Download PDF</a>
    </div>

    <x-athlete-profile :athlete="$athlete" :badge="$results->count() . ' tes tercatat'" />

    <section class="card">
        <h3 class="card-title mb-5">Hasil Tes per Sesi</h3>
        <x-test-history :results="$results" />
    </section>
</div>
@endsection
