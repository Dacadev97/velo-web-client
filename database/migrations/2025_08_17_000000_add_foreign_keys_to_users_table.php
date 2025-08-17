<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            // Agregar foreign keys después de que las tablas existan
            $table->foreign('grupo_familiar_id')->references('id')->on('grupo_familiars')->onDelete('set null');
            $table->foreign('convenio_id')->references('id')->on('convenios')->onDelete('set null');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropForeign(['grupo_familiar_id']);
            $table->dropForeign(['convenio_id']);
            $table->dropColumn(['grupo_familiar_id', 'convenio_id']);
        });
    }
};
