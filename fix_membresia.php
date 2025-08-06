<?php

require 'vendor/autoload.php';
$app = require 'bootstrap/app.php';
$app->boot();

echo "=== CORRIGIENDO VALOR DE MEMBRESÍA ===\n";

$membresia = App\Models\Membresia::with(['tipoMembresia', 'grupoFamiliar', 'usuario.convenio'])->find(4);

if ($membresia) {
    echo "Membresía ID: {$membresia->id}\n";
    echo "Usuario: {$membresia->usuario->nombre}\n";
    echo "Valor actual: {$membresia->valor_pagado}\n";

    $precioBase = $membresia->tipoMembresia->precio;
    echo "Precio base: {$precioBase}\n";

    $precioFinal = $precioBase;

    // Aplicar descuento grupo familiar
    if ($membresia->grupoFamiliar && $membresia->grupoFamiliar->descuento > 0) {
        $descuentoGF = $membresia->grupoFamiliar->descuento;
        $montoDescuentoGF = ($precioBase * $descuentoGF / 100);
        $precioFinal -= $montoDescuentoGF;
        echo "Descuento grupo familiar: {$descuentoGF}% = {$montoDescuentoGF}\n";
        echo "Precio después GF: {$precioFinal}\n";
    }

    // Aplicar descuento convenio
    if ($membresia->usuario->convenio && $membresia->usuario->convenio->descuento > 0) {
        $descuentoConv = $membresia->usuario->convenio->descuento;
        $montoDescuentoConv = ($precioFinal * $descuentoConv / 100);
        $precioFinal -= $montoDescuentoConv;
        echo "Descuento convenio: {$descuentoConv}% = {$montoDescuentoConv}\n";
        echo "Precio final: {$precioFinal}\n";
    }

    echo "Valor correcto debería ser: {$precioFinal}\n";

    // Actualizar el valor
    $membresia->valor_pagado = $precioFinal;
    $membresia->save();

    echo "✅ Valor actualizado correctamente\n";
} else {
    echo "❌ No se encontró la membresía\n";
}
