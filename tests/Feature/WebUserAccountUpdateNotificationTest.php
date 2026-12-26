<?php

namespace Tests\Feature;

use App\Services\WebUserAdminNotificationService;
use App\User;
use App\WebUserAdminNotification;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class WebUserAccountUpdateNotificationTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        foreach ([
            'web_user_admin_notifications',
            'users',
            'web_user_subscription',
            'web_personal_details',
            'web_business_details',
            'web_user_attachment',
            'category',
            'roles',
            'chatStatus',
            'modules',
        ] as $table) {
            Schema::dropIfExists($table);
        }

        Schema::create('users', function ($t) {
            $t->increments('id');
            $t->string('name')->nullable();
            $t->string('email')->nullable();
            $t->string('password')->nullable();
            $t->integer('role')->nullable();
            $t->string('phone')->nullable();
            $t->string('mobile')->nullable();
            $t->string('user_from')->nullable();
            $t->tinyInteger('userType')->nullable();
            $t->string('api_token')->nullable();
            $t->integer('is_viewed_by_admin')->default(0);
            $t->integer('is_active_by_admin')->default(0);
            $t->unsignedTinyInteger('is_deactivated')->default(0);
            $t->text('has_validation')->nullable();
            $t->text('user_token')->nullable();
            $t->text('message')->nullable();
            $t->date('expired_on')->nullable();
            $t->timestamp('created_at')->nullable();
            $t->timestamp('updated_at')->nullable();
            $t->rememberToken()->nullable();
        });
        Schema::create('web_user_subscription', function ($t) {
            $t->increments('id');
            $t->unsignedInteger('user_id')->nullable();
            $t->unsignedInteger('plan_id')->nullable();
            $t->string('subscription_type')->nullable();
            $t->string('period_start')->nullable();
            $t->string('period_end')->nullable();
            $t->string('status')->nullable();
            $t->string('amount')->nullable();
            $t->timestamps();
        });
        Schema::create('web_personal_details', function ($t) {
            $t->increments('id');
            $t->unsignedInteger('user_id')->nullable();
            $t->string('firstname')->nullable();
            $t->string('lastname')->nullable();
            $t->string('email')->nullable();
            $t->timestamps();
        });
        Schema::create('web_business_details', function ($t) {
            $t->increments('id');
            $t->unsignedInteger('user_id')->nullable();
            $t->string('company_name')->nullable();
            $t->string('selected_category')->nullable();
            $t->integer('is_sntc_recommended')->nullable();
            $t->integer('is_active_listing')->nullable();
            $t->timestamps();
        });
        Schema::create('web_user_attachment', function ($t) {
            $t->increments('id');
            $t->unsignedInteger('user_id')->nullable();
            $t->string('panCard')->nullable();
            $t->string('farmer_file')->nullable();
            $t->string('gst_fssai')->nullable();
            $t->string('gstCard')->nullable();
            $t->string('fssaiCard')->nullable();
            $t->timestamps();
        });
        Schema::create('web_user_admin_notifications', function ($t) {
            $t->increments('id');
            $t->unsignedInteger('user_id');
            $t->string('changed_sections', 80);
            $t->string('stage_label', 80)->nullable();
            $t->string('message', 255);
            $t->longText('changes')->nullable();
            $t->unsignedTinyInteger('is_read')->default(0);
            $t->timestamp('read_at')->nullable();
            $t->timestamps();
        });
        Schema::create('category', function ($t) {
            $t->increments('id');
            $t->string('category')->nullable();
        });
        Schema::create('roles', function ($t) {
            $t->increments('id');
            $t->string('name')->nullable();
        });
        Schema::create('chatStatus', function ($t) {
            $t->increments('id');
            $t->integer('status')->nullable();
        });
        Schema::create('modules', function ($t) {
            $t->increments('id');
            $t->string('title')->nullable();
            $t->string('url')->nullable();
            $t->integer('status')->nullable();
        });

        DB::table('roles')->insert(['id' => 2, 'name' => 'admin']);
        DB::table('chatStatus')->insert(['id' => 1, 'status' => 1]);
        DB::table('category')->insert(['id' => 20, 'category' => 'Trader']);
        DB::table('users')->insert(['id' => 99, 'name' => 'Admin', 'email' => 'admin@test.local', 'password' => bcrypt('secret'), 'role' => 2, 'userType' => 1]);
        DB::table('users')->insert(['id' => 10, 'name' => 'Anita Buyer', 'email' => 'anita@test.local', 'mobile' => '9999900010', 'user_from' => 'web', 'userType' => 2, 'api_token' => 'anita-token', 'role' => 5]);
        DB::table('web_personal_details')->insert([
            'user_id' => 10,
            'firstname' => 'Anita',
            'lastname' => 'Buyer',
            'email' => 'anita@test.local',
        ]);
        DB::table('web_business_details')->insert([
            'user_id' => 10,
            'company_name' => 'Anita Rice',
        ]);
        DB::table('web_user_subscription')->insert([
            'user_id' => 10,
            'subscription_type' => 'trial',
            'status' => 1,
            'period_start' => now()->subDays(2)->toDateString(),
            'period_end' => now()->addDays(10)->toDateString(),
            'created_at' => now()->subDays(2),
            'updated_at' => now()->subDays(2),
        ]);
    }

    public function test_profile_update_creates_admin_notification_with_stage(): void
    {
        $response = $this->withHeaders([
            'Authorization' => 'Bearer anita-token',
            'X-Platform' => 'web',
        ])->postJson('/api/portal/update/user/details', [
            'user_id' => 10,
            'personal_details' => [
                'firstname' => 'Anita',
                'lastname' => 'Updated',
                'email' => 'anita@test.local',
            ],
            'business_details' => [
                'company_name' => 'Anita Rice Exports',
            ],
        ]);

        $response->assertOk()->assertJson(['status' => true]);

        $notification = WebUserAdminNotification::query()->where('user_id', 10)->first();
        $this->assertNotNull($notification);
        $this->assertSame(0, (int) $notification->is_read);
        $this->assertSame('personal,business', $notification->changed_sections);
        $this->assertSame('Updated personal details and business details (2 fields)', $notification->message);
        $this->assertSame('Ongoing trial plan', $notification->stage_label);
        $changes = collect($notification->changes)->keyBy('field');
        $this->assertSame('Buyer', $changes['lastname']['old']);
        $this->assertSame('Updated', $changes['lastname']['new']);
        $this->assertSame('Anita Rice', $changes['company_name']['old']);
        $this->assertSame('Anita Rice Exports', $changes['company_name']['new']);

        $page = $this->actingAs(User::find(99))->get(route('web.user'));
        $page->assertOk();
        $html = $page->getContent();
        $this->assertStringContainsString('Account updates', $html);
        $this->assertStringContainsString('Pending', $html);
        $this->assertStringContainsString('Seen', $html);
        $this->assertStringContainsString('Anita Updated', $html);
        $this->assertStringContainsString('Updated personal details and business details (2 fields)', $html);
        $this->assertStringContainsString('Last name', $html);
        $this->assertStringContainsString('Buyer', $html);
        $this->assertStringContainsString('Company name', $html);
        $this->assertStringContainsString('Anita Rice', $html);
        $this->assertStringContainsString('Anita Rice Exports', $html);
        $this->assertStringContainsString('Previous', $html);
        $this->assertStringContainsString('Now', $html);
        $this->assertStringContainsString('Ongoing trial plan', $html);
        $this->assertStringContainsString('Unread', $html);

        $count = $this->getJson('/api/admin/is/viewed/by/admin');
        $count->assertOk()->assertJson(['update_count' => 1]);
    }

    public function test_unchanged_profile_save_does_not_create_account_update_notification(): void
    {
        $this->withHeaders([
            'Authorization' => 'Bearer anita-token',
            'X-Platform' => 'web',
        ])->postJson('/api/portal/update/user/details', [
            'user_id' => 10,
            'personal_details' => [
                'firstname' => 'Anita',
                'lastname' => 'Buyer',
                'email' => 'anita@test.local',
            ],
            'business_details' => [
                'company_name' => 'Anita Rice',
            ],
        ])->assertOk();

        $this->assertSame(0, WebUserAdminNotification::query()->count());
    }

    public function test_first_registration_save_does_not_create_account_update_notification(): void
    {
        $this->withHeaders([
            'Authorization' => 'Bearer anita-token',
            'X-Platform' => 'web',
        ])->postJson('/api/portal/update/user/details', [
            'user_id' => 10,
            'account_type' => 'new',
            'personal_details' => [
                'firstname' => 'Anita',
                'lastname' => 'Buyer',
                'email' => 'anita@test.local',
            ],
        ])->assertOk();

        $this->assertSame(0, WebUserAdminNotification::query()->count());
    }

    public function test_later_document_and_profile_updates_merge_into_one_unread_notification(): void
    {
        $service = app(WebUserAdminNotificationService::class);
        $service->recordAccountUpdate(10, [WebUserAdminNotificationService::SECTION_PERSONAL], [[
            'section' => 'personal',
            'field' => 'lastname',
            'label' => 'Last name',
            'old' => 'Buyer',
            'new' => 'Updated',
        ]]);
        $service->recordAccountUpdate(10, [WebUserAdminNotificationService::SECTION_DOCUMENTS], [[
            'section' => 'documents',
            'field' => 'panCard',
            'label' => 'PAN document',
            'old' => 'old-pan.pdf',
            'new' => 'new-pan.pdf',
        ]]);
        $service->recordAccountUpdate(10, [WebUserAdminNotificationService::SECTION_PERSONAL], [[
            'section' => 'personal',
            'field' => 'lastname',
            'label' => 'Last name',
            'old' => 'Updated',
            'new' => 'Final',
        ]]);

        $this->assertSame(1, WebUserAdminNotification::query()->count());
        $notification = WebUserAdminNotification::query()->first();
        $this->assertSame('personal,documents', $notification->changed_sections);
        $this->assertSame('Updated personal details and documents (2 fields)', $notification->message);
        $changes = collect($notification->changes)->keyBy('field');
        $this->assertSame('Buyer', $changes['lastname']['old']);
        $this->assertSame('Final', $changes['lastname']['new']);
        $this->assertSame('old-pan.pdf', $changes['panCard']['old']);
        $this->assertSame('new-pan.pdf', $changes['panCard']['new']);

        $this->actingAs(User::find(99))
            ->post(route('web.user.account-updates.read', $notification->id))
            ->assertRedirect();

        $this->assertSame(1, (int) $notification->fresh()->is_read);
        $this->assertSame(0, $service->unreadCount());
    }

    public function test_pending_and_seen_tabs_and_seen_date_filter(): void
    {
        DB::table('users')->insert(['id' => 11, 'name' => 'Recent Seen', 'email' => 'recent@test.local', 'mobile' => '9999900011', 'user_from' => 'web', 'userType' => 2]);
        DB::table('users')->insert(['id' => 12, 'name' => 'Older Seen', 'email' => 'older@test.local', 'mobile' => '9999900012', 'user_from' => 'web', 'userType' => 2]);
        DB::table('web_personal_details')->insert([
            ['user_id' => 11, 'firstname' => 'Recent', 'lastname' => 'Seen', 'email' => 'recent@test.local'],
            ['user_id' => 12, 'firstname' => 'Older', 'lastname' => 'Seen', 'email' => 'older@test.local'],
        ]);

        DB::table('web_user_admin_notifications')->insert([
            [
                'user_id' => 10,
                'changed_sections' => 'personal',
                'stage_label' => 'Ongoing trial plan',
                'message' => 'Updated personal details (1 field)',
                'changes' => json_encode([['section' => 'personal', 'field' => 'lastname', 'label' => 'Last name', 'old' => 'Buyer', 'new' => 'Pending']]),
                'is_read' => 0,
                'read_at' => null,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'user_id' => 11,
                'changed_sections' => 'business',
                'stage_label' => 'Profile completed',
                'message' => 'Updated business details (1 field)',
                'changes' => json_encode([['section' => 'business', 'field' => 'company_name', 'label' => 'Company name', 'old' => 'Old Co', 'new' => 'Recent Co']]),
                'is_read' => 1,
                'read_at' => now()->subDays(2),
                'created_at' => now()->subDays(2),
                'updated_at' => now()->subDays(2),
            ],
            [
                'user_id' => 12,
                'changed_sections' => 'documents',
                'stage_label' => 'Documents uploaded',
                'message' => 'Updated documents (1 field)',
                'changes' => json_encode([['section' => 'documents', 'field' => 'panCard', 'label' => 'PAN document', 'old' => 'old.pdf', 'new' => 'older.pdf']]),
                'is_read' => 1,
                'read_at' => now()->subDays(20),
                'created_at' => now()->subDays(20),
                'updated_at' => now()->subDays(20),
            ],
        ]);

        $pending = $this->actingAs(User::find(99))->get(route('web.user'));
        $pending->assertOk();
        $pendingHtml = $pending->getContent();
        $this->assertStringContainsString('Anita Buyer', $pendingHtml);
        $this->assertStringContainsString('Updated personal details (1 field)', $pendingHtml);
        $this->assertStringNotContainsString('Recent Seen', $pendingHtml);
        $this->assertStringNotContainsString('Older Seen', $pendingHtml);

        $seen = $this->actingAs(User::find(99))->get(route('web.user', ['account_tab' => 'seen']));
        $seen->assertOk();
        $seenHtml = $seen->getContent();
        $defaults = app(WebUserAdminNotificationService::class)->defaultSeenRange();
        $this->assertStringContainsString('name="seen_from"', $seenHtml);
        $this->assertStringContainsString('value="'.$defaults['from'].'"', $seenHtml);
        $this->assertStringContainsString('value="'.$defaults['to'].'"', $seenHtml);
        $this->assertStringContainsString('Recent Seen', $seenHtml);
        $this->assertStringContainsString('Recent Co', $seenHtml);
        $this->assertStringNotContainsString('Older Seen', $seenHtml);
        $this->assertStringNotContainsString('Updated personal details (1 field)', $seenHtml);

        $older = $this->actingAs(User::find(99))->get(route('web.user', [
            'account_tab' => 'seen',
            'seen_from' => now()->subDays(25)->toDateString(),
            'seen_to' => now()->subDays(15)->toDateString(),
        ]));
        $older->assertOk();
        $olderHtml = $older->getContent();
        $this->assertStringContainsString('Older Seen', $olderHtml);
        $this->assertStringContainsString('older.pdf', $olderHtml);
        $this->assertStringNotContainsString('Recent Seen', $olderHtml);
    }
}
