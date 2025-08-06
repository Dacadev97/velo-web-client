<?php

namespace App\Filament\Resources\TipoMembresiaResource\Pages;

use App\Filament\Resources\TipoMembresiaResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditTipoMembresia extends EditRecord
{
    protected static string $resource = TipoMembresiaResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\DeleteAction::make(),
        ];
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}
