<?php

namespace App\Models;

use Database\Factories\PostMediaFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PostMedia extends Model
{
    /** @use HasFactory<PostMediaFactory> */
    use HasFactory;

    protected $table = 'post_media';

    protected $fillable = [
        'post_id',
        'media_type',
        'file_path',
        'thumbnail_path',
        'mime_type',
        'file_size',
        'width',
        'height',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'file_size' => 'integer',
            'width' => 'integer',
            'height' => 'integer',
            'sort_order' => 'integer',
        ];
    }

    public function post(): BelongsTo
    {
        return $this->belongsTo(Post::class);
    }

    /**
     * Return the authorized URL for serving this media item (or public URL for seeded demo assets).
     */
    public function mediaUrl(?string $variant = null): string
    {
        $path = ($variant === 'thumb' && $this->thumbnail_path) ? $this->thumbnail_path : $this->file_path;

        if ($path && str_starts_with($path, 'seed/')) {
            return asset('storage/'.$path);
        }

        $params = ['postMedia' => $this->id];
        if ($variant === 'thumb' && $this->thumbnail_path) {
            $params['variant'] = 'thumb';
        }

        return route('media.post', $params);
    }
}
