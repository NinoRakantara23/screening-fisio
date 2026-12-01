<?php

// Pesan validasi Bahasa Indonesia (APP_LOCALE=id). Aturan yang tidak ada di sini
// otomatis memakai pesan bawaan Laravel (Bahasa Inggris).
return [
    'required' => 'Kolom :attribute wajib diisi.',
    'numeric' => 'Kolom :attribute harus berupa angka.',
    'integer' => 'Kolom :attribute harus berupa bilangan bulat.',
    'string' => 'Kolom :attribute harus berupa teks.',
    'date' => 'Kolom :attribute bukan tanggal yang valid.',
    'email' => 'Kolom :attribute harus berupa alamat email yang valid.',
    'exists' => ':attribute yang dipilih tidak valid.',
    'unique' => ':attribute sudah digunakan.',
    'in' => ':attribute yang dipilih tidak valid.',
    'regex' => 'Format :attribute tidak valid.',
    'confirmed' => 'Konfirmasi :attribute tidak cocok.',
    'image' => ':attribute harus berupa gambar.',
    'mimes' => ':attribute harus berupa file bertipe: :values.',
    'min' => [
        'numeric' => 'Kolom :attribute minimal :min.',
        'string' => 'Kolom :attribute minimal :min karakter.',
        'file' => ':attribute minimal :min KB.',
    ],
    'max' => [
        'numeric' => 'Kolom :attribute maksimal :max.',
        'string' => 'Kolom :attribute maksimal :max karakter.',
        'file' => ':attribute maksimal :max KB.',
    ],
    'between' => [
        'numeric' => 'Kolom :attribute harus antara :min dan :max.',
        'string' => 'Kolom :attribute harus antara :min dan :max karakter.',
    ],

    'attributes' => [
        'name' => 'Nama',
        'athlete_id' => 'Atlet',
        'age' => 'Usia',
        'gender' => 'Jenis Kelamin',
        'height' => 'Tinggi Badan',
        'weight' => 'Berat Badan',
        'position' => 'Posisi',
        'phone' => 'Nomor HP',
        'test_date' => 'Hari, Tanggal & Jam',
        'distance' => 'Jarak Tempuh',
        'time_seconds' => 'Waktu',
        'best' => 'Hasil Terbaik',
        'leg_length' => 'Panjang Tungkai',
        'value_cm' => 'Nilai (cm)',
        'password' => 'Kata Sandi',
        'photo' => 'Foto',
    ],
];
