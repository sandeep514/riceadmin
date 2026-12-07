<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddVideoToGalleryTable extends Migration
{
    public function up()
    {
        if (! Schema::hasColumn('gallery', 'video')) {
            Schema::table('gallery', function (Blueprint $table) {
                $table->string('video', 255)->nullable()->after('attachment2');
            });
        }
    }

    public function down()
    {
        if (Schema::hasColumn('gallery', 'video')) {
            Schema::table('gallery', function (Blueprint $table) {
                $table->dropColumn('video');
            });
        }
    }
}
