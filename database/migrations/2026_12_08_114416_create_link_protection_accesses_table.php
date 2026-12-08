<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateLinkProtectionAccessesTable extends Migration
{
    public function up()
    {
        Schema::create('link_protection_accesses', function (Blueprint $table) {
            $table->id();

            $table->unsignedBigInteger('link_protection_id');

            $table->string('session_id', 191)->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();

            $table->string('status', 20)->default('denied');

            $table->timestamps();

            $table->foreign('link_protection_id')
                ->references('id')
                ->on('link_protections')
                ->onDelete('cascade');

            $table->index(['link_protection_id', 'status']);
            $table->index('session_id');
        });
    }

    public function down()
    {
        Schema::dropIfExists('link_protection_accesses');
    }
}