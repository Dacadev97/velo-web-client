<?php

namespace App\Filament\Resources\ValoracionFisicaResource\Pages;

use App\Filament\Resources\ValoracionFisicaResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListValoracionFisicas extends ListRecords
{
    protected static string $resource = ValoracionFisicaResource::class;

    protected function getHeaderActions(): array
    {
        return [
            // Actions\CreateAction::make(), // Deshabilitado: creación automática con usuarios
        ];
    }
}
