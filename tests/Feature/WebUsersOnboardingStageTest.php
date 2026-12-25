<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/**
 * Web users list (administrator/web/users): the "Onboarding Stage" column must
 * show how far each user got in the journey:
 * OTP login only → profile completed → documents uploaded → trial → paid plan.
 */
class WebUsersOnboardingStageTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Schema::dropIfExists('users');
        Schema::dropIfExists('web_user_subscription');
        Schema::dropIfExists('web_personal_details');
        Schema::dropIfExists('web_business_details');
        Schema::dropIfExists('web_user_attachment');
        Schema::dropIfExists('category');
        Schema::dropIfExists('roles');
        Schema::dropIfExists('chatStatus');
        Schema::dropIfExists('modules');

        Schema::create('users', function ($t) {
            $t->increments('id');
            $t->string('name')->nullable();
            $t->string('email')->nullable();
            $t->string('password')->nullable();
            $t->integer('role')->nullable();
            $t->string('phone')->nullable();
            $t->string('mobile')->nullable();
            $t->string('user_from')->nullable();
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
        });
        Schema::create('web_user_attachment', function ($t) {
            $t->increments('id');
            $t->unsignedInteger('user_id')->nullable();
            $t->string('panCard')->nullable();
            $t->string('farmer_file')->nullable();
            $t->string('gst_fssai')->nullable();
            $t->string('gstCard')->nullable();
            $t->string('fssaiCard')->nullable();
            $t->integer('status')->nullable();
        });
        Schema::create('category', function ($t) {
            $t->increments('id');
            $t->string('category')->nullable();
        });
        Schema::create('roles', function ($t) {
            $t->increments('id');
            $t->string('name')->nullable();
            $t->text('modules')->nullable();
        });
        Schema::create('chatStatus', function ($t) {
            $t->increments('id');
            $t->integer('status')->nullable();
        });
        Schema::create('user_interested_map_table', function ($t) {
            $t->increments('id');
            $t->unsignedInteger('user_id')->nullable();
            $t->unsignedInteger('rice_name_id')->nullable();
            $t->unsignedInteger('form_id')->nullable();
            $t->unsignedInteger('grade')->nullable();
            $t->integer('status')->default(1);
            $t->timestamps();
        });
        Schema::create('modules', function ($t) {            $t->increments('id');
            $t->string('title')->nullable();
            $t->string('url')->nullable();
            $t->integer('status')->nullable();
        });

        DB::table('roles')->insert(['id' => 2, 'name' => 'admin']);
        DB::table('chatStatus')->insert(['id' => 1, 'status' => 1]);
        DB::table('category')->insert(['id' => 20, 'category' => 'Trader']);
    }

    private function seedStages(): void
    {
        $dates = [
            '2026-10-01 09:00:00',
            '2026-10-05 10:00:00',
            '2026-10-10 11:00:00',
            '2026-10-15 12:00:00',
            '2026-10-20 13:00:00',
            '2026-10-25 14:00:00',
        ];
        $names = ['OtpOnly', 'Profile', 'Docs', 'Trial', 'PaidPendingActivation', 'PaidActive'];
        $rows = [];
        foreach ($names as $i => $name) {
            $rows[] = ['id' => $i + 1, 'name' => $name, 'user_from' => 'web', 'created_at' => $dates[$i], 'updated_at' => $dates[$i]];
        }
        DB::table('users')->insert($rows);
        DB::table('web_personal_details')->insert(['user_id' => 2, 'firstname' => 'Profile', 'email' => 'profile@test.local']);
        DB::table('web_user_attachment')->insert(['user_id' => 3, 'panCard' => 'uploads/pan.jpg']);
        DB::table('web_user_subscription')->insert([
            ['user_id' => 4, 'subscription_type' => 'trial', 'status' => 1, 'period_start' => '2026-10-15', 'period_end' => now()->addDays(10)->toDateString(), 'created_at' => '2026-10-15 12:30:00', 'updated_at' => '2026-10-15 12:30:00'],
            ['user_id' => 5, 'subscription_type' => 'monthly', 'status' => 1, 'period_start' => '2026-10-20', 'period_end' => now()->addDays(20)->toDateString(), 'created_at' => '2026-10-20 13:00:00', 'updated_at' => '2026-10-20 13:00:00'],
            ['user_id' => 6, 'subscription_type' => 'yearly', 'status' => 1, 'period_start' => '2026-10-25', 'period_end' => now()->addDays(200)->toDateString(), 'created_at' => '2026-10-25 14:00:00', 'updated_at' => '2026-10-25 14:00:00'],
        ]);
        DB::table('users')->where('id', 6)->update(['is_active_by_admin' => 1]);
    }

    public function test_onboarding_stage_column_reflects_user_journey(): void
    {
        $this->seedStages();
        DB::table('users')->insert([
            ['id' => 99, 'name' => 'Admin', 'email' => 'admin@test.local', 'password' => bcrypt('secret'), 'role' => 2],
        ]);

        $response = $this->actingAs(\App\User::find(99))->get(route('web.user'));
        $response->assertOk();

        $html = $response->getContent();

        $this->assertStringContainsString('web-users-table', $html);
        $this->assertStringContainsString('Onboarding Stage', $html);
        $this->assertStringContainsString('Trial Start', $html);
        $this->assertStringContainsString('Trial End', $html);
        $this->assertStringContainsString('Documents Uploaded', $html);
        $this->assertStringContainsString('Pending approval', $html);
        $this->assertStringContainsString('Trial, no documents', $html);
        $this->assertStringContainsString('User added personal details and business details and started a trial plan, but has not uploaded any documents.', $html);
        $this->assertStringContainsString('User added personal details, business details, uploaded documents, and started a trial, but admin has not approved them yet.', $html);
        $this->assertStringContainsString('OTP login only', $html);
        $this->assertStringContainsString('Profile completed', $html);
        $this->assertStringNotContainsString('Documents not uploaded', $html);
        $this->assertStringContainsString('User filled personal or business details, but has not uploaded any documents', $html);
        $this->assertStringContainsString('User logged in with OTP, but has not filled basic or personal details yet.', $html);
        $this->assertStringContainsString('Documents uploaded', $html);
        $this->assertStringContainsString('Ongoing trial plan', $html);
        $this->assertStringContainsString('Expired trial plan', $html);
        $this->assertStringNotContainsString('Trial started', $html);

        $ajax = $this->webUsersAjax();
        $payload = json_encode($ajax->json('data'), JSON_UNESCAPED_UNICODE);
        $this->assertStringContainsString('15-10-2026 12:30', $payload);
        $this->assertStringContainsString(now()->addDays(10)->format('d-m-Y'), $payload);
        $this->assertStringContainsString('OTP login only', $payload);
        $this->assertStringContainsString('Profile completed', $payload);
        $this->assertStringContainsString('Documents uploaded', $payload);
        $this->assertStringContainsString('Ongoing trial plan', $payload);
        $this->assertStringContainsString('Paid plan — Monthly', $payload);
        $this->assertStringContainsString('Paid plan — Active', $payload);
    }

    public function test_from_to_filter_scopes_list_and_export(): void
    {
        $this->seedStages();
        DB::table('users')->insert([
            ['id' => 99, 'name' => 'Admin', 'email' => 'admin@test.local', 'password' => bcrypt('secret'), 'role' => 2],
        ]);

        $auth = ['actingAs' => \App\User::find(99)];

        // Screen: only the 10-05..10-15 window.
        $screen = $this->actingAs($auth['actingAs'])->get(route('web.user', ['from' => '2026-10-05', 'to' => '2026-10-15']));
        $screen->assertOk();
        $ajax = $this->webUsersAjax(['from' => '2026-10-05', 'to' => '2026-10-15']);
        $payload = json_encode($ajax->json('data'), JSON_UNESCAPED_UNICODE);
        $this->assertStringContainsString('Profile', $payload);
        $this->assertStringContainsString('Trial', $payload);
        $this->assertStringNotContainsString('PaidPendingActivation', $payload);
        $this->assertStringNotContainsString('OtpOnly', $payload);

        // Export: same window, CSV without pagination.
        $export = $this->actingAs($auth['actingAs'])->get(route('web.user', ['from' => '2026-10-05', 'to' => '2026-10-15', 'export' => 'csv']));
        $export->assertOk();

        $csv = $export->streamedContent();
        $this->assertStringContainsString('"User ID",Name,Email,Phone,"Joined At",Category,"Onboarding Stage","Trial Start","Trial End","Documents Uploaded"', $csv);
        $this->assertStringContainsString('Profile completed', $csv);
        $this->assertStringContainsString('Ongoing trial plan', $csv);
        $this->assertStringNotContainsString('PaidPendingActivation', $csv);
        $this->assertStringNotContainsString('OtpOnly', $csv);
    }

    public function test_view_page_shows_rejected_status_and_reason(): void
    {
        $this->seedStages();
        DB::table('users')->insert([
            ['id' => 99, 'name' => 'Admin', 'email' => 'admin@test.local', 'password' => bcrypt('secret'), 'role' => 2],
        ]);

        // Rejected (on hold) user: message recorded by reject + not admin approved.
        DB::table('users')->insert([
            'id' => 7, 'name' => 'RejectedUser', 'user_from' => 'web',
            'is_deactivated' => 1, 'is_active_by_admin' => 0,
            'has_validation' => 'Invalid GST documents.',
            'message' => 'Invalid GST documents.',
        ]);

        // Plain deactivated active user stays "Deactivated".
        DB::table('users')->insert([
            'id' => 8, 'name' => 'JustDeactivated', 'user_from' => 'web',
            'is_deactivated' => 1, 'is_active_by_admin' => 1,
        ]);

        $response = $this->actingAs(\App\User::find(99))->get(route('view.user', 7));
        $response->assertOk();
        $html = $response->getContent();

        $this->assertStringContainsString('Rejected (On Hold)', $html);
        $this->assertStringContainsString('Rejection Reason', $html);
        $this->assertStringContainsString('Invalid GST documents.', $html);

        // Reject textarea is pre-filled with the stored reason.
        $this->assertStringContainsString('placeholder="Enter the reason for rejecting this user"', $html);
        $this->assertStringContainsString('>Invalid GST documents.</textarea>', $html);

        $response2 = $this->actingAs(\App\User::find(99))->get(route('view.user', 8));
        $response2->assertOk();
        $html2 = $response2->getContent();

        $this->assertStringContainsString('Deactivated', $html2);
        $this->assertStringNotContainsString('Rejected (On Hold)', $html2);

        // Web users list marks rejected users distinctly too.
        $ajax = $this->webUsersAjax();
        $payload = json_encode($ajax->json('data'), JSON_UNESCAPED_UNICODE);
        $this->assertStringContainsString('Rejected', $payload);
        $this->assertStringContainsString('Deactivated', $payload);
    }

    public function test_view_page_activate_buttons_visible_after_reject_and_deactivate(): void
    {
        Schema::dropIfExists('web_user_subscription');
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

        Schema::dropIfExists('web_user_attachment');
        Schema::create('web_user_attachment', function ($t) {
            $t->increments('id');
            $t->unsignedInteger('user_id')->nullable();
            $t->string('panCard')->nullable();
            $t->string('farmer_file')->nullable();
            $t->string('gst_fssai')->nullable();
            $t->string('gstCard')->nullable();
            $t->string('fssaiCard')->nullable();
            $t->integer('status')->nullable();
        });

        $this->seedStages();
        DB::table('users')->insert([
            ['id' => 99, 'name' => 'Admin', 'email' => 'admin@test.local', 'password' => bcrypt('secret'), 'role' => 2],
        ]);

        // With plan: rejected user (is_active_by_admin=0) and deactivated user (approved, held).
        DB::table('users')->insert([
            'id' => 7, 'name' => 'RejectedWithPlan', 'user_from' => 'web',
            'is_deactivated' => 1, 'is_active_by_admin' => 0,
            'has_validation' => 'Reason here.',
        ]);
        DB::table('users')->insert([
            'id' => 8, 'name' => 'DeactivatedWithPlan', 'user_from' => 'web',
            'is_deactivated' => 1, 'is_active_by_admin' => 1,
        ]);
        DB::table('web_user_subscription')->insert([
            ['user_id' => 7, 'subscription_type' => 'monthly', 'status' => 1],
            ['user_id' => 8, 'subscription_type' => 'yearly', 'status' => 1],
        ]);

        $rejectedView = $this->actingAs(\App\User::find(99))->get(route('view.user', 7))->getContent();
        $this->assertStringContainsString('Activate this user', $rejectedView);

        $deactivatedView = $this->actingAs(\App\User::find(99))->get(route('view.user', 8))->getContent();
        $this->assertStringContainsString('Re-Activate this user', $deactivatedView);

        // Without plan, the undo action must still be offered (currently it is not).
        Schema::dropIfExists('web_user_subscription');
        Schema::create('web_user_subscription', function ($t) {
            $t->increments('id');
            $t->unsignedInteger('user_id')->nullable();
            $t->unsignedInteger('plan_id')->nullable();
            $t->string('subscription_type')->nullable();
            $t->timestamps();
        });

        $rejectedNoPlan = $this->actingAs(\App\User::find(99))->get(route('view.user', 7))->getContent();
        $this->assertStringContainsString('Activate this user', $rejectedNoPlan, 'Activate button must be visible even without a subscription');

        $deactivatedNoPlan = $this->actingAs(\App\User::find(99))->get(route('view.user', 8))->getContent();
        $this->assertStringContainsString('Re-Activate this user', $deactivatedNoPlan, 'Re-Activate button must be visible even without a subscription');
    }

    public function test_profile_completed_tab_lists_users_without_documents(): void
    {
        $this->seedStages();
        DB::table('users')->insert([
            ['id' => 99, 'name' => 'Admin', 'email' => 'admin@test.local', 'password' => bcrypt('secret'), 'role' => 2],
        ]);
        DB::table('users')->insert([
            'id' => 9, 'name' => 'BasicOnly', 'email' => 'basic@test.local', 'user_from' => 'web',
        ]);
        DB::table('web_business_details')->insert([
            'user_id' => 9, 'company_name' => 'Basic Co', 'selected_category' => 20,
        ]);

        $response = $this->actingAs(\App\User::find(99))->get(route('web.user', ['stage' => 'profile']));
        $response->assertOk();
        $html = $response->getContent();
        $this->assertStringContainsString('Profile completed', $html);
        $this->assertStringNotContainsString('Documents not uploaded', $html);
        $this->assertStringContainsString('in <strong>Profile completed</strong>', $html);

        $ajax = $this->webUsersAjax(['stage' => 'profile']);
        $payload = json_encode($ajax->json('data'), JSON_UNESCAPED_UNICODE);
        $this->assertStringContainsString('Profile', $payload);
        $this->assertStringContainsString('BasicOnly', $payload);
        $this->assertStringNotContainsString('OtpOnly', $payload);
        $this->assertStringNotContainsString('Docs', $payload);
        $this->assertStringNotContainsString('Trial', $payload);
        $this->assertStringNotContainsString('PaidPendingActivation', $payload);
        $this->assertStringContainsString('Profile completed', $payload);

        $legacy = $this->actingAs(\App\User::find(99))->get(route('web.user', ['stage' => 'no_documents']));
        $legacy->assertOk();
        $legacyHtml = $legacy->getContent();
        $this->assertStringContainsString('in <strong>Profile completed</strong>', $legacyHtml);
        $legacyAjax = $this->webUsersAjax(['stage' => 'no_documents']);
        $this->assertStringContainsString('BasicOnly', json_encode($legacyAjax->json('data'), JSON_UNESCAPED_UNICODE));
    }

    public function test_documents_uploaded_count_column_counts_pan_gst_and_farmer_files(): void
    {
        $this->seedStages();
        DB::table('users')->insert([
            ['id' => 99, 'name' => 'Admin', 'email' => 'admin@test.local', 'password' => bcrypt('secret'), 'role' => 2],
        ]);
        DB::table('web_user_attachment')->where('user_id', 3)->update([
            'gst_fssai' => 'gst_fssai/gst.pdf',
            'farmer_file' => 'farmer.jpg',
        ]);

        $html = $this->actingAs(\App\User::find(99))->get(route('web.user'))->getContent();
        $this->assertStringContainsString('Documents Uploaded', $html);
        $ajax = $this->webUsersAjax();
        $docsRow = collect($ajax->json('data'))->first(function ($row) {
            return str_contains((string) ($row['name'] ?? ''), 'Docs');
        });
        $this->assertNotNull($docsRow);
        $this->assertSame(3, (int) $docsRow['documents_uploaded']);

        $csv = $this->actingAs(\App\User::find(99))->get(route('web.user', ['export' => 'csv']))->streamedContent();
        $this->assertStringContainsString('"Documents Uploaded"', $csv);
        $this->assertStringContainsString('3,Docs,,,2026-10-10,,"Documents uploaded",,,3,', $csv);
    }

    public function test_trial_tabs_split_ongoing_and_expired_without_paid_plan(): void
    {
        $this->seedStages();
        DB::table('users')->insert([
            ['id' => 99, 'name' => 'Admin', 'email' => 'admin@test.local', 'password' => bcrypt('secret'), 'role' => 2],
        ]);
        DB::table('users')->insert([
            'id' => 10, 'name' => 'ExpiredTrial', 'user_from' => 'web', 'created_at' => '2026-10-16 12:00:00',
        ]);
        DB::table('web_user_subscription')->insert([
            'user_id' => 10, 'subscription_type' => 'trial', 'status' => 1,
            'period_start' => now()->subDays(12)->toDateString(),
            'period_end' => now()->subDays(2)->toDateString(),
            'created_at' => now()->subDays(12)->format('Y-m-d H:i:s'),
        ]);
        DB::table('users')->insert([
            'id' => 12, 'name' => 'ExpiredByUserDate', 'user_from' => 'web',
            'expired_on' => now()->subDays(1)->toDateString(),
        ]);
        DB::table('web_user_subscription')->insert([
            'user_id' => 12, 'subscription_type' => 'trial', 'status' => 1, 'period_end' => null,
        ]);
        DB::table('users')->insert([
            'id' => 13, 'name' => 'LatestTrialExpired', 'user_from' => 'web',
        ]);
        DB::table('web_user_subscription')->insert([
            ['user_id' => 13, 'subscription_type' => 'trial', 'status' => 1, 'period_start' => now()->subDays(40)->toDateString(), 'period_end' => now()->addDays(5)->toDateString(), 'created_at' => now()->subDays(40)->format('Y-m-d H:i:s'), 'updated_at' => now()->subDays(40)->format('Y-m-d H:i:s')],
            ['user_id' => 13, 'subscription_type' => 'trial', 'status' => 1, 'period_start' => now()->subDays(20)->toDateString(), 'period_end' => now()->subDays(1)->toDateString(), 'created_at' => now()->subDays(20)->format('Y-m-d H:i:s'), 'updated_at' => now()->subDays(20)->format('Y-m-d H:i:s')],
        ]);
        DB::table('users')->insert([
            'id' => 11, 'name' => 'ExpiredThenPaid', 'user_from' => 'web', 'created_at' => '2026-10-17 12:00:00',
        ]);
        DB::table('web_user_subscription')->insert([
            ['user_id' => 11, 'subscription_type' => 'trial', 'status' => 1, 'period_end' => now()->subDays(5)->toDateString()],
            ['user_id' => 11, 'subscription_type' => 'monthly', 'status' => 1, 'period_end' => now()->addDays(20)->toDateString()],
        ]);

        $ongoing = $this->actingAs(\App\User::find(99))->get(route('web.user', ['stage' => 'trial_ongoing']));
        $ongoing->assertOk();
        $ongoingHtml = $ongoing->getContent();
        $this->assertStringContainsString('in <strong>Ongoing trial plan</strong>', $ongoingHtml);
        $ongoingPayload = json_encode($this->webUsersAjax(['stage' => 'trial_ongoing'])->json('data'), JSON_UNESCAPED_UNICODE);
        $this->assertStringContainsString('Trial', $ongoingPayload);
        $this->assertStringContainsString('15-10-2026 12:30', $ongoingPayload);
        $this->assertStringNotContainsString('ExpiredTrial', $ongoingPayload);
        $this->assertStringNotContainsString('ExpiredThenPaid', $ongoingPayload);
        $this->assertStringNotContainsString('ExpiredByUserDate', $ongoingPayload);
        $this->assertStringNotContainsString('LatestTrialExpired', $ongoingPayload);

        $expired = $this->actingAs(\App\User::find(99))->get(route('web.user', ['stage' => 'trial_expired']));
        $expired->assertOk();
        $expiredHtml = $expired->getContent();
        $this->assertStringContainsString('in <strong>Expired trial plan</strong>', $expiredHtml);
        $this->assertStringContainsString('User trial plan has expired, and they have not purchased any paid plan.', $expiredHtml);
        $expiredPayload = json_encode($this->webUsersAjax(['stage' => 'trial_expired'])->json('data'), JSON_UNESCAPED_UNICODE);
        $this->assertStringContainsString('ExpiredTrial', $expiredPayload);
        $this->assertStringContainsString('ExpiredByUserDate', $expiredPayload);
        $this->assertStringContainsString('LatestTrialExpired', $expiredPayload);
        $this->assertStringNotContainsString('15-10-2026', $expiredPayload);
        $this->assertStringNotContainsString('ExpiredThenPaid', $expiredPayload);
    }

    public function test_pending_approval_tab_lists_complete_unapproved_trial_users(): void
    {
        $this->seedStages();
        DB::table('users')->insert([
            ['id' => 99, 'name' => 'Admin', 'email' => 'admin@test.local', 'password' => bcrypt('secret'), 'role' => 2],
        ]);

        DB::table('users')->insert([
            ['id' => 20, 'name' => 'ReadyForApproval', 'user_from' => 'web', 'is_active_by_admin' => 0, 'is_deactivated' => 0, 'created_at' => '2026-10-18 12:00:00'],
            ['id' => 21, 'name' => 'ApprovedComplete', 'user_from' => 'web', 'is_active_by_admin' => 1, 'is_deactivated' => 0, 'created_at' => '2026-10-18 13:00:00'],
            ['id' => 22, 'name' => 'RejectedComplete', 'user_from' => 'web', 'is_active_by_admin' => 0, 'is_deactivated' => 1, 'created_at' => '2026-10-18 14:00:00'],
            ['id' => 23, 'name' => 'MissingBusiness', 'user_from' => 'web', 'is_active_by_admin' => 0, 'is_deactivated' => 0, 'created_at' => '2026-10-18 15:00:00'],
            ['id' => 24, 'name' => 'ExpiredReady', 'user_from' => 'web', 'is_active_by_admin' => 0, 'is_deactivated' => 0, 'created_at' => '2026-10-18 16:00:00'],
            ['id' => 25, 'name' => 'TrialNoDocuments', 'user_from' => 'web', 'is_active_by_admin' => 0, 'is_deactivated' => 0, 'created_at' => '2026-10-18 17:00:00'],
        ]);
        DB::table('web_personal_details')->insert([
            ['user_id' => 20, 'firstname' => 'Ready', 'email' => 'ready@test.local'],
            ['user_id' => 21, 'firstname' => 'Approved', 'email' => 'approved@test.local'],
            ['user_id' => 22, 'firstname' => 'Rejected', 'email' => 'rejected@test.local'],
            ['user_id' => 23, 'firstname' => 'MissingBiz', 'email' => 'missingbiz@test.local'],
            ['user_id' => 24, 'firstname' => 'Expired', 'email' => 'expiredready@test.local'],
            ['user_id' => 25, 'firstname' => 'NoDocs', 'email' => 'nodocs@test.local'],
        ]);
        DB::table('web_business_details')->insert([
            ['user_id' => 20, 'company_name' => 'Ready Co', 'selected_category' => 20],
            ['user_id' => 21, 'company_name' => 'Approved Co', 'selected_category' => 20],
            ['user_id' => 22, 'company_name' => 'Rejected Co', 'selected_category' => 20],
            ['user_id' => 24, 'company_name' => 'Expired Co', 'selected_category' => 20],
            ['user_id' => 25, 'company_name' => 'NoDocs Co', 'selected_category' => 20],
        ]);
        DB::table('web_user_attachment')->insert([
            ['user_id' => 20, 'panCard' => 'uploads/ready-pan.jpg'],
            ['user_id' => 21, 'panCard' => 'uploads/approved-pan.jpg'],
            ['user_id' => 22, 'panCard' => 'uploads/rejected-pan.jpg'],
            ['user_id' => 23, 'panCard' => 'uploads/missingbiz-pan.jpg'],
            ['user_id' => 24, 'panCard' => 'uploads/expired-pan.jpg'],
        ]);
        DB::table('web_user_subscription')->insert([
            ['user_id' => 20, 'subscription_type' => 'trial', 'status' => 1, 'period_start' => now()->subDays(3)->toDateString(), 'period_end' => now()->addDays(27)->toDateString(), 'created_at' => now()->subDays(3)->format('Y-m-d H:i:s')],
            ['user_id' => 21, 'subscription_type' => 'trial', 'status' => 1, 'period_start' => now()->subDays(3)->toDateString(), 'period_end' => now()->addDays(27)->toDateString(), 'created_at' => now()->subDays(3)->format('Y-m-d H:i:s')],
            ['user_id' => 22, 'subscription_type' => 'trial', 'status' => 1, 'period_start' => now()->subDays(3)->toDateString(), 'period_end' => now()->addDays(27)->toDateString(), 'created_at' => now()->subDays(3)->format('Y-m-d H:i:s')],
            ['user_id' => 23, 'subscription_type' => 'trial', 'status' => 1, 'period_start' => now()->subDays(3)->toDateString(), 'period_end' => now()->addDays(27)->toDateString(), 'created_at' => now()->subDays(3)->format('Y-m-d H:i:s')],
            ['user_id' => 24, 'subscription_type' => 'trial', 'status' => 1, 'period_start' => now()->subDays(40)->toDateString(), 'period_end' => now()->subDays(10)->toDateString(), 'created_at' => now()->subDays(40)->format('Y-m-d H:i:s')],
            ['user_id' => 25, 'subscription_type' => 'trial', 'status' => 1, 'period_start' => now()->subDays(3)->toDateString(), 'period_end' => now()->addDays(27)->toDateString(), 'created_at' => now()->subDays(3)->format('Y-m-d H:i:s')],
        ]);

        $response = $this->actingAs(\App\User::find(99))->get(route('web.user', ['stage' => 'pending_approval']));
        $response->assertOk();
        $html = $response->getContent();
        $this->assertStringContainsString('in <strong>Pending approval</strong>', $html);
        $this->assertStringContainsString('User added personal details, business details, uploaded documents, and started a trial, but admin has not approved them yet.', $html);

        $payload = json_encode($this->webUsersAjax(['stage' => 'pending_approval'])->json('data'), JSON_UNESCAPED_UNICODE);
        $this->assertStringContainsString('ReadyForApproval', $payload);
        $this->assertStringContainsString('ExpiredReady', $payload);
        $this->assertStringNotContainsString('ApprovedComplete', $payload);
        $this->assertStringNotContainsString('RejectedComplete', $payload);
        $this->assertStringNotContainsString('MissingBusiness', $payload);
        $this->assertStringNotContainsString('TrialNoDocuments', $payload);
        $this->assertStringNotContainsString('OtpOnly', $payload);
        $this->assertStringNotContainsString('Profile', $payload);
        $this->assertStringNotContainsString('Docs', $payload);
        $this->assertStringNotContainsString('PaidPendingActivation', $payload);
        $this->assertStringNotContainsString('PaidActive', $payload);

        $csv = $this->actingAs(\App\User::find(99))->get(route('web.user', ['stage' => 'pending_approval', 'export' => 'csv']))->streamedContent();
        $this->assertStringContainsString('ReadyForApproval', $csv);
        $this->assertStringContainsString('ExpiredReady', $csv);
        $this->assertStringNotContainsString('ApprovedComplete', $csv);
        $this->assertStringNotContainsString('TrialNoDocuments', $csv);
    }

    public function test_trial_no_documents_tab_lists_profile_complete_trial_users_without_documents(): void
    {
        $this->seedStages();
        DB::table('users')->insert([
            ['id' => 99, 'name' => 'Admin', 'email' => 'admin@test.local', 'password' => bcrypt('secret'), 'role' => 2],
        ]);

        DB::table('users')->insert([
            ['id' => 25, 'name' => 'TrialNoDocuments', 'user_from' => 'web', 'created_at' => '2026-10-18 17:00:00'],
            ['id' => 26, 'name' => 'ExpiredNoDocuments', 'user_from' => 'web', 'created_at' => '2026-10-18 18:00:00'],
            ['id' => 27, 'name' => 'MissingBusinessTrial', 'user_from' => 'web', 'created_at' => '2026-10-18 19:00:00'],
            ['id' => 28, 'name' => 'TrialWithPan', 'user_from' => 'web', 'created_at' => '2026-10-18 20:00:00'],
        ]);
        DB::table('web_personal_details')->insert([
            ['user_id' => 25, 'firstname' => 'NoDocs', 'email' => 'nodocs@test.local'],
            ['user_id' => 26, 'firstname' => 'ExpiredNoDocs', 'email' => 'expirednodocs@test.local'],
            ['user_id' => 27, 'firstname' => 'MissingBiz', 'email' => 'missingbiztrial@test.local'],
            ['user_id' => 28, 'firstname' => 'WithPan', 'email' => 'withpan@test.local'],
        ]);
        DB::table('web_business_details')->insert([
            ['user_id' => 25, 'company_name' => 'NoDocs Co', 'selected_category' => 20],
            ['user_id' => 26, 'company_name' => 'Expired NoDocs Co', 'selected_category' => 20],
            ['user_id' => 28, 'company_name' => 'With Pan Co', 'selected_category' => 20],
        ]);
        DB::table('web_user_attachment')->insert([
            ['user_id' => 28, 'panCard' => 'uploads/with-pan.jpg'],
        ]);
        DB::table('web_user_subscription')->insert([
            ['user_id' => 25, 'subscription_type' => 'trial', 'status' => 1, 'period_start' => now()->subDays(3)->toDateString(), 'period_end' => now()->addDays(27)->toDateString(), 'created_at' => now()->subDays(3)->format('Y-m-d H:i:s')],
            ['user_id' => 26, 'subscription_type' => 'trial', 'status' => 1, 'period_start' => now()->subDays(40)->toDateString(), 'period_end' => now()->subDays(10)->toDateString(), 'created_at' => now()->subDays(40)->format('Y-m-d H:i:s')],
            ['user_id' => 27, 'subscription_type' => 'trial', 'status' => 1, 'period_start' => now()->subDays(3)->toDateString(), 'period_end' => now()->addDays(27)->toDateString(), 'created_at' => now()->subDays(3)->format('Y-m-d H:i:s')],
            ['user_id' => 28, 'subscription_type' => 'trial', 'status' => 1, 'period_start' => now()->subDays(3)->toDateString(), 'period_end' => now()->addDays(27)->toDateString(), 'created_at' => now()->subDays(3)->format('Y-m-d H:i:s')],
        ]);

        $response = $this->actingAs(\App\User::find(99))->get(route('web.user', ['stage' => 'trial_no_documents']));
        $response->assertOk();
        $html = $response->getContent();
        $this->assertStringContainsString('in <strong>Trial, no documents</strong>', $html);
        $this->assertStringContainsString('User added personal details and business details and started a trial plan, but has not uploaded any documents.', $html);

        $payload = json_encode($this->webUsersAjax(['stage' => 'trial_no_documents'])->json('data'), JSON_UNESCAPED_UNICODE);
        $this->assertStringContainsString('TrialNoDocuments', $payload);
        $this->assertStringContainsString('ExpiredNoDocuments', $payload);
        $this->assertStringNotContainsString('MissingBusinessTrial', $payload);
        $this->assertStringNotContainsString('TrialWithPan', $payload);
        $this->assertStringNotContainsString('OtpOnly', $payload);
        $this->assertStringNotContainsString('PaidActive', $payload);

        $csv = $this->actingAs(\App\User::find(99))->get(route('web.user', ['stage' => 'trial_no_documents', 'export' => 'csv']))->streamedContent();
        $this->assertStringContainsString('TrialNoDocuments', $csv);
        $this->assertStringContainsString('ExpiredNoDocuments', $csv);
        $this->assertStringNotContainsString('TrialWithPan', $csv);
    }

    private function webUsersAjax(array $query = [])
    {
        $params = array_merge([
            'draw' => 1,
            'start' => 0,
            'length' => 50,
        ], $query);

        $this->app->forgetInstance('datatables.request');
        $this->app->forgetInstance('datatables');

        $ajax = $this->actingAs(\App\User::find(99))
            ->withHeaders([
                'X-Requested-With' => 'XMLHttpRequest',
                'Accept' => 'application/json, text/javascript, */*; q=0.01',
            ])
            ->get(route('web.user', $params));

        $ajax->assertOk();
        $ajax->assertJsonStructure(['draw', 'recordsTotal', 'recordsFiltered', 'data']);

        $this->flushHeaders();
        $this->app->forgetInstance('datatables.request');
        $this->app->forgetInstance('datatables');

        return $ajax;
    }
}
