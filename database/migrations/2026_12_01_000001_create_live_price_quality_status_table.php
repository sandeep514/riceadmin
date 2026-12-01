<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateLivePriceQualityStatusTable extends Migration
{
    public function up()
    {
        if (Schema::hasTable('live_price_quality_status')) {
            return;
        }

        Schema::create('live_price_quality_status', function (Blueprint $table) {
            $table->id();
            $table->unsignedInteger('name');
            $table->unsignedInteger('form');
            $table->string('state', 100);
            // 1 = open, 3 = hold (aligned with live market codes)
            $table->unsignedTinyInteger('status')->default(1);
            $table->string('message', 255)->nullable();
            $table->timestamps();

            $table->unique(['name', 'form', 'state'], 'live_price_quality_status_unique');
            $table->index(['state', 'status'], 'live_price_quality_status_state_status');
        });
    }

    public function down()
    {
        Schema::dropIfExists('live_price_quality_status');
    }
}
