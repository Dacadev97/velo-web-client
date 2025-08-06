<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Services\WhatsAppService;

class TestWhatsApp extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'test:whatsapp {phone} {message}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Test WhatsApp message sending';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $phone = $this->argument('phone');
        $message = $this->argument('message');

        $this->info("Probando envío de WhatsApp...");
        $this->info("Teléfono: {$phone}");
        $this->info("Mensaje: {$message}");

        $whatsApp = app(WhatsAppService::class);

        if (!$whatsApp->isConfigured()) {
            $this->error("WhatsApp no está configurado correctamente");
            return 1;
        }

        $this->info("WhatsApp configurado correctamente");

        $result = $whatsApp->sendMessage($phone, $message);

        if ($result) {
            $this->info("✅ Mensaje enviado exitosamente");
        } else {
            $this->error("❌ Error enviando mensaje. Revisa los logs.");
        }

        return $result ? 0 : 1;
    }
}
