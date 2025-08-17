<?php

namespace App\Filament\Resources\ValoracionFisicaResource\Pages;

use App\Filament\Resources\ValoracionFisicaResource;
use Filament\Actions;
use Filament\Resources\Pages\CreateRecord;

class CreateValoracionFisica extends CreateRecord
{
    protected static string $resource = ValoracionFisicaResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        // Si viene del RelationManager, asegurar que el user_id esté establecido
        if (isset($this->ownerRecord) && method_exists($this->ownerRecord, 'getKey')) {
            $data['user_id'] = $this->ownerRecord->getKey();
        }

        return $data;
    }

    protected function getRedirectUrl(): string
    {
        // Si viene del RelationManager, redirigir de vuelta al usuario
        if (isset($this->ownerRecord)) {
            return route('filament.admin.resources.users.edit', ['record' => $this->ownerRecord->getKey()]);
        }

        return $this->getResource()::getUrl('index');
    }

    protected function getCreatedNotificationTitle(): ?string
    {
        return 'Valoración física creada exitosamente';
    }
}
