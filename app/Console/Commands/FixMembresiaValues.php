<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\Membresia;

class FixMembresiaValues extends Command
{
    protected $signature = 'fix:membresia-values';
    protected $description = 'Recalcula y corrige los valores de las membresías';

    public function handle()
    {
        $this->info('=== CORRIGIENDO VALORES DE MEMBRESÍAS ===');

        $membresias = Membresia::with(['tipoMembresia', 'grupoFamiliar', 'usuario.convenio'])->get();

        foreach ($membresias as $membresia) {
            $this->info("Procesando membresía ID: {$membresia->id} - Usuario: {$membresia->usuario->nombre}");
            $this->info("Valor actual: {$membresia->valor_pagado}");

            $precioBase = $membresia->tipoMembresia->precio;
            $this->info("Precio base: {$precioBase}");

            $precioFinal = $precioBase;

            // Aplicar descuento grupo familiar
            if ($membresia->grupoFamiliar && $membresia->grupoFamiliar->descuento > 0) {
                $descuentoGF = $membresia->grupoFamiliar->descuento;
                $montoDescuentoGF = ($precioBase * $descuentoGF / 100);
                $precioFinal -= $montoDescuentoGF;
                $this->info("Descuento grupo familiar: {$descuentoGF}% = {$montoDescuentoGF}");
            }

            // Aplicar descuento convenio
            if ($membresia->usuario->convenio && $membresia->usuario->convenio->descuento > 0) {
                $descuentoConv = $membresia->usuario->convenio->descuento;
                $montoDescuentoConv = ($precioFinal * $descuentoConv / 100);
                $precioFinal -= $montoDescuentoConv;
                $this->info("Descuento convenio: {$descuentoConv}% = {$montoDescuentoConv}");
            }

            $this->info("Valor correcto: {$precioFinal}");

            // Actualizar si es diferente
            if ($membresia->valor_pagado != $precioFinal) {
                $membresia->valor_pagado = $precioFinal;
                $membresia->save();
                $this->info("✅ Valor actualizado de {$membresia->getOriginal('valor_pagado')} a {$precioFinal}");
            } else {
                $this->info("ℹ️ Valor ya es correcto");
            }

            $this->info("---");
        }

        $this->info('✅ Proceso completado');
        return 0;
    }
}
