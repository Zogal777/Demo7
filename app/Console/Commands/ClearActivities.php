<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\Activity;

class ClearActivities extends Command
{
    protected $signature = 'activities:clear';
    protected $description = 'Clear activities table';

    public function handle()
    {
        Activity::truncate();
        $this->info('Activities table cleared');
    }
}
