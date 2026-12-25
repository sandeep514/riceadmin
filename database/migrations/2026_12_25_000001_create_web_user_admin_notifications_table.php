<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateWebUserAdminNotificationsTable extends Migration
{
    public function up()
    {
        if (Schema::hasTable('web_user_admin_notifications')) {
            return;
        }

        Schema::create('web_user_admin_notifications', function (Blueprint $table) {
            $table->increments('id');
            $table->unsignedInteger('user_id');
            $table->string('changed_sections', 80);
            $table->string('stage_label', 80)->nullable();
            $table->string('message', 255);
            $table->unsignedTinyInteger('is_read')->default(0);
            $table->timestamp('read_at')->nullable();
            $table->timestamps();

            $table->index(['is_read', 'updated_at']);
            $table->index('user_id');
        });
    }

    public function down()
    {
        Schema::dropIfExists('web_user_admin_notifications');
    }
}
