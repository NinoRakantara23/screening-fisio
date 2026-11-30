<?php

namespace App\Services;

use InvalidArgumentException;

/**
 * Menghitung kolom turunan (skor, rating, rata-rata, hasil) setiap jenis tes fisik dari hasil ukurnya.
 * Dipakai oleh form tes (TestController) dan DemoSeeder, sehingga rumusnya hanya ada di satu tempat.
 *
 * Masukan minimal: 'gender' ('putra'/'putri') untuk tes yang normanya beda per jenis kelamin,
 * ditambah kolom hasil ukur sesuai jenis tes.
 */
class TestRatingCalculator
{
    public const TYPES = [
        'endurance', 'speed', 'agility', 'strength', 'power',
        'accuracy', 'reaction', 'coordination', 'flexibility', 'balance',
    ];

    /** Kembalikan $data ditambah kolom-kolom yang dihitung untuk jenis tes $type. */
    public function apply(string $type, array $data): array
    {
        return match ($type) {
            'endurance' => array_merge($data, ['rating' => $this->enduranceRating((float) $data['distance'])]),
            'speed' => array_merge($data, $this->speedAssessment((float) $data['time_seconds'], $data['gender'])),
            'agility' => $this->agility($data),
            'strength' => $this->strength($data),
            'power' => array_merge($data, ['rating' => $this->powerRating((float) $data['best'], $data['gender'])]),
            'accuracy' => $this->accuracy($data),
            'reaction' => array_merge($data, ['rating' => $this->reactionRating((float) $data['value_cm'])]),
            'coordination' => $this->coordination($data),
            'flexibility' => array_merge($data, ['rating' => $this->flexibilityRating((float) $data['best'], $data['gender'])]),
            'balance' => $this->balance($data),
            default => throw new InvalidArgumentException("Jenis tes tidak dikenal: {$type}"),
        };
    }

    private function enduranceRating(float $distance): string
    {
        return match (true) {
            $distance > 2400 => 'Elite',
            $distance >= 2000 => 'Excellent',
            $distance >= 1520 => 'Good',
            $distance >= 1040 => 'Average',
            $distance >= 520 => 'Below Average',
            default => 'Very Poor',
        };
    }

    private function speedAssessment(float $seconds, string $gender): array
    {
        $limits = $gender === 'putra'
            ? [6.7, 7.6, 8.7, 10.3]
            : [7.7, 8.7, 9.9, 11.9];
        $score = 1;

        foreach ($limits as $index => $limit) {
            if ($seconds <= $limit) {
                $score = 5 - $index;
                break;
            }
        }

        return [
            'score' => $score,
            'rating' => ['Kurang Sekali', 'Kurang', 'Cukup', 'Baik', 'Baik Sekali'][$score - 1],
        ];
    }

    private function agility(array $data): array
    {
        $hexTimes = [$data['hex_time1'] ?? null, $data['hex_time2'] ?? null];
        $data['hex_avg'] = !in_array(null, $hexTimes, true)
            ? round(array_sum(array_map('floatval', $hexTimes)) / 2, 2)
            : null;
        $data['hex_rating'] = $data['hex_avg'] !== null
            ? $this->agilityRating((float) $data['hex_avg'], $data['gender'])
            : null;
        $data['ill_rating'] = isset($data['ill_time'])
            ? $this->agilityRating((float) $data['ill_time'], $data['gender'], true)
            : null;

        return $data;
    }

    private function agilityRating(float $seconds, string $gender, bool $illinois = false): string
    {
        if ($illinois) {
            $limits = $gender === 'putra'
                ? [15.2, 16.1, 18.1, 18.2]
                : [17.0, 17.9, 21.7, 23.0];
            $ratings = ['Excellent', 'Above Average', 'Average', 'Below Average', 'Poor'];
        } else {
            $limits = $gender === 'putra'
                ? [11.2, 13.3, 15.5, 17.8]
                : [12.2, 15.3, 18.5, 21.8];
            $ratings = ['Luar Biasa', 'Diatas Rata-rata', 'Rata-rata', 'Di bawah rata-rata', 'Rendah'];
        }

        foreach ($limits as $index => $limit) {
            if ($index === 0 ? $seconds < $limit : $seconds <= $limit) {
                return $ratings[$index];
            }
        }

        return $ratings[4];
    }

    private function strength(array $data): array
    {
        foreach (['pushup', 'situp'] as $exercise) {
            $count = $data[$exercise . '_count'] ?? null;
            $assessment = $count !== null
                ? $this->strengthAssessment((int) $count, $data['gender'], $exercise === 'situp')
                : ['score' => null, 'rating' => null];
            $data[$exercise . '_score'] = $assessment['score'];
            $data[$exercise . '_rating'] = $assessment['rating'];
        }

        return $data;
    }

    private function strengthAssessment(int $count, string $gender, bool $situps = false): array
    {
        $limits = match ([$gender, $situps]) {
            ['putra', false] => [38, 29, 20, 12],
            ['putri', false] => [21, 16, 10, 5],
            ['putra', true] => [90, 70, 50, 30],
            ['putri', true] => [88, 69, 48, 29],
        };
        $ratings = ['Sempurna', 'Baik Sekali', 'Baik', 'Cukup', 'Kurang'];

        foreach ($limits as $index => $limit) {
            if ($count >= $limit) {
                return ['score' => 5 - $index, 'rating' => $ratings[$index]];
            }
        }

        return ['score' => 1, 'rating' => 'Kurang'];
    }

    private function powerRating(float $distance, string $gender): string
    {
        $limits = $gender === 'putra'
            ? [250, 240, 230, 220, 210, 190]
            : [200, 190, 180, 170, 160, 140];
        $ratings = ['Luar Biasa', 'Baik Sekali', 'Di Atas Rata-rata', 'Rata-rata', 'Di Bawah Rata-rata', 'Buruk', 'Sangat Buruk'];

        foreach ($limits as $index => $limit) {
            if (($index === 0 && $distance > $limit) || ($index > 0 && $distance >= $limit + 1)) {
                return $ratings[$index];
            }
        }

        return $ratings[6];
    }

    private function accuracy(array $data): array
    {
        $scoreByNote = ['sasaran' => 2, 'tali' => 1, 'gagal' => 0];
        $notes = [];
        foreach ([1, 2, 3] as $attempt) {
            $note = $data['shot' . $attempt . '_note'] ?? null;
            $notes[] = $note;
            $data['shot' . $attempt . '_score'] = $note !== null ? $scoreByNote[$note] : null;
        }

        $complete = !in_array(null, $notes, true);
        $total = $complete ? array_sum(array_map(fn($note) => $scoreByNote[$note], $notes)) : null;

        $data['total_score'] = $total;
        $data['rating'] = $complete ? match (true) {
            $total >= 5 => 'Excellent',
            $total === 4 => 'Good',
            $total === 3 => 'Average',
            $total === 2 => 'Weak',
            default => 'Poor',
        } : null;

        return $data;
    }

    private function reactionRating(float $centimeters): string
    {
        return match (true) {
            $centimeters < 7.5 => 'Excellent',
            $centimeters <= 15.9 => 'Above Average',
            $centimeters <= 20.4 => 'Average',
            $centimeters <= 28 => 'Below Average',
            default => 'Poor',
        };
    }

    private function coordination(array $data): array
    {
        $data['steps50_result'] = isset($data['steps50'])
            ? ((float) $data['steps50'] < 30 ? 'normal' : 'abnormal')
            : null;
        $data['steps100_result'] = isset($data['steps100'])
            ? ((float) $data['steps100'] < 45 ? 'normal' : 'abnormal')
            : null;

        return $data;
    }

    private function flexibilityRating(float $distance, string $gender): string
    {
        $limits = $gender === 'putra'
            ? [35, 32.51, 29.51, 26.50]
            : [32, 30.51, 26.51, 24.25];
        $ratings = ['Excellent', 'Good', 'Average', 'Fair', 'Poor'];

        foreach ($limits as $index => $limit) {
            if (($index === 0 && $distance > $limit) || ($index > 0 && $distance >= $limit)) {
                return $ratings[$index];
            }
        }

        return $ratings[4];
    }

    private function balance(array $data): array
    {
        $directions = ['anterior' => 'a', 'pm' => 'pm', 'pl' => 'pl'];
        $composites = [];

        foreach ($directions as $direction => $suffix) {
            $left = $data['left_' . $suffix] ?? null;
            $right = $data['right_' . $suffix] ?? null;
            $difference = $left !== null && $right !== null ? abs((float) $left - (float) $right) : null;

            $data['res_left_' . $direction] = $left;
            $data['res_right_' . $direction] = $right;
            $data['res_diff_' . $direction] = $difference !== null ? number_format($difference, 1, '.', '') : null;
            $data['std_' . $direction] = $difference !== null
                ? ($difference < 4 ? 'optimal' : 'below')
                : null;
        }

        $legLength = (float) $data['leg_length'];
        foreach (['left', 'right'] as $side) {
            $reaches = array_map(fn(string $suffix) => $data[$side . '_' . $suffix] ?? null, ['a', 'pm', 'pl']);
            $composite = !in_array(null, $reaches, true)
                ? array_sum(array_map('floatval', $reaches)) / (3 * $legLength) * 100
                : null;
            $data['composite_' . $side] = $composite !== null
                ? number_format($composite, 1, '.', '') . '%'
                : null;
            if ($composite !== null) {
                $composites[] = $composite;
            }
        }

        $data['std_composite'] = count($composites) === 2
            ? ((array_sum($composites) / 2) > 89 ? 'optimal' : 'below')
            : null;
        $data['rating'] = $data['std_composite'];

        return $data;
    }
}
