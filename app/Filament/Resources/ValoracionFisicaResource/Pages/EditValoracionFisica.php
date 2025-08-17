<?php

namespace App\Filament\Resources\ValoracionFisicaResource\Pages;

use App\Filament\Resources\ValoracionFisicaResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditValoracionFisica extends EditRecord
{
    protected static string $resource = ValoracionFisicaResource::class;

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

    protected function getSavedNotificationTitle(): ?string
    {
        return 'Valoración física actualizada exitosamente';
    }
}
