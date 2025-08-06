<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class GrupoFamiliar extends Model
{
    use HasFactory;

    protected $fillable = [
        'nombre',
        'usuario_principal_id',
        'descuento',
        'descripcion',
    ];

    protected $casts = [
        'descuento' => 'decimal:2',
    ];

    // Relaciones
    public function usuarioPrincipal()
    {
        return $this->belongsTo(User::class, 'usuario_principal_id');
    }

    public function miembros()
    {
        return $this->hasMany(User::class, 'grupo_familiar_id');
    }

    public function usuarios()
    {
        return $this->hasMany(User::class, 'grupo_familiar_id');
    }

    public function membresias()
    {
        return $this->hasMany(Membresia::class);
    }

    // Métodos útiles
    public function getCantidadMiembrosAttribute()
    {
        return $this->usuarios()->count();
    }

    public function getDescuentoFormateadoAttribute()
    {
        return $this->descuento . '%';
    }
}
