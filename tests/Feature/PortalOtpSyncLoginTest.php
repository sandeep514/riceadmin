<?php

namespace Tests\Feature;

use App\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class PortalOtpSyncLoginTest extends TestCase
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
            $t->string('subscription_type')->nullable();
            $t->string('period_start')->nullable();
            $t->string('period_end')->nullable();
            $t->string('status')->nullable();
            $t->timestamps();
        });
        Schema::create('web_plan', function (Blueprint $t) {
            $t->increments('id');
            $t->string('name')->nullable();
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
    }

    public function test_login_otp_is_written_to_app_and_web_portal_rows(): void
    {
        $appUser = User::create([
            'name' => 'App Portal User',
            'email' => 'shared@example.com',
            'mobile' => 'shared@example.com',
            'otp' => 1111,
            'userType' => 2,
            'user_from' => 'app',
        ]);
        $webUser = User::create([
            'name' => 'Web Portal User',
            'email' => 'shared@example.com',
            'mobile' => 'shared@example.com',
            'otp' => 2222,
            'userType' => 2,
            'user_from' => 'web',
        ]);
        $legacyAppUser = User::create([
            'name' => 'Legacy App User',
            'email' => 'legacy@example.com',
            'mobile' => 'shared@example.com',
            'otp' => 3333,
            'userType' => 1,
            'user_from' => 'app',
        ]);

        $response = $this->postJson('/api/portal/login/user', [
            'email' => 'shared@example.com',
            'platform' => 'web',
        ]);

        $response->assertOk()->assertJson(['status' => true]);

        $appUser->refresh();
        $webUser->refresh();
        $legacyAppUser->refresh();

        $this->assertNotSame(1111, (int) $appUser->otp);
        $this->assertSame((int) $webUser->otp, (int) $appUser->otp);
        $this->assertSame(3333, (int) $legacyAppUser->otp);
    }

    public function test_web_and_mobile_can_verify_the_shared_otp(): void
    {
        $appUser = User::create([
            'name' => 'App Portal User',
            'email' => 'login@example.com',
            'mobile' => 'login@example.com',
            'otp' => 1111,
            'userType' => 2,
            'user_from' => 'app',
            'status' => 1,
            'is_active_by_admin' => 1,
            'is_deactivated' => 0,
        ]);
        $webUser = User::create([
            'name' => 'Web Portal User',
            'email' => 'login@example.com',
            'mobile' => 'login@example.com',
            'otp' => 2222,
            'userType' => 2,
            'user_from' => 'web',
            'status' => 1,
            'is_active_by_admin' => 1,
            'is_deactivated' => 0,
        ]);

        $this->postJson('/api/portal/login/user', [
            'email' => 'login@example.com',
            'platform' => 'web',
        ])->assertOk();

        $otp = (string) $webUser->fresh()->otp;

        $webLogin = $this->postJson('/api/portal/verify/otp/login', [
            'email' => 'login@example.com',
            'otp' => $otp,
            'platform' => 'web',
        ]);
        $webLogin->assertOk()->assertJson([
            'status' => true,
            'platform' => 'web',
        ]);
        $this->assertSame($webUser->id, (int) $webLogin->json('data.id'));

        $mobileLogin = $this->postJson('/api/portal/verify/otp/login', [
            'email' => 'login@example.com',
            'otp' => $otp,
            'platform' => 'mobile',
        ]);
        $mobileLogin->assertOk()->assertJson([
            'status' => true,
            'platform' => 'mobile',
        ]);
        $this->assertSame($appUser->id, (int) $mobileLogin->json('data.id'));
    }
}
