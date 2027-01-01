<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\EquipmentSeeder;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class NotificationsAndDashboardsTest extends TestCase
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
            $table->integer('group_size')->default(1);
            $table->text('group_items')->nullable();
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

        $migration = require database_path('migrations/2026_12_22_152521_create_notifications_table.php');
        $migration->up();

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
                'username' => 'tech1@aurorasystem.com',
                'password_hash' => 'password123',
                'role' => 'Technician',
            ],
            [
                'user_id' => 4,
                'username' => 'tech2@aurorasystem.com',
                'password_hash' => 'password123',
                'role' => 'Technician',
            ],
        ]);

        DB::table('equipment')->insert([
            [
                'equipment_id' => 1,
                'name' => 'Kayak #01',
                'category' => 'Water Sports',
                'qr_token' => 'tok_kayak_01',
                'status' => 'Good',
                'usage_count' => 9,
                'max_usage_limit' => 10,
                'geographical_area' => 'Lake Dock',
            ],
            [
                'equipment_id' => 2,
                'name' => 'ATV #02',
                'category' => 'ATV Equipment',
                'qr_token' => 'tok_atv_02',
                'status' => 'Good',
                'usage_count' => 18,
                'max_usage_limit' => 20,
                'geographical_area' => 'ATV Track',
            ],
        ]);
    }

    public function test_usage_limit_exceeded_notifies_all_technicians_and_admin(): void
    {
        $admin = User::findOrFail(1);
        $staff = User::findOrFail(2);
        $tech1 = User::findOrFail(3);
        $tech2 = User::findOrFail(4);

        // Staff logs manual usage pushing Kayak #01 past its limit (9 + 1 >= 10)
        $this->actingAs($staff)
            ->postJson('/api/inventory/1/usage', ['added_usage' => 1])
            ->assertStatus(200)
            ->assertJsonPath('alert', true);

        // Admin and both Technicians receive unread usage_limit notification
        foreach ([$admin, $tech1, $tech2] as $recipient) {
            $this->actingAs($recipient)
                ->getJson('/api/notifications')
                ->assertStatus(200)
                ->assertJsonPath('unread_count', 1)
                ->assertJsonPath('data.0.type', 'usage_limit')
                ->assertJsonPath('data.0.severity', 'critical');
        }

        // Staff does not receive technician/admin usage_limit alert
        $this->actingAs($staff)
            ->getJson('/api/notifications')
            ->assertStatus(200)
            ->assertJsonPath('unread_count', 0);

        // QR usage exceeding limit also triggers notifications for Admin + all Technicians
        $this->actingAs($staff)
            ->postJson('/api/qr/equipment/tok_atv_02/usage', ['added_usage' => 3])
            ->assertStatus(200)
            ->assertJsonPath('alert', true);

        $this->actingAs($admin)
            ->getJson('/api/notifications/unread-count')
            ->assertStatus(200)
            ->assertJsonPath('unread_count', 2);

        $this->actingAs($tech2)
            ->getJson('/api/notifications/unread-count')
            ->assertStatus(200)
            ->assertJsonPath('unread_count', 2);
    }

    public function test_request_submission_and_completion_notifications_and_read_isolation(): void
    {
        $admin = User::findOrFail(1);
        $staff = User::findOrFail(2);
        $tech1 = User::findOrFail(3);

        // Staff submits Critical request -> notifies Admin, Tech1, Tech2
        $this->actingAs($staff)
            ->postJson('/api/requests', [
                'equipment_id' => 1,
                'description' => 'Crack in kayak hull',
                'priority' => 'Critical',
            ])
            ->assertStatus(200)
            ->assertJsonPath('status', 'success');

        $requestId = (int) DB::table('maintenance_requests')->orderByDesc('request_id')->value('request_id');

        $this->actingAs($tech1)
            ->getJson('/api/notifications')
            ->assertStatus(200)
            ->assertJsonPath('unread_count', 1)
            ->assertJsonPath('data.0.type', 'request_submitted')
            ->assertJsonPath('data.0.severity', 'critical');

        // Technician completes the request -> notifies Admin and the Staff submitter
        $this->actingAs($tech1)
            ->postJson("/api/requests/{$requestId}/status", [
                'status' => 'Completed',
                'priority' => 'Critical',
                'technician_notes' => 'Patched hull and tested.',
            ])
            ->assertStatus(200)
            ->assertJsonPath('status', 'success');

        // Staff now has 1 unread completion notification
        $staffNotis = $this->actingAs($staff)
            ->getJson('/api/notifications')
            ->assertStatus(200)
            ->assertJsonPath('unread_count', 1)
            ->assertJsonPath('data.0.type', 'request_updated')
            ->assertJsonPath('data.0.severity', 'success');

        $staffNotiId = $staffNotis->json('data.0.notification_id');

        // Admin received BOTH request_submitted and request_updated (2 unread)
        $this->actingAs($admin)
            ->getJson('/api/notifications')
            ->assertStatus(200)
            ->assertJsonPath('unread_count', 2);

        // Tech1 cannot mark Staff's notification as read
        $this->actingAs($tech1)
            ->postJson("/api/notifications/{$staffNotiId}/read")
            ->assertStatus(404);

        // Staff marks own notification as read; Admin's unread count remains untouched
        $this->actingAs($staff)
            ->postJson("/api/notifications/{$staffNotiId}/read")
            ->assertStatus(200)
            ->assertJsonPath('unread_count', 0);

        $this->actingAs($admin)
            ->getJson('/api/notifications/unread-count')
            ->assertStatus(200)
            ->assertJsonPath('unread_count', 2);

        // Admin marks all read
        $this->actingAs($admin)
            ->postJson('/api/notifications/read-all')
            ->assertStatus(200)
            ->assertJsonPath('unread_count', 0);
    }

    public function test_staff_receives_notification_when_their_usage_log_ticket_is_updated_or_completed(): void
    {
        $admin = User::findOrFail(1);
        $staff = User::findOrFail(2);
        $tech1 = User::findOrFail(3);

        DB::table('users')->insert([
            'user_id' => 5,
            'username' => 'otherstaff@aurorasystem.com',
            'password_hash' => 'password123',
            'role' => 'Staff',
        ]);
        $otherStaff = User::findOrFail(5);

        // Staff logs usage exceeding Kayak #01 limit -> Tech + Admin get usage_limit noti
        $this->actingAs($staff)
            ->postJson('/api/inventory/1/usage', ['added_usage' => 1])
            ->assertStatus(200)
            ->assertJsonPath('alert', true);

        $usageRequestId = (int) DB::table('maintenance_requests')->orderByDesc('request_id')->value('request_id');

        // Technician updates and completes the usage-triggered maintenance ticket
        $this->actingAs($tech1)
            ->postJson("/api/requests/{$usageRequestId}/status", [
                'status' => 'Completed',
                'technician_notes' => 'Serviced kayak after usage threshold.',
            ])
            ->assertStatus(200);

        $this->assertDatabaseHas('equipment', [
            'equipment_id' => 1,
            'status' => 'Good',
            'usage_count' => 0,
        ]);

        // The Staff user who logged the usage receives the completion notification
        $this->actingAs($staff)
            ->getJson('/api/notifications')
            ->assertStatus(200)
            ->assertJsonPath('unread_count', 1)
            ->assertJsonPath('data.0.type', 'request_updated')
            ->assertJsonPath('data.0.severity', 'success')
            ->assertJsonPath('data.0.request_id', $usageRequestId);

        // Other Staff member who did not log the usage does not receive it
        $this->actingAs($otherStaff)
            ->getJson('/api/notifications')
            ->assertStatus(200)
            ->assertJsonPath('unread_count', 0);

        // Admin receives both the initial usage_limit alert and the completion update
        $this->actingAs($admin)
            ->getJson('/api/notifications')
            ->assertStatus(200)
            ->assertJsonPath('unread_count', 2);
    }

    public function test_admin_can_access_notification_center_and_send_global_broadcast(): void
    {
        $admin = User::findOrFail(1);
        $staff = User::findOrFail(2);
        $tech1 = User::findOrFail(3);

        // Unauthenticated users are redirected
        $this->get('/notification-center')->assertRedirect('/');

        // Admin, Staff, and Technician can access /notification-center
        foreach ([$admin, $staff, $tech1] as $user) {
            $this->actingAs($user)
                ->get('/notification-center')
                ->assertStatus(200)
                ->assertSee('Notification Center')
                ->assertSee('id="notificationsContainer"', false);
        }

        // Non-admins cannot broadcast
        $this->actingAs($staff)
            ->postJson('/api/notifications/broadcast', [
                'title' => 'Unauthorized',
                'message' => 'Should fail',
            ])
            ->assertStatus(403);

        // Admin sends global broadcast -> all 4 users receive it
        $this->actingAs($admin)
            ->postJson('/api/notifications/broadcast', [
                'title' => 'Park Safety Briefing',
                'message' => 'All staff meet at 8 AM.',
                'severity' => 'warning',
            ])
            ->assertStatus(200)
            ->assertJsonPath('recipients', 4);

        $this->actingAs($staff)
            ->getJson('/api/notifications')
            ->assertStatus(200)
            ->assertJsonPath('data.0.type', 'broadcast')
            ->assertJsonPath('data.0.title', 'Park Safety Briefing');
    }

    public function test_all_three_dashboards_render_live_data_without_static_placeholders(): void
    {
        $admin = User::findOrFail(1);
        $staff = User::findOrFail(2);
        $tech1 = User::findOrFail(3);

        DB::table('maintenance_requests')->insert([
            'request_id' => 10,
            'equipment_id' => 1,
            'submitted_by' => 2,
            'description' => 'Live broken paddle clip',
            'priority' => 'High',
            'status' => 'Pending',
            'created_at' => now(),
        ]);

        // Admin dashboard shows live data & functional links, not static Server Room 1 or top search/gear
        $this->actingAs($admin)
            ->get('/admin')
            ->assertStatus(200)
            ->assertSee('System Integrity')
            ->assertSee('REQ-0010')
            ->assertSee('Kayak #01')
            ->assertSee('2 Assets')
            ->assertDontSee('Server Room 1')
            ->assertDontSee('1,284')
            ->assertDontSee('Search system...')
            ->assertDontSee('User Settings Panel');

        // Staff dashboard shows logged-in user and live request, not Sarah Jenkins or top search/gear
        $this->actingAs($staff)
            ->get('/staff')
            ->assertStatus(200)
            ->assertSee('staff@aurorasystem.com')
            ->assertSee('REQ-0010')
            ->assertSee('Live broken paddle clip')
            ->assertSee('2 / 2 ready', false)
            ->assertSee('id="staffSortOrder"', false)
            ->assertDontSee('Sarah Jenkins')
            ->assertDontSee('Oct 24, 2023')
            ->assertDontSee('HVAC Unit Noise - North Wing 4B')
            ->assertDontSee('Search system...')
            ->assertDontSee('User Settings Panel');

        // Manage requests page renders sort and status filter controls
        $this->actingAs($staff)
            ->get('/manage-requests')
            ->assertStatus(200)
            ->assertSee('id="mreqStatusFilter"', false)
            ->assertSee('id="mreqSortOrder"', false);

        // Maintenance history and notification center render sort by time controls
        $this->actingAs($staff)
            ->get('/maintenance-history')
            ->assertStatus(200)
            ->assertSee('id="historySortOrder"', false);

        $this->actingAs($staff)
            ->get('/notification-center')
            ->assertStatus(200)
            ->assertSee('id="notiSortOrder"', false);

        // Equipment inventory renders search, category, condition, and sort controls
        $this->actingAs($staff)
            ->get('/equipment-inventory')
            ->assertStatus(200)
            ->assertSee('id="inventorySearchInput"', false)
            ->assertSee('id="invCategoryFilter"', false)
            ->assertSee('id="invStatusFilter"', false)
            ->assertSee('id="invSortOrder"', false);

        // Login page and main layout render the Aurotek logo as favicon
        $this->get('/')
            ->assertStatus(200)
            ->assertSee('<link rel="icon" type="image/png"', false)
            ->assertSee('assets/images/favicon.png', false);

        // Technician dashboard shows dynamic equipment count (2 Tracked), Waiting for Parts filter, and no top search/gear
        $this->actingAs($tech1)
            ->get('/technician')
            ->assertStatus(200)
            ->assertSee('<link rel="icon" type="image/png"', false)
            ->assertSee('assets/images/favicon.png', false)
            ->assertSee('2 Tracked')
            ->assertSee('data-filter="waiting_for_parts"', false)
            ->assertDontSee('77 Tracked')
            ->assertDontSee('Search system...')
            ->assertDontSee('User Settings Panel');
    }

    public function test_equipment_seeder_seeds_real_aurora_inventory_idempotently(): void
    {
        DB::table('equipment')->delete();

        $this->seed(EquipmentSeeder::class);
        $this->seed(EquipmentSeeder::class);

        $this->assertSame(271, DB::table('equipment')->count());
        $this->assertSame(30, DB::table('equipment')->where('name', 'like', 'Kayak #%')->count());
        $this->assertSame(10, DB::table('equipment')->where('name', 'like', 'All-Terrain Vehicle (ATV)%')->count());
        $this->assertSame(4, DB::table('equipment')->where('group_size', 10)->count());
        $this->assertSame(70, DB::table('equipment')->where('status', 'Poor')->count());
        $this->assertSame(201, DB::table('equipment')->where('status', 'Good')->count());
    }

    public function test_staff_login_and_manage_requests_stay_isolated_from_prior_admin_session(): void
    {
        // Unauthenticated users cannot open dashboards or manage-requests
        $this->get('/staff')->assertRedirect('/');
        $this->get('/admin')->assertRedirect('/');
        $this->get('/manage-requests')->assertRedirect('/');

        // Log in as Admin first, then log out via /logout
        $this->postJson('/api/login', [
            'email' => 'admin@aurorasystem.com',
            'password' => 'password123',
            'role' => 'admin',
        ])->assertStatus(200)->assertJsonPath('redirect', 'admin');

        $this->get('/logout')->assertRedirect('/');
        $this->get('/admin')->assertRedirect('/');

        // Log in as Staff (even right after Admin) -> /staff and /manage-requests stay on staff account
        $this->postJson('/api/login', [
            'email' => 'staff@aurorasystem.com',
            'password' => 'password123',
            'role' => 'staff',
        ])->assertStatus(200)->assertJsonPath('redirect', 'staff');

        $this->get('/admin')->assertRedirect('/staff');

        $this->get('/staff')
            ->assertStatus(200)
            ->assertSee('staff@aurorasystem.com')
            ->assertSee('<meta name="user-role" content="staff">', false)
            ->assertSee('href="/logout"', false);

        $this->get('/manage-requests')
            ->assertStatus(200)
            ->assertSee('staff@aurorasystem.com')
            ->assertSee('<meta name="user-role" content="staff">', false)
            ->assertSee('href="/staff"', false)
            ->assertDontSee('admin@aurorasystem.com')
            ->assertDontSee('Export Report')
            ->assertDontSee('href="/user-management"', false);
    }
}
