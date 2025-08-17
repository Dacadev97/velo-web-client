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
        Schema::create('valoracion_fisicas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->onDelete('cascade');
            $table->date('fecha');
            $table->string('cc')->nullable();
            $table->integer('edad')->nullable();
            $table->string('tipo_sangre')->nullable();
            $table->string('telefono')->nullable();
            $table->text('direccion')->nullable();
            $table->string('contacto_emergencia')->nullable();
            $table->string('telefono_emergencia')->nullable();

            // Antecedentes personales
            $table->boolean('asma')->default(false);
            $table->boolean('osteoporosis')->default(false);
            $table->boolean('artritis')->default(false);
            $table->boolean('artrosis')->default(false);
            $table->boolean('hipertension')->default(false);
            $table->boolean('ansiedad')->default(false);
            $table->boolean('stress')->default(false);
            $table->boolean('diabetes')->default(false);
            $table->boolean('colesterol')->default(false);
            $table->boolean('disautonomia')->default(false);

            // Medidas corporales
            $table->decimal('peso', 5, 2)->nullable();
            $table->decimal('talla', 5, 2)->nullable();
            $table->decimal('imc', 5, 2)->nullable();

            // Perímetros
            $table->decimal('abdomen', 5, 2)->nullable();
            $table->decimal('cintura', 5, 2)->nullable();
            $table->decimal('cadera', 5, 2)->nullable();
            $table->decimal('piernas', 5, 2)->nullable();
            $table->decimal('fumador', 5, 2)->nullable();

            // Porcentajes
            $table->decimal('porcentaje_grasa', 5, 2)->nullable();
            $table->decimal('porcentaje_musculo', 5, 2)->nullable();
            $table->decimal('icc', 5, 2)->nullable();

            $table->text('observaciones')->nullable();
            $table->timestamps();

            // Índice único por usuario y mes
            $table->unique(['user_id', 'fecha'], 'unique_user_fecha');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('valoracion_fisicas');
    }
};
