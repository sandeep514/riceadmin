<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class AddSubscriptionOfToWebUserSubscriptionTable extends Migration
{
    public function up()
    {
        if (! Schema::hasTable('web_user_subscription')) {
            return;
        }

        if (! Schema::hasColumn('web_user_subscription', 'subscription_of')) {
            Schema::table('web_user_subscription', function (Blueprint $table) {
                $table->string('subscription_of', 10)->nullable()->after('subscription_type');
            });
        }

        DB::table('web_user_subscription')
            ->whereNull('subscription_of')
            ->orWhere('subscription_of', '')
            ->update(['subscription_of' => 'inr']);
    }

    public function down()
    {
        if (Schema::hasTable('web_user_subscription') && Schema::hasColumn('web_user_subscription', 'subscription_of')) {
            Schema::table('web_user_subscription', function (Blueprint $table) {
                $table->dropColumn('subscription_of');
            });
        }
    }
}
