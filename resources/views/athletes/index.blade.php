@extends('layouts.app')
@section('title', 'Data Atlet')
@section('page-title', 'Data Atlet')

@section('content')

    {{-- Header dengan tombol tambah --}}
    <div class="flex items-center justify-between mb-6">
        <div>
            <p class="text-sm" style="color:#7A8D9E">Kelola data atlet yang mengikuti screening fisioterapi</p>
        </div>
        @if(in_array(auth()->user()->peran, ['admin', 'fisio'], true))
        <button onclick="openAddAthlete()"
            class="px-4 py-2 rounded-lg text-sm font-semibold transition hover:-translate-y-px"
            style="background:#00E676; color:#080C10">
            + Tambah Atlet
        </button>
        @endif
    </div>

    {{-- Stats Overview --}}
    <div class="grid grid-cols-2 md:grid-cols-3 gap-4 mb-6">
        <x-stat-card icon="👥" value="{{ $athletes->total() }}" label="Total Atlet" delta="+" color="green" />
        <x-stat-card icon="🧪" value="{{ rand(15, 45) }}" label="Tes Selesai" delta="Bulan Ini" color="blue" />
        <x-stat-card icon="📈" value="{{ rand(70, 95) }}%" label="Compliance Rate" delta="7%" deltaUp="1" color="green" />
    </div>

    {{-- Athletes Table --}}
    <div class="rounded-xl p-6" style="background:#0E1419; border:1px solid rgba(0,230,118,0.15)">
        <h3 class="font-display text-lg tracking-widest mb-5 flex items-center gap-2">
            <span class="w-2 h-2 rounded-full inline-block" style="background:#00E676"></span>
            Daftar Atlet
        </h3>

        @if($athletes->count() > 0)
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead>
                        <tr style="border-bottom:2px solid rgba(0,230,118,0.15)">
                            <th class="text-left py-3 px-4 font-semibold" style="color:#7A8D9E">Nama</th>
                            <th class="text-left py-3 px-4 font-semibold" style="color:#7A8D9E">Posisi</th>
                            <th class="text-left py-3 px-4 font-semibold" style="color:#7A8D9E">Usia</th>
                            <th class="text-left py-3 px-4 font-semibold" style="color:#7A8D9E">Tinggi/Berat</th>
                            <th class="text-left py-3 px-4 font-semibold" style="color:#7A8D9E">Nomor Telepon</th>
                            <th class="text-center py-3 px-4 font-semibold" style="color:#7A8D9E">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($athletes as $athlete)
                            <tr style="border-bottom:1px solid rgba(0,230,118,0.08)">
                                <td class="py-4 px-4">
                                    <div class="flex items-center gap-3">
                                        <div class="w-8 h-8 rounded-full flex items-center justify-center text-xs font-bold shrink-0"
                                            style="background:rgba(0,230,118,0.2); color:#00E676">
                                            {{ strtoupper(substr($athlete->nama, 0, 1)) }}
                                        </div>
                                        <div>
                                            <p class="font-semibold text-white">{{ $athlete->nama }}</p>
                                        </div>
                                    </div>
                                </td>
                                <td class="py-4 px-4">
                                    <span class="inline-block px-2 py-1 rounded text-xs font-semibold"
                                        style="background:rgba(79,195,247,0.1); color:#4FC3F7">
                                        {{ $athlete->display_position ?? '-' }}
                                    </span>
                                </td>
                                <td class="py-4 px-4">{{ $athlete->usia ?? '-' }} thn</td>
                                <td class="py-4 px-4">
                                    {{ $athlete->tinggi_badan ?? '-' }} cm / {{ $athlete->berat_badan ?? '-' }} kg
                                </td>
                                <td class="py-4 px-4">{{ $athlete->no_hp ?? '-' }}</td>
                                <td class="py-4 px-4">
                                    <div class="flex items-center justify-center gap-2">
                                        <a href="{{ route('athletes.show', $athlete->id) }}"
                                            class="px-3 py-1 rounded text-xs font-semibold transition hover:bg-opacity-80"
                                            style="background:rgba(0,230,118,0.2); color:#00E676">
                                            Lihat
                                        </a>
                                        @if(in_array(auth()->user()->peran, ['admin', 'fisio'], true))
                                         <a href="{{ route('athletes.edit', $athlete) }}"
                                            class="px-3 py-1 rounded text-xs font-semibold transition hover:bg-opacity-80"
                                            style="background:rgba(255,152,0,0.2); color:#FFB74D">
                                            Edit
                                        </a>
                                        <button onclick="deleteAthlete({{ $athlete->id }})"
                                            class="px-3 py-1 rounded text-xs font-semibold transition hover:bg-opacity-80"
                                            style="background:rgba(255,68,68,0.2); color:#FF4444">
                                            Hapus
                                        </button>
@endif
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            {{-- Pagination --}}
            <div class="mt-6 flex items-center justify-between">
                <p class="text-xs" style="color:#7A8D9E">
                    Menampilkan {{ $athletes->firstItem() }} hingga {{ $athletes->lastItem() }} dari {{ $athletes->total() }}
                    data
                </p>
                <div class="flex gap-2">
                    {{ $athletes->links() }}
                </div>
            </div>
        @else
            <div class="text-center py-12">
                <p class="text-lg mb-2" style="color:#7A8D9E">Belum ada data atlet</p>
                @if(in_array(auth()->user()->peran, ['admin', 'fisio'], true))
                <button onclick="openAddAthlete()"
                    class="px-4 py-2 rounded-lg text-sm font-semibold transition hover:-translate-y-px"
                    style="background:#00E676; color:#080C10">
                    Tambah Atlet Pertama
                </button>
                @endif
            </div>
        @endif
    </div>

    {{-- Modal Tambah/Edit Atlet --}}
    <div id="athleteModal"
        class="fixed inset-0 bg-black/70 hidden not-[.hidden]:flex items-center justify-center z-50 transition-opacity duration-300"
        onclick="closeModal(event)">
        <div class="bg-brand-surf3 rounded-2xl p-6 w-full max-w-2xl max-h-[90vh] overflow-y-auto"
            style="border:1px solid rgba(0,230,118,0.15)" onclick="event.stopPropagation()">
            <div class="flex items-center justify-between mb-5">
                <h3 class="font-display text-xl tracking-widest" id="modalTitle">Tambah Atlet Baru</h3>
                <button onclick="closeModal()" class="text-xl leading-none" style="color:#7A8D9E">✕</button>
            </div>

            {{-- Validation Errors --}}
            <div id="errorAlert" class="{{ $errors->any() ? '' : 'hidden' }} mb-4 px-4 py-3 rounded-xl text-sm"
                style="background:rgba(255,68,68,0.1); border:1px solid rgba(255,68,68,0.3); color:#FF4444">
                <ul id="errorList" class="list-disc list-inside">
                    @foreach ($errors->all() as $pesan)
                        <li>{{ $pesan }}</li>
                    @endforeach
                </ul>
            </div>

            <form id="athleteForm" method="POST" action="{{ route('athletes.store') }}" enctype="multipart/form-data">
                @csrf
                <input type="hidden" id="athleteMethod" name="_method" value="POST">
                <input type="hidden" id="athleteId" name="atlet_id" value="{{ old('atlet_id') }}">

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    {{-- Nama --}}
                    <div class="md:col-span-2">
                        <label class="block text-sm font-semibold mb-2">Nama Lengkap *</label>
                        <input type="text" id="fieldName" name="nama" required
                            class="w-full px-4 py-2 rounded-lg outline-none focus:ring-1 text-white"
                            style="background:#141B22; border:1px solid rgba(0,230,118,0.15); --tw-ring-color:#00E676"
                            placeholder="Contoh: Aldo Pratama" value="{{ old('nama') }}">
                    </div>

                    {{-- Posisi --}}
                    <div>
                        <label class="block text-sm font-semibold mb-2">Posisi</label>
                        <select id="fieldPosition" name="posisi"
                            class="w-full px-4 py-2 rounded-lg outline-none focus:ring-1 text-white"
                            style="background:#141B22; border:1px solid rgba(0,230,118,0.15); --tw-ring-color:#00E676">
                            <option value="">Pilih Posisi</option>
                            @foreach(\App\Models\Athlete::POSITIONS as $position)
                                <option value="{{ $position }}" {{ old('posisi') === $position ? 'selected' : '' }}>{{ $position }}</option>
                            @endforeach
                        </select>
                    </div>

                    {{-- Tempat Lahir --}}
                    <div>
                        <label class="block text-sm font-semibold mb-2">Tempat Lahir</label>
                        <input type="text" id="fieldBirthPlace" name="tempat_lahir"
                            class="w-full px-4 py-2 rounded-lg outline-none focus:ring-1 text-white"
                            style="background:#141B22; border:1px solid rgba(0,230,118,0.15); --tw-ring-color:#00E676"
                            placeholder="Yogyakarta" value="{{ old('tempat_lahir') }}">
                    </div>

                    {{-- Tanggal Lahir --}}
                    <div>
                        <label class="block text-sm font-semibold mb-2">Tanggal Lahir</label>
                        <input type="date" id="fieldBirthDate" name="tanggal_lahir" value="{{ old('tanggal_lahir') }}"
                            class="w-full px-4 py-2 rounded-lg outline-none focus:ring-1 text-white"
                            style="background:#141B22; border:1px solid rgba(0,230,118,0.15); --tw-ring-color:#00E676">
                    </div>

                    {{-- Usia --}}
                    <div>
                        <label class="block text-sm font-semibold mb-2">Usia (tahun)</label>
                        <input type="number" id="fieldAge" name="usia" min="1" max="100"
                            class="w-full px-4 py-2 rounded-lg outline-none focus:ring-1 text-white"
                            style="background:#141B22; border:1px solid rgba(0,230,118,0.15); --tw-ring-color:#00E676"
                            placeholder="25" value="{{ old('usia') }}">
                    </div>

                    {{-- Jenis Kelamin --}}
                    <div>
                        <label class="block text-sm font-semibold mb-2">Jenis Kelamin</label>
                        <select id="fieldGender" name="jenis_kelamin"
                            class="w-full px-4 py-2 rounded-lg outline-none focus:ring-1 text-white"
                            style="background:#141B22; border:1px solid rgba(0,230,118,0.15); --tw-ring-color:#00E676">
                            <option value="">Pilih Jenis Kelamin</option>
                            <option value="M" {{ old('jenis_kelamin') === 'M' ? 'selected' : '' }}>Laki-laki</option>
                            <option value="F" {{ old('jenis_kelamin') === 'F' ? 'selected' : '' }}>Perempuan</option>
                        </select>
                    </div>

                    {{-- Tinggi --}}
                    <div>
                        <label class="block text-sm font-semibold mb-2">Tinggi (cm)</label>
                        <input type="number" id="fieldHeight" name="tinggi_badan" step="0.1" min="0"
                            class="w-full px-4 py-2 rounded-lg outline-none focus:ring-1 text-white"
                            style="background:#141B22; border:1px solid rgba(0,230,118,0.15); --tw-ring-color:#00E676"
                            placeholder="180" value="{{ old('tinggi_badan') }}">
                    </div>

                    {{-- Berat --}}
                    <div>
                        <label class="block text-sm font-semibold mb-2">Berat (kg)</label>
                        <input type="number" id="fieldWeight" name="berat_badan" step="0.1" min="0"
                            class="w-full px-4 py-2 rounded-lg outline-none focus:ring-1 text-white"
                            style="background:#141B22; border:1px solid rgba(0,230,118,0.15); --tw-ring-color:#00E676"
                            placeholder="75" value="{{ old('berat_badan') }}">
                    </div>

                    {{-- Telepon --}}
                    <div>
                        <label class="block text-sm font-semibold mb-2">Nomor Telepon</label>
                        <input type="tel" id="fieldPhone" name="no_hp"
                            class="w-full px-4 py-2 rounded-lg outline-none focus:ring-1 text-white"
                            style="background:#141B22; border:1px solid rgba(0,230,118,0.15); --tw-ring-color:#00E676"
                            placeholder="08123456789" value="{{ old('no_hp') }}">
                    </div>

                    {{-- Foto --}}
                    <div class="md:col-span-2">
                        <label class="block text-sm font-semibold mb-2">Foto Atlet</label>
                        <input type="file" id="fieldPhoto" name="foto" accept="image/*"
                            class="w-full px-3 py-2 rounded-lg outline-none focus:ring-1 text-sm file:mr-4 file:py-1.5 file:px-4 file:rounded-md file:border-0 file:text-sm file:font-semibold file:bg-brand-green file:text-brand-bg file:cursor-pointer"
                            style="background:#141B22; border:1px solid rgba(0,230,118,0.15); --tw-ring-color:#00E676">
                        <p class="text-xs mt-1" style="color:#7A8D9E">Format: JPG, PNG, GIF. Maksimal 2MB.</p>
                    </div>
                </div>

                <div class="flex gap-3 mt-6">
                    <button type="submit" id="submitBtn"
                        class="flex-1 px-4 py-2 rounded-lg font-semibold transition hover:-translate-y-px"
                        style="background:#00E676; color:#080C10">
                        Simpan
                    </button>
                    <button type="button" onclick="closeModal()"
                        class="flex-1 px-4 py-2 rounded-lg font-semibold transition hover:bg-opacity-80"
                        style="background:#141B22; color:#7A8D9E">
                        Batal
                    </button>
                </div>
            </form>
        </div>
    </div>

@endsection

@push('scripts')
    <script>
        function openAddAthlete() {
            resetForm();
            document.getElementById('athleteForm').action = "{{ route('athletes.store') }}";
            document.getElementById('athleteMethod').value = "POST";
            document.getElementById('modalTitle').textContent = 'Tambah Atlet Baru';
            document.getElementById('submitBtn').textContent = 'Tambah Atlet';
            document.getElementById('athleteModal').classList.remove('hidden');
        }

        function editAthlete(id) {
            // Fetch athlete data untuk populate form
            fetch(`/athletes/${id}`, {
                headers: {
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('input[name="_token"]').value,
                }
            })
                .then(response => response.json())
                .then(athlete => {
                    document.getElementById('athleteId').value = id;
                    document.getElementById('fieldName').value = athlete.nama || '';
                    document.getElementById('fieldBirthPlace').value = athlete.tempat_lahir || '';
                    document.getElementById('fieldBirthDate').value = athlete.tanggal_lahir || '';
                    document.getElementById('fieldPosition').value = athlete.posisi || '';
                    document.getElementById('fieldAge').value = athlete.usia || '';
                    document.getElementById('fieldGender').value = athlete.jenis_kelamin || '';
                    document.getElementById('fieldHeight').value = athlete.tinggi_badan || '';
                    document.getElementById('fieldWeight').value = athlete.berat_badan || '';
                    document.getElementById('fieldPhone').value = athlete.no_hp || '';

                    // Handle photo preview
                    const photoField = document.getElementById('fieldPhoto');
                    if (athlete.foto) {
                        // Show current photo info
                        photoField.setAttribute('data-current-photo', athlete.foto);
                        const photoLabel = photoField.nextElementSibling;
                        if (photoLabel) {
                            photoLabel.textContent = '';
                            const namaFoto = document.createElement('span');
                            namaFoto.style.color = '#00E676';
                            namaFoto.textContent = 'Foto saat ini: ' + athlete.foto.split('/').pop();
                            photoLabel.appendChild(namaFoto);
                            photoLabel.appendChild(document.createElement('br'));
                            photoLabel.appendChild(document.createTextNode('Format: JPG, PNG, GIF. Maksimal 2MB.'));
                        }
                    } else {
                        photoField.removeAttribute('data-current-photo');
                        const photoLabel = photoField.nextElementSibling;
                        if (photoLabel) {
                            photoLabel.innerHTML = 'Format: JPG, PNG, GIF. Maksimal 2MB.';
                        }
                    }

                    document.getElementById('athleteForm').action = `/athletes/${id}`;
                    document.getElementById('athleteMethod').value = "PUT";
                    document.getElementById('modalTitle').textContent = 'Edit Data Atlet';
                    document.getElementById('submitBtn').textContent = 'Update Atlet';
                    document.getElementById('athleteModal').classList.remove('hidden');
                })
                .catch(err => {
                    showError('Gagal memuat data atlet');
                    console.error(err);
                });
        }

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

        function resetForm() {
            document.getElementById('athleteForm').reset();
            document.getElementById('athleteId').value = '';
            document.getElementById('errorAlert').classList.add('hidden');
            document.getElementById('errorList').innerHTML = '';

            // Reset photo field
            const photoField = document.getElementById('fieldPhoto');
            photoField.removeAttribute('data-current-photo');
            const photoLabel = photoField.nextElementSibling;
            if (photoLabel) {
                photoLabel.innerHTML = 'Format: JPG, PNG, GIF. Maksimal 2MB.';
            }
        }

        function closeModal(event) {
            if (event && event.target.id !== 'athleteModal') return;
            document.getElementById('athleteModal').classList.add('hidden');
            resetForm();
        }

        function showError(message) {
            const errorList = document.getElementById('errorList');
            errorList.innerHTML = `<li>${message}</li>`;
            document.getElementById('errorAlert').classList.remove('hidden');
        }

        // Buka kembali modal + tampilkan pesan validasi bila submit ditolak server
        @if ($errors->any())
            (function () {
                var editId = @json(old('atlet_id'));
                if (editId) {
                    document.getElementById('athleteForm').action = "{{ url('athletes') }}/" + editId;
                    document.getElementById('athleteMethod').value = 'PUT';
                    document.getElementById('modalTitle').textContent = 'Edit Data Atlet';
                    document.getElementById('submitBtn').textContent = 'Update Atlet';
                }
                document.getElementById('athleteModal').classList.remove('hidden');
            })();
        @endif

        // Form submission dengan fallback ke regular form submission
        const form = document.getElementById('athleteForm');
        form.addEventListener('submit', function (e) {
            // Biarkan form submit secara normal; Laravel akan kembali ke daftar atlet.
            // Ini lebih simple dan reliable dibanding AJAX
        });

        // Close modal on Escape key
        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape') closeModal();
        });
    </script>
@endpush