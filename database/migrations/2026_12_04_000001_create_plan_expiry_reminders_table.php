<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreatePlanExpiryRemindersTable extends Migration
{
    public function up()
    {
        if (Schema::hasTable('plan_expiry_reminders')) {
            return;
        }

        Schema::create('plan_expiry_reminders', function (Blueprint $table) {
            $table->id();
            $table->unsignedInteger('user_id');
            $table->unsignedTinyInteger('days_before');
            $table->date('expiry_date');
            $table->date('sent_on');
            $table->string('email', 191)->nullable();
            $table->timestamps();

            $table->unique(['user_id', 'days_before', 'expiry_date'], 'plan_expiry_reminders_unique');
            $table->index(['sent_on', 'days_before'], 'plan_expiry_reminders_sent_days');
        });
    }

    public function down()
    {
        Schema::dropIfExists('plan_expiry_reminders');
    }
}
