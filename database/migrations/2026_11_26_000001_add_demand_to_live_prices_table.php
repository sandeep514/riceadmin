<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddDemandToLivePricesTable extends Migration
{
    public function up()
    {
        if (! Schema::hasColumn('live_prices', 'demand')) {
            Schema::table('live_prices', function (Blueprint $table) {
                $table->string('demand', 20)->nullable()->after('up_down');
            });
        }
    }

    public function down()
    {
        if (Schema::hasColumn('live_prices', 'demand')) {
            Schema::table('live_prices', function (Blueprint $table) {
                $table->dropColumn('demand');
            });
        }
    }
}
