<?php

namespace Database\Seeders;

use App\Models\Athlete;
use App\Models\User;
use Illuminate\Database\Seeder;

class PlayerSeeder extends Seeder
{
    public function run(): void
    {
        // Ambil atlet pertama
        $first = Athlete::first();

        if (!$first) {
            $this->command->warn(
                'Belum ada data atlet, PlayerSeeder dilewati.'
            );

            return;
        }

        Athlete::whereNotNull('no_hp')
            ->where('no_hp', '!=', '')
            ->each(function (Athlete $athlete) {
                $phone = User::normalizePhone($athlete->no_hp);

                if (!preg_match('/^0[0-9]{8,14}$/', $phone)) {
                    $this->command->warn(
                        "Akun {$athlete->nama} dilewati: nomor HP tidak valid."
                    );
                    return;
                }

                $existingPlayer = User::where('atlet_id', $athlete->id)->first();
                if ($existingPlayer) {
                    if ($existingPlayer->peran === 'pemain') {
                        if (User::where('no_hp', $phone)->where('id', '!=', $existingPlayer->id)->exists()) {
                            $this->command->warn(
                                "Akun {$athlete->nama} dilewati: nomor HP sudah digunakan."
                            );
                            return;
                        }

                        $existingPlayer->update([
                            'nama' => $athlete->nama,
                            'no_hp' => $phone,
                        ]);
                    }

                    return;
                }

                if (User::where('no_hp', $phone)->exists()) {
                    $this->command->warn(
                        "Akun {$athlete->nama} dilewati: nomor HP sudah digunakan."
                    );
                    return;
                }

                User::create([
                    'nama'       => $athlete->nama,
                    'email'      => $phone . '@pemain.footscreen.com',
                    'no_hp'      => $phone,
                    'password'   => $phone, // kata sandi awal, wajib diganti saat login pertama
                    'peran'       => 'pemain',
                    'atlet_id' => $athlete->id,
                    'wajib_ganti_sandi' => true,
                ]);
            });

        if (
            (!$first->no_hp || !preg_match('/^0[0-9]{8,14}$/', User::normalizePhone($first->no_hp)))
            && !User::where('atlet_id', $first->id)->exists()
            && !User::where('email', 'pemain@footscreen.com')->exists()
        ) {
            User::create([
                'nama'       => $first->nama,
                'email'      => 'pemain@footscreen.com',
                'password'   => 'password123',
                'peran'       => 'pemain',
                'atlet_id' => $first->id,
            ]);
        }

        $this->command->info(
            'Seeder akun pemain berhasil dijalankan.'
        );
    }
}