<?php

namespace App\Filament\Resources\UserResource\Pages;

use Filament\Pages\Page;
use Filament\Actions\Action;
use App\Models\User;
use App\Models\ValoracionFisica;
use Illuminate\Support\Facades\Route;

class ReporteValoraciones extends Page
{
    protected static ?string $title = 'Reporte de Valoraciones Físicas';

    protected static string $view = 'filament.resources.user-resource.pages.reporte-valoraciones';

    public ?User $user = null;

    public function mount($user): void
    {
        $this->user = User::findOrFail($user);
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('imprimir')
                ->label('🖨️ Imprimir')
                ->icon('heroicon-o-printer')
                ->color('info')
                ->action(function () {
                    return redirect()->route('filament.admin.resources.users.reporte-valoraciones-pdf', ['user' => $this->user->id]);
                }),
            Action::make('exportar_pdf')
                ->label('📄 Exportar PDF')
                ->icon('heroicon-o-document-arrow-down')
                ->color('success')
                ->action(function () {
                    return redirect()->route('filament.admin.resources.users.reporte-valoraciones-pdf', ['user' => $this->user->id, 'download' => true]);
                }),
        ];
    }

    public function getValoracionesData()
    {
        $valoraciones = $this->user->valoracionesFisicas()->orderBy('fecha')->get();

        $data = [
            'fechas' => $valoraciones->pluck('fecha')->map(fn($fecha) => $fecha->format('d/m/Y'))->toArray(),
            'pesos' => $valoraciones->pluck('peso')->toArray(),
            'tallas' => $valoraciones->pluck('talla')->toArray(),
            'imcs' => $valoraciones->pluck('imc')->toArray(),
            'porcentajes_grasa' => $valoraciones->pluck('porcentaje_grasa')->toArray(),
            'porcentajes_musculo' => $valoraciones->pluck('porcentaje_musculo')->toArray(),
            'iccs' => $valoraciones->pluck('icc')->toArray(),
            'abdomen' => $valoraciones->pluck('abdomen')->toArray(),
            'cintura' => $valoraciones->pluck('cintura')->toArray(),
            'cadera' => $valoraciones->pluck('cadera')->toArray(),
        ];

        return $data;
    }

    public function getEstadisticas()
    {
        $valoraciones = $this->user->valoracionesFisicas();

        return [
            'total_valoraciones' => $valoraciones->count(),
            'peso_promedio' => $valoraciones->avg('peso'),
            'talla_promedio' => $valoraciones->avg('talla'),
            'imc_promedio' => $valoraciones->avg('imc'),
            'porcentaje_grasa_promedio' => $valoraciones->avg('porcentaje_grasa'),
            'porcentaje_musculo_promedio' => $valoraciones->avg('porcentaje_musculo'),
            'icc_promedio' => $valoraciones->avg('icc'),
            'primera_valoracion' => $valoraciones->min('fecha'),
            'ultima_valoracion' => $valoraciones->max('fecha'),
        ];
    }
}
