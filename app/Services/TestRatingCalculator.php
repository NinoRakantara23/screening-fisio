<?php

namespace App\Services;

use InvalidArgumentException;

/**
 * Menghitung kolom turunan (skor, rating, rata-rata, hasil) setiap jenis tes fisik dari hasil ukurnya.
 * Dipakai oleh form tes (TestController), DemoSeeder dan migrasi data.
 *
 * Kategori & skor selalu diambil dari tabel standar tiap tes di config/norma_tes.php — tabel yang
 * sama yang ditampilkan di form, sehingga hasil otomatis tidak bisa berbeda dari tabelnya.
 *
 * Masukan minimal: 'jenis_kelamin' ('putra'/'putri') untuk tes yang normanya beda per jenis kelamin,
 * ditambah kolom hasil ukur sesuai jenis tes.
 */
class TestRatingCalculator
{
    public const TYPES = [
        'daya_tahan', 'kecepatan', 'kelincahan', 'kekuatan', 'daya_ledak',
        'akurasi', 'reaksi', 'koordinasi', 'kelenturan', 'keseimbangan',
    ];

    /** Kembalikan $data ditambah kolom-kolom yang dihitung untuk jenis tes $type. */
    public function apply(string $type, array $data): array
    {
        $gender = $data['jenis_kelamin'] ?? null;

        return match ($type) {
            'daya_tahan' => array_merge($data, ['penilaian' => $this->label('daya_tahan', $data['jarak_tempuh'])]),
            'kecepatan' => array_merge($data, $this->scored('kecepatan', $data['waktu_tempuh'], $gender, 'skor', 'penilaian')),
            'kelincahan' => $this->kelincahan($data),
            'kekuatan' => array_merge(
                $data,
                $this->scored('kekuatan_tekan_tubuh', $data['tekan_tubuh_jumlah'] ?? null, $gender, 'tekan_tubuh_skor', 'tekan_tubuh_penilaian'),
                $this->scored('kekuatan_duduk_baring', $data['duduk_baring_jumlah'] ?? null, $gender, 'duduk_baring_skor', 'duduk_baring_penilaian'),
            ),
            'daya_ledak' => array_merge($data, ['penilaian' => $this->label('daya_ledak', $data['hasil_terbaik'], $gender)]),
            'akurasi' => $this->akurasi($data),
            'reaksi' => array_merge($data, ['penilaian' => $this->label('reaksi', $data['jarak_jatuh_cm'])]),
            'koordinasi' => array_merge($data, [
                'langkah50_hasil' => $this->label('koordinasi_langkah50', $data['langkah50'] ?? null),
                'langkah100_hasil' => $this->label('koordinasi_langkah100', $data['langkah100'] ?? null),
            ]),
            'kelenturan' => array_merge($data, ['penilaian' => $this->label('kelenturan', $data['hasil_terbaik'], $gender)]),
            'keseimbangan' => $this->keseimbangan($data),
            default => throw new InvalidArgumentException("Jenis tes tidak dikenal: {$type}"),
        };
    }

    /**
     * Cari baris tabel standar $norm yang cocok dengan $value: baris pertama (dari atas) yang batasnya
     * terpenuhi; baris tanpa batas menampung semua nilai sisanya. Null bila nilai kosong.
     */
    public function row(string $norm, $value, ?string $gender = null): ?array
    {
        if ($value === null || $value === '') {
            return null;
        }
        $rows = config("norma_tes.$norm.baris") ?? throw new InvalidArgumentException("Tabel standar tidak dikenal: {$norm}");
        $value = (float) $value;

        foreach ($rows as $row) {
            if (!isset($row['batas'])) {
                return $row;
            }
            [$operator, $limit] = $row['batas'][$gender] ?? $row['batas']['semua']
                ?? throw new InvalidArgumentException("Tabel {$norm} butuh jenis kelamin putra/putri.");
            $match = match ($operator) {
                '>' => $value > $limit,
                '>=' => $value >= $limit,
                '<' => $value < $limit,
                '<=' => $value <= $limit,
            };
            if ($match) {
                return $row;
            }
        }

        throw new InvalidArgumentException("Tabel {$norm} harus diakhiri baris tanpa batas.");
    }

    private function label(string $norm, $value, ?string $gender = null): ?string
    {
        return $this->row($norm, $value, $gender)['penilaian'] ?? null;
    }

    private function scored(string $norm, $value, ?string $gender, string $scoreKey, string $labelKey): array
    {
        $row = $this->row($norm, $value, $gender);

        return [$scoreKey => $row['skor'] ?? null, $labelKey => $row['penilaian'] ?? null];
    }

    private function kelincahan(array $data): array
    {
        $hexTimes = [$data['hexagonal_waktu1'] ?? null, $data['hexagonal_waktu2'] ?? null];
        $data['hexagonal_rata_rata'] = !in_array(null, $hexTimes, true)
            ? round(array_sum(array_map('floatval', $hexTimes)) / 2, 2)
            : null;
        $data['hexagonal_penilaian'] = $this->label('kelincahan_hexagonal', $data['hexagonal_rata_rata'], $data['jenis_kelamin'] ?? null);
        $data['illinois_penilaian'] = $this->label('kelincahan_illinois', $data['illinois_waktu'] ?? null, $data['jenis_kelamin'] ?? null);

        return $data;
    }

    private function akurasi(array $data): array
    {
        $scoreByNote = ['sasaran' => 2, 'tali' => 1, 'gagal' => 0];
        $notes = [];
        foreach ([1, 2, 3] as $attempt) {
            $note = $data['tendangan' . $attempt . '_keterangan'] ?? null;
            $notes[] = $note;
            $data['tendangan' . $attempt . '_skor'] = $note !== null ? $scoreByNote[$note] : null;
        }

        $complete = !in_array(null, $notes, true);
        $data['total_skor'] = $complete ? array_sum(array_map(fn($note) => $scoreByNote[$note], $notes)) : null;
        $data['penilaian'] = $this->label('akurasi', $data['total_skor']);

        return $data;
    }

    private function keseimbangan(array $data): array
    {
        $directions = ['anterior', 'posteromedial', 'posterolateral'];
        $composites = [];

        foreach ($directions as $direction) {
            $left = $data['kiri_' . $direction] ?? null;
            $right = $data['kanan_' . $direction] ?? null;
            $difference = $left !== null && $right !== null ? abs((float) $left - (float) $right) : null;

            $data['hasil_kiri_' . $direction] = $left;
            $data['hasil_kanan_' . $direction] = $right;
            $data['selisih_' . $direction] = $difference !== null ? number_format($difference, 1, '.', '') : null;
            $data['standar_' . $direction] = $this->label('keseimbangan_selisih', $difference);
        }

        $legLength = (float) $data['panjang_tungkai'];
        foreach (['kiri', 'kanan'] as $side) {
            $reaches = array_map(fn(string $direction) => $data[$side . '_' . $direction] ?? null, $directions);
            $composite = !in_array(null, $reaches, true)
                ? array_sum(array_map('floatval', $reaches)) / (3 * $legLength) * 100
                : null;
            $data['gabungan_' . $side] = $composite !== null
                ? number_format($composite, 1, '.', '') . '%'
                : null;
            if ($composite !== null) {
                $composites[] = $composite;
            }
        }

        $data['standar_gabungan'] = count($composites) === 2
            ? $this->label('keseimbangan_gabungan', array_sum($composites) / 2)
            : null;
        $data['penilaian'] = $data['standar_gabungan'];

        return $data;
    }
}
