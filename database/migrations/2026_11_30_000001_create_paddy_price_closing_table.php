<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class CreatePaddyPriceClosingTable extends Migration
{
    public function up()
    {
        if (! Schema::hasTable('paddy_price_closing')) {
            Schema::create('paddy_price_closing', function (Blueprint $table) {
                $table->id();
                $table->unsignedInteger('state');
                $table->unsignedInteger('mandi');
                $table->unsignedSmallInteger('crop_year');
                $table->unsignedInteger('quality_id');
                $table->string('opening', 256)->nullable();
                $table->string('closing', 256)->nullable();
                $table->tinyInteger('status')->nullable()->default(1);
                $table->timestamps();

                $table->unique(
                    ['state', 'mandi', 'crop_year', 'quality_id'],
                    'paddy_price_closing_unique'
                );
            });
        }

        if (! Schema::hasTable('paddy_prices')) {
            return;
        }

        // Backfill from existing paddy_prices rows (latest non-empty opening/closing per key).
        $keys = DB::table('paddy_prices')
            ->select('state', 'mandi', 'crop_year', 'quality_id')
            ->whereNotNull('state')
            ->whereNotNull('mandi')
            ->whereNotNull('crop_year')
            ->whereNotNull('quality_id')
            ->groupBy('state', 'mandi', 'crop_year', 'quality_id')
            ->get();

        $now = now();
        foreach ($keys as $key) {
            $scope = [
                'state' => $key->state,
                'mandi' => $key->mandi,
                'crop_year' => $key->crop_year,
                'quality_id' => $key->quality_id,
            ];

            $opening = DB::table('paddy_prices')
                ->where($scope)
                ->whereNotNull('opening')
                ->where('opening', '!=', '')
                ->orderByDesc('id')
                ->value('opening');

            $closing = DB::table('paddy_prices')
                ->where($scope)
                ->whereNotNull('closing')
                ->where('closing', '!=', '')
                ->orderByDesc('id')
                ->value('closing');

            if (($opening === null || $opening === '') && ($closing === null || $closing === '')) {
                continue;
            }

            DB::table('paddy_price_closing')->updateOrInsert(
                [
                    'state' => (int) $key->state,
                    'mandi' => (int) $key->mandi,
                    'crop_year' => (int) $key->crop_year,
                    'quality_id' => (int) $key->quality_id,
                ],
                [
                    'opening' => $opening ?: null,
                    'closing' => $closing ?: null,
                    'status' => 1,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]
            );
        }
    }

    public function down()
    {
        Schema::dropIfExists('paddy_price_closing');
    }
}
