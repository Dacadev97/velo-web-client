<?php

namespace App\Filament\Resources\GrupoFamiliarResource\Pages;

use App\Filament\Resources\GrupoFamiliarResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditGrupoFamiliar extends EditRecord
{
    protected static string $resource = GrupoFamiliarResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\DeleteAction::make()
                ->label('Eliminar Grupo'),
        ];
    }

    public function getTitle(): string
    {
        return 'Editar Grupo Familiar';
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}
