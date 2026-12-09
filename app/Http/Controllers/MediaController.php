<?php

namespace App\Http\Controllers;

use App\Models\PostMedia;
use App\Models\Story;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class MediaController extends Controller
{
    /**
     * Serve authorized post media (original or thumbnail) from private storage.
     */
    public function postMedia(Request $request, PostMedia $postMedia): Response|BinaryFileResponse
    {
        $post = $postMedia->post()->with('user.profile')->firstOrFail();
        Gate::authorize('view', $post);

        $useThumb = $request->query('variant') === 'thumb' && $postMedia->thumbnail_path !== null;
        $relativePath = $useThumb ? $postMedia->thumbnail_path : $postMedia->file_path;
        $mimeType = $useThumb ? 'image/jpeg' : ($postMedia->mime_type ?: 'application/octet-stream');

        $isPrivateAuthor = (bool) ($post->user?->profile?->is_private ?? false);
        $cacheControl = $isPrivateAuthor ? 'private, no-store' : 'private, max-age=300';

        return $this->serveMediaPath($relativePath, $mimeType, $cacheControl);
    }

    /**
     * Serve authorized active story media from private storage.
     */
    public function storyMedia(Story $story): Response|BinaryFileResponse
    {
        $story->load('user.profile');
        Gate::authorize('view', $story);

        $mimeType = $story->mime_type ?: 'application/octet-stream';

        return $this->serveMediaPath($story->media_path, $mimeType, 'private, no-store');
    }

    /**
     * Serve a validated relative path via Nginx X-Accel-Redirect or Laravel BinaryFileResponse.
     */
    private function serveMediaPath(?string $relativePath, string $mimeType, string $cacheControl): Response|BinaryFileResponse
    {
        if (! $relativePath || str_contains($relativePath, '..') || str_starts_with($relativePath, '/')) {
            abort(404);
        }

        $localDisk = Storage::disk('local');
        if ($localDisk->exists($relativePath)) {
            if (config('filesystems.x_accel_redirect')) {
                return response('', 200, [
                    'X-Accel-Redirect' => '/internal-private-media/'.ltrim($relativePath, '/'),
                    'Content-Type' => $mimeType,
                    'X-Content-Type-Options' => 'nosniff',
                    'Cache-Control' => $cacheControl,
                ]);
            }

            return response()->file($localDisk->path($relativePath), [
                'Content-Type' => $mimeType,
                'X-Content-Type-Options' => 'nosniff',
                'Cache-Control' => $cacheControl,
            ]);
        }

        // Backward-compatible fallback for seeded demo assets or pre-migration files on public disk.
        $publicDisk = Storage::disk('public');
        if ($publicDisk->exists($relativePath)) {
            return response()->file($publicDisk->path($relativePath), [
                'Content-Type' => $mimeType,
                'X-Content-Type-Options' => 'nosniff',
                'Cache-Control' => $cacheControl,
            ]);
        }

        abort(404);
    }
}
