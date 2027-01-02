<?php

namespace Tests\Feature;

use App\Http\Controllers\PaddyApiController;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class PaddyQualityOrderTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Schema::dropIfExists('rice_price_closings');
        Schema::dropIfExists('app_settings');
        Schema::dropIfExists('paddy_price_defaults');
        Schema::dropIfExists('paddy_trade_current_status');
        Schema::dropIfExists('paddy_prices');
        Schema::dropIfExists('paddyMandi');
        Schema::dropIfExists('paddyStates');
        Schema::dropIfExists('paddy_qualities');

        Schema::create('paddyStates', function (Blueprint $t) {
            $t->increments('id');
            $t->string('state')->nullable();
            $t->tinyInteger('status')->default(1);
        });
        Schema::create('paddyMandi', function (Blueprint $t) {
            $t->increments('id');
            $t->string('mandi')->nullable();
            $t->unsignedInteger('state_id')->nullable();
            $t->tinyInteger('status')->default(1);
        });
        Schema::create('paddy_qualities', function (Blueprint $t) {
            $t->increments('id');
            $t->string('type')->nullable();
            $t->string('quality')->nullable();
            $t->text('description')->nullable();
            $t->integer('order')->nullable();
            $t->tinyInteger('status')->default(1);
        });
        Schema::create('paddy_prices', function (Blueprint $t) {
            $t->increments('id');
            $t->unsignedInteger('mandi')->nullable();
            $t->unsignedInteger('state')->nullable();
            $t->unsignedInteger('quality_id')->nullable();
            $t->unsignedInteger('crop_year')->nullable();
            $t->string('opening')->nullable();
            $t->string('closing')->nullable();
            $t->string('min_hand_cutting_price')->nullable();
            $t->string('hand_cutting_price')->nullable();
            $t->string('min_machine_cutting_price')->nullable();
            $t->string('machine_cutting_price')->nullable();
            $t->string('moisture')->nullable();
            $t->string('total_arrivals')->nullable();
            $t->string('change')->nullable();
            $t->tinyInteger('status')->default(1);
            $t->timestamp('created_at')->nullable();
            $t->timestamp('updated_at')->nullable();
        });
        Schema::create('paddy_trade_current_status', function (Blueprint $t) {
            $t->increments('id');
            $t->integer('currentStatus')->default(1);
            $t->string('message')->nullable();
            $t->timestamps();
        });
        Schema::create('paddy_price_defaults', function (Blueprint $t) {
            $t->increments('id');
            $t->string('default_view_by')->default('mandi');
            $t->timestamps();
        });
        Schema::create('app_settings', function (Blueprint $t) {
            $t->increments('id');
            $t->timestamps();
        });
        Schema::create('rice_price_closings', function (Blueprint $t) {
            $t->increments('id');
            $t->string('market')->nullable();
            $t->date('closed_on')->nullable();
            $t->string('reason')->nullable();
            $t->tinyInteger('is_active')->default(1);
            $t->timestamps();
        });

        DB::table('paddyStates')->insert(['id' => 1, 'state' => 'HARYANA', 'status' => 1]);
        DB::table('paddyMandi')->insert(['id' => 10, 'mandi' => 'KARNAL', 'state_id' => 1, 'status' => 1]);
        DB::table('paddy_qualities')->insert([
            ['id' => 1, 'type' => 'basmati', 'quality' => '1121', 'order' => 1, 'status' => 1],
            ['id' => 2, 'type' => 'basmati', 'quality' => '1509', 'order' => 2, 'status' => 1],
            ['id' => 3, 'type' => 'basmati', 'quality' => '1401', 'order' => 3, 'status' => 1],
            ['id' => 4, 'type' => 'basmati', 'quality' => '1885', 'order' => 4, 'status' => 1],
        ]);
        DB::table('paddy_trade_current_status')->insert(['id' => 1, 'currentStatus' => 1, 'message' => 'Open']);
        DB::table('paddy_price_defaults')->insert(['id' => 1, 'default_view_by' => 'mandi']);
        DB::table('app_settings')->insert(['id' => 1]);
    }

    public function test_list_paddy_qualities_moves_priced_qualities_first_with_master_order_fallback(): void
    {
        $controller = new PaddyApiController;

        // No prices yet: master sort order 1121, 1509, 1401, 1885.
        $res = $controller->listPaddyQualities(new Request(['type' => 'basmati']))->getData(true);
        $this->assertSame(['1121', '1509', '1401', '1885'], array_column($res['data'], 'quality'));

        // Admin adds price for 1401 -> 1401, 1121, 1509, 1885.
        DB::table('paddy_prices')->insert([
            'mandi' => 10,
            'state' => 1,
            'quality_id' => 3,
            'crop_year' => 2026,
            'hand_cutting_price' => '3800',
            'status' => 1,
            'created_at' => '2027-01-02 00:00:00',
            'updated_at' => '2027-01-02 10:00:00',
        ]);

        $res = $controller->listPaddyQualities(new Request(['type' => 'basmati']))->getData(true);
        $this->assertSame(['1401', '1121', '1509', '1885'], array_column($res['data'], 'quality'));

        // Admin adds price for 1885 later -> 1885, 1401, 1121, 1509.
        DB::table('paddy_prices')->insert([
            'mandi' => 10,
            'state' => 1,
            'quality_id' => 4,
            'crop_year' => 2026,
            'hand_cutting_price' => '3700',
            'status' => 1,
            'created_at' => '2027-01-02 00:00:00',
            'updated_at' => '2027-01-02 11:00:00',
        ]);

        $res = $controller->listPaddyQualities(new Request(['type' => 'basmati']))->getData(true);
        $this->assertSame(['1885', '1401', '1121', '1509'], array_column($res['data'], 'quality'));
    }

    public function test_get_paddy_qualities_and_prices_order_by_latest_price_added_including_backdated_entry(): void
    {
        // Initial order saved: 1121 (09:00), 1509 (10:00), 1401 (11:00).
        DB::table('paddy_prices')->insert([
            [
                'id' => 1,
                'mandi' => 10,
                'state' => 1,
                'quality_id' => 1,
                'crop_year' => 2026,
                'hand_cutting_price' => '4100',
                'status' => 1,
                'created_at' => '2027-01-02 00:00:00',
                'updated_at' => '2027-01-02 09:00:00',
            ],
            [
                'id' => 2,
                'mandi' => 10,
                'state' => 1,
                'quality_id' => 2,
                'crop_year' => 2026,
                'hand_cutting_price' => '3600',
                'status' => 1,
                'created_at' => '2027-01-02 00:00:00',
                'updated_at' => '2027-01-02 10:00:00',
            ],
            [
                'id' => 3,
                'mandi' => 10,
                'state' => 1,
                'quality_id' => 3,
                'crop_year' => 2026,
                'hand_cutting_price' => '3800',
                'status' => 1,
                'created_at' => '2027-01-02 00:00:00',
                'updated_at' => '2027-01-02 11:00:00',
            ],
        ]);

        // Back-dated entry for 1121 added at 12:00: should move 1121 first
        // while keeping the latest price-date row's amount (4100, not 3950).
        DB::table('paddy_prices')->insert([
            'id' => 4,
            'mandi' => 10,
            'state' => 1,
            'quality_id' => 1,
            'crop_year' => 2026,
            'hand_cutting_price' => '3950',
            'status' => 1,
            'created_at' => '2026-12-30 00:00:00',
            'updated_at' => '2027-01-02 12:00:00',
        ]);

        $controller = new PaddyApiController;

        $qualitiesRes = $controller->getPaddyQualities(new Request(['mandi_id' => 10]), 1)->getData(true);
        $this->assertSame(['1121', '1401', '1509'], array_column($qualitiesRes['data'], 'quality'));

        $pricesRes = $controller->getPaddyPrices(new Request, 10, 1)->getData(true);
        $this->assertSame([1, 3, 2], array_column($pricesRes['data'], 'quality_id'));
        $this->assertSame('4100', $pricesRes['data'][0]['hand_cutting_price']);
    }

    public function test_same_timestamp_breaks_ties_by_highest_row_id(): void
    {
        DB::table('paddy_prices')->insert([
            [
                'id' => 10,
                'mandi' => 10,
                'state' => 1,
                'quality_id' => 1,
                'crop_year' => 2026,
                'hand_cutting_price' => '4100',
                'status' => 1,
                'created_at' => '2027-01-02 00:00:00',
                'updated_at' => '2027-01-02 10:00:00',
            ],
            [
                'id' => 11,
                'mandi' => 10,
                'state' => 1,
                'quality_id' => 3,
                'crop_year' => 2026,
                'hand_cutting_price' => '3800',
                'status' => 1,
                'created_at' => '2027-01-02 00:00:00',
                'updated_at' => '2027-01-02 10:00:00',
            ],
        ]);

        $controller = new PaddyApiController;
        $qualitiesRes = $controller->getPaddyQualities(new Request(['mandi_id' => 10]), 1)->getData(true);
        $this->assertSame(['1401', '1121'], array_column($qualitiesRes['data'], 'quality'));

        $listRes = $controller->listPaddyQualities(new Request(['type' => 'basmati']))->getData(true);
        $this->assertSame(['1401', '1121', '1509', '1885'], array_column($listRes['data'], 'quality'));
    }
}

