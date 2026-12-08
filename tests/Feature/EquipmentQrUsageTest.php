<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class EquipmentQrUsageTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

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
            'equipment_id' => 1,
            'name' => 'Safety Helmet (High Rope)',
            'category' => 'High Rope & Adventure',
            'serial_number' => 'HLM-001',
            'size' => 'M',
            'qr_token' => 'tok_helmet_001',
            'status' => 'Good',
            'usage_count' => 8,
            'max_usage_limit' => 10,
            'geographical_area' => 'Adventure Park Gear House',
        ]);
    }

    public function test_unauthenticated_qr_scan_redirects_to_login_and_returns_after_login(): void
    {
        $this->get('/qr/equipment/tok_helmet_001')
            ->assertRedirect('/');

        $this->postJson('/api/login', [
            'email' => 'staff@aurorasystem.com',
            'password' => 'password123',
            'role' => 'staff',
        ])
            ->assertStatus(200)
            ->assertJsonPath('status', 'success')
            ->assertJsonPath('redirect_url', url('/qr/equipment/tok_helmet_001'));
    }

    public function test_staff_can_scan_and_log_usage_via_qr_and_trigger_maintenance_alert(): void
    {
        $staff = User::findOrFail(2);

        $this->actingAs($staff)
            ->get('/qr/equipment/tok_helmet_001')
            ->assertStatus(200)
            ->assertSee('Safety Helmet (High Rope)')
            ->assertSee('No. Siri: HLM-001')
            ->assertSee('Size: M')
            ->assertSee('8 / 10');

        // First QR tap: +1 use (9 / 10, no alert yet)
        $this->actingAs($staff)
            ->postJson('/api/qr/equipment/tok_helmet_001/usage', ['added_usage' => 1])
            ->assertStatus(200)
            ->assertJsonPath('status', 'success')
            ->assertJsonPath('alert', false)
            ->assertJsonPath('data.usage_count', 9);

        // Second QR tap: +1 use (10 / 10, triggers Maintenance Required + auto-ticket)
        $this->actingAs($staff)
            ->postJson('/api/qr/equipment/tok_helmet_001/usage', ['added_usage' => 1])
            ->assertStatus(200)
            ->assertJsonPath('status', 'success')
            ->assertJsonPath('alert', true)
            ->assertJsonPath('data.usage_count', 10)
            ->assertJsonPath('data.status', 'Maintenance Required');

        $this->assertDatabaseHas('maintenance_requests', [
            'equipment_id' => 1,
            'status' => 'Pending',
        ]);

        // Manual usage logging still works unchanged
        $this->actingAs($staff)
            ->postJson('/api/inventory/1/usage', ['added_usage' => 1])
            ->assertStatus(200)
            ->assertJsonPath('status', 'success');

        $this->assertDatabaseHas('equipment', [
            'equipment_id' => 1,
            'usage_count' => 11,
        ]);
    }

    public function test_adding_equipment_with_serial_and_size_generates_unique_qr_token(): void
    {
        $staff = User::findOrFail(2);

        $res = $this->actingAs($staff)->postJson('/api/inventory', [
            'name' => 'Safety Harness (Adventure)',
            'category' => 'High Rope & Adventure',
            'serial_number' => 'HRN-015',
            'size' => 'L',
            'status' => 'Good',
            'max_usage_limit' => 200,
            'geographical_area' => 'Adventure Park Gear House',
        ]);

        $res->assertStatus(200)
            ->assertJsonPath('status', 'success')
            ->assertJsonPath('data.serial_number', 'HRN-015')
            ->assertJsonPath('data.size', 'L');

        $qrToken = $res->json('data.qr_token');
        $this->assertNotEmpty($qrToken);

        $this->actingAs($staff)
            ->get('/equipment-qr-tags')
            ->assertStatus(200)
            ->assertSee('HLM-001')
            ->assertSee('HRN-015')
            ->assertSee('/qr/equipment/'.$qrToken, false);

        $this->actingAs($staff)
            ->get('/qr-scanner')
            ->assertStatus(200)
            ->assertSee('Scan Equipment QR');
    }

    public function test_only_admin_and_staff_have_inventory_qr_button_and_serial_column(): void
    {
        $admin = User::findOrFail(1);
        $staff = User::findOrFail(2);
        $technician = User::findOrFail(3);

        foreach ([$admin, $staff] as $allowedUser) {
            $this->actingAs($allowedUser)
                ->get('/equipment-inventory')
                ->assertStatus(200)
                ->assertSeeInOrder(['Name & Category', 'Serial No.', 'Condition'], false)
                ->assertSee('Print QR Tags')
                ->assertSee('id="qrModal"', false);

            $this->actingAs($allowedUser)
                ->get('/equipment-qr-tags')
                ->assertStatus(200);
        }

        $this->actingAs($technician)
            ->get('/equipment-inventory')
            ->assertStatus(200)
            ->assertSeeInOrder(['Name & Category', 'Serial No.', 'Condition'], false)
            ->assertDontSee('Print QR Tags')
            ->assertDontSee('id="qrModal"', false)
            ->assertSee('<meta name="user-role" content="technician">', false);

        $this->actingAs($technician)
            ->get('/equipment-qr-tags')
            ->assertRedirect('/');
    }
}
