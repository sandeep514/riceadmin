<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class AddUsdPricesCreatedAtIndex extends Migration
{
    public function up()
    {
        if (! Schema::hasTable('USD_prices') || ! Schema::hasColumn('USD_prices', 'created_at')) {
            return;
        }

        $existing = $this->indexNames();
        if (in_array('usd_prices_created_at_index', $existing, true)) {
            return;
        }

        Schema::table('USD_prices', function (Blueprint $table) {
            $table->index('created_at', 'usd_prices_created_at_index');
        });
    }

    public function down()
    {
        if (! Schema::hasTable('USD_prices')) {
            return;
        }

        $existing = $this->indexNames();
        if (! in_array('usd_prices_created_at_index', $existing, true)) {
            return;
        }

        Schema::table('USD_prices', function (Blueprint $table) {
            $table->dropIndex('usd_prices_created_at_index');
        });
    }

    /**
     * @return list<string>
     */
    private function indexNames(): array
    {
        $driver = Schema::getConnection()->getDriverName();
        if ($driver === 'sqlite') {
            return collect(DB::select("PRAGMA index_list('USD_prices')"))
                ->pluck('name')
                ->all();
        }

        return collect(DB::select('SHOW INDEX FROM `USD_prices`'))
            ->pluck('Key_name')
            ->unique()
            ->values()
            ->all();
    }
}
