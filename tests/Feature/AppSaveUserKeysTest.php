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
            ])
            ->assertJsonPath('data.user_id', $response->json('data.id'))
            ->assertJsonPath('data.mobile', '9876543210')
            ->assertJsonPath('isVerified', true);

        $this->assertNotEmpty($response->json('message'));
        $this->assertSame('Live App User', $response->json('data.name'));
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
                'isVerified' => true,
            ])
            ->assertJsonPath('data.user_id', $response->json('data.id'));

        $user = User::query()->where('email', 'usd-app@example.com')->where('userType', 1)->first();
        $this->assertNotNull($user);
        $this->assertSame(0, (int) $user->is_INR_active);
        $this->assertSame(1, (int) $user->is_usd_active);
        $this->assertSame('usd-app@example.com', $user->mobile);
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
                'isVerified' => true,
            ]);

        $user = User::query()->where('mobile', '9123456780')->where('userType', 1)->first();
        $this->assertNotNull($user);
        $this->assertSame(1, (int) $user->is_INR_active);
        $this->assertSame(0, (int) $user->is_usd_active);
        $this->assertSame($user->id, (int) $response->json('data.user_id'));
    }
}
