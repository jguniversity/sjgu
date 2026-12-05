<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddTokenToMicrositeLinksTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('microsite_links', function (Blueprint $table) {
            //
            $table->string('token', 64)->nullable()->unique()->after('link');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('microsite_links', function (Blueprint $table) {
            //
            $table->dropUnique(['token']);
            $table->dropColumn('token');
        });
    }
}
