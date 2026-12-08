<?php

namespace Tests\Feature;

use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ClientUpdatesTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow(Carbon::create(2026, 12, 5, 12, 0, 0));
        Storage::fake('public');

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
            $table->string('proof_path')->nullable();
            $table->string('proof_name')->nullable();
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
            $table->string('proof_path')->nullable();
            $table->string('proof_name')->nullable();
            $table->timestamp('created_at')->nullable();
            $table->timestamp('completed_at')->nullable();
        });

        Schema::create('inspections', function (Blueprint $table): void {
            $table->increments('inspection_id');
            $table->string('title');
            $table->string('inspector_organization');
            $table->integer('inspection_year');
            $table->date('inspection_date');
            $table->date('expiry_date')->nullable();
            $table->string('status')->default('Passed');
            $table->text('notes')->nullable();
            $table->string('certificate_path')->nullable();
            $table->string('certificate_name')->nullable();
            $table->integer('uploaded_by')->nullable();
            $table->timestamps();
        });

        DB::table('users')->insert([
            [
                'user_id' => 1,
                'username' => 'admin@aurorasystem.com',
                'password_hash' => 'password123',
                'role' => 'Admin',
            ],
            [
                'user_id' => 2,
                'username' => 'staff@aurorasystem.com',
                'password_hash' => 'password123',
                'role' => 'Staff',
            ],
            [
                'user_id' => 3,
                'username' => 'tech@aurorasystem.com',
                'password_hash' => 'password123',
                'role' => 'Technician',
            ],
        ]);

        DB::table('equipment')->insert([
            [
                'equipment_id' => 1,
                'name' => 'Kayak #01',
                'category' => 'Water Sports',
                'status' => 'Good',
                'usage_count' => 10,
                'max_usage_limit' => 100,
                'geographical_area' => 'Lake Dock',
            ],
            [
                'equipment_id' => 2,
                'name' => 'Main Generator Panel',
                'category' => 'Facility',
                'status' => 'Maintenance Required',
                'usage_count' => 85,
                'max_usage_limit' => 100,
                'geographical_area' => 'Main Building',
            ],
        ]);

        DB::table('maintenance_requests')->insert([
            [
                'request_id' => 1,
                'equipment_id' => 1,
                'submitted_by' => 2,
                'description' => 'Hull scratch repair',
                'priority' => 'Medium',
                'status' => 'Completed',
                'technician_id' => 3,
                'created_at' => Carbon::now()->subDays(5),
                'completed_at' => Carbon::now()->subDays(4),
            ],
            [
                'request_id' => 2,
                'equipment_id' => 2,
                'submitted_by' => 2,
                'description' => 'Facility panel inspection',
                'priority' => 'High',
                'status' => 'Pending',
                'technician_id' => null,
                'created_at' => Carbon::now()->subDays(2),
                'completed_at' => null,
            ],
        ]);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_report_can_filter_by_category(): void
    {
        $admin = User::findOrFail(1);

        $this->actingAs($admin)
            ->get('/monthly-report')
            ->assertStatus(200)
            ->assertSee('id="reportCategoryFilter"', false);

        $summary = $this->actingAs($admin)
            ->getJson('/api/report-summary?period=monthly&category=Water+Sports');

        $summary->assertStatus(200)
            ->assertJsonPath('data.category', 'Water Sports')
            ->assertJsonPath('data.category_label', 'Water Sports')
            ->assertJsonPath('data.summary.total_equipment', 1)
            ->assertJsonPath('data.summary.total_requests', 1)
            ->assertJsonPath('data.summary.completed_requests', 1);

        $pdf = $this->actingAs($admin)
            ->get('/api/generate-monthly-report?period=monthly&category=Facility');

        $pdf->assertStatus(200)
            ->assertSee('Category Filter: <strong>Facility</strong>', false)
            ->assertSee('Main Generator Panel')
            ->assertSee('Facility panel inspection')
            ->assertDontSee('Kayak #01')
            ->assertDontSee('Hull scratch repair');
    }

    public function test_electrical_category_was_replaced_with_facility_in_inventory_and_migration(): void
    {
        $admin = User::findOrFail(1);

        $this->actingAs($admin)
            ->get('/equipment-inventory')
            ->assertStatus(200)
            ->assertSee('<option value="Facility">Facility</option>', false)
            ->assertDontSee('<option value="Electrical">Electrical</option>', false);

        DB::table('equipment')->insert([
            'name' => 'Legacy Breaker',
            'category' => 'Electrical',
            'status' => 'Good',
            'usage_count' => 0,
            'max_usage_limit' => 50,
            'geographical_area' => 'Zone B',
        ]);

        $migration = require database_path('migrations/2026_12_05_094946_update_electrical_category_to_facility_in_equipment_table.php');
        $migration->up();

        $this->assertDatabaseHas('equipment', [
            'name' => 'Legacy Breaker',
            'category' => 'Facility',
        ]);
        $this->assertDatabaseMissing('equipment', [
            'category' => 'Electrical',
        ]);
    }

    public function test_technician_can_optionally_upload_maintenance_proof_report(): void
    {
        $technician = User::findOrFail(3);

        // Optional: updating without file still works
        $this->actingAs($technician)
            ->post('/api/requests/2/status', [
                'status' => 'In Progress',
                'priority' => 'High',
                'technician_notes' => 'Started troubleshooting',
            ])
            ->assertStatus(200)
            ->assertJsonPath('status', 'success');

        // Updating with optional PDF proof stores file and returns path in history
        $proofFile = UploadedFile::fake()->create('repair-report.pdf', 120, 'application/pdf');

        $this->actingAs($technician)
            ->post('/api/requests/2/status', [
                'status' => 'Completed',
                'priority' => 'High',
                'technician_notes' => 'Replaced circuit relay and verified voltage.',
                'proof' => $proofFile,
            ])
            ->assertStatus(200)
            ->assertJsonPath('status', 'success');

        $updated = DB::table('maintenance_requests')->where('request_id', 2)->first();
        $this->assertNotNull($updated->proof_path);
        $this->assertSame('repair-report.pdf', $updated->proof_name);
        Storage::disk('public')->assertExists($updated->proof_path);

        $this->actingAs($technician)
            ->get('/uploads/'.$updated->proof_path)
            ->assertStatus(200);

        $this->actingAs($technician)
            ->getJson('/api/maintenance-history')
            ->assertStatus(200)
            ->assertJsonPath('data.0.proof_name', 'repair-report.pdf');
    }

    public function test_admin_can_manage_external_inspections_and_certificates(): void
    {
        $admin = User::findOrFail(1);
        $staff = User::findOrFail(2);
        $technician = User::findOrFail(3);

        // Non-admins cannot see or access Inspection section
        foreach ([$staff, $technician] as $nonAdmin) {
            $this->actingAs($nonAdmin)->get('/inspections')->assertRedirect('/');
            $this->actingAs($nonAdmin)->getJson('/api/inspections')->assertStatus(403);
            $this->actingAs($nonAdmin)->postJson('/api/inspections', [])->assertStatus(403);
            $this->actingAs($nonAdmin)
                ->get('/manage-requests')
                ->assertDontSee('href="/inspections"', false);
        }

        // Admin sees Inspection link and page
        $this->actingAs($admin)
            ->get('/inspections')
            ->assertStatus(200)
            ->assertSee('External Inspection')
            ->assertSee('href="/inspections"', false);

        $certFile = UploadedFile::fake()->create('annual-dosh-cert-2026.pdf', 250, 'application/pdf');

        $createRes = $this->actingAs($admin)->post('/api/inspections', [
            'title' => 'Annual Adventure Equipment Safety Audit',
            'inspector_organization' => 'DOSH External Inspectors',
            'inspection_year' => 2026,
            'inspection_date' => '2026-12-01',
            'expiry_date' => '2027-12-01',
            'status' => 'Passed',
            'notes' => 'All harnesses and ropes certified for 1 year.',
            'certificate' => $certFile,
        ]);

        $createRes->assertStatus(200)
            ->assertJsonPath('status', 'success')
            ->assertJsonPath('data.certificate_name', 'annual-dosh-cert-2026.pdf');

        $certPath = $createRes->json('data.certificate_path');
        $inspectionId = $createRes->json('data.inspection_id');

        Storage::disk('public')->assertExists($certPath);

        // Admin can download certificate; non-admin gets 403
        $this->actingAs($admin)->get('/uploads/'.$certPath)->assertStatus(200);
        $this->actingAs($staff)->get('/uploads/'.$certPath)->assertStatus(403);

        // Listing returns created inspection
        $this->actingAs($admin)
            ->getJson('/api/inspections')
            ->assertStatus(200)
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.title', 'Annual Adventure Equipment Safety Audit');

        // Delete removes DB record and stored cert
        $this->actingAs($admin)
            ->deleteJson('/api/inspections/'.$inspectionId)
            ->assertStatus(200)
            ->assertJsonPath('status', 'success');

        Storage::disk('public')->assertMissing($certPath);
        $this->assertDatabaseCount('inspections', 0);
    }

    public function test_adding_equipment_supports_optional_payment_proof_upload(): void
    {
        $staff = User::findOrFail(2);
        $receipt = UploadedFile::fake()->image('invoice-receipt.png');

        $res = $this->actingAs($staff)->post('/api/inventory', [
            'name' => 'Climbing Harness Pro',
            'category' => 'High Rope & Adventure',
            'status' => 'Good',
            'max_usage_limit' => 200,
            'geographical_area' => 'Adventure Park',
            'proof' => $receipt,
        ]);

        $res->assertStatus(200)
            ->assertJsonPath('status', 'success')
            ->assertJsonPath('data.proof_name', 'invoice-receipt.png');

        $proofPath = $res->json('data.proof_path');
        Storage::disk('public')->assertExists($proofPath);

        $this->actingAs($staff)
            ->get('/uploads/'.$proofPath)
            ->assertStatus(200);
    }
}
