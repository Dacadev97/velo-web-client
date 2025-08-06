<?php

namespace App\Filament\Resources\TipoMembresiaResource\Pages;

use App\Filament\Resources\TipoMembresiaResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListTipoMembresias extends ListRecords
{
    protected static string $resource = TipoMembresiaResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make(),
        ];
    }
}
