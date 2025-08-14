<?php

namespace App\Filament\Resources\MembresiaResource\Pages;

use App\Filament\Resources\MembresiaResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Contracts\View\View;

class ListMembresias extends ListRecords
{
    protected static string $resource = MembresiaResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make(),
        ];
    }

    // Comentado para evitar conflictos con modal personalizado
    // public function getFooter(): ?View
    // {
    //     return view('filament.resources.membresia.modal-confirmacion');
    // }
}
