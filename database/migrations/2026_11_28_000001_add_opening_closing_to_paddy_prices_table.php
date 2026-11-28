<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddOpeningClosingToPaddyPricesTable extends Migration
{
    public function up()
    {
        Schema::table('paddy_prices', function (Blueprint $table) {
            if (! Schema::hasColumn('paddy_prices', 'opening')) {
                $table->string('opening', 256)->nullable()->after('crop_year');
            }
            if (! Schema::hasColumn('paddy_prices', 'closing')) {
                $table->string('closing', 256)->nullable()->after('opening');
            }
        });
    }

    public function down()
    {
        Schema::table('paddy_prices', function (Blueprint $table) {
            if (Schema::hasColumn('paddy_prices', 'closing')) {
                $table->dropColumn('closing');
            }
            if (Schema::hasColumn('paddy_prices', 'opening')) {
                $table->dropColumn('opening');
            }
        });
    }
}
