<?php

namespace App\Filament\Resources\IngresoResource\Pages;

use App\Filament\Resources\IngresoResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListIngresos extends ListRecords
{
    protected static string $resource = IngresoResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\Action::make('kiosko')
                ->label('Abrir Kiosko')
                ->icon('heroicon-o-computer-desktop')
                ->color('primary')
                ->size('lg')
                ->url('/kiosko')
                ->openUrlInNewTab(),
        ];
    }

    public function getTitle(): string
    {
        return 'Registro de Ingresos';
    }

    public function getSubheading(): ?string
    {
        return 'Consulta los ingresos registrados. Para registrar nuevos ingresos, utiliza el kiosko.';
    }
}
