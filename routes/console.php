<?php

use App\Jobs\PruneExpiredStoriesJob;
use App\Models\PostMedia;
use App\Models\Story;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;
use Illuminate\Support\Facades\Storage;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('framely:prune-stories', function () {
    PruneExpiredStoriesJob::dispatch();
    $this->info('Dispatched expired stories cleanup job.');
})->purpose('Prune expired 24-hour stories and remove their media files');

Artisan::command('framely:migrate-private-media', function () {
    $publicDisk = Storage::disk('public');
    $localDisk = Storage::disk('local');
    $moved = 0;

    $moveFile = function (?string $path) use ($publicDisk, $localDisk, &$moved): void {
        if (! $path || str_starts_with($path, 'seed/') || str_starts_with($path, 'avatars/')) {
            return;
        }
        if ($publicDisk->exists($path)) {
            if (! $localDisk->exists($path)) {
                $localDisk->put($path, $publicDisk->get($path));
            }
            $publicDisk->delete($path);
            $moved++;
        }
    };

    PostMedia::query()->chunkById(100, function ($items) use ($moveFile): void {
        foreach ($items as $item) {
            $moveFile($item->file_path);
            $moveFile($item->thumbnail_path);
        }
    });

    Story::query()->chunkById(100, function ($stories) use ($moveFile): void {
        foreach ($stories as $story) {
            $moveFile($story->media_path);
        }
    });

    $this->info("Migrated {$moved} post/story media files from public storage to private local storage.");
})->purpose('Move uploaded post and story media from public storage to private local storage');

Schedule::job(new PruneExpiredStoriesJob)->hourly();
