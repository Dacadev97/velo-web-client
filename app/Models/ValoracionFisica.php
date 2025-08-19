<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ValoracionFisica extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'fecha',
        'cc',
        'edad',
        'tipo_sangre',
        'telefono',
        'direccion',
        'contacto_emergencia',
        'parentesco',
        'telefono_emergencia',
        'asma',
        'osteoporosis',
        'artritis',
        'artrosis',
        'hipertension',
        'ansiedad',
        'stress',
        'diabetes',
        'colesterol',
        'disautonomia',
        'fumador',
        'hernias',
        'peso',
        'talla',
        'imc',
        'abdomen',
        'cintura',
        'cadera',
        'piernas',
        'porcentaje_grasa',
        'porcentaje_musculo',
        'icc',
        'observaciones',
    ];

    protected $casts = [
        'fecha' => 'date',
        'peso' => 'decimal:2',
        'talla' => 'decimal:2',
        'imc' => 'decimal:2',
        'abdomen' => 'decimal:2',
        'cintura' => 'decimal:2',
        'cadera' => 'decimal:2',
        'piernas' => 'decimal:2',
        'fumador' => 'decimal:2',
        'porcentaje_grasa' => 'decimal:2',
        'porcentaje_musculo' => 'decimal:2',
        'icc' => 'decimal:2',
        'asma' => 'boolean',
        'osteoporosis' => 'boolean',
        'artritis' => 'boolean',
        'artrosis' => 'boolean',
        'hipertension' => 'boolean',
        'ansiedad' => 'boolean',
        'stress' => 'boolean',
        'diabetes' => 'boolean',
        'colesterol' => 'boolean',
        'disautonomia' => 'boolean',
    ];

    // Relación con el usuario
    public function usuario()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    // Calcular IMC automáticamente
    public function calcularIMC()
    {
        if (is_numeric($this->peso) && is_numeric($this->talla) && $this->peso > 0 && $this->talla > 0) {
            $tallaMetros = $this->talla / 100;
            if ($tallaMetros > 0 && $tallaMetros >= 0.5 && $tallaMetros <= 2.5) {
                return round($this->peso / ($tallaMetros * $tallaMetros), 2);
            }
        }
        return null;
    }

    // Obtener clasificación del IMC
    public function getClasificacionIMC()
    {
        $imc = $this->imc ?? $this->calcularIMC();

        if (!$imc) return 'No calculado';

        if ($imc < 16.0) return 'Delgadez extrema';
        if ($imc < 17.0) return 'Delgadez';
        if ($imc < 18.5) return 'Normal';
        if ($imc < 25.0) return 'Sobrepeso';
        if ($imc < 30.0) return 'Obesidad grado I';
        if ($imc < 35.0) return 'Obesidad grado II';

        return 'Obesidad grado III';
    }
}
