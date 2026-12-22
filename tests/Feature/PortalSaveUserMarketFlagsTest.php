<?php

namespace Tests\Feature;

use App\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class PortalSaveUserMarketFlagsTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Schema::dropIfExists('users');
        Schema::create('users', function (Blueprint $t) {
            $t->increments('id');
            $t->string('name')->nullable();
            $t->string('email')->nullable();
            $t->string('password')->nullable();
            $t->string('mobile')->nullable();
            $t->integer('otp')->nullable();
            $t->tinyInteger('userType')->nullable();
            $t->string('user_from')->nullable();
            $t->tinyInteger('status')->default(1);
            $t->tinyInteger('is_INR_active')->default(0);
            $t->tinyInteger('is_usd_active')->default(0);
            $t->string('country')->nullable();
            $t->timestamps();
        });
    }

    public function test_mobile_registration_sets_inr_active_and_usd_inactive(): void
    {
        $response = $this->postJson('/api/portal/save/user', [
            'mobile' => '1234567890',
            'platform' => 'web',
        ]);

        $response->assertOk()->assertJson(['status' => true]);

        $user = User::query()->where('mobile', '1234567890')->where('userType', 2)->first();
        $this->assertNotNull($user);
        $this->assertSame(1, (int) $user->is_INR_active);
        $this->assertSame(0, (int) $user->is_usd_active);
    }

    public function test_email_registration_sets_usd_active_and_inr_inactive(): void
    {
        $response = $this->postJson('/api/portal/save/user', [
            'email' => 'buyer@example.com',
            'platform' => 'web',
        ]);

        $response->assertOk()->assertJson(['status' => true]);

        $user = User::query()->where('email', 'buyer@example.com')->where('userType', 2)->first();
        $this->assertNotNull($user);
        $this->assertSame(0, (int) $user->is_INR_active);
        $this->assertSame(1, (int) $user->is_usd_active);
    }
}
