<?php
// Dijalankan dengan: php artisan tinker <file>  -> menyiapkan akun uji & mencetak ID penting.
use App\Models\{User, Athlete, MentalAssessment, TaktikAssessment};

$u = User::updateOrCreate(
    ['email' => 'pelatih2.uji@footscreen.test'],
    ['nama' => 'Pelatih Uji Dua', 'peran' => 'pelatih', 'password' => bcrypt('password123')]
);
$pel = User::where('email', 'pelatih@footscreen.com')->first();
echo json_encode([
    'pelatih2' => $u->id,
    'pelatih' => $pel->id,
    'mental' => MentalAssessment::where('pengguna_id', $pel->id)->value('id'),
    'taktik' => TaktikAssessment::where('pengguna_id', $pel->id)->value('id'),
    'pemain_athlete' => User::where('email', 'pemain@footscreen.com')->value('atlet_id'),
    'pemain_mcp' => User::where('email', 'pemain@footscreen.com')->value('wajib_ganti_sandi'),
    'athletes' => Athlete::pluck('nama', 'id'),
    'counts' => ['tests' => App\Models\TestResult::count(), 'users' => User::count()],
]), PHP_EOL;
