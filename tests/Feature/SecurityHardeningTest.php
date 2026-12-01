<?php

namespace Tests\Feature;

use App\Http\Controllers\ReportsController;
use App\Models\Athlete;
use App\Models\MentalAssessment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Perbaikan dari pengujian menyeluruh (browser + keamanan), 30 Nov 2026.
 */
class SecurityHardeningTest extends TestCase
{
    use RefreshDatabase;

    private function user(string $role): User
    {
        return User::create([
            'name' => ucfirst($role) . ' Uji',
            'email' => $role . '@uji.test',
            'password' => 'password123',
            'role' => $role,
        ]);
    }

    public function test_responses_carry_security_headers(): void
    {
        $response = $this->get('/login');

        $response->assertOk()
            ->assertHeader('X-Frame-Options', 'SAMEORIGIN')
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin')
            ->assertHeaderMissing('X-Powered-By');
    }

    public function test_login_lockout_shows_friendly_message_instead_of_429_page(): void
    {
        $this->user('fisio');

        for ($i = 0; $i < 5; $i++) {
            $this->post('/login', ['login' => 'fisio@uji.test', 'password' => 'salah-' . $i]);
        }

        $this->post('/login', ['login' => 'fisio@uji.test', 'password' => 'password123'])
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors('login');
        $this->assertMatchesRegularExpression(
            '/^Terlalu banyak percobaan login\. Silakan coba lagi dalam \d+ detik\.$/',
            session('errors')->first('login')
        );
        $this->assertGuest();
    }

    public function test_csv_cells_that_look_like_formulas_are_neutralised(): void
    {
        $this->assertSame("'=HYPERLINK(\"http://x\")", ReportsController::csvCell('=HYPERLINK("http://x")'));
        $this->assertSame("'+62 cmd", ReportsController::csvCell('+62 cmd'));
        $this->assertSame("'@SUM(A1)", ReportsController::csvCell('@SUM(A1)'));
        $this->assertSame('-1', ReportsController::csvCell('-1'));
        $this->assertSame(4.5, ReportsController::csvCell(4.5));
        $this->assertSame('Ahmad Rizki', ReportsController::csvCell('Ahmad Rizki'));
    }

    public function test_coach_csv_export_does_not_emit_live_formulas(): void
    {
        $coach = $this->user('pelatih');
        $athlete = Athlete::create(['name' => '=HYPERLINK("http://jahat.test","klik")']);
        MentalAssessment::create([
            'user_id' => $coach->id, 'athlete_id' => $athlete->id, 'name' => $athlete->name, 'assessment_date' => now(),
            'confidence' => 4, 'focus' => 3, 'anxiety' => 2, 'motivation' => 5, 'team_spirit' => 4, 'pressure_handling' => 3,
            'overall_assessment' => '@cmd', 'recommendations' => 'Latihan rutin',
        ]);

        $csv = $this->actingAs($coach)->get(route('reports.export.excel'))->assertOk()->streamedContent();

        $this->assertStringContainsString("'=HYPERLINK", $csv);
        $this->assertStringContainsString("'@cmd", $csv);
        $this->assertDoesNotMatchRegularExpression('/(^|,)"?=HYPERLINK/m', $csv);
    }

    public function test_coach_csv_export_contains_the_real_aspect_scores(): void
    {
        $coach = $this->user('pelatih');
        $athlete = Athlete::create(['name' => 'Budi Santoso']);
        MentalAssessment::create([
            'user_id' => $coach->id, 'athlete_id' => $athlete->id, 'name' => $athlete->name, 'assessment_date' => now(),
            'confidence' => 4, 'focus' => 3, 'anxiety' => 2, 'motivation' => 5, 'team_spirit' => 4, 'pressure_handling' => 1,
        ]);

        $lines = array_map('str_getcsv', explode("\n", trim($this->actingAs($coach)->get(route('reports.export.excel'))->streamedContent())));

        $this->assertSame(['Atlet', 'Tanggal Assessment', 'Kepercayaan Diri', 'Konsentrasi', 'Kecemasan', 'Motivasi',
            'Semangat Tim', 'Penanganan Tekanan', 'Rata-rata Skor', 'Penilaian Keseluruhan', 'Rekomendasi'], $lines[1]);
        $this->assertSame(['Budi Santoso', '4', '3', '2', '5', '4', '1', '3,17'],
            [$lines[2][0], ...array_slice($lines[2], 2, 7)]);
    }

    public function test_measurement_fields_accept_decimal_values_in_the_browser(): void
    {
        $physio = $this->user('fisio');

        $power = $this->actingAs($physio)->get(route('forms.power'))->assertOk()->getContent();
        foreach (['try1', 'try2', 'try3', 'best', 'height', 'weight'] as $field) {
            $this->assertMatchesRegularExpression('/<input[^>]*name="' . $field . '"[^>]*step="0\.1"/s', $power, "$field harus menerima desimal");
        }

        $balance = $this->get(route('forms.balance'))->assertOk()->getContent();
        $this->assertMatchesRegularExpression('/<input[^>]*name="leg_length"[^>]*step="0\.1"/s', $balance);
    }

    public function test_pages_are_not_stored_in_browser_cache(): void
    {
        $this->get('/login')->assertHeader('Cache-Control');
        $this->assertStringContainsString('no-store', $this->get('/login')->headers->get('Cache-Control'));

        $page = $this->actingAs($this->user('fisio'))->get(route('tests.index'))->assertOk();
        $this->assertStringContainsString('no-store', $page->headers->get('Cache-Control'));
        $this->assertStringContainsString('e.persisted', $page->getContent());
    }

    public function test_test_form_shows_server_validation_errors_in_indonesian(): void
    {
        $physio = $this->user('fisio');

        $this->actingAs($physio)->from(route('forms.endurance'))
            ->post(route('forms.endurance.store'), ['name' => 'Atlet Uji', 'gender' => 'putra', 'test_date' => now()->format('Y-m-d\TH:i')])
            ->assertRedirect(route('forms.endurance'))
            ->assertSessionHasErrors('distance');

        $this->get(route('forms.endurance'))
            ->assertOk()
            ->assertSee('Data belum tersimpan')
            ->assertSee('Kolom Jarak Tempuh wajib diisi.');
    }

    public function test_application_uses_western_indonesia_time(): void
    {
        $this->assertSame('Asia/Jakarta', config('app.timezone'));
        $this->assertSame('+07:00', now()->format('P'));
    }
}
