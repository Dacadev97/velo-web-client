<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // Primero eliminar la restricción de unicidad existente
        Schema::table('ingresos', function (Blueprint $table) {
            // Intentamos eliminar la restricción por nombre
            try {
                $table->dropUnique('ingresos_user_id_fecha_unique');
            } catch (\Exception $e) {
                // Si falla, probamos otra forma
                DB::statement('ALTER TABLE ingresos DROP CONSTRAINT IF EXISTS ingresos_user_id_fecha_unique');
            }

            // Hacer user_id nullable
            $table->unsignedBigInteger('user_id')->nullable()->change();

            // Vamos a crear un campo booleano para identificar ingresos ocasionales
            if (!Schema::hasColumn('ingresos', 'es_ocasional')) {
                $table->boolean('es_ocasional')->default(false)->after('valor_pagado');
            }
        });

        // No podemos usar restricciones condicionales en PostgreSQL de forma portable,
        // por lo que usaremos un índice único simple pero permitiremos user_id null
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Restaurar el estado original
        Schema::table('ingresos', function (Blueprint $table) {
            // Volver a hacer user_id no nullable
            $table->unsignedBigInteger('user_id')->nullable(false)->change();

            // Restaurar la restricción de unicidad original
            $table->unique(['user_id', 'fecha'], 'ingresos_user_id_fecha_unique');
        });
    }
};
