<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class MediaService
{
    private const IMAGE_TYPES = [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_WEBP];

    private const ALLOWED_VIDEO_MIMES = [
        'video/mp4' => 'mp4',
        'video/webm' => 'webm',
        'video/quicktime' => 'mov',
    ];

    /**
     * Validate, center-crop/resize (400x400), strip EXIF metadata, and store an avatar.
     */
    public function storeAvatar(UploadedFile $file, ?string $previousPath = null): string
    {
        $realPath = $file->getRealPath();
        $imageInfo = $realPath ? @getimagesize($realPath) : false;

        if ($imageInfo === false || ! in_array($imageInfo[2], self::IMAGE_TYPES, true)) {
            throw ValidationException::withMessages([
                'avatar' => 'The uploaded file is not a valid JPG, PNG, or WebP image.',
            ]);
        }

        $relativePath = 'avatars/'.Str::uuid().'.jpg';
        $disk = Storage::disk('public');

        $rawBytes = @file_get_contents($realPath);
        $source = ($rawBytes !== false && function_exists('imagecreatefromstring'))
            ? @imagecreatefromstring($rawBytes)
            : false;

        if ($source !== false) {
            $srcWidth = imagesx($source);
            $srcHeight = imagesy($source);
            $cropSize = min($srcWidth, $srcHeight);
            $srcX = (int) floor(($srcWidth - $cropSize) / 2);
            $srcY = (int) floor(($srcHeight - $cropSize) / 2);

            $targetSize = 400;
            $canvas = imagecreatetruecolor($targetSize, $targetSize);
            $white = imagecolorallocate($canvas, 255, 255, 255);
            imagefill($canvas, 0, 0, $white);
            imageinterlace($canvas, true);

            imagecopyresampled(
                $canvas,
                $source,
                0,
                0,
                $srcX,
                $srcY,
                $targetSize,
                $targetSize,
                $cropSize,
                $cropSize
            );

            ob_start();
            imagejpeg($canvas, null, 85);
            $encoded = ob_get_clean();

            imagedestroy($source);
            imagedestroy($canvas);

            if ($encoded === false) {
                throw ValidationException::withMessages([
                    'avatar' => 'Unable to process the uploaded avatar image.',
                ]);
            }

            $disk->put($relativePath, $encoded);
        } else {
            $extension = $file->guessExtension() ?: 'jpg';
            $relativePath = 'avatars/'.Str::uuid().'.'.$extension;
            $disk->putFileAs('avatars', $file, basename($relativePath));
        }

        $this->deletePublicFile($previousPath);

        return $relativePath;
    }

    /**
     * Validate and store a post image or video.
     *
     * @return array{media_type: string, file_path: string, mime_type: string, file_size: int, width: ?int, height: ?int}
     */
    public function storePostMedia(UploadedFile $file, string $errorKey = 'media'): array
    {
        return $this->storeImageOrVideo($file, 'posts/images', 'posts/videos', 1440, $errorKey);
    }

    /**
     * Validate and store a 24-hour story image or video.
     *
     * @return array{media_type: string, file_path: string, mime_type: string, file_size: int, width: ?int, height: ?int}
     */
    public function storeStoryMedia(UploadedFile $file, string $errorKey = 'media'): array
    {
        return $this->storeImageOrVideo($file, 'stories/images', 'stories/videos', 1080, $errorKey);
    }

    /**
     * Generate a 480px square-cropped progressive JPEG thumbnail for an existing post image.
     */
    public function createThumbnail(string $sourceRelativePath, int $size = 480): ?string
    {
        $localDisk = Storage::disk('local');
        $publicDisk = Storage::disk('public');

        if ($localDisk->exists($sourceRelativePath)) {
            $rawBytes = $localDisk->get($sourceRelativePath);
        } elseif ($publicDisk->exists($sourceRelativePath)) {
            $rawBytes = $publicDisk->get($sourceRelativePath);
        } else {
            return null;
        }

        if (! function_exists('imagecreatefromstring')) {
            return null;
        }

        $source = @imagecreatefromstring($rawBytes);
        if ($source === false) {
            return null;
        }

        $srcW = imagesx($source);
        $srcH = imagesy($source);
        $crop = min($srcW, $srcH);
        $srcX = (int) floor(($srcW - $crop) / 2);
        $srcY = (int) floor(($srcH - $crop) / 2);

        $canvas = imagecreatetruecolor($size, $size);
        $white = imagecolorallocate($canvas, 255, 255, 255);
        imagefill($canvas, 0, 0, $white);
        imageinterlace($canvas, true);

        imagecopyresampled($canvas, $source, 0, 0, $srcX, $srcY, $size, $size, $crop, $crop);

        ob_start();
        imagejpeg($canvas, null, 80);
        $encoded = ob_get_clean();

        imagedestroy($source);
        imagedestroy($canvas);

        if ($encoded === false) {
            return null;
        }

        $thumbPath = 'posts/thumbs/'.Str::uuid().'.jpg';
        $localDisk->put($thumbPath, $encoded);

        return $thumbPath;
    }

    /**
     * Safely delete an old public file (preserving seeded demo assets).
     */
    public function deletePublicFile(?string $relativePath): void
    {
        if (! $relativePath || str_starts_with($relativePath, 'seed/')) {
            return;
        }

        $disk = Storage::disk('public');
        if ($disk->exists($relativePath)) {
            $disk->delete($relativePath);
        }
    }

    /**
     * Safely delete a private post or story file (and any legacy public copy, preserving seeded demo assets).
     */
    public function deletePrivateFile(?string $relativePath): void
    {
        if (! $relativePath || str_starts_with($relativePath, 'seed/')) {
            return;
        }

        $localDisk = Storage::disk('local');
        if ($localDisk->exists($relativePath)) {
            $localDisk->delete($relativePath);
        }

        $this->deletePublicFile($relativePath);
    }

    /**
     * Shared image/video validator and optimizer for posts and stories.
     *
     * @return array{media_type: string, file_path: string, mime_type: string, file_size: int, width: ?int, height: ?int}
     */
    private function storeImageOrVideo(
        UploadedFile $file,
        string $imageDir,
        string $videoDir,
        int $maxDim,
        string $errorKey
    ): array {
        $realPath = $file->getRealPath();
        $detectedMime = $realPath ? (mime_content_type($realPath) ?: $file->getMimeType()) : $file->getMimeType();

        if (is_string($detectedMime) && isset(self::ALLOWED_VIDEO_MIMES[$detectedMime])) {
            if ($file->getSize() > 35 * 1024 * 1024) {
                throw ValidationException::withMessages([
                    $errorKey => 'Videos must not exceed 35 MB.',
                ]);
            }

            $ext = self::ALLOWED_VIDEO_MIMES[$detectedMime];
            $filename = Str::uuid().'.'.$ext;
            Storage::disk('local')->putFileAs($videoDir, $file, $filename);

            return [
                'media_type' => 'video',
                'file_path' => $videoDir.'/'.$filename,
                'mime_type' => $detectedMime,
                'file_size' => (int) $file->getSize(),
                'width' => null,
                'height' => null,
            ];
        }

        $imageInfo = $realPath ? @getimagesize($realPath) : false;
        if ($imageInfo === false || ! in_array($imageInfo[2], self::IMAGE_TYPES, true)) {
            throw ValidationException::withMessages([
                $errorKey => 'Each media item must be a valid JPG, PNG, WebP image or MP4/WebM/MOV video.',
            ]);
        }

        if ($file->getSize() > 10 * 1024 * 1024) {
            throw ValidationException::withMessages([
                $errorKey => 'Images must not exceed 10 MB.',
            ]);
        }

        $disk = Storage::disk('local');
        $relativePath = $imageDir.'/'.Str::uuid().'.jpg';
        $width = (int) $imageInfo[0];
        $height = (int) $imageInfo[1];
        $fileSize = (int) $file->getSize();

        $rawBytes = @file_get_contents($realPath);
        $source = ($rawBytes !== false && function_exists('imagecreatefromstring'))
            ? @imagecreatefromstring($rawBytes)
            : false;

        if ($source !== false) {
            $srcW = imagesx($source);
            $srcH = imagesy($source);

            if ($srcW > $maxDim || $srcH > $maxDim) {
                $scale = min($maxDim / $srcW, $maxDim / $srcH);
                $width = max(1, (int) round($srcW * $scale));
                $height = max(1, (int) round($srcH * $scale));
            } else {
                $width = $srcW;
                $height = $srcH;
            }

            $canvas = imagecreatetruecolor($width, $height);
            $white = imagecolorallocate($canvas, 255, 255, 255);
            imagefill($canvas, 0, 0, $white);
            imageinterlace($canvas, true);
            imagecopyresampled($canvas, $source, 0, 0, 0, 0, $width, $height, $srcW, $srcH);

            ob_start();
            imagejpeg($canvas, null, 85);
            $encoded = ob_get_clean();

            imagedestroy($source);
            imagedestroy($canvas);

            if ($encoded === false) {
                throw ValidationException::withMessages([
                    $errorKey => 'Unable to process uploaded image.',
                ]);
            }

            $disk->put($relativePath, $encoded);
            $fileSize = strlen($encoded);
        } else {
            $ext = $file->guessExtension() ?: 'jpg';
            $relativePath = $imageDir.'/'.Str::uuid().'.'.$ext;
            $disk->putFileAs($imageDir, $file, basename($relativePath));
        }

        return [
            'media_type' => 'image',
            'file_path' => $relativePath,
            'mime_type' => 'image/jpeg',
            'file_size' => $fileSize,
            'width' => $width,
            'height' => $height,
        ];
    }
}
