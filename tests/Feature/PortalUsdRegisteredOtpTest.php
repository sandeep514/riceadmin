<?php

namespace Tests\Feature;

use App\User;
use App\WebUserSubscriptionModel;
use Carbon\Carbon;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class PortalUsdRegisteredOtpTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        foreach ([
            'users',
            'web_personal_details',
            'web_business_details',
            'web_user_attachment',
            'web_user_subscription',
            'web_plan',
            'USDPlan',
            'roles',
            'category',
            'vendorcategory',
            'web_states',
            'web_cities',
        ] as $table) {
            Schema::dropIfExists($table);
        }

        Schema::create('users', function (Blueprint $t) {
            $t->increments('id');
            $t->string('name')->nullable();
            $t->string('email')->nullable();
            $t->string('password')->nullable();
            $t->string('mobile')->nullable();
            $t->string('companyname')->nullable();
            $t->integer('otp')->nullable();
            $t->tinyInteger('userType')->nullable();
            $t->string('user_from')->nullable();
            $t->string('api_token')->nullable();
            $t->string('mobile_api_token')->nullable();
            $t->integer('session_version')->nullable();
            $t->string('user_token')->nullable();
            $t->integer('role')->nullable();
            $t->integer('usd_role')->nullable()->default(0);
            $t->integer('bagCategory')->nullable()->default(0);
            $t->tinyInteger('status')->default(1);
            $t->tinyInteger('is_active_by_admin')->default(1);
            $t->tinyInteger('is_deactivated')->default(0);
            $t->tinyInteger('is_INR_active')->default(0);
            $t->tinyInteger('is_usd_active')->default(0);
            $t->date('expired_on')->nullable();
            $t->text('has_validation')->nullable();
            $t->string('country')->nullable();
            $t->string('zip_code')->nullable();
            $t->string('import_port')->nullable();
            $t->string('address')->nullable();
            $t->string('contact_person_name')->nullable();
            $t->timestamps();
        });
        Schema::create('web_personal_details', function (Blueprint $t) {
            $t->increments('id');
            $t->unsignedInteger('user_id')->nullable();
            $t->string('firstname')->nullable();
            $t->string('lastname')->nullable();
            $t->string('email')->nullable();
            $t->string('state')->nullable();
            $t->string('district')->nullable();
            $t->timestamps();
        });
        Schema::create('web_business_details', function (Blueprint $t) {
            $t->increments('id');
            $t->unsignedInteger('user_id')->nullable();
            $t->string('company_name')->nullable();
            $t->unsignedInteger('city')->nullable();
            $t->unsignedInteger('state')->nullable();
            $t->string('selected_category')->nullable();
            $t->timestamps();
        });
        Schema::create('web_user_attachment', function (Blueprint $t) {
            $t->increments('id');
            $t->unsignedInteger('user_id')->nullable();
            $t->string('panCard')->nullable();
            $t->string('farmer_file')->nullable();
            $t->string('gst_fssai')->nullable();
            $t->string('gstCard')->nullable();
            $t->string('fssaiCard')->nullable();
            $t->timestamps();
        });
        Schema::create('web_user_subscription', function (Blueprint $t) {
            $t->increments('id');
            $t->unsignedInteger('user_id')->nullable();
            $t->unsignedInteger('plan_id')->nullable();
            $t->string('payment_id')->nullable();
            $t->string('order_id')->nullable();
            $t->string('subscription_type')->nullable();
            $t->string('subscription_of')->nullable();
            $t->string('period_start')->nullable();
            $t->string('period_end')->nullable();
            $t->string('status')->nullable();
            $t->timestamps();
        });
        Schema::create('web_plan', function (Blueprint $t) {
            $t->increments('id');
            $t->string('title')->nullable();
            $t->integer('is_INR')->default(0);
            $t->integer('is_USD')->default(0);
            $t->integer('status')->default(1);
        });
        Schema::create('USDPlan', function (Blueprint $t) {
            $t->increments('id');
            $t->string('plan_name')->nullable();
            $t->integer('valid_months')->nullable();
            $t->integer('status')->default(1);
        });
        Schema::create('roles', function (Blueprint $t) {
            $t->increments('id');
            $t->string('role_name')->nullable();
        });
        Schema::create('category', function (Blueprint $t) {
            $t->increments('id');
            $t->string('category')->nullable();
        });
        Schema::create('vendorcategory', function (Blueprint $t) {
            $t->increments('id');
            $t->string('name')->nullable();
        });
        Schema::create('web_states', function (Blueprint $t) {
            $t->increments('id');
            $t->string('state_name')->nullable();
            $t->string('state_code')->nullable();
        });
        Schema::create('web_cities', function (Blueprint $t) {
            $t->increments('id');
            $t->string('city_name')->nullable();
            $t->unsignedInteger('state_id')->nullable();
        });

        DB::table('web_plan')->insert([
            'id' => 9,
            'title' => 'USD 2 Year',
            'is_INR' => 0,
            'is_USD' => 1,
            'status' => 1,
        ]);
        DB::table('USDPlan')->insert([
            'id' => 4,
            'plan_name' => '2 Year',
            'valid_months' => 24,
            'status' => 1,
        ]);
        DB::table('roles')->insert([
            ['id' => 5, 'role_name' => 'Buyer'],
            ['id' => 6, 'role_name' => 'Supplier'],
        ]);
    }

    public function test_verify_otp_after_app_usd_registration_returns_basic_details_and_skips_reregistration(): void
    {
        $appUser = User::create([
            'name' => 'USD Buyer',
            'email' => 'usd-buyer@example.com',
            'mobile' => 'usd-buyer@example.com',
            'companyname' => 'Gulf Rice LLC',
            'usd_role' => 5,
            'role' => 5,
            'country' => 'United Arab Emirates',
            'bagCategory' => 3,
            'userType' => 1,
            'user_from' => 'app',
            'status' => 1,
            'is_INR_active' => 0,
            'is_usd_active' => 1,
        ]);

        $save = $this->postJson('/api/portal/save/user', [
            'email' => 'usd-buyer@example.com',
            'platform' => 'web',
        ]);
        $save->assertOk()->assertJson(['status' => true]);
        $save->assertJsonPath('data.user_id', $appUser->id);

        $this->assertSame(1, User::query()->where('email', 'usd-buyer@example.com')->count());
        $portalUser = User::query()
            ->where('email', 'usd-buyer@example.com')
            ->first();
        $this->assertSame($appUser->id, (int) $portalUser->id);
        $this->assertNotNull($portalUser);
        $this->assertSame(2, (int) $portalUser->userType);
        $this->assertSame('web', $portalUser->user_from);

        $verify = $this->postJson('/api/portal/verify/otp', [
            'user_id' => $portalUser->id,
            'otp' => (string) $portalUser->fresh()->otp,
            'platform' => 'web',
        ]);
        $verify->assertOk()->assertJson([
            'status' => true,
            'hasBasicDetails' => true,
            'hasActivePlan' => true,
        ]);

        $token = (string) $verify->json('token');
        $this->assertNotSame('', $token);

        $details = $this->withHeaders([
            'Authorization' => 'Bearer '.$token,
            'X-Platform' => 'web',
        ])->getJson('/api/portal/get/user/details/'.$portalUser->id);
        $details->assertOk()->assertJson(['status' => true]);
        $this->assertSame('Gulf Rice LLC', $details->json('data.companyname'));
        $this->assertNotSame(0, (int) $details->json('data.usd_role'));
        $this->assertSame(5, (int) $details->json('data.usd_role'));
        $this->assertSame('United Arab Emirates', $details->json('data.country'));
        $this->assertSame(3, (int) $details->json('data.bagCategory'));

        $this->withHeaders([
            'Authorization' => 'Bearer '.$token,
            'X-Platform' => 'web',
        ])->postJson('/api/portal/logout', ['platform' => 'web'])->assertOk();

        $this->postJson('/api/portal/login/user', [
            'email' => 'usd-buyer@example.com',
            'platform' => 'web',
        ])->assertOk();

        $login = $this->postJson('/api/portal/verify/otp/login', [
            'email' => 'usd-buyer@example.com',
            'otp' => (string) $portalUser->fresh()->otp,
            'platform' => 'web',
        ]);
        $login->assertOk()->assertJson([
            'status' => true,
            'hasBasicDetails' => true,
            'hasActivePlan' => true,
        ]);
        $this->assertSame($appUser->id, (int) $login->json('data.id'));
        $this->assertSame('Gulf Rice LLC', $login->json('data.companyname'));
        $this->assertSame(5, (int) $login->json('data.usd_role'));
        $this->assertTrue(WebUserSubscriptionModel::query()->where('user_id', $portalUser->id)->exists());

        $this->postJson('/api/save/user', [
            'email' => 'usd-buyer@example.com',
        ])->assertOk();
        $this->assertSame(1, User::query()->where('email', 'usd-buyer@example.com')->count());
        $this->assertSame($appUser->id, (int) User::query()->where('email', 'usd-buyer@example.com')->value('id'));
        $this->assertSame(2, (int) User::query()->where('email', 'usd-buyer@example.com')->value('userType'));
        $this->assertSame(
            Carbon::now()->addYears(2)->format('Y-m-d'),
            (string) $login->json('planDetails.period_end')
        );
    }

    public function test_duplicate_with_active_paid_plan_is_preferred(): void
    {
        User::create(['email' => 'dup@example.com', 'mobile' => 'dup@example.com', 'userType' => 1, 'user_from' => 'app']);
        $paid = User::create(['email' => 'dup@example.com', 'mobile' => 'dup@example.com', 'userType' => 2, 'user_from' => 'web']);
        WebUserSubscriptionModel::create([
            'user_id' => $paid->id,
            'plan_id' => 9,
            'payment_id' => 'pay_1',
            'order_id' => 'order_1',
            'subscription_type' => 'yearly',
            'subscription_of' => 'usd',
            'period_start' => Carbon::now()->format('Y-m-d'),
            'period_end' => Carbon::now()->addYear()->format('Y-m-d'),
            'status' => 1,
        ]);

        $this->postJson('/api/portal/save/user', ['email' => 'dup@example.com', 'platform' => 'web'])
            ->assertOk()
            ->assertJsonPath('data.user_id', $paid->id);
    }

    public function test_ionic_account_keeps_its_fields_and_paid_plan_on_portal(): void
    {
        Schema::dropIfExists('orders');
        Schema::create('orders', function (Blueprint $t) {
            $t->increments('id');
            $t->integer('user_id');
            $t->string('start_date')->nullable();
            $t->string('end_date')->nullable();
            $t->string('amount')->nullable();
        });

        $expiry = Carbon::now()->addYears(3)->format('Y-m-d');
        $ionic = User::create([
            'name' => 'Ionic Buyer',
            'email' => 'ionic@example.com',
            'mobile' => '971500000000',
            'companyname' => 'Ionic Co',
            'role' => 0,
            'usd_role' => 5,
            'userType' => 1,
            'user_from' => 'app',
            'status' => 1,
            'is_INR_active' => 0,
            'is_usd_active' => 1,
            'expired_on' => $expiry,
        ]);
        DB::table('orders')->insert([
            'user_id' => $ionic->id,
            'start_date' => Carbon::now()->subMonths(2)->format('Y-m-d'),
            'end_date' => Carbon::now()->addMonths(10)->format('Y-m-d'),
            'amount' => '100',
        ]);

        $this->postJson('/api/portal/save/user', ['email' => 'ionic@example.com', 'platform' => 'web'])
            ->assertOk()
            ->assertJsonPath('data.user_id', $ionic->id);

        $verify = $this->postJson('/api/portal/verify/otp', [
            'user_id' => $ionic->id,
            'otp' => (string) $ionic->fresh()->otp,
            'platform' => 'web',
        ]);
        $verify->assertOk()->assertJson(['status' => true, 'hasActivePlan' => true, 'hasBasicDetails' => true]);
        $this->assertSame(5, (int) $verify->json('data.role'));
        $this->assertSame('yearly', $verify->json('planDetails.subscription_type'));
        $this->assertSame(1, WebUserSubscriptionModel::where('user_id', $ionic->id)->count());

        $ionic->refresh();
        $this->assertSame(0, (int) $ionic->role);
        $this->assertSame(5, (int) $ionic->usd_role);
        $this->assertSame(2, (int) $ionic->userType);
        $this->assertSame($expiry, (string) $ionic->expired_on);
    }

    public function test_domestic_ionic_market_flags_are_preserved(): void
    {
        $ionic = User::create([
            'name' => 'Domestic',
            'email' => 'domestic@example.com',
            'mobile' => '9876500000',
            'companyname' => 'Domestic Co',
            'role' => 5,
            'usd_role' => 6,
            'userType' => 1,
            'user_from' => 'app',
            'is_INR_active' => 1,
            'is_usd_active' => 1,
        ]);

        $this->postJson('/api/portal/save/user', ['email' => 'domestic@example.com', 'platform' => 'web'])->assertOk();
        $this->postJson('/api/portal/verify/otp', [
            'user_id' => $ionic->id,
            'otp' => (string) $ionic->fresh()->otp,
            'platform' => 'web',
        ])->assertOk();

        $ionic->refresh();
        $this->assertSame(1, (int) $ionic->is_INR_active);
        $this->assertSame(1, (int) $ionic->is_usd_active);
    }

    public function test_admin_account_cannot_use_portal(): void
    {
        User::create(['email' => 'admin@example.com', 'mobile' => '9000000000', 'role' => 2, 'userType' => 1, 'api_token' => 'admin-token']);

        $this->postJson('/api/portal/login/user', ['email' => 'admin@example.com', 'platform' => 'web'])->assertStatus(403);
        $this->postJson('/api/portal/save/user', ['mobile' => '9000000000', 'platform' => 'web'])->assertStatus(403);
        $this->assertSame(1, User::count());

        $this->withHeaders(['Authorization' => 'Bearer admin-token', 'X-Platform' => 'web'])
            ->getJson('/api/portal/get/user/details/'.User::value('id'))
            ->assertStatus(403);
    }

    public function test_portal_accepts_any_user_type_and_source(): void
    {
        $user = User::create([
            'email' => 'other@example.com',
            'mobile' => 'other@example.com',
            'userType' => 3,
            'user_from' => 'partner',
            'otp' => 4321,
        ]);

        $login = $this->postJson('/api/portal/verify/otp/login', [
            'email' => 'other@example.com',
            'otp' => '4321',
            'platform' => 'web',
        ])->assertOk();

        $this->withHeaders(['Authorization' => 'Bearer '.$login->json('token'), 'X-Platform' => 'web'])
            ->getJson('/api/portal/get/user/details/'.$user->id)
            ->assertOk();
    }

    public function test_web_login_reuses_existing_app_account_with_the_same_email(): void
    {
        $appUser = User::create([
            'name' => 'App Buyer',
            'email' => 'sandeep@gmail.com',
            'mobile' => 'sandeep@gmail.com',
            'userType' => 1,
            'user_from' => 'app',
            'status' => 1,
            'is_usd_active' => 1,
        ]);

        $loginStart = $this->postJson('/api/portal/login/user', [
            'email' => 'sandeep@gmail.com',
            'platform' => 'web',
        ]);
        $loginStart->assertOk()->assertJson(['status' => true]);
        $loginStart->assertJsonPath('data.id', $appUser->id);

        $this->assertSame(1, User::query()->where('email', 'sandeep@gmail.com')->count());
        $this->assertSame(2, (int) $appUser->fresh()->userType);
        $this->assertSame('web', $appUser->fresh()->user_from);

        $login = $this->postJson('/api/portal/verify/otp/login', [
            'email' => 'sandeep@gmail.com',
            'otp' => (string) $appUser->fresh()->otp,
            'platform' => 'web',
        ]);
        $login->assertOk()->assertJson(['status' => true]);
        $this->assertSame($appUser->id, (int) $login->json('data.id'));
        $this->assertSame(2, (int) $login->json('data.userType'));
    }

    public function test_app_login_accepts_account_after_portal_sets_web_user_type(): void
    {
        $user = User::create([
            'name' => 'Shared Buyer',
            'email' => 'shared-login@example.com',
            'mobile' => 'shared-login@example.com',
            'password' => bcrypt('secret123'),
            'userType' => 1,
            'user_from' => 'app',
            'status' => 1,
            'role' => 5,
            'is_usd_active' => 1,
            'is_INR_active' => 0,
        ]);

        $this->postJson('/api/portal/save/user', [
            'email' => 'shared-login@example.com',
            'platform' => 'web',
        ])->assertOk();
        $this->assertSame(2, (int) $user->fresh()->userType);

        $appLogin = $this->postJson('/api/login', [
            'email' => 'shared-login@example.com',
            'password' => 'secret123',
        ]);
        $appLogin->assertOk()->assertJson(['status' => 'success']);
        $this->assertSame($user->id, (int) $appLogin->json('user.id'));
        $this->assertSame(1, User::query()->where('email', 'shared-login@example.com')->count());
    }

    public function test_portal_usd_registration_fields_are_saved_and_returned_after_otp(): void
    {
        $save = $this->postJson('/api/portal/save/user', [
            'email' => 'portal-usd@example.com',
            'platform' => 'web',
        ]);
        $save->assertOk();

        $portalUser = User::query()
            ->where('userType', 2)
            ->where('email', 'portal-usd@example.com')
            ->first();
        $this->assertNotNull($portalUser);

        $verify = $this->postJson('/api/portal/verify/otp', [
            'user_id' => $portalUser->id,
            'otp' => (string) $portalUser->fresh()->otp,
            'platform' => 'web',
        ]);
        $verify->assertOk();
        $this->assertFalse((bool) $verify->json('hasBasicDetails'));

        $token = (string) $verify->json('token');
        $this->withHeaders([
            'Authorization' => 'Bearer '.$token,
            'X-Platform' => 'web',
        ])->postJson('/api/portal/update/user/details', [
            'user_id' => $portalUser->id,
            'companyname' => 'Atlantic Rice Co',
            'usd_role' => 6,
            'country' => 'United States',
            'bagCategory' => 2,
            'name' => 'Atlantic Buyer',
        ])->assertOk()->assertJson(['status' => true]);

        $portalUser->refresh();
        $this->assertSame('Atlantic Rice Co', $portalUser->companyname);
        $this->assertSame(6, (int) $portalUser->usd_role);
        $this->assertSame('United States', $portalUser->country);
        $this->assertSame(2, (int) $portalUser->bagCategory);

        $details = $this->withHeaders([
            'Authorization' => 'Bearer '.$token,
            'X-Platform' => 'web',
        ])->getJson('/api/portal/get/user/details/'.$portalUser->id);
        $details->assertOk();
        $this->assertSame('Atlantic Rice Co', $details->json('data.companyname'));
        $this->assertSame(6, (int) $details->json('data.usd_role'));
        $this->assertSame('United States', $details->json('data.country'));
        $this->assertSame(2, (int) $details->json('data.bagCategory'));

        $this->withHeaders([
            'Authorization' => 'Bearer '.$token,
            'X-Platform' => 'web',
        ])->postJson('/api/portal/logout', ['platform' => 'web'])->assertOk();

        $this->postJson('/api/portal/login/user', [
            'email' => 'portal-usd@example.com',
            'platform' => 'web',
        ])->assertOk();

        $login = $this->postJson('/api/portal/verify/otp/login', [
            'email' => 'portal-usd@example.com',
            'otp' => (string) $portalUser->fresh()->otp,
            'platform' => 'web',
        ]);
        $login->assertOk()->assertJson([
            'status' => true,
            'hasBasicDetails' => true,
            'hasActivePlan' => true,
        ]);
    }

    public function test_portal_does_not_add_duplicate_accounts_for_formatted_identifiers(): void
    {
        $mobileUser = User::create([
            'mobile' => '+91 98765-43210',
            'userType' => 1,
            'user_from' => 'app',
            'role' => 5,
        ]);
        $emailUser = User::create([
            'mobile' => ' Stored@Example.com ',
            'userType' => 1,
            'user_from' => 'app',
            'role' => 5,
        ]);

        $this->postJson('/api/portal/login/user', ['mobile' => '9876543210', 'platform' => 'web'])
            ->assertOk()
            ->assertJsonPath('data.id', $mobileUser->id);
        $this->postJson('/api/portal/save/user', ['mobile' => '09876543210', 'platform' => 'web'])
            ->assertOk()
            ->assertJsonPath('data.user_id', $mobileUser->id);
        $this->postJson('/api/portal/save/user', ['email' => 'stored@example.com', 'platform' => 'web'])
            ->assertOk()
            ->assertJsonPath('data.user_id', $emailUser->id);
        $this->postJson('/api/portal/save/user', [
            'email' => 'new-address@example.com',
            'mobile' => '9876543210',
            'platform' => 'web',
        ])->assertStatus(422);

        $this->assertSame(2, User::count());

        $this->postJson('/api/portal/save/user', ['mobile' => '+919123456780', 'platform' => 'web'])->assertOk();
        $this->postJson('/api/portal/login/user', ['mobile' => '9123456780', 'platform' => 'web'])->assertOk();
        $this->assertSame(1, User::where('mobile', '9123456780')->count());
        $this->assertSame(3, User::count());
    }

    public function test_profile_update_rejects_email_used_by_another_account(): void
    {
        User::create([
            'mobile' => 'Taken@Example.com',
            'userType' => 1,
            'user_from' => 'app',
            'role' => 5,
        ]);
        $user = User::create([
            'mobile' => '9876543210',
            'userType' => 2,
            'user_from' => 'web',
            'role' => 5,
            'api_token' => 'profile-token',
        ]);

        $this->withHeaders(['Authorization' => 'Bearer profile-token', 'X-Platform' => 'web'])
            ->postJson('/api/portal/update/user/details', [
                'user_id' => $user->id,
                'personal_details' => ['firstname' => 'Test', 'email' => 'taken@example.com'],
            ])
            ->assertStatus(422);

        $this->assertNull($user->fresh()->email);
    }
}
