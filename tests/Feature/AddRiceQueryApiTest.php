<?php

namespace Tests\Feature;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class AddRiceQueryApiTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Schema::dropIfExists('buy_query');
        Schema::dropIfExists('USD_defaultmaster');
        Schema::dropIfExists('users');

        Schema::create('users', function (Blueprint $t) {
            $t->increments('id');
            $t->string('name')->nullable();
            $t->string('email')->nullable();
            $t->string('mobile')->nullable();
            $t->string('country')->nullable();
            $t->tinyInteger('userType')->nullable();
            $t->timestamps();
        });

        Schema::create('USD_defaultmaster', function (Blueprint $t) {
            $t->increments('id');
            $t->string('bag_size')->nullable();
            $t->string('bag_type')->nullable();
            $t->timestamps();
        });

        Schema::create('buy_query', function (Blueprint $t) {
            $t->increments('id');
            $t->string('PackingType')->nullable();
            $t->string('mobile')->nullable();
            $t->string('partyName')->nullable();
            $t->string('portName')->nullable();
            $t->string('qualityName')->nullable();
            $t->string('quantity')->nullable();
            $t->text('remarks')->nullable();
            $t->string('qualityType')->nullable();
            $t->integer('validDays')->nullable();
            $t->string('validDate')->nullable();
            $t->integer('user')->nullable();
            $t->integer('status')->default(0);
            $t->timestamps();
        });

        DB::table('USD_defaultmaster')->insert([
            'id' => 50,
            'bag_size' => '39kg',
            'bag_type' => 'Non-woven',
        ]);
    }

    public function test_portal_user_can_add_rice_query(): void
    {
        DB::table('users')->insert([
            'id' => 31892,
            'name' => 'Portal Buyer',
            'email' => 'buyer@example.com',
            'mobile' => '3223323223',
            'country' => 'India',
            'userType' => 2,
        ]);

        $response = $this->postJson('/api/add/rice/query', [
            'selectedQualityType' => 'basmati',
            'quality' => '1121 Golden Parboiled (Conventional)',
            'changePackingType' => '50',
            'mobile' => '3223323223',
            'party' => 'pardeep',
            'portName' => 'Aabnera',
            'quantity' => '22',
            'remarks' => '',
            'user' => 31892,
            'validDays' => 0,
        ]);

        $response->assertOk()
            ->assertJsonPath('status', true)
            ->assertJsonPath('data.partyName', 'pardeep')
            ->assertJsonPath('data.qualityName', '1121 Golden Parboiled (Conventional)');

        $this->assertDatabaseHas('buy_query', [
            'user' => 31892,
            'partyName' => 'pardeep',
            'portName' => 'Aabnera',
            'PackingType' => '50',
        ]);
    }

    public function test_app_user_can_add_rice_query(): void
    {
        DB::table('users')->insert([
            'id' => 224,
            'name' => 'App Buyer',
            'email' => 'app@example.com',
            'mobile' => '9999999999',
            'country' => 'UAE',
            'userType' => 1,
        ]);

        $response = $this->postJson('/api/add/rice/query', [
            'selectedQualityType' => 'basmati',
            'quality' => '1121 Creamy Parboiled (Conventional)',
            'changePackingType' => '50',
            'mobile' => '9999999999',
            'party' => 'sandeepp',
            'portName' => 'Jebel Ali',
            'quantity' => '10',
            'remarks' => '',
            'user' => 224,
            'validDays' => 0,
        ]);

        $response->assertOk()
            ->assertJsonPath('status', true)
            ->assertJsonPath('data.user', 224);
    }
}
