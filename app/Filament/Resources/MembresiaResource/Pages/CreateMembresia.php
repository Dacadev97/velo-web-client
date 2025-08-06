<?php

namespace App\Filament\Resources\MembresiaResource\Pages;

use App\Filament\Resources\MembresiaResource;
use App\Models\User;
use Filament\Actions;
use Filament\Resources\Pages\CreateRecord;

class CreateMembresia extends CreateRecord
{
    protected static string $resource = MembresiaResource::class;

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        // Si no se especificó un convenio, pero el usuario tiene uno, usarlo
        if (!isset($data['convenio_id']) && isset($data['user_id'])) {
            $usuario = User::find($data['user_id']);
            if ($usuario && $usuario->convenio_id) {
                $data['convenio_id'] = $usuario->convenio_id;
            }
        }

        // Calcular estado automáticamente
        $data['estado'] = $this->calcularEstadoManual($data);

        return $data;
    }

    /**
     * Calcula el estado manualmente
     */
    private function calcularEstadoManual(array $data): string
    {
        $fechaInicio = $data['fecha_inicio'] ?? null;
        $fechaFin = $data['fecha_fin'] ?? null;
        $fechaCongelacion = $data['fecha_congelacion'] ?? null;

        if (!$fechaInicio || !$fechaFin) {
            return 'activa';
        }

        $hoy = now()->startOfDay();
        $fechaInicio = \Carbon\Carbon::parse($fechaInicio)->startOfDay();
        $fechaFin = \Carbon\Carbon::parse($fechaFin)->startOfDay();

        // Si tiene fecha de congelación, está congelada
        if ($fechaCongelacion) {
            return 'congelada';
        }

        // Si la fecha de fin ya pasó (es anterior a hoy), está vencida
        if ($fechaFin->lt($hoy)) {
            return 'vencida';
        }

        // Si está en el rango de fechas (incluyendo el último día), está activa
        return 'activa';
    }
}
