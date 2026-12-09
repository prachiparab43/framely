<?php

namespace App\Models;

use Database\Factories\StoryFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Story extends Model
{
    /** @use HasFactory<StoryFactory> */
    use HasFactory;

    protected $fillable = [
        'user_id',
        'media_path',
        'media_type',
        'mime_type',
        'caption',
        'expires_at',
        'views_count',
    ];

    protected function casts(): array
    {
        return [
            'expires_at' => 'datetime',
            'views_count' => 'integer',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function views(): HasMany
    {
        return $this->hasMany(StoryView::class);
    }

    public function viewers(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'story_views', 'story_id', 'viewer_id')
            ->withPivot('viewed_at')
            ->withTimestamps();
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('expires_at', '>', now());
    }

    /**
     * Return the authorized URL for serving this story media (or public URL for seeded demo assets).
     */
    public function mediaUrl(): string
    {
        if ($this->media_path && str_starts_with($this->media_path, 'seed/')) {
            return asset('storage/'.$this->media_path);
        }

        return route('media.story', $this);
    }
}
