<?php

use Illuminate\Database\Migrations\Migration;

class ChangeRoleIdTypeInLinkProtectionRolesTable extends Migration
{
    public function up()
    {
        // Tidak diperlukan.
        // Foreign key dan unique sudah dibuat
        // pada migration create_link_protection_roles_table.
    }

    public function down()
    {
        // Tidak ada perubahan yang perlu di-rollback.
    }
}