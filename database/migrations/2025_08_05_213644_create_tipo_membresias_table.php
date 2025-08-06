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
        Schema::create('tipo_membresias', function (Blueprint $table) {
            $table->id();
            $table->string('nombre');
            $table->integer('duracion_dias');
            $table->decimal('precio', 10, 2);
            $table->boolean('permite_congelacion')->default(false);
            $table->integer('vigencia_tiquetera_dias')->nullable();
            $table->boolean('es_plan_escolar')->default(false);
            $table->text('condiciones')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('tipo_membresias');
    }
};
