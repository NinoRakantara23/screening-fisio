<?php

namespace Tests\Feature;

use App\Models\Athlete;
use App\Models\MentalAssessment;
use App\Models\TaktikAssessment;
use App\Models\TestResult;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\DemoSeeder;
use Database\Seeders\PlayerSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DemoSeederTest extends TestCase
{
    use RefreshDatabase;

    private function seedDemo(): void
    {
        $this->seed(DatabaseSeeder::class); // di lingkungan testing DemoSeeder tidak ikut dipanggil
        $this->assertSame(0, TestResult::count());

        $this->seed(DemoSeeder::class);
        $this->seed(PlayerSeeder::class);
    }

    public function test_demo_data_is_complete_and_varied(): void
    {
        $this->seedDemo();

        $this->assertSame(10, Athlete::count());
        $this->assertSame(10 * 3 * 10, TestResult::count());
        $this->assertSame(20, MentalAssessment::count());
        $this->assertSame(20, TaktikAssessment::count());

        // Setiap hasil tes punya skor, dan skornya bervariasi (ada yang baik dan ada yang kurang).
        $scores = TestResult::all()->map->rating_score;
        $this->assertFalse($scores->contains(null));
        $this->assertGreaterThanOrEqual(1.0, $scores->min());
        $this->assertLessThanOrEqual(2.0, $scores->min());
        $this->assertGreaterThanOrEqual(4.5, $scores->max());

        // Atlet dengan nomor HP mendapat akun pemain yang wajib ganti kata sandi; akun demo tidak.
        $this->assertSame(6, User::where('role', 'pemain')->where('must_change_password', true)->count());
        $demo = User::where('email', 'pemain@footscreen.com')->firstOrFail();
        $this->assertFalse($demo->must_change_password);
        $this->assertSame('Ahmad Rizki', $demo->athlete->name);
    }

    public function test_demo_seeder_does_not_duplicate_existing_data(): void
    {
        $this->seedDemo();
        $this->seed(DemoSeeder::class);

        $this->assertSame(300, TestResult::count());
    }

    public function test_main_pages_render_with_demo_data(): void
    {
        $this->seedDemo();
        $athlete = Athlete::where('name', 'Ahmad Rizki')->firstOrFail();

        $this->actingAs(User::where('email', 'admin@footscreen.com')->firstOrFail());
        foreach (['dashboard.index', 'athletes.index', 'report.index', 'mental.index', 'taktik.index'] as $route) {
            $this->get(route($route))->assertOk();
        }
        $this->get(route('athletes.show', $athlete->id))->assertOk()->assertSee('Ahmad Rizki');
        $this->get(route('report.athlete', $athlete->id))->assertOk();

        $this->actingAs(User::where('email', 'pelatih@footscreen.com')->firstOrFail())
            ->get(route('reports.index'))->assertOk()->assertSee('Ahmad Rizki');

        $this->actingAs(User::where('email', 'pemain@footscreen.com')->firstOrFail())
            ->get(route('player.dashboard'))
            ->assertOk()
            ->assertViewHas('grade', fn($grade) => $grade !== '—');
    }
}
