<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Convenio extends Model
{
    use HasFactory;

    protected $fillable = [
        'nombre',
        'empresa',
        'descuento',
        'vigencia_inicio',
        'vigencia_fin',
        'condiciones',
        'descripcion',
        'activo',
    ];

    protected $casts = [
        'descuento' => 'decimal:2',
        'vigencia_inicio' => 'date',
        'vigencia_fin' => 'date',
        'activo' => 'boolean',
    ];

    // Relaciones
    public function usuarios()
    {
        return $this->hasMany(User::class);
    }

    // Scopes
    public function scopeActivos($query)
    {
        return $query->where('activo', true)
            ->where('vigencia_inicio', '<=', now())
            ->where('vigencia_fin', '>=', now());
    }

    // Getters útiles
    public function getEstaVigenteAttribute()
    {
        return $this->activo &&
            $this->vigencia_inicio <= now() &&
            $this->vigencia_fin >= now();
    }

    public function getDescuentoFormateadoAttribute()
    {
        return $this->descuento . '%';
    }
}
