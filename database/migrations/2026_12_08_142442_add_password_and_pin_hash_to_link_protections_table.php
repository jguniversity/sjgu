<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddPasswordAndPinHashToLinkProtectionsTable extends Migration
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
            $table->string('password_hash')->nullable();
            $table->string('pin_hash')->nullable();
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
            $table->dropColumn(['password_hash', 'pin_hash']);
        });
    }
}
