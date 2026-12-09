<?php

namespace App\Jobs;

use App\Models\Story;
use App\Services\MediaService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class PruneExpiredStoriesJob implements ShouldQueue
{
    use Queueable;

    public function handle(MediaService $mediaService): void
    {
        Story::query()
            ->where('expires_at', '<=', now())
            ->chunkById(100, function ($stories) use ($mediaService): void {
                foreach ($stories as $story) {
                    $path = $story->media_path;
                    $story->delete();
                    $mediaService->deletePrivateFile($path);
                }
            });
    }
}
