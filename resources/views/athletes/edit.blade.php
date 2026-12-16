@extends('layouts.app')

@section('title', 'Edit Atlet - ' . $athlete->nama)
@section('page-title', 'Edit Data Atlet')

@section('content')
    @php
        $positions = \App\Models\Athlete::POSITIONS;
        $selectedPosition = old('posisi', $athlete->display_position);
        $birthDate = $athlete->tanggal_lahir
            ? \Carbon\Carbon::parse($athlete->tanggal_lahir)->format('Y-m-d')
            : '';
    @endphp

    <div class="mx-auto max-w-3xl">
        <div class="mb-6">
            <a href="{{ route('athletes.show', $athlete) }}" class="text-sm font-semibold transition hover:opacity-80" style="color:#00E676">
                ← Kembali ke Detail Atlet
            </a>
            <h1 class="font-display mt-3 text-2xl tracking-widest text-white">Edit Data Atlet</h1>
            <p class="mt-1 text-sm" style="color:#7A8D9E">Perbarui informasi {{ $athlete->nama }}.</p>
        </div>

        <form method="POST" action="{{ route('athletes.update', $athlete) }}" enctype="multipart/form-data"
            class="rounded-xl p-6 md:p-8" style="background:#0E1419; border:1px solid rgba(0,230,118,0.15)">
            @csrf
            @method('PUT')

            <div class="grid grid-cols-1 gap-5 md:grid-cols-2">
                <div class="md:col-span-2">
                    <label for="nama" class="mb-2 block text-sm font-semibold text-white">Nama Lengkap *</label>
                    <input id="nama" name="nama" type="text" required maxlength="255"
                        value="{{ old('nama', $athlete->nama) }}"
                        class="w-full rounded-lg px-4 py-3 text-white outline-none focus:ring-1"
                        style="background:#141B22; border:1px solid rgba(0,230,118,0.2); --tw-ring-color:#00E676">
                    @error('nama') <p class="mt-1 text-sm text-red-400">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="posisi" class="mb-2 block text-sm font-semibold text-white">Posisi *</label>
                    <select id="posisi" name="posisi" required
                        class="w-full rounded-lg px-4 py-3 text-white outline-none focus:ring-1"
                        style="background:#141B22; border:1px solid rgba(0,230,118,0.2); --tw-ring-color:#00E676">
                        <option value="">Pilih Posisi</option>
                        @if ($selectedPosition && !in_array($selectedPosition, $positions, true))
                            <option value="{{ $selectedPosition }}" selected>{{ $selectedPosition }}</option>
                        @endif
                        @foreach ($positions as $position)
                            <option value="{{ $position }}" {{ $selectedPosition === $position ? 'selected' : '' }}>{{ $position }}</option>
                        @endforeach
                    </select>
                    @error('posisi') <p class="mt-1 text-sm text-red-400">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="jenis_kelamin" class="mb-2 block text-sm font-semibold text-white">Jenis Kelamin</label>
                    <select id="jenis_kelamin" name="jenis_kelamin"
                        class="w-full rounded-lg px-4 py-3 text-white outline-none focus:ring-1"
                        style="background:#141B22; border:1px solid rgba(0,230,118,0.2); --tw-ring-color:#00E676">
                        <option value="">Pilih Jenis Kelamin</option>
                        <option value="M" {{ old('jenis_kelamin', $athlete->jenis_kelamin) === 'M' ? 'selected' : '' }}>Laki-laki</option>
                        <option value="F" {{ old('jenis_kelamin', $athlete->jenis_kelamin) === 'F' ? 'selected' : '' }}>Perempuan</option>
                    </select>
                    @error('jenis_kelamin') <p class="mt-1 text-sm text-red-400">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="tempat_lahir" class="mb-2 block text-sm font-semibold text-white">Tempat Lahir</label>
                    <input id="tempat_lahir" name="tempat_lahir" type="text" maxlength="100"
                        value="{{ old('tempat_lahir', $athlete->tempat_lahir) }}"
                        class="w-full rounded-lg px-4 py-3 text-white outline-none focus:ring-1"
                        style="background:#141B22; border:1px solid rgba(0,230,118,0.2); --tw-ring-color:#00E676">
                    @error('tempat_lahir') <p class="mt-1 text-sm text-red-400">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="tanggal_lahir" class="mb-2 block text-sm font-semibold text-white">Tanggal Lahir</label>
                    <input id="tanggal_lahir" name="tanggal_lahir" type="date" max="{{ now()->toDateString() }}"
                        value="{{ old('tanggal_lahir', $birthDate) }}"
                        class="w-full rounded-lg px-4 py-3 text-white outline-none focus:ring-1"
                        style="background:#141B22; border:1px solid rgba(0,230,118,0.2); --tw-ring-color:#00E676">
                    @error('tanggal_lahir') <p class="mt-1 text-sm text-red-400">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="usia" class="mb-2 block text-sm font-semibold text-white">Usia (tahun)</label>
                    <input id="usia" name="usia" type="number" min="0" max="100"
                        value="{{ old('usia', $athlete->usia) }}"
                        class="w-full rounded-lg px-4 py-3 text-white outline-none focus:ring-1"
                        style="background:#141B22; border:1px solid rgba(0,230,118,0.2); --tw-ring-color:#00E676">
                    @error('usia') <p class="mt-1 text-sm text-red-400">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="tinggi_badan" class="mb-2 block text-sm font-semibold text-white">Tinggi Badan (cm)</label>
                    <input id="tinggi_badan" name="tinggi_badan" type="number" min="0" step="0.1"
                        value="{{ old('tinggi_badan', $athlete->tinggi_badan) }}"
                        class="w-full rounded-lg px-4 py-3 text-white outline-none focus:ring-1"
                        style="background:#141B22; border:1px solid rgba(0,230,118,0.2); --tw-ring-color:#00E676">
                    @error('tinggi_badan') <p class="mt-1 text-sm text-red-400">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="berat_badan" class="mb-2 block text-sm font-semibold text-white">Berat Badan (kg)</label>
                    <input id="berat_badan" name="berat_badan" type="number" min="0" step="0.1"
                        value="{{ old('berat_badan', $athlete->berat_badan) }}"
                        class="w-full rounded-lg px-4 py-3 text-white outline-none focus:ring-1"
                        style="background:#141B22; border:1px solid rgba(0,230,118,0.2); --tw-ring-color:#00E676">
                    @error('berat_badan') <p class="mt-1 text-sm text-red-400">{{ $message }}</p> @enderror
                </div>

                <div class="md:col-span-2">
                    <label for="no_hp" class="mb-2 block text-sm font-semibold text-white">Nomor Telepon</label>
                    <input id="no_hp" name="no_hp" type="tel" maxlength="20"
                        value="{{ old('no_hp', $athlete->no_hp) }}"
                        class="w-full rounded-lg px-4 py-3 text-white outline-none focus:ring-1"
                        style="background:#141B22; border:1px solid rgba(0,230,118,0.2); --tw-ring-color:#00E676">
                    @error('no_hp') <p class="mt-1 text-sm text-red-400">{{ $message }}</p> @enderror
                </div>

                <div class="md:col-span-2">
                    <label for="foto" class="mb-2 block text-sm font-semibold text-white">Foto Atlet</label>
                    @if ($athlete->foto)
                        <p class="mb-2 text-sm" style="color:#7A8D9E">Foto saat ini: {{ basename($athlete->foto) }}</p>
                    @endif
                    <input id="foto" name="foto" type="file" accept="image/jpeg,image/png,image/gif"
                        class="w-full rounded-lg px-4 py-3 text-white"
                        style="background:#141B22; border:1px solid rgba(0,230,118,0.2)">
                    <p class="mt-1 text-xs" style="color:#7A8D9E">Opsional. Format JPG, PNG, GIF. Maksimal 2 MB.</p>
                    @error('foto') <p class="mt-1 text-sm text-red-400">{{ $message }}</p> @enderror
                </div>
            </div>

            <div class="mt-8 flex flex-col-reverse gap-3 sm:flex-row sm:justify-end">
                <a href="{{ route('athletes.show', $athlete) }}"
                    class="rounded-lg px-5 py-3 text-center text-sm font-semibold transition hover:bg-opacity-80"
                    style="background:#141B22; color:#AAB7C4">Batal</a>
                <button type="submit"
                    class="rounded-lg px-5 py-3 text-sm font-semibold transition hover:-translate-y-px"
                    style="background:#00E676; color:#080C10">Simpan Perubahan</button>
            </div>
        </form>
    </div>

    @if ($player)
        <div class="mx-auto mt-6 max-w-3xl rounded-xl p-6 md:p-8" style="background:#0E1419; border:1px solid rgba(255,183,0,0.25)">
            <h3 class="font-display text-lg tracking-widest mb-1" style="color:#FFB700">Akun Pemain</h3>
            <p class="text-sm mb-4" style="color:#AAB7C4">
                Login: <span class="font-mono2">{{ $player->no_hp }}</span>.
                @if ($player->wajib_ganti_sandi)
                    Pemain belum mengganti kata sandi awal.
                @endif
            </p>
            <form method="POST" action="{{ route('athletes.reset-password', $athlete) }}"
                onsubmit="return confirm('Kembalikan kata sandi akun pemain ini ke nomor HP-nya?')">
                @csrf
                <button type="submit"
                    class="rounded-lg px-5 py-3 text-sm font-semibold transition hover:-translate-y-px"
                    style="background:#FFB700; color:#080C10">Reset Kata Sandi ke Nomor HP</button>
            </form>
            <p class="mt-3 text-xs" style="color:#7A8D9E">
                Gunakan jika pemain lupa kata sandi. Pemain wajib membuat kata sandi baru saat login berikutnya.
            </p>
        </div>
    @endif
@endsection