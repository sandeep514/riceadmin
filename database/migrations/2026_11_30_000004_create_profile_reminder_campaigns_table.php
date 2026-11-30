<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateProfileReminderCampaignsTable extends Migration
{
    public function up()
    {
        if (Schema::hasTable('profile_reminder_campaigns')) {
            return;
        }

        Schema::create('profile_reminder_campaigns', function (Blueprint $table) {
            $table->id();
            $table->timestamp('sent_at');
            $table->unsignedInteger('incomplete_count')->default(0);
            $table->unsignedInteger('emailed_count')->default(0);
            $table->unsignedInteger('skipped_no_email')->default(0);
            $table->unsignedInteger('sent_by')->nullable();
            $table->timestamps();
        });
    }

    public function down()
    {
        Schema::dropIfExists('profile_reminder_campaigns');
    }
}
