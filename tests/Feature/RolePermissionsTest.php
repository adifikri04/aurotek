<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class RolePermissionsTest extends TestCase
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
            'name' => 'Kayak #01',
            'category' => 'Water Sports',
            'status' => 'Good',
            'usage_count' => 10,
            'max_usage_limit' => 100,
            'geographical_area' => 'Lake Dock',
        ]);

        DB::table('maintenance_requests')->insert([
            'request_id' => 1,
            'equipment_id' => 1,
            'submitted_by' => 2,
            'description' => 'Paddle strap worn',
            'priority' => 'Medium',
            'status' => 'Pending',
            'created_at' => now(),
        ]);
    }

    public function test_only_admin_can_export_or_view_reports(): void
    {
        $admin = User::findOrFail(1);
        $staff = User::findOrFail(2);
        $technician = User::findOrFail(3);

        // Admin sees report buttons/links and can access report endpoints
        $this->actingAs($admin)
            ->get('/manage-requests')
            ->assertStatus(200)
            ->assertSee('Export Report')
            ->assertSee('href="/monthly-report"', false);

        $this->actingAs($admin)
            ->get('/maintenance-history')
            ->assertStatus(200)
            ->assertSee('Print Logs');

        $this->actingAs($admin)->get('/monthly-report')->assertStatus(200);
        $this->actingAs($admin)->get('/api/report-summary')->assertStatus(200);
        $this->actingAs($admin)->get('/api/generate-monthly-report')->assertStatus(200);

        // Staff and Technician cannot see or access any report export
        foreach ([$staff, $technician] as $nonAdmin) {
            $this->actingAs($nonAdmin)
                ->get('/manage-requests')
                ->assertStatus(200)
                ->assertDontSee('Export Report')
                ->assertDontSee('href="/monthly-report"', false);

            $this->actingAs($nonAdmin)
                ->get('/maintenance-history')
                ->assertStatus(200)
                ->assertDontSee('Print Logs');

            $this->actingAs($nonAdmin)->get('/monthly-report')->assertRedirect('/');
            $this->actingAs($nonAdmin)->get('/api/report-summary')->assertStatus(403);
            $this->actingAs($nonAdmin)->get('/api/generate-monthly-report')->assertStatus(403);
        }
    }

    public function test_only_technician_has_maintain_access(): void
    {
        $admin = User::findOrFail(1);
        $staff = User::findOrFail(2);
        $technician = User::findOrFail(3);

        // Technician sees Maintain modal/column and can update request status
        $this->actingAs($technician)
            ->get('/manage-requests')
            ->assertStatus(200)
            ->assertSee('id="maintainRequestModal"', false)
            ->assertSee('<meta name="user-role" content="technician">', false);

        $this->actingAs($technician)
            ->putJson('/api/requests/1/status', ['status' => 'In Progress'])
            ->assertStatus(200)
            ->assertJsonPath('status', 'success');

        // Staff and Admin do not see Maintain modal/column and cannot update request status
        foreach ([$staff, $admin] as $nonTech) {
            $this->actingAs($nonTech)
                ->get('/manage-requests')
                ->assertStatus(200)
                ->assertDontSee('id="maintainRequestModal"', false)
                ->assertDontSee('<th class="px-6 py-4 text-right">Actions</th>', false);

            $this->actingAs($nonTech)
                ->putJson('/api/requests/1/status', ['status' => 'Completed'])
                ->assertStatus(403)
                ->assertJsonPath('status', 'error');
        }
    }

    public function test_only_admin_and_staff_can_add_equipment(): void
    {
        $admin = User::findOrFail(1);
        $staff = User::findOrFail(2);
        $technician = User::findOrFail(3);

        // Admin and Staff see + Add Equipment and can create equipment
        foreach ([$admin, $staff] as $allowedUser) {
            $this->actingAs($allowedUser)
                ->get('/equipment-inventory')
                ->assertStatus(200)
                ->assertSee('Add Equipment');

            $this->actingAs($allowedUser)
                ->postJson('/api/inventory', [
                    'name' => 'Helmet '.strtolower($allowedUser->role),
                    'category' => 'Safety & Rescue',
                    'status' => 'Good',
                    'max_usage_limit' => 50,
                    'geographical_area' => 'Zone A',
                ])
                ->assertStatus(200)
                ->assertJsonPath('status', 'success');
        }

        // Technician does not see + Add Equipment and cannot POST /api/inventory
        $this->actingAs($technician)
            ->get('/equipment-inventory')
            ->assertStatus(200)
            ->assertDontSee('Add Equipment');

        $this->actingAs($technician)
            ->postJson('/api/inventory', [
                'name' => 'Unauthorized Item',
                'category' => 'Safety & Rescue',
                'status' => 'Good',
                'max_usage_limit' => 50,
                'geographical_area' => 'Zone A',
            ])
            ->assertStatus(403)
            ->assertJsonPath('status', 'error');
    }

    public function test_staff_account_logging_in_as_technician_uses_technician_permissions(): void
    {
        // Matches AuthController rule where a DB Staff account can log in under the Technician workspace role
        $this->postJson('/api/login', [
            'email' => 'staff@aurorasystem.com',
            'password' => 'password123',
            'role' => 'technician',
        ])->assertStatus(200)->assertJsonPath('redirect', 'technician');

        $this->get('/equipment-inventory')
            ->assertStatus(200)
            ->assertDontSee('Add Equipment')
            ->assertSee('<meta name="user-role" content="technician">', false);

        $this->postJson('/api/inventory', [
            'name' => 'Blocked For Tech Login',
            'category' => 'Electrical',
            'status' => 'Good',
            'max_usage_limit' => 10,
        ])->assertStatus(403);

        $this->get('/manage-requests')
            ->assertStatus(200)
            ->assertSee('id="maintainRequestModal"', false)
            ->assertDontSee('Export Report');

        $this->putJson('/api/requests/1/status', ['status' => 'In Progress'])
            ->assertStatus(200);
    }

    public function test_admin_dashboard_does_not_render_map_widget(): void
    {
        $admin = User::findOrFail(1);

        $this->actingAs($admin)
            ->get('/admin')
            ->assertStatus(200)
            ->assertDontSee('Active Incident Locations')
            ->assertDontSee('Live geo-spatial monitoring')
            ->assertSee('System Integrity');
    }
}
