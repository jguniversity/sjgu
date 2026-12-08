<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddFormUrlToLinkProtectionsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('link_protections', function (Blueprint $table) {
            //
            $table->text('form_url')->nullable()->after('form_mode');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('link_protections', function (Blueprint $table) {
            //
            $table->dropColumn('form_url');
        });
    }
}
