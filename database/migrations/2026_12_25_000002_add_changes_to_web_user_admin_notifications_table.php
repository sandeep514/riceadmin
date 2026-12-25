<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddChangesToWebUserAdminNotificationsTable extends Migration
{
    public function up()
    {
        if (! Schema::hasTable('web_user_admin_notifications')) {
            return;
        }

        if (! Schema::hasColumn('web_user_admin_notifications', 'changes')) {
            Schema::table('web_user_admin_notifications', function (Blueprint $table) {
                $table->longText('changes')->nullable()->after('message');
            });
        }
    }

    public function down()
    {
        if (Schema::hasTable('web_user_admin_notifications') && Schema::hasColumn('web_user_admin_notifications', 'changes')) {
            Schema::table('web_user_admin_notifications', function (Blueprint $table) {
                $table->dropColumn('changes');
            });
        }
    }
}
