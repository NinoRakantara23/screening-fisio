<?php

namespace Tests\Feature;

use App\Models\Athlete;
use App\Models\TestResult;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RatingScoreTest extends TestCase
{
    use RefreshDatabase;

    public function test_every_rating_label_produced_by_the_forms_gets_a_score(): void
    {
        $cases = [
            // [test_type, atribut, skor yang diharapkan]
            ['endurance', ['rating' => 'Elite'], 5.0],
            ['endurance', ['rating' => 'Very Poor'], 1.0],
            ['speed', ['score' => 4, 'rating' => 'Baik'], 4.0],
            ['speed', ['rating' => 'Kurang Sekali'], 1.0],
            ['agility', ['hex_rating' => 'Diatas Rata-rata', 'ill_rating' => 'Above Average'], 4.0],
            ['strength', ['pushup_rating' => 'Baik Sekali', 'situp_rating' => 'Sempurna'], 4.5],
            ['power', ['rating' => 'Di Atas Rata-rata'], 3.7],
            ['power', ['rating' => 'Sangat Buruk'], 1.0],
            ['accuracy', ['rating' => 'Weak'], 2.0],
            ['reaction', ['rating' => 'Below Average'], 2.0],
            ['flexibility', ['rating' => 'Fair'], 2.0],
            ['coordination', ['steps50_result' => 'normal', 'steps100_result' => 'abnormal'], 3.0],
            ['balance', ['std_composite' => 'optimal'], 5.0],
            ['speed', [], null],
        ];

        foreach ($cases as [$type, $attributes, $expected]) {
            $result = new TestResult(['test_type' => $type] + $attributes);
            $this->assertSame($expected, $result->rating_score, "Skor salah untuk {$type}: " . json_encode($attributes));
        }
    }

    public function test_baik_sekali_means_different_levels_for_speed_and_strength(): void
    {
        // Di tes lari "Baik Sekali" adalah tingkat tertinggi, di tes kekuatan tingkat kedua.
        $speed = new TestResult(['test_type' => 'speed', 'rating' => 'Baik Sekali']);
        $strength = new TestResult(['test_type' => 'strength', 'pushup_rating' => 'Baik Sekali']);

        $this->assertSame(5.0, $speed->rating_score);
        $this->assertSame(4.0, $strength->rating_score);
    }

    public function test_player_grade_uses_the_same_scale_as_the_physio_page(): void
    {
        $athlete = Athlete::create(['name' => 'Atlet Elit']);
        $player = User::create([
            'name' => $athlete->name,
            'email' => 'elit@example.test',
            'password' => 'secret',
            'role' => 'pemain',
            'athlete_id' => $athlete->id,
        ]);

        // Label-label ini dulu tidak dikenali di halaman pemain, sehingga grade kosong.
        TestResult::create(['athlete_id' => $athlete->id, 'name' => $athlete->name, 'test_type' => 'endurance', 'rating' => 'Elite', 'test_date' => now()]);
        TestResult::create(['athlete_id' => $athlete->id, 'name' => $athlete->name, 'test_type' => 'power', 'rating' => 'Luar Biasa', 'test_date' => now()]);

        $this->actingAs($player)
            ->get(route('player.dashboard'))
            ->assertOk()
            ->assertViewHas('grade', 'A')
            ->assertViewHas('progress', fn($progress) => $progress['endurance']['percent'] === 100
                && $progress['power']['percent'] === 100);
    }
}
