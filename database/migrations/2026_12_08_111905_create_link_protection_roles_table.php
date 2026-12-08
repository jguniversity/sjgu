<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateLinkProtectionRolesTable extends Migration
{
    public function up()
    {
        if (!Schema::hasTable('link_protection_roles')) {
            Schema::create('link_protection_roles', function (Blueprint $table) {
                $table->id();

                $table->unsignedBigInteger('link_protection_id');
                $table->unsignedBigInteger('role_id');

                $table->timestamps();

                $table->foreign('link_protection_id')
                    ->references('id')
                    ->on('link_protections')
                    ->onDelete('cascade');

                $table->foreign('role_id')
                    ->references('id')
                    ->on('roles')
                    ->onDelete('cascade');

                $table->unique(
                    ['link_protection_id', 'role_id'],
                    'link_protection_roles_unique'
                );
            });
        }
    }

    public function down()
    {
        Schema::dropIfExists('link_protection_roles');
    }
}