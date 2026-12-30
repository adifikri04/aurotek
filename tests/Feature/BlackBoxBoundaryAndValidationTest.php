<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class BlackBoxBoundaryAndValidationTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Schema::dropAllTables();

        Schema::create('users', function (Blueprint $table): void {
            $table->increments('user_id');
            $table->string('username')->unique();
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
                'password_hash' => Hash::make('password123'),
                'role' => 'Admin',
            ],
            [
                'user_id' => 2,
                'username' => 'staff@aurorasystem.com',
                'password_hash' => Hash::make('password123'),
                'role' => 'Staff',
            ],
            [
                'user_id' => 3,
                'username' => 'tech@aurorasystem.com',
                'password_hash' => Hash::make('password123'),
                'role' => 'Technician',
            ],
        ]);

        DB::table('equipment')->insert([
            'equipment_id' => 1,
            'name' => 'Seat Harness - Rock Empire (Blue)',
            'category' => 'High Rope & Adventure',
            'serial_number' => '25361/605',
            'size' => 'Free Size',
            'qr_token' => 'tok_bb_001',
            'status' => 'Good',
            'usage_count' => 8,
            'max_usage_limit' => 10,
            'geographical_area' => 'Adventure Park Gear House',
        ]);
    }

    public function test_auth_equivalence_partitions_handle_valid_and_invalid_credentials(): void
    {
        // Invalid empty fields -> 422
        $this->postJson('/api/login', [])->assertStatus(422);

        // Wrong password
        $this->postJson('/api/login', [
            'email' => 'staff@aurorasystem.com',
            'password' => 'wrongpass',
            'role' => 'staff',
        ])->assertStatus(200)->assertJsonPath('status', 'error')->assertJsonPath('message', 'Invalid Email or Password.');

        // Unknown user
        $this->postJson('/api/login', [
            'email' => 'unknown@aurorasystem.com',
            'password' => 'password123',
            'role' => 'staff',
        ])->assertStatus(200)->assertJsonPath('status', 'error')->assertJsonPath('message', 'Invalid Email or Password.');

        // Role mismatch
        $this->postJson('/api/login', [
            'email' => 'staff@aurorasystem.com',
            'password' => 'password123',
            'role' => 'admin',
        ])->assertStatus(200)->assertJsonPath('status', 'error');

        // Valid login
        $this->postJson('/api/login', [
            'email' => 'tech@aurorasystem.com',
            'password' => 'password123',
            'role' => 'technician',
        ])->assertStatus(200)->assertJsonPath('status', 'success')->assertJsonPath('redirect', 'technician');
    }

    public function test_usage_threshold_and_increment_boundary_value_analysis(): void
    {
        $staff = User::findOrFail(2);

        // Invalid added_usage boundary: 0 and -1 -> 422
        $this->actingAs($staff)->postJson('/api/inventory/1/usage', ['added_usage' => 0])->assertStatus(422);
        $this->actingAs($staff)->postJson('/api/inventory/1/usage', ['added_usage' => -1])->assertStatus(422);

        // Below threshold boundary (8 + 1 = 9 < 10) -> stays Good, no alert
        $this->actingAs($staff)
            ->postJson('/api/inventory/1/usage', ['added_usage' => 1])
            ->assertStatus(200)
            ->assertJsonPath('alert', false);

        $this->assertDatabaseHas('equipment', ['equipment_id' => 1, 'usage_count' => 9, 'status' => 'Good']);
        $this->assertSame(0, DB::table('maintenance_requests')->count());

        // Exact boundary (9 + 1 = 10 == max_usage_limit) -> switches to Poor and auto-creates High Pending ticket
        $this->actingAs($staff)
            ->postJson('/api/inventory/1/usage', ['added_usage' => 1])
            ->assertStatus(200)
            ->assertJsonPath('alert', true);

        $this->assertDatabaseHas('equipment', ['equipment_id' => 1, 'usage_count' => 10, 'status' => 'Poor']);
        $this->assertSame(1, DB::table('maintenance_requests')->where('priority', 'High')->where('status', 'Pending')->count());

        // Above boundary (10 + 1 = 11 > 10) -> increments usage, stays Poor, does not duplicate auto-ticket
        $this->actingAs($staff)
            ->postJson('/api/inventory/1/usage', ['added_usage' => 1])
            ->assertStatus(200)
            ->assertJsonPath('alert', false);

        $this->assertDatabaseHas('equipment', ['equipment_id' => 1, 'usage_count' => 11, 'status' => 'Poor']);
        $this->assertSame(1, DB::table('maintenance_requests')->count());
    }

    public function test_equipment_and_user_validation_boundaries(): void
    {
        $admin = User::findOrFail(1);

        // Equipment max_usage_limit boundary: 0 invalid, 1 minimum valid
        $this->actingAs($admin)->postJson('/api/inventory', [
            'name' => 'Helmet - Test',
            'category' => 'High Rope & Adventure',
            'status' => 'Good',
            'max_usage_limit' => 0,
        ])->assertStatus(422);

        $this->actingAs($admin)->postJson('/api/inventory', [
            'name' => 'Helmet - Min Valid Limit',
            'category' => 'High Rope & Adventure',
            'status' => 'Good',
            'max_usage_limit' => 1,
        ])->assertStatus(200)->assertJsonPath('status', 'success');

        // User password length boundary: 5 invalid, 6 valid, duplicate username invalid
        $this->actingAs($admin)->postJson('/api/users', [
            'username' => 'newtech@aurorasystem.com',
            'password' => '12345',
            'role' => 'Technician',
        ])->assertStatus(422);

        $this->actingAs($admin)->postJson('/api/users', [
            'username' => 'newtech@aurorasystem.com',
            'password' => '123456',
            'role' => 'Technician',
        ])->assertStatus(200)->assertJsonPath('status', 'success');

        $this->actingAs($admin)->postJson('/api/users', [
            'username' => 'newtech@aurorasystem.com',
            'password' => '123456',
            'role' => 'Technician',
        ])->assertStatus(422);
    }

    public function test_request_and_inspection_file_size_mime_and_date_boundaries(): void
    {
        Storage::fake('public');

        $admin = User::findOrFail(1);
        $staff = User::findOrFail(2);
        $tech = User::findOrFail(3);

        // Request submission invalid partitions
        $this->postJson('/api/requests', ['equipment_id' => 1, 'description' => 'Unauth'])
            ->assertStatus(200)
            ->assertJsonPath('status', 'error');

        $this->actingAs($staff)->postJson('/api/requests', ['equipment_id' => 1, 'description' => ''])
            ->assertStatus(422);

        // Inspection year boundaries: 1999 & 2101 invalid; 2000 & 2100 valid
        $this->actingAs($admin)->postJson('/api/inspections', [
            'title' => 'Year Too Low',
            'inspector_organization' => 'DOSH',
            'inspection_year' => 1999,
            'inspection_date' => '2026-01-10',
            'status' => 'Passed',
        ])->assertStatus(422);

        $this->actingAs($admin)->postJson('/api/inspections', [
            'title' => 'Year Too High',
            'inspector_organization' => 'DOSH',
            'inspection_year' => 2101,
            'inspection_date' => '2026-01-10',
            'status' => 'Passed',
        ])->assertStatus(422);

        // Expiry date earlier than inspection date -> invalid
        $this->actingAs($admin)->postJson('/api/inspections', [
            'title' => 'Bad Expiry',
            'inspector_organization' => 'DOSH',
            'inspection_year' => 2026,
            'inspection_date' => '2026-05-10',
            'expiry_date' => '2026-05-09',
            'status' => 'Passed',
        ])->assertStatus(422);

        // Invalid MIME (.exe) and oversized file (10241 KB > 10 MB) -> 422
        $this->actingAs($admin)->postJson('/api/inspections', [
            'title' => 'Bad Mime',
            'inspector_organization' => 'DOSH',
            'inspection_year' => 2026,
            'inspection_date' => '2026-05-10',
            'status' => 'Passed',
            'certificate' => UploadedFile::fake()->create('malware.exe', 100, 'application/octet-stream'),
        ])->assertStatus(422);

        $this->actingAs($admin)->postJson('/api/inspections', [
            'title' => 'Too Large Cert',
            'inspector_organization' => 'DOSH',
            'inspection_year' => 2026,
            'inspection_date' => '2026-05-10',
            'status' => 'Passed',
            'certificate' => UploadedFile::fake()->create('oversized.pdf', 10241, 'application/pdf'),
        ])->assertStatus(422);

        // Exact boundary 10240 KB (10 MB) PDF + expiry_date == inspection_date + boundary year 2000 -> accepted
        $this->actingAs($admin)->postJson('/api/inspections', [
            'title' => 'Exact Boundary Cert',
            'inspector_organization' => 'DOSH Malaysia',
            'inspection_year' => 2000,
            'inspection_date' => '2026-05-10',
            'expiry_date' => '2026-05-10',
            'status' => 'Passed',
            'certificate' => UploadedFile::fake()->create('exact_10mb.pdf', 10240, 'application/pdf'),
        ])->assertStatus(200)->assertJsonPath('status', 'success');

        // Technician repair proof oversized -> 422; valid 10 MB -> 200
        DB::table('maintenance_requests')->insert([
            'request_id' => 1,
            'equipment_id' => 1,
            'submitted_by' => 2,
            'description' => 'Carabiner gate check',
            'priority' => 'High',
            'status' => 'Pending',
            'created_at' => now(),
        ]);

        $this->actingAs($tech)->post('/api/requests/1/status', [
            'status' => 'Completed',
            'proof' => UploadedFile::fake()->create('big_repair.pdf', 10241, 'application/pdf'),
        ], ['Accept' => 'application/json'])->assertStatus(422);

        $this->actingAs($tech)->post('/api/requests/1/status', [
            'status' => 'Completed',
            'technician_notes' => 'Cleaned and lubricated gate.',
            'proof' => UploadedFile::fake()->create('ok_repair.pdf', 10240, 'application/pdf'),
        ], ['Accept' => 'application/json'])->assertStatus(200)->assertJsonPath('status', 'success');
    }
}
