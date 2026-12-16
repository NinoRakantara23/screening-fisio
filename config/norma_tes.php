<?php

/*
 * Tabel standar penilaian tiap tes — satu-satunya sumber untuk:
 *   1. tabel yang tampil di form (komponen x-norma-table),
 *   2. pratinjau penilaian otomatis di browser (nilaiNorma() di public/js/screening.js),
 *   3. perhitungan di server (App\Services\TestRatingCalculator).
 * Ubah standar hanya di sini.
 *
 * Tiap baris: skor (opsional), penilaian, teks (isi kolom tabel, urut sesuai 'kolom'), dan batas
 * per jenis kelamin ('putra'/'putri') atau 'semua': [operator, nilai]. Baris dicek dari atas;
 * baris pertama yang batasnya terpenuhi dipakai. Baris terakhir tanpa batas = semua nilai sisanya
 * (termasuk nilai di luar rentang terendah tabel).
 */
return [
    'daya_tahan' => [
        'kolom' => ['Jarak', 'Tingkatan'],
        'baris' => [
            ['penilaian' => 'Elit', 'teks' => ['> 2400 m', '> 20.1'], 'batas' => ['semua' => ['>', 2400]]],
            ['penilaian' => 'Sangat Baik', 'teks' => ['2000 – 2400 m', '18.7 – 20.1'], 'batas' => ['semua' => ['>=', 2000]]],
            ['penilaian' => 'Baik', 'teks' => ['1520 – < 2000 m', '17.3 – < 18.7'], 'batas' => ['semua' => ['>=', 1520]]],
            ['penilaian' => 'Rata-rata', 'teks' => ['1040 – < 1520 m', '15.7 – < 17.3'], 'batas' => ['semua' => ['>=', 1040]]],
            ['penilaian' => 'Di Bawah Rata-rata', 'teks' => ['520 – < 1040 m', '14.2 – < 15.7'], 'batas' => ['semua' => ['>=', 520]]],
            ['penilaian' => 'Sangat Buruk', 'teks' => ['< 520 m', '< 14.2']],
        ],
    ],

    'kecepatan' => [
        'judul_penilaian' => 'Kriteria',
        'kolom' => ['Putra (detik)', 'Putri (detik)'],
        'baris' => [
            ['skor' => 5, 'penilaian' => 'Sangat Baik', 'teks' => ['s.d – 6.7', 's.d – 7.7'], 'batas' => ['putra' => ['<=', 6.7], 'putri' => ['<=', 7.7]]],
            ['skor' => 4, 'penilaian' => 'Baik', 'teks' => ['6.8 – 7.6', '7.8 – 8.7'], 'batas' => ['putra' => ['<=', 7.6], 'putri' => ['<=', 8.7]]],
            ['skor' => 3, 'penilaian' => 'Rata-rata', 'teks' => ['7.7 – 8.7', '8.8 – 9.9'], 'batas' => ['putra' => ['<=', 8.7], 'putri' => ['<=', 9.9]]],
            ['skor' => 2, 'penilaian' => 'Di Bawah Rata-rata', 'teks' => ['8.8 – 10.3', '10.0 – 11.9'], 'batas' => ['putra' => ['<=', 10.3], 'putri' => ['<=', 11.9]]],
            ['skor' => 1, 'penilaian' => 'Buruk', 'teks' => ['10.4 – dst', '12.0 – dst']],
        ],
    ],

    'kelincahan_hexagonal' => [
        'kolom' => ['Pria (detik)', 'Wanita (detik)'],
        'baris' => [
            ['penilaian' => 'Luar Biasa', 'teks' => ['< 11.2', '< 12.2'], 'batas' => ['putra' => ['<', 11.2], 'putri' => ['<', 12.2]]],
            ['penilaian' => 'Di Atas Rata-rata', 'teks' => ['11.2 – 13.3', '12.2 – 15.3'], 'batas' => ['putra' => ['<=', 13.3], 'putri' => ['<=', 15.3]]],
            ['penilaian' => 'Rata-rata', 'teks' => ['13.4 – 15.5', '15.4 – 18.5'], 'batas' => ['putra' => ['<=', 15.5], 'putri' => ['<=', 18.5]]],
            ['penilaian' => 'Di Bawah Rata-rata', 'teks' => ['15.6 – 17.8', '18.6 – 21.8'], 'batas' => ['putra' => ['<=', 17.8], 'putri' => ['<=', 21.8]]],
            ['penilaian' => 'Rendah', 'teks' => ['> 17.8', '> 21.8']],
        ],
    ],

    'kelincahan_illinois' => [
        'kolom' => ['Skor Pria', 'Skor Wanita'],
        'baris' => [
            ['penilaian' => 'Sangat Baik', 'teks' => ['< 15.2', '< 17.0'], 'batas' => ['putra' => ['<', 15.2], 'putri' => ['<', 17.0]]],
            ['penilaian' => 'Di Atas Rata-rata', 'teks' => ['15.2 – 16.1', '17.0 – 17.9'], 'batas' => ['putra' => ['<=', 16.1], 'putri' => ['<=', 17.9]]],
            ['penilaian' => 'Rata-rata', 'teks' => ['16.2 – 18.1', '18.0 – 21.7'], 'batas' => ['putra' => ['<=', 18.1], 'putri' => ['<=', 21.7]]],
            ['penilaian' => 'Di Bawah Rata-rata', 'teks' => ['18.2 – 18.2', '21.8 – 23.0'], 'batas' => ['putra' => ['<=', 18.2], 'putri' => ['<=', 23.0]]],
            ['penilaian' => 'Buruk', 'teks' => ['> 18.3', '> 23.0']],
        ],
    ],

    'kekuatan_tekan_tubuh' => [
        'kolom' => ['Putra (repetisi)', 'Putri (repetisi)'],
        'baris' => [
            ['skor' => 5, 'penilaian' => 'Sangat Baik', 'teks' => ['≥ 38 kali', '≥ 21 kali'], 'batas' => ['putra' => ['>=', 38], 'putri' => ['>=', 21]]],
            ['skor' => 4, 'penilaian' => 'Baik', 'teks' => ['29 – 37 kali', '16 – 20 kali'], 'batas' => ['putra' => ['>=', 29], 'putri' => ['>=', 16]]],
            ['skor' => 3, 'penilaian' => 'Rata-rata', 'teks' => ['20 – 28 kali', '10 – 15 kali'], 'batas' => ['putra' => ['>=', 20], 'putri' => ['>=', 10]]],
            ['skor' => 2, 'penilaian' => 'Di Bawah Rata-rata', 'teks' => ['12 – 19 kali', '5 – 9 kali'], 'batas' => ['putra' => ['>=', 12], 'putri' => ['>=', 5]]],
            ['skor' => 1, 'penilaian' => 'Buruk', 'teks' => ['4 – 11 kali', '1 – 4 kali']],
        ],
    ],

    'kekuatan_duduk_baring' => [
        'kolom' => ['Putra (repetisi)', 'Putri (repetisi)'],
        'baris' => [
            ['skor' => 5, 'penilaian' => 'Sangat Baik', 'teks' => ['> 90 kali', '> 88 kali'], 'batas' => ['putra' => ['>', 90], 'putri' => ['>', 88]]],
            ['skor' => 4, 'penilaian' => 'Baik', 'teks' => ['70 – 89 kali', '69 – 87 kali'], 'batas' => ['putra' => ['>=', 70], 'putri' => ['>=', 69]]],
            ['skor' => 3, 'penilaian' => 'Rata-rata', 'teks' => ['50 – 69 kali', '48 – 68 kali'], 'batas' => ['putra' => ['>=', 50], 'putri' => ['>=', 48]]],
            ['skor' => 2, 'penilaian' => 'Di Bawah Rata-rata', 'teks' => ['30 – 49 kali', '29 – 47 kali'], 'batas' => ['putra' => ['>=', 30], 'putri' => ['>=', 29]]],
            ['skor' => 1, 'penilaian' => 'Buruk', 'teks' => ['10 – 29 kali', '10 – 28 kali']],
        ],
    ],

    'daya_ledak' => [
        'judul_penilaian' => 'Kategori',
        'kolom' => ['Pria (cm)', 'Wanita (cm)'],
        'baris' => [
            ['penilaian' => 'Luar Biasa', 'teks' => ['> 250', '> 200'], 'batas' => ['putra' => ['>', 250], 'putri' => ['>', 200]]],
            ['penilaian' => 'Baik Sekali', 'teks' => ['241–250', '191–200'], 'batas' => ['putra' => ['>=', 241], 'putri' => ['>=', 191]]],
            ['penilaian' => 'Di Atas Rata-rata', 'teks' => ['231–240', '181–190'], 'batas' => ['putra' => ['>=', 231], 'putri' => ['>=', 181]]],
            ['penilaian' => 'Rata-rata', 'teks' => ['221–230', '171–180'], 'batas' => ['putra' => ['>=', 221], 'putri' => ['>=', 171]]],
            ['penilaian' => 'Di Bawah Rata-rata', 'teks' => ['211–220', '161–170'], 'batas' => ['putra' => ['>=', 211], 'putri' => ['>=', 161]]],
            ['penilaian' => 'Buruk', 'teks' => ['191–210', '141–160'], 'batas' => ['putra' => ['>=', 191], 'putri' => ['>=', 141]]],
            ['penilaian' => 'Sangat Buruk', 'teks' => ['< 191', '< 141']],
        ],
    ],

    'akurasi' => [
        'kolom' => ['Total Skor (3 tendangan)'],
        'baris' => [
            ['penilaian' => 'Sangat Baik', 'teks' => ['5 – 6'], 'batas' => ['semua' => ['>=', 5]]],
            ['penilaian' => 'Baik', 'teks' => ['4'], 'batas' => ['semua' => ['>=', 4]]],
            ['penilaian' => 'Rata-rata', 'teks' => ['3'], 'batas' => ['semua' => ['>=', 3]]],
            ['penilaian' => 'Lemah', 'teks' => ['2'], 'batas' => ['semua' => ['>=', 2]]],
            ['penilaian' => 'Buruk', 'teks' => ['0 – 1']],
        ],
    ],

    'reaksi' => [
        'kolom' => ['Jarak Jatuh Penggaris'],
        'baris' => [
            ['penilaian' => 'Sangat Baik', 'teks' => ['< 7.5 cm'], 'batas' => ['semua' => ['<', 7.5]]],
            ['penilaian' => 'Di Atas Rata-rata', 'teks' => ['7.5 – 15.9 cm'], 'batas' => ['semua' => ['<=', 15.9]]],
            ['penilaian' => 'Rata-rata', 'teks' => ['15.9 – 20.4 cm'], 'batas' => ['semua' => ['<=', 20.4]]],
            ['penilaian' => 'Di Bawah Rata-rata', 'teks' => ['20.4 – 28 cm'], 'batas' => ['semua' => ['<=', 28]]],
            ['penilaian' => 'Buruk', 'teks' => ['> 28 cm']],
        ],
    ],

    'kelenturan' => [
        'kolom' => ['Pria (cm)', 'Wanita (cm)'],
        'baris' => [
            ['penilaian' => 'Sangat Baik', 'teks' => ['> 35.00', '> 32.00'], 'batas' => ['putra' => ['>', 35], 'putri' => ['>', 32]]],
            ['penilaian' => 'Baik', 'teks' => ['35 – 32.51', '32 – 30.51'], 'batas' => ['putra' => ['>=', 32.51], 'putri' => ['>=', 30.51]]],
            ['penilaian' => 'Rata-rata', 'teks' => ['32.50 – 29.51', '30.50 – 26.51'], 'batas' => ['putra' => ['>=', 29.51], 'putri' => ['>=', 26.51]]],
            ['penilaian' => 'Cukup', 'teks' => ['29.50 – 26.50', '26.50 – 24.25'], 'batas' => ['putra' => ['>=', 26.50], 'putri' => ['>=', 24.25]]],
            ['penilaian' => 'Buruk', 'teks' => ['< 26.50', '< 24.25']],
        ],
    ],

    'keseimbangan_selisih' => [
        'kolom' => ['Selisih kiri–kanan per arah'],
        'baris' => [
            ['penilaian' => 'Optimal', 'teks' => ['< 4 cm'], 'batas' => ['semua' => ['<', 4]]],
            ['penilaian' => 'Di Bawah Rata-rata', 'teks' => ['≥ 4 cm']],
        ],
    ],

    'keseimbangan_gabungan' => [
        'kolom' => ['Rata-rata skor gabungan kiri & kanan'],
        'baris' => [
            ['penilaian' => 'Optimal', 'teks' => ['> 89%'], 'batas' => ['semua' => ['>', 89]]],
            ['penilaian' => 'Di Bawah Rata-rata', 'teks' => ['≤ 89%']],
        ],
    ],

    'koordinasi_langkah50' => [
        'baris' => [
            ['penilaian' => 'Normal', 'teks' => ['< 30°'], 'batas' => ['semua' => ['<', 30]]],
            ['penilaian' => 'Tidak Normal', 'teks' => ['≥ 30°']],
        ],
    ],

    'koordinasi_langkah100' => [
        'baris' => [
            ['penilaian' => 'Normal', 'teks' => ['< 45°'], 'batas' => ['semua' => ['<', 45]]],
            ['penilaian' => 'Tidak Normal', 'teks' => ['≥ 45°']],
        ],
    ],
];
