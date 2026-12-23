<?php

namespace Tests\Feature;

use App\PaddyPrice;
use App\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class PaddyPriceAutoSearchTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        foreach ([
            'paddy_prices',
            'paddy_qualities',
            'paddyMandi',
            'paddyStates',
            'paddy_price_defaults',
            'paddy_trade_current_status',
            'app_settings',
            'permissions',
            'modules',
            'roles',
            'chatStatus',
            'users',
        ] as $table) {
            Schema::dropIfExists($table);
        }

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
        Schema::create('app_settings', function ($t) {
            $t->increments('id');
            $t->string('call_now_from')->nullable();
            $t->string('call_now_to')->nullable();
            $t->string('market_from')->nullable();
            $t->string('market_to')->nullable();
            $t->string('paddy_market_from')->nullable();
            $t->string('paddy_market_to')->nullable();
            $t->integer('paddy_market_override_status')->nullable();
            $t->timestamp('paddy_market_override_until')->nullable();
            $t->timestamps();
        });
        Schema::create('paddy_trade_current_status', function ($t) {
            $t->increments('id');
            $t->integer('currentStatus')->nullable();
            $t->string('message')->nullable();
            $t->timestamps();
        });
        Schema::create('paddy_price_defaults', function ($t) {
            $t->increments('id');
            $t->string('default_view_by')->nullable();
            $t->timestamps();
        });
        Schema::create('paddyStates', function ($t) {
            $t->increments('id');
            $t->string('state')->nullable();
            $t->integer('status')->default(1);
            $t->integer('order_no')->nullable();
        });
        Schema::create('paddyMandi', function ($t) {
            $t->increments('id');
            $t->string('mandi')->nullable();
            $t->unsignedInteger('state_id')->nullable();
            $t->integer('status')->default(1);
            $t->integer('order_no')->nullable();
        });
        Schema::create('paddy_qualities', function ($t) {
            $t->increments('id');
            $t->string('type')->nullable();
            $t->string('quality')->nullable();
            $t->integer('status')->default(1);
            $t->integer('order')->nullable();
        });
        Schema::create('paddy_prices', function ($t) {
            $t->increments('id');
            $t->integer('mandi');
            $t->integer('state');
            $t->integer('quality_id');
            $t->integer('crop_year')->nullable();
            $t->string('opening')->nullable();
            $t->string('closing')->nullable();
            $t->string('min_hand_cutting_price')->nullable();
            $t->string('hand_cutting_price')->nullable();
            $t->string('min_machine_cutting_price')->nullable();
            $t->string('machine_cutting_price')->nullable();
            $t->string('moisture')->nullable();
            $t->string('total_arrivals')->nullable();
            $t->string('change')->nullable();
            $t->boolean('status')->default(1);
            $t->timestamps();
        });

        DB::table('roles')->insert(['id' => 2, 'role_name' => 'Admin', 'modules' => json_encode([])]);
        DB::table('chatStatus')->insert(['id' => 1, 'status' => 1]);
        DB::table('paddyStates')->insert(['id' => 1, 'state' => 'Punjab', 'status' => 1]);
        DB::table('paddyMandi')->insert(['id' => 10, 'mandi' => 'Khanna', 'state_id' => 1, 'status' => 1]);
        DB::table('paddy_qualities')->insert([
            ['id' => 5, 'type' => 'basmati', 'quality' => '1121', 'status' => 1],
            ['id' => 6, 'type' => 'basmati', 'quality' => '1509', 'status' => 1],
        ]);

        $tz = config('app.timezone', 'Asia/Kolkata');
        $row = new PaddyPrice([
            'mandi' => 10,
            'state' => 1,
            'quality_id' => 5,
            'crop_year' => 2026,
            'opening' => '2100',
            'closing' => '2200',
            'hand_cutting_price' => '2000',
            'machine_cutting_price' => '2050',
            'moisture' => '14',
            'total_arrivals' => '100',
            'change' => 'Stable',
            'status' => 1,
        ]);
        $row->created_at = Carbon::createFromFormat('Y-m-d', '2026-12-23', $tz)->startOfDay();
        $row->updated_at = Carbon::now($tz);
        $row->save();
    }

    public function test_paddy_prices_page_auto_checks_without_search_button(): void
    {
        $admin = $this->makeAdmin();

        $page = $this->actingAs($admin)->get('/administrator/paddy-prices');

        $page->assertOk();
        $page->assertDontSee('Search today records', false);
        $page->assertSee('paddy-existing-records', false);
        $page->assertSee('scheduleTodaySearch', false);
    }

    public function test_search_records_finds_existing_row_for_selected_fields(): void
    {
        $admin = $this->makeAdmin();

        $found = $this->actingAs($admin)->getJson('/administrator/paddy-prices/search-records?'.http_build_query([
            'state' => 1,
            'mandi' => 10,
            'date' => '2026-12-23',
            'crop_year' => 2026,
            'quality_id' => 5,
        ]));

        $found->assertOk();
        $found->assertJsonPath('status', true);
        $found->assertJsonPath('count', 1);
        $found->assertJsonPath('data.0.mandi', 'Khanna');
        $found->assertJsonPath('data.0.quality', 'Basmati - 1121');

        $missing = $this->actingAs($admin)->getJson('/administrator/paddy-prices/search-records?'.http_build_query([
            'state' => 1,
            'mandi' => 10,
            'date' => '2026-12-23',
            'crop_year' => 2026,
            'quality_id' => 6,
        ]));

        $missing->assertOk();
        $missing->assertJsonPath('count', 0);
        $missing->assertJsonPath('data', []);
    }

    private function makeAdmin(): User
    {
        return User::create([
            'name' => 'Admin',
            'email' => 'admin@example.com',
            'password' => bcrypt('secret'),
            'role' => 2,
        ]);
    }
}
