<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Ingreso extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'fecha',
        'hora',
        'valor_pagado',
        'es_ocasional',
        'nombre_ocasional',
        'documento_ocasional',
    ];

    protected $casts = [
        'fecha' => 'date',
        'hora' => 'datetime:H:i',
        'valor_pagado' => 'decimal:2',
        'es_ocasional' => 'boolean',
    ];

    // Relaciones
    public function usuario()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    // Scopes
    public function scopeHoy($query)
    {
        return $query->whereDate('fecha', today());
    }

    public function scopeEntreFechas($query, $inicio, $fin)
    {
        return $query->whereBetween('fecha', [$inicio, $fin]);
    }

    // Método estático para obtener aforo actual
    public static function aforoActual()
    {
        return static::hoy()->count();
    }

    // Atributos virtuales para mostrar en la tabla
    public function getNombreMostrarAttribute()
    {
        if ($this->es_ocasional && $this->nombre_ocasional) {
            return $this->nombre_ocasional . ' (Ingreso ocasional)';
        }

        return $this->usuario ? $this->usuario->nombre : 'N/A';
    }

    public function getDocumentoMostrarAttribute()
    {
        if ($this->es_ocasional) {
            return $this->documento_ocasional ?? 'Sin documento';
        }

        return $this->usuario ? $this->usuario->documento : 'N/A';
    }

    public function getTipoMostrarAttribute()
    {
        return $this->es_ocasional ? 'Ocasional' : 'Regular';
    }
}
