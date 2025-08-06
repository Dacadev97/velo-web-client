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
        'condiciones',
    ];

    protected $casts = [
        'precio' => 'decimal:2',
        'permite_congelacion' => 'boolean',
        'es_plan_escolar' => 'boolean',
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
}
