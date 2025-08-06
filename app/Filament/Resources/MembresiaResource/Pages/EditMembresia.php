<?php

namespace App\Filament\Resources\MembresiaResource\Pages;

use App\Filament\Resources\MembresiaResource;
use App\Models\User;
use App\Models\TipoMembresia;
use App\Models\GrupoFamiliar;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditMembresia extends EditRecord
{
    protected static string $resource = MembresiaResource::class;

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

    protected function mutateFormDataBeforeFill(array $data): array
    {
        // Calcular y mostrar los valores de descuento para visualización
        if (isset($data['tipo_membresia_id'])) {
            $tipo = TipoMembresia::find($data['tipo_membresia_id']);
            if ($tipo) {
                $data['precio_base'] = $tipo->precio;

                // Calcular descuento de grupo familiar
                if (isset($data['grupo_familiar_id']) && $data['grupo_familiar_id']) {
                    $grupoFamiliar = GrupoFamiliar::find($data['grupo_familiar_id']);
                    if ($grupoFamiliar) {
                        $data['descuento_grupo_familiar'] = $grupoFamiliar->descuento;
                    }
                }

                // Calcular descuento de convenio
                if (isset($data['user_id']) && $data['user_id']) {
                    $usuario = User::with('convenio')->find($data['user_id']);
                    if ($usuario && $usuario->convenio) {
                        $data['descuento_convenio'] = $usuario->convenio->descuento;
                    }
                }
            }
        }

        // Calcular estado automáticamente
        if (isset($data['fecha_inicio']) && isset($data['fecha_fin'])) {
            $estadoCalculado = $this->calcularEstadoManual($data);
            $data['estado'] = $estadoCalculado;
            $data['estado_actual'] = $estadoCalculado;  // Para mostrar en el formulario
        }

        return $data;
    }

    /**
     * Calcula el estado manualmente para mostrar en edición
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

    protected function mutateFormDataBeforeSave(array $data): array
    {
        // Calcular estado automáticamente antes de guardar
        $data['estado'] = $this->calcularEstadoManual($data);

        return $data;
    }
}
