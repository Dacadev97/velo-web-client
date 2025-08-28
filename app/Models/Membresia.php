<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Carbon\Carbon;
use App\Events\MembresiaActivada;
use App\Events\MembresiaCongelada;
use App\Events\MembresiaDescongelada;

class Membresia extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'tipo_membresia_id',
        'fecha_inicio',
        'fecha_fin',
        'estado',
        'valor_pagado',
        'grupo_familiar_id',
        'convenio_id',
        'usos_restantes',
        'dias_congelados',
        'fecha_congelacion',
        'fecha_descongelacion',
        'motivo_congelacion',
    ];

    protected $casts = [
        'fecha_inicio' => 'date',
        'fecha_fin' => 'date',
        'fecha_congelacion' => 'date',
        'fecha_descongelacion' => 'date',
        'valor_pagado' => 'decimal:2',
    ];

    protected static function boot()
    {
        parent::boot();

        static::created(function ($membresia) {
            if ($membresia->estado === 'activa' && $membresia->user && !empty($membresia->user->telefono)) {
                event(new MembresiaActivada($membresia->user, $membresia));
            }
        });

        static::updated(function ($membresia) {
            $original = $membresia->getOriginal();

            // Si cambió de otro estado a activa
            if ($original['estado'] !== 'activa' && $membresia->estado === 'activa' && $membresia->user && !empty($membresia->user->telefono)) {
                event(new MembresiaActivada($membresia->user, $membresia));
            }

            // Si cambió a congelada
            if ($original['estado'] !== 'congelada' && $membresia->estado === 'congelada' && $membresia->user && !empty($membresia->user->telefono)) {
                event(new MembresiaCongelada($membresia->user, $membresia));
            }

            // Si se descongeló (de congelada a activa)
            if ($original['estado'] === 'congelada' && $membresia->estado === 'activa' && $membresia->user && !empty($membresia->user->telefono)) {
                event(new MembresiaDescongelada($membresia->user, $membresia));
            }
        });
    }

    // Relaciones
    public function usuario()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function tipoMembresia()
    {
        return $this->belongsTo(TipoMembresia::class);
    }

    public function grupoFamiliar()
    {
        return $this->belongsTo(GrupoFamiliar::class);
    }

    public function convenio()
    {
        return $this->belongsTo(Convenio::class);
    }

    // Relación con congelaciones (si existe el modelo)
    // public function congelaciones()
    // {
    //     return $this->hasMany(Congelacion::class);
    // }

    // Métodos para manejar congelaciones
    public function congelar($motivo = null)
    {
        // Verificar que la membresía esté activa según el accessor dinámico
        if ($this->estado_actual !== 'activa') {
            return false;
        }

        // Si ya está congelada, no hacer nada
        if ($this->fecha_congelacion) {
            return false;
        }

        $this->update([
            'fecha_congelacion' => now(),
            'motivo_congelacion' => $motivo,
        ]);

        return true;
    }

    public function descongelar()
    {
        // Verificar que esté congelada
        if (!$this->fecha_congelacion) {
            return false;
        }

        // Calcular días que estuvo congelada
        $diasCongelada = $this->fecha_congelacion->diffInDays(now());

        // Sumar a los días totales congelados
        $this->dias_congelados += $diasCongelada;

        // Extender la fecha de fin por los días que estuvo congelada
        $this->fecha_fin = $this->fecha_fin->addDays($diasCongelada);

        $this->update([
            'fecha_descongelacion' => now(),
            'dias_congelados' => $this->dias_congelados,
            'fecha_fin' => $this->fecha_fin,
            'fecha_congelacion' => null, // Limpiar la fecha de congelación
            'motivo_congelacion' => null, // Limpiar el motivo
        ]);

        return true;
    }

    public function getEstaCongeladaAttribute()
    {
        return $this->fecha_congelacion !== null;
    }

    public function getDiasCongeladosActualesAttribute()
    {
        if (!$this->fecha_congelacion) {
            return 0;
        }

        return $this->fecha_congelacion->diffInDays(now());
    }

    // Scopes
    public function scopeActivas($query)
    {
        return $query->whereNull('fecha_congelacion')
            ->where('fecha_inicio', '<=', now())
            ->where('fecha_fin', '>=', now());
    }

    public function scopeProximasAVencer($query, $dias = 7)
    {
        return $query->whereNull('fecha_congelacion')
            ->whereBetween('fecha_fin', [now(), now()->addDays($dias)]);
    }

    // Getters útiles
    public function getEstaActivaAttribute()
    {
        return $this->estado_actual === 'activa';
    }

    public function getDiasRestantesAttribute()
    {
        return now()->diffInDays($this->fecha_fin, false);
    }

    public function getProximaAVencerAttribute()
    {
        return $this->esta_activa && $this->dias_restantes <= 7 && $this->dias_restantes >= 0;
    }

    /**
     * Calcula el estado actual dinámicamente
     */
    public function getEstadoActualAttribute()
    {
        $hoy = now()->startOfDay();
        $fechaInicio = $this->fecha_inicio->startOfDay();
        $fechaFin = $this->fecha_fin->startOfDay();

        // Si tiene fecha de congelación, está congelada
        if ($this->fecha_congelacion) {
            return 'congelada';
        }

        // Si la fecha de fin ya pasó (es anterior a hoy), está vencida
        if ($fechaFin->lt($hoy)) {
            return 'vencida';
        }

        // Si la fecha de inicio es posterior a hoy, aún no está activa (pero la marcamos como activa)
        if ($fechaInicio->gt($hoy)) {
            return 'activa';
        }

        // Si está en el rango de fechas (incluyendo el último día), está activa
        return 'activa';
    }

    /**
     * Obtiene el badge color para el estado actual
     */
    public function getEstadoBadgeColorAttribute()
    {
        return match ($this->estado_actual) {
            'activa' => 'success',
            'vencida' => 'danger',
            'congelada' => 'warning',
            'suspendida' => 'secondary',
            default => 'secondary'
        };
    }

    /**
     * Verifica si la membresía es una tiquetera
     */
    public function esTiquetera()
    {
        return $this->tipoMembresia && $this->tipoMembresia->tiene_vigencia;
    }

    /**
     * Obtiene información de la tiquetera
     */
    public function getInfoTiqueteraAttribute()
    {
        if (!$this->esTiquetera()) {
            return null;
        }

        return [
            'usos_restantes' => $this->usos_restantes ?? 0,
            'usos_totales' => $this->tipoMembresia->duracion_dias ?? 0,
            'vigencia_dias' => $this->tipoMembresia->vigencia_tiquetera_dias ?? 0,
        ];
    }
}
