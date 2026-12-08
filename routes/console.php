<?php

use App\Jobs\PruneExpiredStoriesJob;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('framely:prune-stories', function () {
    PruneExpiredStoriesJob::dispatch();
    $this->info('Dispatched expired stories cleanup job.');
})->purpose('Prune expired 24-hour stories and remove their media files');

Schedule::job(new PruneExpiredStoriesJob)->hourly();
