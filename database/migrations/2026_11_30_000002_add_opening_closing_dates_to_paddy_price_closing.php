<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class AddOpeningClosingDatesToPaddyPriceClosing extends Migration
{
    public function up()
    {
        if (! Schema::hasTable('paddy_price_closing')) {
            return;
        }

        Schema::table('paddy_price_closing', function (Blueprint $table) {
            if (! Schema::hasColumn('paddy_price_closing', 'opening_date')) {
                $table->date('opening_date')->nullable()->after('opening');
            }
            if (! Schema::hasColumn('paddy_price_closing', 'closing_date')) {
                $table->date('closing_date')->nullable()->after('closing');
            }
        });

        if (! Schema::hasTable('paddy_prices')) {
            return;
        }

        $rows = DB::table('paddy_price_closing')->get();
        foreach ($rows as $row) {
            $scope = [
                'state' => $row->state,
                'mandi' => $row->mandi,
                'crop_year' => $row->crop_year,
                'quality_id' => $row->quality_id,
            ];

            $openingDate = null;
            if ($row->opening !== null && trim((string) $row->opening) !== '') {
                $openingDate = DB::table('paddy_prices')
                    ->where($scope)
                    ->whereNotNull('opening')
                    ->where('opening', '!=', '')
                    ->orderBy('id')
                    ->value(DB::raw('DATE(created_at)'));
            }

            $closingDate = null;
            if ($row->closing !== null && trim((string) $row->closing) !== '') {
                $closingDate = DB::table('paddy_prices')
                    ->where($scope)
                    ->whereNotNull('closing')
                    ->where('closing', '!=', '')
                    ->orderByDesc('id')
                    ->value(DB::raw('DATE(created_at)'));
            }

            if ($openingDate === null && $closingDate === null) {
                continue;
            }

            DB::table('paddy_price_closing')
                ->where('id', $row->id)
                ->update([
                    'opening_date' => $openingDate,
                    'closing_date' => $closingDate,
                    'updated_at' => now(),
                ]);
        }
    }

    public function down()
    {
        if (! Schema::hasTable('paddy_price_closing')) {
            return;
        }

        Schema::table('paddy_price_closing', function (Blueprint $table) {
            if (Schema::hasColumn('paddy_price_closing', 'closing_date')) {
                $table->dropColumn('closing_date');
            }
            if (Schema::hasColumn('paddy_price_closing', 'opening_date')) {
                $table->dropColumn('opening_date');
            }
        });
    }
}
