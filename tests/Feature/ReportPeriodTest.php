<?php

namespace Tests\Feature;

use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class ReportPeriodTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow(Carbon::create(2026, 12, 2, 12, 0, 0));

        Schema::dropAllTables();

        Schema::create('users', function (Blueprint $table): void {
            $table->increments('user_id');
            $table->string('username');
            $table->string('password_hash');
            $table->string('role');
        });

        Schema::create('equipment', function (Blueprint $table): void {
            $table->increments('equipment_id');
            $table->string('name');
            $table->string('category');
            $table->string('status');
            $table->integer('usage_count')->default(0);
            $table->integer('max_usage_limit')->default(100);
            $table->string('geographical_area')->nullable();
        });

        Schema::create('maintenance_requests', function (Blueprint $table): void {
            $table->increments('request_id');
            $table->integer('equipment_id');
            $table->integer('submitted_by')->nullable();
            $table->text('description');
            $table->string('priority')->default('Medium');
            $table->string('status')->default('Pending');
            $table->text('technician_notes')->nullable();
            $table->integer('technician_id')->nullable();
            $table->timestamp('created_at')->nullable();
            $table->timestamp('completed_at')->nullable();
        });

        $this->seedSampleData();

        $admin = User::findOrFail(1);
        $this->actingAs($admin);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_report_page_renders_duration_selector_options(): void
    {
        $response = $this->get('/monthly-report');

        $response->assertStatus(200);
        $response->assertSee('data-period="monthly"', false);
        $response->assertSee('data-period="6_months"', false);
        $response->assertSee('data-period="1_year"', false);
        $response->assertSee('Monthly');
        $response->assertSee('6 Months');
        $response->assertSee('1 Year');
    }

    public function test_printable_report_defaults_to_monthly_period(): void
    {
        $response = $this->get('/api/generate-monthly-report');

        $response->assertStatus(200);
        $response->assertSee('Monthly Equipment Usage &amp; Maintenance Report', false);
        $response->assertSee('Recent 10-day inspection');
        $response->assertDontSee('Three-month-old brake repair');
        $response->assertDontSee('Eight-month-old harness check');
        $response->assertDontSee('Fourteen-month-old legacy check');
    }

    public function test_printable_report_filters_requests_for_six_month_period(): void
    {
        $response = $this->get('/api/generate-monthly-report?period=6_months');

        $response->assertStatus(200);
        $response->assertSee('6-Month Equipment Usage &amp; Maintenance Report', false);
        $response->assertSee('Recent 10-day inspection');
        $response->assertSee('Three-month-old brake repair');
        $response->assertDontSee('Eight-month-old harness check');
        $response->assertDontSee('Fourteen-month-old legacy check');
    }

    public function test_printable_report_filters_requests_for_one_year_period(): void
    {
        $response = $this->get('/api/generate-monthly-report?period=1_year');

        $response->assertStatus(200);
        $response->assertSee('1-Year Equipment Usage &amp; Maintenance Report', false);
        $response->assertSee('Recent 10-day inspection');
        $response->assertSee('Three-month-old brake repair');
        $response->assertSee('Eight-month-old harness check');
        $response->assertDontSee('Fourteen-month-old legacy check');
    }

    public function test_report_summary_api_returns_accurate_counts_per_period(): void
    {
        $monthly = $this->getJson('/api/report-summary?period=monthly');
        $monthly->assertStatus(200)
            ->assertJsonPath('status', 'success')
            ->assertJsonPath('data.period.key', 'monthly')
            ->assertJsonPath('data.summary.total_equipment', 2)
            ->assertJsonPath('data.summary.maintenance_required_count', 1)
            ->assertJsonPath('data.summary.equipment_health_percent', 50)
            ->assertJsonPath('data.summary.total_requests', 1)
            ->assertJsonPath('data.summary.completed_requests', 1)
            ->assertJsonPath('data.summary.pending_requests', 0);

        $sixMonths = $this->getJson('/api/report-summary?period=6_months');
        $sixMonths->assertStatus(200)
            ->assertJsonPath('data.period.key', '6_months')
            ->assertJsonPath('data.summary.total_requests', 2)
            ->assertJsonPath('data.summary.completed_requests', 1)
            ->assertJsonPath('data.summary.pending_requests', 1);

        $oneYear = $this->getJson('/api/report-summary?period=1_year');
        $oneYear->assertStatus(200)
            ->assertJsonPath('data.period.key', '1_year')
            ->assertJsonPath('data.summary.total_requests', 3)
            ->assertJsonPath('data.summary.completed_requests', 2)
            ->assertJsonPath('data.summary.pending_requests', 1);

        $fallback = $this->getJson('/api/report-summary?period=invalid');
        $fallback->assertStatus(200)
            ->assertJsonPath('data.period.key', 'monthly')
            ->assertJsonPath('data.summary.total_requests', 1);
    }

    private function seedSampleData(): void
    {
        $now = Carbon::now();

        DB::table('users')->insert([
            [
                'user_id' => 1,
                'username' => 'admin_user',
                'password_hash' => 'hashed',
                'role' => 'admin',
            ],
            [
                'user_id' => 2,
                'username' => 'tech_alex',
                'password_hash' => 'hashed',
                'role' => 'technician',
            ],
        ]);

        DB::table('equipment')->insert([
            [
                'equipment_id' => 1,
                'name' => 'ATV Quad 01',
                'category' => 'ATV Equipment',
                'status' => 'Good',
                'usage_count' => 40,
                'max_usage_limit' => 100,
                'geographical_area' => 'ATV Track',
            ],
            [
                'equipment_id' => 2,
                'name' => 'Zip Harness A',
                'category' => 'High Rope & Adventure',
                'status' => 'Maintenance Required',
                'usage_count' => 95,
                'max_usage_limit' => 100,
                'geographical_area' => 'High Ropes Course',
            ],
        ]);

        DB::table('maintenance_requests')->insert([
            [
                'request_id' => 1,
                'equipment_id' => 1,
                'submitted_by' => 1,
                'description' => 'Recent 10-day inspection',
                'priority' => 'Medium',
                'status' => 'Completed',
                'technician_id' => 2,
                'created_at' => $now->copy()->subDays(10),
                'completed_at' => $now->copy()->subDays(9),
            ],
            [
                'request_id' => 2,
                'equipment_id' => 2,
                'submitted_by' => 1,
                'description' => 'Three-month-old brake repair',
                'priority' => 'High',
                'status' => 'Pending',
                'technician_id' => null,
                'created_at' => $now->copy()->subMonths(3),
                'completed_at' => null,
            ],
            [
                'request_id' => 3,
                'equipment_id' => 2,
                'submitted_by' => 1,
                'description' => 'Eight-month-old harness check',
                'priority' => 'Low',
                'status' => 'Resolved',
                'technician_id' => 2,
                'created_at' => $now->copy()->subMonths(8),
                'completed_at' => $now->copy()->subMonths(8)->addDay(),
            ],
            [
                'request_id' => 4,
                'equipment_id' => 1,
                'submitted_by' => 1,
                'description' => 'Fourteen-month-old legacy check',
                'priority' => 'Low',
                'status' => 'Completed',
                'technician_id' => 2,
                'created_at' => $now->copy()->subMonths(14),
                'completed_at' => $now->copy()->subMonths(14)->addDay(),
            ],
        ]);
    }
}
