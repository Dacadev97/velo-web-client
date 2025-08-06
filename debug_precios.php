<?php

require 'vendor/autoload.php';
$app = require 'bootstrap/app.php';
$app->boot();

echo "=== TIPOS DE MEMBRESÍA ===\n";
$tipos = App\Models\TipoMembresia::all(['id', 'nombre', 'precio']);
foreach ($tipos as $tipo) {
    echo "ID: {$tipo->id} - Nombre: {$tipo->nombre} - Precio: {$tipo->precio}\n";
}

echo "\n=== GRUPOS FAMILIARES ===\n";
$grupos = App\Models\GrupoFamiliar::all(['id', 'nombre', 'descuento']);
foreach ($grupos as $grupo) {
    echo "ID: {$grupo->id} - Nombre: {$grupo->nombre} - Descuento: {$grupo->descuento}%\n";
}

echo "\n=== CONVENIOS ===\n";
$convenios = App\Models\Convenio::all(['id', 'nombre', 'descuento']);
foreach ($convenios as $convenio) {
    echo "ID: {$convenio->id} - Nombre: {$convenio->nombre} - Descuento: {$convenio->descuento}%\n";
}

echo "\n=== MEMBRESÍAS (últimas 5) ===\n";
$membresias = App\Models\Membresia::with(['usuario', 'tipoMembresia'])->latest()->take(5)->get();
foreach ($membresias as $membresia) {
    echo "ID: {$membresia->id} - Usuario: {$membresia->usuario->nombre} - Tipo: {$membresia->tipoMembresia->nombre} - Valor Pagado: {$membresia->valor_pagado}\n";
}
