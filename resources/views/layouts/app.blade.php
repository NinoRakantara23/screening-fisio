
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'FootScreen Pro') — Screening Fisioterapi</title>

    {{-- Tailwind CSS (di-build oleh Vite: npm run build) --}}
    @vite('resources/css/app.css')

    {{-- Google Fonts --}}
    <link
        href="https://fonts.googleapis.com/css2?family=Bebas+Neue&family=DM+Sans:wght@300;400;500;600&family=Space+Mono:wght@400;700&display=swap"
        rel="stylesheet">


    @stack('styles')
</head>

<body class="bg-brand-bg text-white font-body" style="background:#080C10">

    {{-- ===================== SIDEBAR ===================== --}}
    <aside id="sidebar"
        class="fixed left-0 top-0 bottom-0 w-64 flex flex-col z-50 transition-transform duration-300"
        style="background:#0E1419; border-right:1px solid rgba(0,230,118,0.15)">

        {{-- Logo --}}
        <div class="flex items-center gap-3 px-5 py-6"
            style="border-bottom:1px solid rgba(0,230,118,0.15)">
            <div class="w-10 h-10 rounded-xl flex items-center justify-center text-xl shrink-0"
                style="background:#00E676">⚽</div>

            <div>
                <h1 class="font-display text-xl tracking-widest" style="color:#00E676">
                    FootScreen
                </h1>
                <span class="text-xs tracking-widest uppercase" style="color:#7A8D9E">
                    Physiotherapy Pro
                </span>
            </div>
        </div>

        {{-- Navigation --}}
        <nav class="flex-1 overflow-y-auto py-3 px-3">

            {{-- ===================== OVERVIEW ===================== --}}
            <div class="mb-1">
                <p class="text-xs uppercase tracking-widest px-2 mb-2 font-mono2"
                    style="color:#7A8D9E">
                    Overview
                </p>

                {{-- MENU PEMAIN --}}
                @if(auth()->user()->peran === 'pemain')

                    <x-nav-item route="player.dashboard"
                        icon="📊"
                        label="Dashboard" />

                    <x-nav-item route="player.profile"
                        icon="👤"
                        label="Profil Atlet" />

                    <x-nav-item route="player.tests"
                        icon="🧪"
                        label="Hasil Fisioterapi" />

                    <x-nav-item route="player.mental"
                        icon="🧠"
                        label="Assessment Mental" />

                    <x-nav-item route="player.taktik"
                        icon="⚽"
                        label="Assessment Taktik" />

                {{-- MENU ADMIN, FISIOTERAPI, DAN PELATIH --}}
                @else

                    <x-nav-item route="dashboard.index"
                        icon="📊"
                        label="Dashboard" />

                    <x-nav-item
                        route="athletes.index"
                        icon="👥"
                        label="Data Atlet"
                        :badge="$totalAthletes ?? 0" />

                @endif
            </div>

            {{-- ===================== MENU FISIOTERAPI ===================== --}}
            @if(in_array(auth()->user()->peran, ['admin', 'fisio'], true))

                {{-- Tes Fisik --}}
                <div class="mt-4 mb-1">
                    <p class="text-xs uppercase tracking-widest px-2 mb-2 font-mono2"
                        style="color:#00E676">
                        Pemeriksaan Fisioterapi
                    </p>

                    <x-nav-item route="tests.index"
                        icon="🧪"
                        label="Semua Tes" />

                    <x-nav-item route="forms.daya_tahan"
                        icon="🏃"
                        label="Daya Tahan Yo-Yo" />

                    <x-nav-item route="forms.kecepatan"
                        icon="⚡"
                        label="Lari Sprint 50 Meter" />

                    <x-nav-item route="forms.kelincahan"
                        icon="🔄"
                        label="Tes Kelincahan" />

                    <x-nav-item route="forms.kekuatan"
                        icon="💪"
                        label="Kekuatan Otot" />

                    <x-nav-item route="forms.daya_ledak"
                        icon="🦵"
                        label="Daya Ledak" />
                </div>

                {{-- Tes Fungsional --}}
                <div class="mt-4 mb-1">
                    <p class="text-xs uppercase tracking-widest px-2 mb-2 font-mono2"
                        style="color:#00E676">
                        Tes Fungsional
                    </p>

                    <x-nav-item route="forms.akurasi"
                        icon="🎯"
                        label="Akurasi Tendangan" />

                    <x-nav-item route="forms.reaksi"
                        icon="👁️"
                        label="Kecepatan Reaksi" />

                    <x-nav-item route="forms.koordinasi"
                        icon="🌀"
                        label="Koordinasi" />

                    <x-nav-item route="forms.kelenturan"
                        icon="🦶"
                        label="Kelenturan Pergelangan Kaki" />

                    <x-nav-item route="forms.keseimbangan"
                        icon="⚖️"
                        label="Keseimbangan Y" />
                </div>

                {{-- Output Laporan Fisio --}}
                <div class="mt-4 mb-1">
                    <p class="text-xs uppercase tracking-widest px-2 mb-2 font-mono2"
                        style="color:#7A8D9E">
                        Output
                    </p>

                    <x-nav-item route="report.index"
                        icon="📋"
                        label="Laporan Fisioterapi" />
                </div>

            @endif

            {{-- ===================== MENU PELATIH ===================== --}}
            @if(in_array(auth()->user()->peran, ['admin', 'pelatih'], true))

                {{-- Assessment Mental --}}
                <div class="mt-4 mb-1">
                    <p class="text-xs uppercase tracking-widest px-2 mb-2 font-mono2"
                        style="color:#FFB700">
                        Assessment Mental
                    </p>

                    <x-nav-item route="mental.index"
                        icon="🧠"
                        label="Mental Assessment" />

                    <x-nav-item route="mental.create"
                        icon="➕"
                        label="Tambah Assessment" />
                </div>

                {{-- Assessment Taktik --}}
                <div class="mt-4 mb-1">
                    <p class="text-xs uppercase tracking-widest px-2 mb-2 font-mono2"
                        style="color:#FF6B6B">
                        Assessment Taktik
                    </p>

                    <x-nav-item route="taktik.index"
                        icon="⚽"
                        label="Taktik Assessment" />

                    <x-nav-item route="taktik.create"
                        icon="➕"
                        label="Tambah Assessment" />
                </div>

                {{-- Output Laporan Pelatih --}}
                <div class="mt-4 mb-1">
                    <p class="text-xs uppercase tracking-widest px-2 mb-2 font-mono2"
                        style="color:#7A8D9E">
                        Output
                    </p>

                    <x-nav-item route="reports.index"
                        icon="📋"
                        label="Laporan Assessment" />
                </div>

            @endif

        </nav>

        {{-- ===================== USER INFO ===================== --}}
        <div class="p-4" style="border-top:1px solid rgba(0,230,118,0.15)">
            <div class="flex items-center gap-3 rounded-xl p-3"
                style="background:#141B22">

                <div class="w-9 h-9 rounded-full flex items-center justify-center text-sm font-bold shrink-0"
                    style="background:linear-gradient(135deg,#00E676,#4FC3F7)">
                    {{ strtoupper(substr(auth()->user()->nama ?? 'FT', 0, 2)) }}
                </div>

                <div class="min-w-0">
                    <p class="text-sm font-semibold truncate">
                        {{ auth()->user()->nama ?? 'Fisioterapis' }}
                    </p>

                    <p class="text-xs" style="color:#7A8D9E">
                        {{ auth()->user()->peran ?? 'Admin' }}
                    </p>
                </div>

                <a href="{{ route('password.edit') }}"
                    class="ml-auto text-xs hover:text-white transition-colors"
                    style="color:#7A8D9E"
                    title="Ganti Kata Sandi">
                    🔑
                </a>

                <a href="{{ route('logout') }}"
                    onclick="event.preventDefault(); document.getElementById('logout-form').submit();"
                    class="text-xs hover:text-red-400 transition-colors"
                    style="color:#7A8D9E"
                    title="Logout">
                    ↩
                </a>
            </div>

            <form id="logout-form" action="{{ route('logout') }}" method="POST" class="hidden">
                @csrf
            </form>
        </div>
    </aside>

    {{-- ===================== MAIN CONTENT ===================== --}}
    <div class="ml-64 min-h-screen flex flex-col" id="main-content">

        {{-- ===================== TOPBAR ===================== --}}
        <header class="sticky top-0 z-40 flex items-center justify-between gap-3 px-4 md:px-7 h-16"
            style="background:#0E1419; border-bottom:1px solid rgba(0,230,118,0.15)">

            <div class="flex items-center gap-3">
                <button onclick="toggleSidebar()"
                    class="md:hidden p-2 rounded-lg border text-sm"
                    style="border-color:rgba(0,230,118,0.2);color:#7A8D9E">
                    ☰
                </button>

                <h2 class="font-display text-xl tracking-widest">
                    @yield('page-title', 'Dashboard')
                </h2>
            </div>

            <div class="flex items-center gap-3">

                {{-- Tombol khusus Admin dan Fisioterapi --}}
                @if(in_array(auth()->user()->peran, ['admin', 'fisio'], true))

                    <a href="{{ route('forms.daya_tahan') }}"
                        class="px-4 py-2 rounded-lg text-sm font-semibold transition hover:-translate-y-px"
                        style="background:#00E676; color:#080C10">
                        + Input Tes Fisik
                    </a>

                {{-- Tombol khusus Pelatih --}}
                @elseif(auth()->user()->peran === 'pelatih')

                    <div class="flex gap-2">
                        @if(!request()->routeIs('taktik.*'))
                            <a href="{{ route('mental.create') }}"
                                class="px-4 py-2 rounded-lg text-sm font-semibold transition hover:-translate-y-px"
                                style="background:#FFB700; color:#080C10">
                                + Mental
                            </a>
                        @endif

                        <a href="{{ route('taktik.create') }}"
                            class="px-4 py-2 rounded-lg text-sm font-semibold transition hover:-translate-y-px"
                            style="background:#FF6B6B; color:#fff">
                            + Taktik
                        </a>
                    </div>

                @endif
            </div>
        </header>

        {{-- ===================== FLASH MESSAGES ===================== --}}
        @if(session('success'))
            <div class="mx-4 md:mx-7 mt-5 px-4 py-3 rounded-xl text-sm flex items-center gap-2"
                style="background:rgba(0,230,118,0.1); border:1px solid rgba(0,230,118,0.3); color:#00E676">
                ✅ {{ session('success') }}
            </div>
        @endif

        @if(session('warning'))
            <div class="mx-4 md:mx-7 mt-5 px-4 py-3 rounded-xl text-sm"
                style="background:rgba(255,183,0,0.1); border:1px solid rgba(255,183,0,0.3); color:#FFB700">
                ⚠️ {{ session('warning') }}
            </div>
        @endif

        @if(session('error'))
            <div class="mx-4 md:mx-7 mt-5 px-4 py-3 rounded-xl text-sm"
                style="background:rgba(255,68,68,0.1); border:1px solid rgba(255,68,68,0.3); color:#FF4444">
                ❌ {{ session('error') }}
            </div>
        @endif

        {{-- Pesan kesalahan validasi untuk form tes fisik (halaman lain menampilkan sendiri) --}}
        @if($errors->any() && request()->routeIs('forms.*'))
            <div id="formErrors" class="mx-4 md:mx-7 mt-5 px-4 py-3 rounded-xl text-sm" role="alert"
                style="background:rgba(255,68,68,0.1); border:1px solid rgba(255,68,68,0.3); color:#FF4444">
                <p class="font-semibold mb-1">❌ Data belum tersimpan. Periksa isian berikut:</p>
                <ul class="list-disc pl-5 space-y-0.5">
                    @foreach($errors->all() as $pesan)
                        <li>{{ $pesan }}</li>
                    @endforeach
                </ul>
            </div>
            <script>
                document.addEventListener('DOMContentLoaded', function () {
                    @json($errors->keys()).forEach(function (nama) {
                        document.querySelectorAll('[name="' + nama + '"]').forEach(function (el) {
                            el.style.borderColor = '#FF4444';
                            el.setAttribute('aria-invalid', 'true');
                        });
                    });
                });
            </script>
        @endif

        {{-- ===================== PAGE CONTENT ===================== --}}
        <main class="flex-1 p-4 md:p-7">
            @yield('content')
        </main>

        {{-- ===================== FOOTER ===================== --}}
        <footer class="px-4 md:px-7 py-4 text-xs text-center"
            style="color:#7A8D9E; border-top:1px solid rgba(0,230,118,0.08)">
            FootScreen Pro © {{ date('Y') }} — Sistem Screening Fisioterapi Sepak Bola
        </footer>

    </div>

    {{-- ===================== TOAST NOTIFICATION ===================== --}}
    <div id="toast"
        class="fixed bottom-6 right-6 px-5 py-3 rounded-xl text-sm flex items-center gap-2 z-50 translate-y-20 opacity-0 transition-all duration-300 pointer-events-none"
        style="background:#0E1419; border:1px solid #00E676; box-shadow:0 8px 24px rgba(0,0,0,0.5)">

        <span id="toast-icon">✅</span>
        <span id="toast-msg">Data berhasil disimpan!</span>
    </div>

    {{-- ===================== GLOBAL JS ===================== --}}
    <script src="{{ asset('js/screening.js') }}"></script>
    <script>
        // Jika halaman dipulihkan dari cache Back/Forward, muat ulang agar status login diperiksa server.
        window.addEventListener('pageshow', function (e) { if (e.persisted) window.location.reload(); });
    </script>

    @stack('scripts')

</body>
</html>
