<?php

namespace App\Filament\Resources\GrupoFamiliarResource\Pages;

use App\Filament\Resources\GrupoFamiliarResource;
use Filament\Actions;
use Filament\Resources\Pages\CreateRecord;

class CreateGrupoFamiliar extends CreateRecord
{
    protected static string $resource = GrupoFamiliarResource::class;

    public function getTitle(): string
    {
        return 'Crear Grupo Familiar';
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}
