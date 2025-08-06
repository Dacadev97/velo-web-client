<?php

namespace App\Console;

use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Console\Kernel as ConsoleKernel;

class Kernel extends ConsoleKernel
{
    /**
     * Define the application's command schedule.
     */
    protected function schedule(Schedule $schedule): void
    {
        // Actualizar estados de membresías diariamente a las 00:01
        $schedule->command('membresias:actualizar-estados')->dailyAt('00:01');

        // Verificar membresías próximas a vencer y vencidas a las 09:00
        $schedule->command('membresias:verificar-vencimiento')->dailyAt('09:00');
    }

    /**
     * Register the commands for the application.
     */
    protected function commands(): void
    {
        $this->load(__DIR__ . '/Commands');

        require base_path('routes/console.php');
    }
}
