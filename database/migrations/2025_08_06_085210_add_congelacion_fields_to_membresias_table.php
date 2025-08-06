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
        Schema::table('membresias', function (Blueprint $table) {
            $table->integer('dias_congelados')->default(0)->comment('Días totales que ha estado congelada');
            $table->date('fecha_congelacion')->nullable()->comment('Fecha en que se congeló por última vez');
            $table->date('fecha_descongelacion')->nullable()->comment('Fecha en que se descongeló por última vez');
            $table->text('motivo_congelacion')->nullable()->comment('Motivo de la congelación');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('membresias', function (Blueprint $table) {
            $table->dropColumn(['dias_congelados', 'fecha_congelacion', 'fecha_descongelacion', 'motivo_congelacion']);
        });
    }
};
