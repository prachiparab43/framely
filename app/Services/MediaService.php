<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class MediaService
{
    /**
     * Validate, center-crop/resize (400x400), strip EXIF metadata, and store an avatar.
     */
    public function storeAvatar(UploadedFile $file, ?string $previousPath = null): string
    {
        $realPath = $file->getRealPath();
        $imageInfo = $realPath ? @getimagesize($realPath) : false;

        if ($imageInfo === false || ! in_array($imageInfo[2], [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_WEBP], true)) {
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
}
