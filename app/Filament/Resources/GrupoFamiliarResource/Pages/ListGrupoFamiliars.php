<?php

namespace App\Filament\Resources\GrupoFamiliarResource\Pages;

use App\Filament\Resources\GrupoFamiliarResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListGrupoFamiliars extends ListRecords
{
    protected static string $resource = GrupoFamiliarResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make()
                ->label('Crear Grupo Familiar'),
        ];
    }

    public function getTitle(): string
    {
        return 'Grupos Familiares';
    }
}
