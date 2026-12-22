<?php

namespace Tests\Feature;

use App\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class UsdPlanAdminPageTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Schema::dropIfExists('USDPlan');
        Schema::dropIfExists('permissions');
        Schema::dropIfExists('modules');
        Schema::dropIfExists('roles');
        Schema::dropIfExists('chatStatus');
        Schema::dropIfExists('users');

        Schema::create('users', function ($t) {
            $t->increments('id');
            $t->string('name')->nullable();
            $t->string('email')->nullable();
            $t->string('password')->nullable();
            $t->integer('role')->nullable();
            $t->rememberToken()->nullable();
            $t->timestamps();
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
        Schema::create('modules', function ($t) {
            $t->increments('id');
            $t->string('name')->nullable();
            $t->string('icon')->nullable();
            $t->string('slug')->nullable();
            $t->integer('sort_order')->nullable();
            $t->integer('status')->nullable();
            $t->integer('is_treeview')->nullable();
        });
        Schema::create('permissions', function ($t) {
            $t->increments('id');
            $t->unsignedInteger('module_id')->nullable();
            $t->string('route_name')->nullable();
            $t->integer('status')->nullable();
        });
        Schema::create('USDPlan', function ($t) {
            $t->increments('id');
            $t->string('plan_name')->nullable();
            $t->string('plan_desc')->nullable();
            $t->integer('valid_months')->nullable();
            $t->integer('actual_price')->nullable();
            $t->integer('discounted_prie')->nullable();
            $t->string('actual_price_usd')->nullable();
            $t->string('discounted_price_usd')->nullable();
            $t->integer('status')->default(1);
            $t->timestamps();
        });

        DB::table('roles')->insert([
            'id' => 2,
            'name' => 'admin',
            'modules' => json_encode([]),
        ]);
        DB::table('chatStatus')->insert(['id' => 1, 'status' => 1]);
        DB::table('USDPlan')->insert([
            'plan_name' => 'Gold',
            'plan_desc' => 'USD gold plan',
            'valid_months' => 12,
            'actual_price' => 1000,
            'discounted_prie' => 800,
            'actual_price_usd' => '20',
            'discounted_price_usd' => '15',
            'status' => 1,
        ]);
    }

    public function test_guest_is_redirected_to_login_instead_of_server_error(): void
    {
        $response = $this->get('/administrator/master/get/usd/plan');

        $response->assertRedirect('/administrator/login');
    }

    public function test_logged_in_admin_can_open_usd_plan_page(): void
    {
        $admin = User::create([
            'name' => 'Admin',
            'email' => 'admin@example.com',
            'password' => bcrypt('secret'),
            'role' => 2,
        ]);

        $response = $this->actingAs($admin)->get('/administrator/master/get/usd/plan');

        $response->assertOk();
        $response->assertSee('USD Plans');
        $response->assertSee('Gold');
    }
}
