<?php

namespace Tests\Feature;

use App\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class CalculatorSaveBulkInsertTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Schema::dropIfExists('USD_prices');
        Schema::dropIfExists('USD_defaultmaster');
        Schema::dropIfExists('quality_master');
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
        Schema::create('quality_master', function ($t) {
            $t->increments('id');
            $t->string('quality')->nullable();
            $t->string('quality_name')->nullable();
            $t->string('quality_type')->nullable();
            $t->integer('quality_type_status')->nullable();
        });
        Schema::create('USD_defaultmaster', function ($t) {
            $t->increments('id');
            $t->string('bag_size')->nullable();
            $t->string('bag_type')->nullable();
            $t->string('PMT_USD')->nullable();
            $t->integer('applied_for')->nullable();
        });
        Schema::create('USD_prices', function ($t) {
            $t->increments('id');
            $t->integer('rice')->nullable();
            $t->string('ricemin')->nullable();
            $t->string('ricemax')->nullable();
            $t->string('transportmin')->nullable();
            $t->string('transportmax')->nullable();
            $t->string('category')->nullable();
            $t->string('charges')->nullable();
            $t->string('dollarrate')->nullable();
            $t->string('percentageValue')->nullable();
            $t->string('totalMin')->nullable();
            $t->string('totalMax')->nullable();
            $t->string('exchangeRatemin')->nullable();
            $t->string('exchangeRatemax')->nullable();
            $t->string('fobmin')->nullable();
            $t->string('fobmax')->nullable();
            $t->integer('usd_defaultMaster_id')->nullable();
            $t->integer('status')->nullable();
            $t->integer('user_id')->nullable();
            $t->integer('color_status')->nullable();
            $t->timestamp('created_at')->nullable();
            $t->timestamp('updated_at')->nullable();
        });

        DB::table('users')->insert([
            'id' => 1,
            'name' => 'Admin',
            'email' => 'admin@test.local',
            'password' => bcrypt('secret'),
            'role' => 2,
        ]);
        DB::table('quality_master')->insert([
            'id' => 11,
            'quality' => '1121',
            'quality_name' => 'Golden',
            'quality_type' => 'basmati',
            'quality_type_status' => 2,
        ]);
        DB::table('USD_defaultmaster')->insert([
            ['id' => 45, 'bag_size' => '50kg', 'bag_type' => 'PP', 'PMT_USD' => '57', 'applied_for' => 1],
            ['id' => 46, 'bag_size' => '25kg', 'bag_type' => 'PP', 'PMT_USD' => '70', 'applied_for' => 1],
            ['id' => 1, 'bag_size' => '50kg', 'bag_type' => 'PP', 'PMT_USD' => '56', 'applied_for' => 0],
        ]);
    }

    public function test_save_inserts_one_row_per_matching_packing(): void
    {
        $response = $this->actingAs(User::find(1))->post(route('calculator.save'), [
            'riceName' => 11,
            'ricemin' => 1000,
            'ricemax' => 1100,
            'portmin' => 50,
            'portmax' => 60,
            'bag' => 20,
            'charges' => 30,
            'dollar' => 80,
            'percentage' => 2,
            'color_status' => 3,
        ]);

        $response->assertRedirect();
        $this->assertSame(2, DB::table('USD_prices')->count());
        $this->assertSame(0, DB::table('USD_prices')->where('usd_defaultMaster_id', 1)->count());

        $fifty = DB::table('USD_prices')->where('usd_defaultMaster_id', 45)->first();
        $twentyFive = DB::table('USD_prices')->where('usd_defaultMaster_id', 46)->first();

        $this->assertNotNull($fifty);
        $this->assertNotNull($twentyFive);
        $this->assertSame('11', (string) $fifty->rice);
        $this->assertSame('1000', (string) $fifty->ricemin);
        $this->assertNotNull($fifty->created_at);
        $this->assertNotNull($fifty->updated_at);

        // Base FOB uses 50kg PMT, then each packing adds its own PMT difference.
        $this->assertSame((int) $fifty->fobmin, (int) $twentyFive->fobmin - 13);
        $this->assertSame((int) $fifty->fobmax, (int) $twentyFive->fobmax - 13);
    }

    public function test_clone_copies_same_day_rows_in_one_write(): void
    {
        DB::table('USD_prices')->insert([
            [
                'id' => 101,
                'rice' => 11,
                'ricemin' => '1000',
                'ricemax' => '1100',
                'transportmin' => '50',
                'transportmax' => '60',
                'category' => '20',
                'charges' => '30',
                'dollarrate' => '80',
                'percentageValue' => '2',
                'totalMin' => '1100',
                'totalMax' => '1210',
                'exchangeRatemin' => '13.75',
                'exchangeRatemax' => '15.13',
                'fobmin' => '14',
                'fobmax' => '15',
                'usd_defaultMaster_id' => 45,
                'status' => 1,
                'color_status' => 3,
                'created_at' => '2026-02-09 10:00:00',
                'updated_at' => '2026-02-09 10:00:00',
            ],
            [
                'id' => 102,
                'rice' => 11,
                'ricemin' => '1000',
                'ricemax' => '1100',
                'transportmin' => '50',
                'transportmax' => '60',
                'category' => '20',
                'charges' => '30',
                'dollarrate' => '80',
                'percentageValue' => '2',
                'totalMin' => '1100',
                'totalMax' => '1210',
                'exchangeRatemin' => '13.75',
                'exchangeRatemax' => '15.13',
                'fobmin' => '27',
                'fobmax' => '28',
                'usd_defaultMaster_id' => 46,
                'status' => 1,
                'color_status' => 3,
                'created_at' => '2026-02-09 10:00:00',
                'updated_at' => '2026-02-09 10:00:00',
            ],
        ]);

        $response = $this->actingAs(User::find(1))->get(route('clone.rice.quality', 101));

        $response->assertRedirect();
        $this->assertSame(4, DB::table('USD_prices')->count());
        $this->assertSame(2, DB::table('USD_prices')->whereDate('created_at', now()->toDateString())->count());
    }
}
