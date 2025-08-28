<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class TipoMembresia extends Model
{
    use HasFactory;

    protected $fillable = [
        'nombre',
        'duracion_dias',
        'precio',
        'permite_congelacion',
        'vigencia_tiquetera_dias',
        'es_plan_escolar',
        'tiene_vigencia',
        'condiciones',
    ];

    protected $casts = [
        'precio' => 'decimal:2',
        'permite_congelacion' => 'boolean',
        'es_plan_escolar' => 'boolean',
        'tiene_vigencia' => 'boolean',
    ];

    // Relaciones
    public function membresias()
    {
        return $this->hasMany(Membresia::class);
    }

    // Getters útiles
    public function getPrecioFormateadoAttribute()
    {
        return '$' . number_format($this->precio, 2);
    }

    /**
     * Obtiene la duración efectiva en días para el cálculo de fecha fin
     */
    public function getDuracionEfectivaAttribute()
    {
        if ($this->tiene_vigencia && $this->vigencia_tiquetera_dias > 0) {
            return $this->vigencia_tiquetera_dias;
        }

        return $this->duracion_dias;
    }

    /**
     * Verifica si el tipo de membresía tiene vigencia específica
     */
    public function tieneVigenciaEspecifica()
    {
        return $this->tiene_vigencia && $this->vigencia_tiquetera_dias > 0;
    }
}
