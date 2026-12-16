<?php

namespace Tests\Feature;

use App\Models\Athlete;
use App\Models\TestResult;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EnduranceRatingTest extends TestCase
{
    use RefreshDatabase;

    public function test_endurance_rating_is_derived_from_distance_and_not_the_submitted_rating(): void
    {
        $physio = User::create([
            'nama' => 'Fisioterapis',
            'email' => 'fisio@example.test',
            'password' => 'secret',
            'peran' => 'fisio',
        ]);

        $this->actingAs($physio)
            ->get(route('forms.daya_tahan'))
            ->assertOk()
            ->assertSee('Penilaian Otomatis')
            ->assertSee('Sangat Baik')
            ->assertSee('Di Bawah Rata-rata')
            ->assertSee('readonly');

        $cases = [
            2401 => 'Elit',
            2400 => 'Sangat Baik',
            2000 => 'Sangat Baik',
            1999 => 'Baik',
            1520 => 'Baik',
            1519 => 'Rata-rata',
            1040 => 'Rata-rata',
            1039 => 'Di Bawah Rata-rata',
            520 => 'Di Bawah Rata-rata',
            519 => 'Sangat Buruk',
        ];

        $athlete = Athlete::create(['nama' => 'Atlet Tes', 'jenis_kelamin' => 'M']);

        foreach ($cases as $distance => $expectedRating) {
            $this->post(route('forms.daya_tahan.store'), [
                'atlet_id' => $athlete->id,
                'tanggal_tes' => '2026-11-17 10:00:00',
                'jarak_tempuh' => $distance,
                'penilaian' => 'Manual Rating',
            ])->assertRedirect(route('forms.daya_tahan'));

            $this->assertSame($expectedRating, TestResult::latest('id')->value('penilaian'));
        }
    }
}
