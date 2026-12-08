<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateLinkProtectionSubmissionsTable extends Migration
{
    public function up()
    {
        Schema::create('link_protection_submissions', function (Blueprint $table) {
            $table->id();

            $table->unsignedBigInteger('link_protection_id');

            $table->string('session_id', 191)->nullable();
            $table->string('ip_address', 45)->nullable();

            $table->json('data')->nullable();

            $table->timestamps();

            $table->foreign('link_protection_id')
                ->references('id')
                ->on('link_protections')
                ->onDelete('cascade');

            $table->index('session_id');
        });
    }

    public function down()
    {
        Schema::dropIfExists('link_protection_submissions');
    }
}