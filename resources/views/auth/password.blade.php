@extends('layouts.app')
@section('title', 'Ganti Kata Sandi')
@section('page-title', 'Ganti Kata Sandi')

@section('content')
<div class="max-w-xl mx-auto space-y-5">
    @if($user->must_change_password)
        <div class="px-4 py-3 rounded-xl text-sm"
            style="background:rgba(255,183,0,0.1); border:1px solid rgba(255,183,0,0.3); color:#FFB700">
            Akun Anda masih memakai kata sandi awal (nomor HP). Ganti dulu dengan kata sandi baru
            sebelum melanjutkan.
        </div>
    @endif

    @if($errors->any())
        <div class="px-4 py-3 rounded-xl text-sm"
            style="background:rgba(255,68,68,0.1); border:1px solid rgba(255,68,68,0.3); color:#FF4444">
            <ul class="space-y-1">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="rounded-xl p-6" style="background:#0E1419; border:1px solid rgba(0,230,118,0.15)">
        <h3 class="font-display text-lg tracking-widest mb-1">Kata Sandi Baru</h3>
        <p class="text-xs mb-5" style="color:#7A8D9E">
            Minimal 8 karakter, berisi huruf dan angka, dan tidak boleh sama dengan nomor HP.
        </p>

        <form method="POST" action="{{ route('password.update') }}">
            @csrf
            @method('PUT')

            <div class="form-group mb-4">
                <label for="current_password">Kata Sandi Saat Ini</label>
                <input type="password" id="current_password" name="current_password"
                    autocomplete="current-password" required>
            </div>

            <div class="form-group mb-4">
                <label for="password">Kata Sandi Baru</label>
                <input type="password" id="password" name="password"
                    autocomplete="new-password" minlength="8" required>
            </div>

            <div class="form-group mb-6">
                <label for="password_confirmation">Ulangi Kata Sandi Baru</label>
                <input type="password" id="password_confirmation" name="password_confirmation"
                    autocomplete="new-password" minlength="8" required>
            </div>

            <button type="submit" class="btn-primary px-6 py-3">Simpan Kata Sandi</button>
        </form>
    </div>
</div>
@endsection
