<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\EquipmentSeeder;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ClientProgramQrAndMultiProofTest extends TestCase
{
    private User $admin;

    private User $staff;

    private User $tech;

    protected function setUp(): void
    {
        parent::setUp();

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
            $table->string('serial_number', 100)->nullable();
            $table->string('size', 50)->nullable();
            $table->string('qr_token', 64)->nullable()->unique();
            $table->string('status');
            $table->integer('usage_count')->default(0);
            $table->integer('max_usage_limit')->default(100);
            $table->string('geographical_area')->nullable();
            $table->string('proof_path')->nullable();
            $table->string('proof_name')->nullable();
            $table->integer('group_size')->default(1);
            $table->text('group_items')->nullable();
        });

        Schema::create('equipment_proofs', function (Blueprint $table): void {
            $table->increments('proof_id');
            $table->integer('equipment_id')->index();
            $table->string('file_path');
            $table->string('file_name');
            $table->integer('uploaded_by')->nullable();
            $table->timestamp('created_at')->nullable();
        });

        Schema::create('usage_logs', function (Blueprint $table): void {
            $table->increments('usage_log_id');
            $table->integer('equipment_id')->index();
            $table->integer('logged_by')->nullable();
            $table->string('logged_by_name')->nullable();
            $table->integer('added_usage')->default(1);
            $table->integer('usage_before')->default(0);
            $table->integer('usage_after')->default(0);
            $table->integer('units_count')->default(1);
            $table->string('source', 30)->default('manual');
            $table->date('activity_date')->index();
            $table->string('agency_name')->nullable();
            $table->string('program_name')->nullable();
            $table->integer('participant_count')->nullable();
            $table->text('activity_schedule')->nullable();
            $table->timestamp('logged_at')->nullable()->index();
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

        Schema::create('notifications', function (Blueprint $table): void {
            $table->increments('notification_id');
            $table->integer('user_id')->index();
            $table->integer('equipment_id')->nullable();
            $table->integer('request_id')->nullable();
            $table->string('type', 50)->default('info');
            $table->string('severity', 20)->default('info');
            $table->string('title');
            $table->text('message');
            $table->string('link')->nullable();
            $table->boolean('is_read')->default(false)->index();
            $table->timestamp('read_at')->nullable();
            $table->timestamp('created_at')->nullable();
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

        $this->admin = User::findOrFail(1);
        $this->staff = User::findOrFail(2);
        $this->tech = User::findOrFail(3);
    }

    public function test_kong_xinda_equipment_are_grouped_into_four_sets_of_ten_items(): void
    {
        $this->seed(EquipmentSeeder::class);

        $sets = DB::table('equipment')->where('group_size', 10)->orderBy('name')->get();
        $this->assertCount(4, $sets);
        $this->assertStringContainsString('SET A', $sets[0]->name);
        $this->assertStringContainsString('SET D', $sets[3]->name);

        $members = json_decode((string) $sets[0]->group_items, true);
        $this->assertIsArray($members);
        $this->assertCount(10, $members);
        $this->assertSame('A1', $members[0]['set_code']);
        $this->assertSame('264939 (0012)', $members[0]['harness_tag']);
        $this->assertSame('XB (1)', $members[0]['helmet_code']);
    }

    public function test_admin_can_upload_multiple_equipment_proofs_and_delete_individually_on_edit(): void
    {
        $createRes = $this->actingAs($this->admin)->post('/api/inventory', [
            'name' => 'Multi-Proof Harness',
            'category' => 'High Rope & Adventure',
            'status' => 'Good',
            'max_usage_limit' => 150,
            'geographical_area' => 'Gear House',
            'proofs' => [
                UploadedFile::fake()->create('invoice_1.pdf', 120, 'application/pdf'),
                UploadedFile::fake()->image('photo_1.jpg'),
            ],
        ]);

        $createRes->assertStatus(200)->assertJsonPath('status', 'success');
        $eqId = $createRes->json('data.equipment_id');
        $this->assertCount(2, $createRes->json('data.proofs'));

        // Appending a 3rd file during edit preserves existing 2 files
        $editRes = $this->actingAs($this->admin)->post("/api/inventory/{$eqId}", [
            'name' => 'Multi-Proof Harness',
            'category' => 'High Rope & Adventure',
            'status' => 'Good',
            'max_usage_limit' => 150,
            'geographical_area' => 'Gear House',
            'proofs' => [
                UploadedFile::fake()->image('photo_2.png'),
            ],
        ]);

        $editRes->assertStatus(200)->assertJsonPath('status', 'success');
        $proofsAfterEdit = $editRes->json('data.proofs');
        $this->assertCount(3, $proofsAfterEdit);

        // Delete 1 specific proof cleanly
        $firstProofId = $proofsAfterEdit[0]['proof_id'];
        $delRes = $this->actingAs($this->admin)->deleteJson("/api/inventory/{$eqId}/proofs/{$firstProofId}");
        $delRes->assertStatus(200)->assertJsonPath('status', 'success');
        $this->assertCount(2, $delRes->json('data.proofs'));
    }

    public function test_borang_program_multi_qr_batch_usage_and_separated_usage_report(): void
    {
        $this->seed(EquipmentSeeder::class);

        $setA = DB::table('equipment')->where('name', 'like', 'SET A - %')->first();
        $kayak = DB::table('equipment')->where('name', 'Kayak #01')->first();
        $this->assertNotNull($setA);
        $this->assertNotNull($kayak);

        // Unauthenticated guest is redirected from /usage-history to /
        $this->get('/usage-history')->assertRedirect('/');

        // QR scanner view renders Bahagian A & C form inputs
        $this->actingAs($this->staff)
            ->get('/qr-scanner')
            ->assertStatus(200)
            ->assertSee('Bahagian A : Maklumat Program')
            ->assertSee('Bahagian C : Jadual Aktiviti Program')
            ->assertSee('progAgencyName')
            ->assertSee('progSchedule');

        // Lookup QR token API works for scanner queue
        $this->actingAs($this->staff)
            ->getJson('/api/qr/equipment/'.$setA->qr_token)
            ->assertStatus(200)
            ->assertJsonPath('data.group_size', 10);

        // Validation rejects batch usage without Bahagian A/C program info
        $this->actingAs($this->staff)
            ->postJson('/api/qr/batch-usage', [
                'items' => [['qr_token' => $setA->qr_token, 'added_usage' => 1]],
            ])
            ->assertStatus(422);

        // Batch scan logs SET A (10 pairs) + Kayak #01 (1 unit) together under one Borang A1 program
        $batchRes = $this->actingAs($this->staff)->postJson('/api/qr/batch-usage', [
            'agency_name' => 'SMK Tanjung Malim',
            'program_name' => 'Kem Kepimpinan High Rope',
            'activity_date' => '2026-12-30',
            'participant_count' => 35,
            'activity_schedule' => '09:00 AM High Rope, 02:30 PM Kayak',
            'items' => [
                ['qr_token' => $setA->qr_token, 'added_usage' => 1],
                ['qr_token' => $kayak->qr_token, 'added_usage' => 1],
            ],
        ]);

        $batchRes->assertStatus(200)
            ->assertJsonPath('status', 'success')
            ->assertJsonPath('logged_count', 2)
            ->assertJsonPath('total_units', 11);

        // Also log 1 manual usage with an explicit date
        $this->actingAs($this->staff)->postJson("/api/inventory/{$kayak->equipment_id}/usage", [
            'added_usage' => 2,
            'activity_date' => '2026-12-29',
        ])->assertStatus(200);

        // Usage history button on /equipment-usage links to dedicated /usage-history page
        $this->actingAs($this->staff)
            ->get('/equipment-usage')
            ->assertStatus(200)
            ->assertSee('href="/usage-history"', false)
            ->assertSee('Usage History')
            ->assertDontSee('id="usageHistoryTableBody"', false);

        $this->actingAs($this->staff)
            ->get('/usage-history')
            ->assertStatus(200)
            ->assertSee('QR &amp; Manual Usage History', false)
            ->assertSee('id="usageHistoryTableBody"', false);

        // Usage history API returns all 3 dated logs
        $this->actingAs($this->staff)
            ->getJson('/api/usage-logs')
            ->assertStatus(200)
            ->assertJsonCount(3, 'data');

        // Separate Admin Usage Report API & printable PDF enforce Admin-only RBAC and summarize dates/units
        $this->actingAs($this->staff)->getJson('/api/usage-report-summary')->assertStatus(403);
        $this->actingAs($this->tech)->get('/api/generate-usage-report')->assertStatus(403);

        $this->actingAs($this->admin)
            ->getJson('/api/usage-report-summary?start_date=2026-12-29&end_date=2026-12-30')
            ->assertStatus(200)
            ->assertJsonPath('data.summary.total_logs', 3)
            ->assertJsonPath('data.summary.total_cycles', 4)
            ->assertJsonPath('data.summary.total_units_deployed', 13)
            ->assertJsonPath('data.summary.unique_programs', 1)
            ->assertJsonPath('data.logged_by_options.0', 'staff@aurorasystem.com')
            ->assertJsonPath('data.logged_by_breakdown.0.name', 'staff@aurorasystem.com')
            ->assertJsonPath('data.logged_by_breakdown.0.role', 'Staff')
            ->assertJsonPath('data.logs.0.logged_by_name', 'staff@aurorasystem.com')
            ->assertJsonPath('data.logs.0.logged_by_role', 'Staff');

        $this->actingAs($this->admin)
            ->getJson('/api/usage-report-summary?start_date=2026-12-29&end_date=2026-12-30&logged_by=admin@aurorasystem.com')
            ->assertStatus(200)
            ->assertJsonPath('data.summary.total_logs', 0);

        $this->actingAs($this->admin)
            ->get('/api/generate-usage-report?start_date=2026-12-29&end_date=2026-12-30')
            ->assertStatus(200)
            ->assertSee('Kem Kepimpinan High Rope')
            ->assertSee('SMK Tanjung Malim')
            ->assertSee('SET A - Kong Seat Harness')
            ->assertSee('staff@aurorasystem.com')
            ->assertSee('(Staff)')
            ->assertDontSee('unit(s)');
    }
}
