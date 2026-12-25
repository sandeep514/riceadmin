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
        User::create([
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

        $portalUser = User::query()
            ->where('userType', 2)
            ->where('email', 'usd-buyer@example.com')
            ->first();
        $this->assertNotNull($portalUser);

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
        $this->assertSame('Gulf Rice LLC', $login->json('data.companyname'));
        $this->assertSame(5, (int) $login->json('data.usd_role'));
        $this->assertTrue(WebUserSubscriptionModel::query()->where('user_id', $portalUser->id)->exists());
        $this->assertSame(
            Carbon::now()->addYears(2)->format('Y-m-d'),
            (string) $login->json('planDetails.period_end')
        );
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
}
