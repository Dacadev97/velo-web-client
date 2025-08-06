<?php

namespace App\Filament\User\Pages;

use Filament\Pages\Page;
use Filament\Forms\Contracts\HasForms;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use App\Models\Ingreso;
use App\Models\Configuracion;
use Illuminate\Support\Facades\Auth;

class RegistrarIngreso extends Page implements HasForms
{
    use InteractsWithForms;
    
    protected static ?string $navigationIcon = 'heroicon-o-arrow-right-on-rectangle';
    
    protected static ?string $navigationLabel = 'Registrar Ingreso';
    
    protected static ?string $title = 'Registrar Mi Ingreso';

    protected static string $view = 'filament.user.pages.registrar-ingreso';
    
    public function registrarIngresoAction(): Action
    {
        return Action::make('registrarIngreso')
            ->label('Registrar mi ingreso ahora')
            ->color('success')
            ->size('xl')
            ->requiresConfirmation()
            ->modalHeading('Confirmar registro de ingreso')
            ->modalDescription('¿Estás seguro de que quieres registrar tu ingreso al gimnasio?')
            ->modalSubmitActionLabel('Sí, registrar')
            ->action(function () {
                $user = Auth::user();
                
                // Verificar si tiene membresía activa
                if (!$user->membresia_activa) {
                    Notification::make()
                        ->title('No tienes una membresía activa')
                        ->body('Contacta a administración para activar tu membresía')
                        ->danger()
                        ->send();
                    return;
                }
                
                // Verificar si ya registró ingreso hoy
                if ($user->ingreso_hoy) {
                    Notification::make()
                        ->title('Ya registraste tu ingreso hoy')
                        ->body('Tu ingreso fue registrado a las ' . $user->ingreso_hoy->hora->format('H:i'))
                        ->warning()
                        ->send();
                    return;
                }
                
                // Verificar aforo máximo
                $aforoActual = Ingreso::aforoActual();
                $aforoMaximo = Configuracion::obtener('aforo_maximo', 50);
                
                if ($aforoActual >= $aforoMaximo) {
                    Notification::make()
                        ->title('Aforo máximo alcanzado')
                        ->body("El gimnasio está lleno ({$aforoActual}/{$aforoMaximo}). Intenta más tarde.")
                        ->danger()
                        ->send();
                    return;
                }
                
                // Registrar ingreso
                Ingreso::create([
                    'user_id' => $user->id,
                    'fecha' => today(),
                    'hora' => now(),
                ]);
                
                $bienvenida = Configuracion::obtener('bienvenida_usuario', 'Bienvenido al Gimnasio Velocce');
                
                Notification::make()
                    ->title('¡Ingreso registrado exitosamente!')
                    ->body($bienvenida . ', ' . $user->nombre)
                    ->success()
                    ->send();
                    
                // Recargar la página para actualizar los widgets
                $this->redirect(request()->header('Referer'));
            });
    }
    
    protected function getHeaderActions(): array
    {
        return [
            $this->registrarIngresoAction(),
        ];
    }
}
