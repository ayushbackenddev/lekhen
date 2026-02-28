<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;

class GenerateQuarterlyAchievements extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'app:generate-quarterly-achievements';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Command description';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $quarter = ceil(now()->month / 3);
        $year = now()->year;

        app(\App\Services\AchievementService::class)
            ->generateQuarterlyAchievements($year, $quarter);

        $this->info('Quarterly achievements generated successfully.');
    }
}
