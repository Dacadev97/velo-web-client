<?php

namespace App\Filament\Resources\ConfiguracionResource\Pages;

use App\Filament\Resources\ConfiguracionResource;
use App\Models\Configuracion;
use App\Services\WhatsAppService;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\Page;

class ConfiguracionWhatsApp extends Page implements HasForms
{
    use InteractsWithForms;

    protected static string $resource = ConfiguracionResource::class;
    protected static string $view = 'filament.resources.configuracion-resource.pages.configuracion-whats-app';

    public ?array $data = [];

    public function mount(): void
    {
        $this->form->fill([
            'whatsapp_membresia_activada' => Configuracion::obtener('whatsapp_membresia_activada'),
            'whatsapp_membresia_congelada' => Configuracion::obtener('whatsapp_membresia_congelada'),
            'whatsapp_membresia_descongelada' => Configuracion::obtener('whatsapp_membresia_descongelada'),
            'whatsapp_membresia_proxima_vencer' => Configuracion::obtener('whatsapp_membresia_proxima_vencer'),
            'whatsapp_membresia_vencida' => Configuracion::obtener('whatsapp_membresia_vencida'),
            'whatsapp_bienvenida' => Configuracion::obtener('whatsapp_bienvenida'),
        ]);
    }

    public function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make('Plantillas de Mensajes WhatsApp')
                    ->description('Configura las plantillas de mensajes automáticos que se enviarán por WhatsApp')
                    ->schema([
                        Forms\Components\Textarea::make('whatsapp_membresia_activada')
                            ->label('Mensaje - Membresía Activada')
                            ->helperText('Variables disponibles: {nombre}, {tipo_membresia}, {fecha_inicio}, {fecha_fin}')
                            ->rows(3)
                            ->required(),

                        Forms\Components\Textarea::make('whatsapp_membresia_congelada')
                            ->label('Mensaje - Membresía Congelada')
                            ->helperText('Variables disponibles: {nombre}, {tipo_membresia}')
                            ->rows(3)
                            ->required(),

                        Forms\Components\Textarea::make('whatsapp_membresia_descongelada')
                            ->label('Mensaje - Membresía Descongelada')
                            ->helperText('Variables disponibles: {nombre}, {tipo_membresia}, {fecha_fin}')
                            ->rows(3)
                            ->required(),

                        Forms\Components\Textarea::make('whatsapp_membresia_proxima_vencer')
                            ->label('Mensaje - Membresía Próxima a Vencer')
                            ->helperText('Variables disponibles: {nombre}, {tipo_membresia}, {fecha_fin}')
                            ->rows(3)
                            ->required(),

                        Forms\Components\Textarea::make('whatsapp_membresia_vencida')
                            ->label('Mensaje - Membresía Vencida')
                            ->helperText('Variables disponibles: {nombre}, {tipo_membresia}, {fecha_fin}')
                            ->rows(3)
                            ->required(),

                        Forms\Components\Textarea::make('whatsapp_bienvenida')
                            ->label('Mensaje - Bienvenida Nuevos Usuarios')
                            ->helperText('Variables disponibles: {nombre}')
                            ->rows(3)
                            ->required(),
                    ]),

                Forms\Components\Section::make('Estado de Configuración')
                    ->schema([
                        Forms\Components\Placeholder::make('estado_configuracion')
                            ->label('Estado de WhatsApp')
                            ->content(function () {
                                $whatsApp = app(WhatsAppService::class);
                                if ($whatsApp->isConfigured()) {
                                    return '✅ WhatsApp configurado correctamente';
                                }
                                return '⚠️ WhatsApp no configurado. Revisa las variables de entorno WHATSAPP_TOKEN y WHATSAPP_PHONE_NUMBER_ID';
                            }),

                        Forms\Components\Placeholder::make('instrucciones_testing')
                            ->label('Instrucciones para Testing')
                            ->content('
                                📱 <strong>Para enviar mensajes de prueba:</strong><br>
                                1. Ve a <a href="https://developers.facebook.com/" target="_blank">Meta for Developers</a><br>
                                2. Accede a tu aplicación de WhatsApp<br>
                                3. Ve a "WhatsApp > Getting Started"<br>
                                4. En "Send messages", agrega tu número a la lista de números de prueba<br>
                                5. El número debe estar en formato: +57XXXXXXXXXX<br><br>
                                ⚠️ <strong>Nota:</strong> En modo desarrollo, solo puedes enviar mensajes a números autorizados.
                            ')
                            ->extraAttributes(['class' => 'text-sm']),
                    ]),
            ])
            ->statePath('data');
    }

    public function save(): void
    {
        $data = $this->form->getState();

        foreach ($data as $key => $value) {
            Configuracion::establecer($key, $value);
        }

        Notification::make()
            ->title('Configuraciones guardadas exitosamente')
            ->success()
            ->send();
    }

    public function sendTestMessage(): void
    {
        $whatsApp = app(WhatsAppService::class);

        if (!$whatsApp->isConfigured()) {
            Notification::make()
                ->title('WhatsApp no configurado')
                ->body('Por favor configura las variables de entorno de WhatsApp primero.')
                ->warning()
                ->send();
            return;
        }

        // Intentar enviar mensaje al usuario actual si tiene teléfono
        $user = auth()->user();
        if (empty($user->telefono)) {
            Notification::make()
                ->title('Sin número de teléfono')
                ->body('Tu usuario no tiene un número de teléfono configurado.')
                ->warning()
                ->send();
            return;
        }

        $mensaje = "🧪 Mensaje de prueba del sistema de Club Velocce\n\n¡Hola {$user->nombre}! Este es un mensaje de prueba para verificar que el sistema de WhatsApp está funcionando correctamente.\n\n✅ Sistema configurado exitosamente.";

        if ($whatsApp->sendMessage($user->telefono, $mensaje)) {
            Notification::make()
                ->title('Mensaje enviado')
                ->body('El mensaje de prueba fue enviado exitosamente.')
                ->success()
                ->send();
        } else {
            Notification::make()
                ->title('Error al enviar')
                ->body('No se pudo enviar el mensaje. Posibles causas: 1) Tu número no está en la lista de números de prueba en Meta Developers, 2) Token expirado, 3) Número de teléfono inválido. Revisa los logs para más detalles.')
                ->danger()
                ->send();
        }
    }

    public function getTitle(): string
    {
        return 'Configuración WhatsApp';
    }
}
