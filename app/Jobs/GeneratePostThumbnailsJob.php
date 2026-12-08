<?php

namespace App\Jobs;

use App\Models\Post;
use App\Services\MediaService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class GeneratePostThumbnailsJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 2;

    public function __construct(public readonly int $postId) {}

    public function handle(MediaService $mediaService): void
    {
        $post = Post::with('media')->find($this->postId);
        if (! $post) {
            return;
        }

        foreach ($post->media as $media) {
            if ($media->media_type !== 'image' || $media->thumbnail_path !== null) {
                continue;
            }

            $thumbPath = $mediaService->createThumbnail($media->file_path, 480);
            if ($thumbPath !== null) {
                $media->update(['thumbnail_path' => $thumbPath]);
            }
        }
    }
}
