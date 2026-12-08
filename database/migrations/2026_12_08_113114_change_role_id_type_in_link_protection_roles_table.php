<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class ChangeRoleIdTypeInLinkProtectionRolesTable extends Migration
{
    public function up()
    {
        Schema::table('link_protection_roles', function (Blueprint $table) {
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

    public function down()
    {
        Schema::table('link_protection_roles', function (Blueprint $table) {
            $table->dropForeign(['role_id']);
            $table->dropUnique('link_protection_roles_unique');
        });
    }
}