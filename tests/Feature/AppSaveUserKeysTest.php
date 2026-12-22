<?php

namespace Tests\Feature;

use App\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class AppSaveUserKeysTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Schema::dropIfExists('users');
        Schema::dropIfExists('trialPeriod');
        Schema::dropIfExists('freeTrialMonths');
        Schema::dropIfExists('web_user_subscription');
        Schema::dropIfExists('web_plan');
        Schema::dropIfExists('USDPlan');

        Schema::create('users', function (Blueprint $t) {
            $t->increments('id');
            $t->string('name')->nullable();
            $t->string('email')->nullable();
            $t->string('password')->nullable();
            $t->string('mobile')->nullable();
            $t->string('companyname')->nullable();
            $t->integer('otp')->nullable();
            $t->integer('role')->nullable();
            $t->integer('usd_role')->nullable();
            $t->integer('bagCategory')->nullable();
            $t->tinyInteger('userType')->nullable();
            $t->string('user_from')->nullable();
            $t->tinyInteger('status')->default(1);
            $t->tinyInteger('is_INR_active')->default(0);
            $t->tinyInteger('is_usd_active')->default(0);
            $t->string('country')->nullable();
            $t->string('zip_code')->nullable();
            $t->string('import_port')->nullable();
            $t->string('address')->nullable();
            $t->string('contact_person_name')->nullable();
            $t->date('expired_on')->nullable();
            $t->string('transaction_id')->nullable();
            $t->integer('planId')->nullable();
            $t->timestamps();
        });
        Schema::create('trialPeriod', function (Blueprint $t) {
            $t->increments('id');
            $t->integer('month')->nullable();
        });
        Schema::create('freeTrialMonths', function (Blueprint $t) {
            $t->increments('id');
            $t->integer('month')->nullable();
        });
        Schema::create('web_plan', function (Blueprint $t) {
            $t->increments('id');
            $t->string('title')->nullable();
            $t->integer('is_USD')->default(0);
            $t->integer('status')->default(1);
        });
        Schema::create('USDPlan', function (Blueprint $t) {
            $t->increments('id');
            $t->string('plan_name')->nullable();
            $t->integer('valid_months')->nullable();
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

        \Illuminate\Support\Facades\DB::table('web_plan')->insert([
            'id' => 9,
            'title' => 'USD Plan',
            'is_USD' => 1,
            'status' => 1,
        ]);
    }

    public function test_legacy_mobile_registration_keeps_old_keys_and_adds_portal_keys(): void
    {
        $response = $this->postJson('/api/save/user', [
            'username' => 'Live App User',
            'email' => 'live-app@example.com',
            'password' => 'secret123',
            'mobile' => '9876543210',
            'companyname' => 'Live Co',
            'userState' => 'buyer',
            'bagCategory' => 1,
        ]);

        $response->assertOk()
            ->assertJson([
                'error' => null,
                'status' => true,
                'message' => 'Registered Successfully!',
            ])
            ->assertJsonPath('data.user_id', $response->json('data.id'))
            ->assertJsonPath('data.mobile', '9876543210')
            ->assertJsonPath('isVerified', true)
            ->assertJsonPath('hasBasicDetails', true);

        $this->assertArrayHasKey('hasActivePlan', $response->json());
        $this->assertArrayHasKey('hasTrialDone', $response->json());
        $this->assertArrayHasKey('planDetails', $response->json());
        $this->assertSame('Live App User', $response->json('data.name'));
        $this->assertSame('live-app@example.com', $response->json('data.email'));
    }

    public function test_email_otp_style_registration_matches_portal_keys(): void
    {
        $response = $this->postJson('/api/save/user', [
            'email' => 'usd-app@example.com',
        ]);

        $response->assertOk()
            ->assertJson([
                'error' => null,
                'status' => true,
                'message' => 'Registered Successfully!',
                'isVerified' => true,
                'hasBasicDetails' => false,
                'hasActivePlan' => true,
                'hasTrialDone' => true,
            ])
            ->assertJsonPath('data.user_id', $response->json('data.id'))
            ->assertJsonPath('planDetails.planId', 9)
            ->assertJsonPath('planDetails.planName', 'USD Plan')
            ->assertJsonPath('planDetails.status', 1)
            ->assertJsonPath('planDetails.subscription_of', 'usd');

        $user = User::query()->where('email', 'usd-app@example.com')->where('userType', 1)->first();
        $this->assertNotNull($user);
        $this->assertSame(0, (int) $user->is_INR_active);
        $this->assertSame(1, (int) $user->is_usd_active);
        $this->assertSame('usd-app@example.com', $user->mobile);
        $this->assertSame(\Carbon\Carbon::now()->addYears(2)->format('Y-m-d'), $response->json('planDetails.period_end'));
    }

    public function test_mobile_otp_style_registration_sets_inr_flags(): void
    {
        $response = $this->postJson('/api/save/user', [
            'mobile' => '9123456780',
        ]);

        $response->assertOk()
            ->assertJson([
                'error' => null,
                'status' => true,
                'message' => 'Registered Successfully!',
                'isVerified' => true,
                'hasBasicDetails' => false,
                'hasActivePlan' => false,
                'hasTrialDone' => false,
            ]);

        $user = User::query()->where('mobile', '9123456780')->where('userType', 1)->first();
        $this->assertNotNull($user);
        $this->assertSame(1, (int) $user->is_INR_active);
        $this->assertSame(0, (int) $user->is_usd_active);
        $this->assertSame($user->id, (int) $response->json('data.user_id'));
    }
}
