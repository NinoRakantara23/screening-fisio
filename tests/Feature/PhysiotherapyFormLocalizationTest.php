<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PhysiotherapyFormLocalizationTest extends TestCase
{
    use RefreshDatabase;

    public function test_test_menu_and_all_ten_form_titles_are_in_indonesian(): void
    {
        $physio = User::create([
            'nama' => 'Fisioterapis',
            'email' => 'fisio@example.test',
            'password' => 'secret',
            'peran' => 'fisio',
        ]);

        $this->actingAs($physio)
            ->get(route('tests.index'))
            ->assertOk()
            ->assertSee('DAYA TAHAN')
            ->assertSee('KECEPATAN')
            ->assertSee('KESEIMBANGAN');

        $forms = [
            'forms.daya_tahan' => 'TES DAYA TAHAN YO-YO',
            'forms.kecepatan' => 'TES LARI SPRINT 50 METER',
            'forms.kelincahan' => 'TES KELINCAHAN',
            'forms.kekuatan' => 'TES KEKUATAN',
            'forms.daya_ledak' => 'DAYA LEDAK — LOMPAT JAUH TANPA AWALAN',
            'forms.akurasi' => 'TES KETEPATAN TENDANGAN',
            'forms.reaksi' => 'TES KECEPATAN REAKSI',
            'forms.koordinasi' => 'TES LANGKAH FUKUDA — KOORDINASI',
            'forms.kelenturan' => 'TES KELENTURAN PERGELANGAN KAKI',
            'forms.keseimbangan' => 'TES KESEIMBANGAN Y',
        ];

        foreach ($forms as $route => $title) {
            $this->get(route($route))
                ->assertOk()
                ->assertSee($title);
        }
    }
}
