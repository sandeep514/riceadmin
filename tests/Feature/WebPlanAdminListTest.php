<?php

namespace Tests\Feature;

use App\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class WebPlanAdminListTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Schema::dropIfExists('web_plan');
        Schema::dropIfExists('category');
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
            $t->string('role_name')->nullable();
            $t->text('modules')->nullable();
            $t->string('type')->nullable();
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
        Schema::create('category', function ($t) {
            $t->increments('id');
            $t->string('category')->nullable();
        });
        Schema::create('web_plan', function ($t) {
            $t->increments('id');
            $t->string('title')->nullable();
            $t->unsignedInteger('role_id')->nullable();
            $t->unsignedInteger('category_id')->nullable();
            $t->integer('status')->default(1);
            $t->timestamps();
        });

        DB::table('roles')->insert([
            'id' => 2,
            'role_name' => 'admin',
            'modules' => json_encode([]),
            'type' => 'admin',
        ]);
        DB::table('roles')->insert([
            'id' => 12,
            'role_name' => 'Buyer',
            'modules' => json_encode([]),
            'type' => 'web',
        ]);
        DB::table('chatStatus')->insert(['id' => 1, 'status' => 1]);
        DB::table('category')->insert([
            'id' => 7,
            'category' => 'Broker',
        ]);
        DB::table('web_plan')->insert([
            [
                'id' => 1,
                'title' => 'buyer_broker',
                'role_id' => 12,
                'category_id' => 7,
                'status' => 1,
            ],
            [
                'id' => 2,
                'title' => 'legacy_plan',
                'role_id' => null,
                'category_id' => null,
                'status' => 1,
            ],
        ]);
    }

    public function test_web_plans_list_shows_role_and_category_with_ids_and_search(): void
    {
        $admin = User::create([
            'name' => 'Admin',
            'email' => 'admin@example.com',
            'password' => bcrypt('secret'),
            'role' => 2,
        ]);

        $response = $this->actingAs($admin)->get('/administrator/web/plans');

        $response->assertOk();
        $response->assertSee('Web Plans');
        $response->assertSee('Role');
        $response->assertSee('Category');
        $response->assertSee('Buyer (12)');
        $response->assertSee('Broker (7)');
        $response->assertSee('buyer_broker');
        $response->assertSee('legacy_plan');
        $response->assertSee('web-plans-table', false);
        $response->assertSee('searching: true', false);
    }

    public function test_missing_role_row_falls_back_to_plan_title_name(): void
    {
        DB::table('category')->insert([
            'id' => 46,
            'category' => 'Data Analytics Companies',
        ]);
        DB::table('web_plan')->insert([
            'id' => 3,
            'title' => 'Market_analyst_data_analytics_companies',
            'role_id' => 15,
            'category_id' => 46,
            'status' => 1,
        ]);

        $admin = User::create([
            'name' => 'Admin',
            'email' => 'admin@example.com',
            'password' => bcrypt('secret'),
            'role' => 2,
        ]);

        $response = $this->actingAs($admin)->get('/administrator/web/plans');

        $response->assertOk();
        $response->assertSee('Market Analyst (15)');
        $response->assertSee('Data Analytics Companies (46)');
        $response->assertDontSee('-- (15)');
    }

    public function test_same_role_id_shows_one_role_name_when_title_category_slug_differs(): void
    {
        DB::table('category')->insert([
            ['id' => 46, 'category' => 'Data Analytics Companies'],
            ['id' => 48, 'category' => 'Agri-Market Intelligence Firms'],
        ]);
        DB::table('web_plan')->insert([
            [
                'id' => 3,
                'title' => 'Market_analyst_data_analytics_companies',
                'role_id' => 15,
                'category_id' => 46,
                'status' => 1,
            ],
            [
                'id' => 4,
                'title' => 'Market_analyst_agrimarket_intelligence_firms',
                'role_id' => 15,
                'category_id' => 48,
                'status' => 1,
            ],
        ]);

        $admin = User::create([
            'name' => 'Admin',
            'email' => 'admin@example.com',
            'password' => bcrypt('secret'),
            'role' => 2,
        ]);

        $response = $this->actingAs($admin)->get('/administrator/web/plans');

        $response->assertOk();
        $this->assertSame(2, substr_count($response->getContent(), 'Market Analyst (15)'));
        $response->assertDontSee('Market Analyst Agrimarket Intelligence Firms (15)');
        $response->assertSee('Agri-Market Intelligence Firms (48)');
    }
}
