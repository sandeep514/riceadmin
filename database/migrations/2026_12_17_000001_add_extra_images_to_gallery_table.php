<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddExtraImagesToGalleryTable extends Migration
{
    public function up()
    {
        if (Schema::hasColumn('gallery', 'attachment3')) {
            return;
        }

        Schema::table('gallery', function (Blueprint $table) {
            $table->string('attachment3', 256)->nullable()->after('attachment2');
            $table->string('attachment4', 256)->nullable()->after('attachment3');
            $table->string('attachment5', 256)->nullable()->after('attachment4');
        });
    }

    public function down()
    {
        Schema::table('gallery', function (Blueprint $table) {
            $columns = [];
            foreach (['attachment5', 'attachment4', 'attachment3'] as $column) {
                if (Schema::hasColumn('gallery', $column)) {
                    $columns[] = $column;
                }
            }
            if ($columns) {
                $table->dropColumn($columns);
            }
        });
    }
}
