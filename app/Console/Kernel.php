<?php

namespace App\Console;

use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Console\Kernel as ConsoleKernel;

class Kernel extends ConsoleKernel
{
    /**
     * Define the application's command schedule.
     *
     * @param  \Illuminate\Console\Scheduling\Schedule  $schedule
     * @return void
     */
    protected function schedule(Schedule $schedule)
    {
        // Intentionally disabled all scheduled tasks.
        // Enable only when automatic scheduling is required.
        // $schedule->command('activitylog:clean')
        //     ->daily()
        //     ->withoutOverlapping();

        // $schedule->command('videos:sync-player-folder')
        //     ->everyMinute()
        //     ->withoutOverlapping();

        // $schedule->command('videos:sync-webm-folder')
        //     ->everyMinute()
        //     ->withoutOverlapping();

        // $schedule->command('videos:sync-png-images')
        //     ->everyMinute()
        //     ->withoutOverlapping();
    }

    /**
     * Register the commands for the application.
     *
     * @return void
     */
    protected function commands()
    {
        $this->load(__DIR__.'/Commands');

        require base_path('routes/console.php');
    }
}
