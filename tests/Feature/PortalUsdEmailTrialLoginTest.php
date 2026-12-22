<?php

namespace Tests\Feature;

use App\User;
use App\WebUserSubscriptionModel;
use Carbon\Carbon;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class PortalUsdEmailTrialLoginTest extends TestCase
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
            $t->integer('otp')->nullable();
            $t->tinyInteger('userType')->nullable();
            $t->string('user_from')->nullable();
            $t->string('api_token')->nullable();
            $t->string('mobile_api_token')->nullable();
            $t->integer('role')->nullable();
            $t->tinyInteger('status')->default(1);
            $t->tinyInteger('is_active_by_admin')->default(1);
            $t->tinyInteger('is_deactivated')->default(0);
            $t->tinyInteger('is_INR_active')->default(0);
            $t->tinyInteger('is_usd_active')->default(0);
            $t->date('expired_on')->nullable();
            $t->text('has_validation')->nullable();
            $t->string('country')->nullable();
            $t->timestamps();
        });
        Schema::create('web_personal_details', function (Blueprint $t) {
            $t->increments('id');
            $t->unsignedInteger('user_id')->nullable();
            $t->string('state')->nullable();
            $t->string('district')->nullable();
            $t->timestamps();
        });
        Schema::create('web_business_details', function (Blueprint $t) {
            $t->increments('id');
            $t->unsignedInteger('user_id')->nullable();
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
    }

    public function test_email_registration_creates_two_year_usd_trial_subscription(): void
    {
        $this->postJson('/api/portal/save/user', [
            'email' => 'usd-buyer@example.com',
            'platform' => 'web',
        ])->assertOk()->assertJson(['status' => true]);

        $user = User::query()->where('email', 'usd-buyer@example.com')->where('userType', 2)->first();
        $this->assertNotNull($user);

        $subscription = WebUserSubscriptionModel::query()->where('user_id', $user->id)->first();
        $this->assertNotNull($subscription);
        $this->assertSame('trial', $subscription->subscription_type);
        $this->assertSame('usd', $subscription->subscription_of);
        $this->assertSame(9, (int) $subscription->plan_id);
        $this->assertSame(Carbon::now()->addYears(2)->format('Y-m-d'), $subscription->period_end);
    }

    public function test_email_otp_login_matches_inr_login_response_and_has_active_plan(): void
    {
        $mobileUser = User::create([
            'name' => 'INR User',
            'mobile' => '9876543210',
            'otp' => 1234,
            'userType' => 2,
            'user_from' => 'web',
            'status' => 1,
            'is_active_by_admin' => 1,
            'is_INR_active' => 1,
            'is_usd_active' => 0,
        ]);
        $emailUser = User::create([
            'name' => 'USD User',
            'email' => 'usd-login@example.com',
            'mobile' => 'usd-login@example.com',
            'otp' => 5678,
            'userType' => 2,
            'user_from' => 'web',
            'status' => 1,
            'is_active_by_admin' => 1,
            'is_INR_active' => 0,
            'is_usd_active' => 1,
        ]);

        $inrLogin = $this->postJson('/api/portal/verify/otp/login', [
            'mobile' => '9876543210',
            'otp' => '1234',
            'platform' => 'web',
        ]);
        $usdLogin = $this->postJson('/api/portal/verify/otp/login', [
            'email' => 'usd-login@example.com',
            'otp' => '5678',
            'platform' => 'web',
        ]);

        $inrLogin->assertOk()->assertJson(['status' => true]);
        $usdLogin->assertOk()->assertJson(['status' => true]);

        $this->assertSame(array_keys($inrLogin->json()), array_keys($usdLogin->json()));
        $this->assertTrue($usdLogin->json('hasActivePlan'));
        $this->assertTrue($usdLogin->json('hasTrialDone'));
        $this->assertSame('usd', $usdLogin->json('planDetails.subscription_of'));
        $this->assertSame($emailUser->id, (int) $usdLogin->json('data.id'));
        $this->assertSame($mobileUser->id, (int) $inrLogin->json('data.id'));
        $this->assertNotEmpty($usdLogin->json('token'));
        $this->assertNotEmpty($inrLogin->json('token'));
    }

    public function test_mobile_registration_does_not_create_usd_trial(): void
    {
        $this->postJson('/api/portal/save/user', [
            'mobile' => '9123456780',
            'platform' => 'web',
        ])->assertOk();

        $user = User::query()->where('mobile', '9123456780')->where('userType', 2)->first();
        $this->assertNotNull($user);
        $this->assertSame(0, WebUserSubscriptionModel::query()->where('user_id', $user->id)->count());
    }
}
