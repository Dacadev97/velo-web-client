<?php

namespace App\Filament\Resources\TipoMembresiaResource\Pages;

use App\Filament\Resources\TipoMembresiaResource;
use Filament\Actions;
use Filament\Resources\Pages\CreateRecord;

class CreateTipoMembresia extends CreateRecord
{
    protected static string $resource = TipoMembresiaResource::class;

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}
