<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateLinkProtectionsTable extends Migration
{
    public function up()
    {
        Schema::create('link_protections', function (Blueprint $table) {
            $table->id();

            // Relasi polymorphic
            $table->unsignedBigInteger('protectable_id');
            $table->string('protectable_type');

            // Jenis proteksi
            $table->string('protection_type', 30)->default('public');

            // Informasi halaman protection
            $table->string('title', 191)->nullable();
            $table->text('description')->nullable();

            // Pengaturan form
            $table->string('form_mode', 20)->nullable();
            $table->unsignedInteger('countdown_seconds')->default(5);
            $table->boolean('allow_skip')->default(true);

            // Status
            $table->boolean('is_active')->default(true);

            $table->timestamps();

            // Satu konfigurasi untuk satu shortlink
            $table->unique(
                ['protectable_id', 'protectable_type'],
                'link_protections_protectable_unique'
            );

            $table->index(
                ['protectable_type', 'protectable_id'],
                'link_protections_protectable_index'
            );
        });
    }

    public function down()
    {
        Schema::dropIfExists('link_protections');
    }
}
