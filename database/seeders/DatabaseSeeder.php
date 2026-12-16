<?php
// database/seeders/DatabaseSeeder.php
namespace Database\Seeders;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // Buat akun admin default
        User::firstOrCreate(
            ['email' => 'admin@footscreen.com'],
            [
                'nama' => 'Admin Fisioterapis',
                'password' => Hash::make('password123'),
                'peran' => 'admin',
            ]
        );

        // Buat akun fisio
        User::firstOrCreate(
            ['email' => 'fisio@footscreen.com'],
            [
                'nama' => 'Dr. Fisioterapis',
                'password' => Hash::make('password123'),
                'peran' => 'fisio',
            ]
        );

        // Buat akun pelatih
        User::firstOrCreate(
            ['email' => 'pelatih@footscreen.com'],
            [
                'nama' => 'Coach Pelatih',
                'password' => Hash::make('password123'),
                'peran' => 'pelatih',
            ]
        );

        // Buat beberapa atlet contoh (gender atlet: M/F, sesuai form Data Atlet)
        $athletes = [
            ['nama' => 'Ahmad Rizki', 'usia' => 22, 'jenis_kelamin' => 'M', 'posisi' => 'Penyerang', 'tinggi_badan' => 175, 'berat_badan' => 68],
            ['nama' => 'Budi Santoso', 'usia' => 20, 'jenis_kelamin' => 'M', 'posisi' => 'Gelandang', 'tinggi_badan' => 172, 'berat_badan' => 65],
            ['nama' => 'Candra Putra', 'usia' => 24, 'jenis_kelamin' => 'M', 'posisi' => 'Bek', 'tinggi_badan' => 180, 'berat_badan' => 72],
            ['nama' => 'Deni Kurniawan', 'usia' => 23, 'jenis_kelamin' => 'M', 'posisi' => 'Kiper', 'tinggi_badan' => 183, 'berat_badan' => 80],
            ['nama' => 'Eko Prasetyo', 'usia' => 21, 'jenis_kelamin' => 'M', 'posisi' => 'Penyerang', 'tinggi_badan' => 170, 'berat_badan' => 63],
        ];

        foreach ($athletes as $data) {
            \App\Models\Athlete::firstOrCreate(['nama' => $data['nama']], $data);
        }

        // Data demo (hasil tes & assessment) hanya untuk komputer lokal, tidak pernah di production.
        if (app()->environment('local')) {
            $this->call(DemoSeeder::class);
        }

        $this->call(PlayerSeeder::class);

        $this->command->info('✅ Seeder selesai.');
        $this->command->info('📋 Akun Admin: admin@footscreen.com / password123');
        $this->command->info('🏥 Akun Fisio: fisio@footscreen.com / password123');
        $this->command->info('⚽ Akun Pelatih: pelatih@footscreen.com / password123');
        $this->command->info('🏃 Akun Pemain: pemain@footscreen.com / password123');
    }
}
