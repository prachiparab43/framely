<?php

namespace App\Models;

use Database\Factories\ProfileFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Profile extends Model
{
    /** @use HasFactory<ProfileFactory> */
    use HasFactory;

    protected $fillable = [
        'user_id',
        'bio',
        'website',
        'avatar_path',
        'is_private',
        'followers_count',
        'following_count',
        'posts_count',
    ];

    protected function casts(): array
    {
        return [
            'is_private' => 'boolean',
            'followers_count' => 'integer',
            'following_count' => 'integer',
            'posts_count' => 'integer',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
