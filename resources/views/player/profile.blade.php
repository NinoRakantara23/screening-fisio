@extends('layouts.app')
@section('title', 'Profil Atlet')
@section('page-title', 'Profil Atlet')

@section('content')
<div class="space-y-6">
    <x-athlete-profile :athlete="$athlete" :badge="$testCount . ' tes tercatat'" />

    <section class="card max-w-2xl">
        <h3 class="card-title">Perbarui Kontak &amp; Data Fisik</h3>
        <p class="mt-1 mb-5 text-xs" style="color:#7A8D9E">
            Nama, posisi, foto, dan data kelahiran hanya bisa diubah oleh fisioterapis atau admin.
        </p>

        @if($errors->any())
            <div class="mb-5 rounded-xl px-4 py-3 text-sm"
                style="background:rgba(255,68,68,0.1); border:1px solid rgba(255,68,68,0.3); color:#FF6B6B">
                {{ $errors->first() }}
            </div>
        @endif

        <form method="POST" action="{{ route('player.profile.update') }}" class="space-y-4">
            @csrf
            @method('PUT')
            <div class="form-group">
                <label for="phone">Nomor HP</label>
                <input type="tel" id="phone" name="phone" value="{{ old('phone', $athlete->phone) }}"
                    placeholder="08xxxxxxxxxx" required>
            </div>
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <div class="form-group">
                    <label for="height">Tinggi Badan (cm)</label>
                    <input type="number" id="height" step="0.1" name="height" value="{{ old('height', $athlete->height) }}">
                </div>
                <div class="form-group">
                    <label for="weight">Berat Badan (kg)</label>
                    <input type="number" id="weight" step="0.1" name="weight" value="{{ old('weight', $athlete->weight) }}">
                </div>
            </div>
            <div class="pt-2">
                <button type="submit" class="btn-primary px-6 py-3">Simpan Perubahan</button>
            </div>
        </form>
    </section>
</div>
@endsection
