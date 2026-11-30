<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class ChangePaddyPriceClosingDatesToDatetime extends Migration
{
    public function up()
    {
        if (! Schema::hasTable('paddy_price_closing')) {
            return;
        }

        // Safe if columns were created as DATE by an earlier run of 000002.
        if (Schema::hasColumn('paddy_price_closing', 'opening_date')) {
            DB::statement('ALTER TABLE paddy_price_closing MODIFY opening_date DATETIME NULL');
        }
        if (Schema::hasColumn('paddy_price_closing', 'closing_date')) {
            DB::statement('ALTER TABLE paddy_price_closing MODIFY closing_date DATETIME NULL');
        }
    }

    public function down()
    {
        if (! Schema::hasTable('paddy_price_closing')) {
            return;
        }

        if (Schema::hasColumn('paddy_price_closing', 'opening_date')) {
            DB::statement('ALTER TABLE paddy_price_closing MODIFY opening_date DATE NULL');
        }
        if (Schema::hasColumn('paddy_price_closing', 'closing_date')) {
            DB::statement('ALTER TABLE paddy_price_closing MODIFY closing_date DATE NULL');
        }
    }
}
