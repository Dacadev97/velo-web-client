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
            $table->foreignId('grupo_familiar_id')->nullable()->constrained('grupo_familiars')->onDelete('set null');
            $table->foreignId('convenio_id')->nullable()->constrained('convenios')->onDelete('set null');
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
