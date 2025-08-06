<?php

namespace App\Filament\User\Pages\Auth;

use Filament\Forms\Components\TextInput;
use Filament\Forms\Form;
use Filament\Pages\Auth\Login as BaseLogin;

class Login extends BaseLogin
{
    public function form(Form $form): Form
    {
        return $form
            ->schema([
                TextInput::make('documento')
                    ->label('Documento')
                    ->required()
                    ->autocomplete('username'),
                $this->getPasswordFormComponent()
                    ->label('Contraseña'),
                $this->getRememberFormComponent()
                    ->label('Recordarme'),
            ])
            ->statePath('data');
    }

    protected function getCredentialsFromFormData(array $data): array
    {
        return [
            'documento' => $data['documento'],
            'password' => $data['password'],
        ];
    }

    public function getTitle(): string
    {
        return 'Iniciar Sesión - Usuario';
    }

    public function getHeading(): string
    {
        return 'Acceso de Usuarios';
    }
}
