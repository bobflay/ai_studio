<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Publication extends Model
{
    use HasFactory;

    public const PLATFORMS = ['tiktok', 'instagram', 'youtube'];
    public const STATUSES = ['draft', 'scheduled', 'published'];

    protected $fillable = [
        'video_id', 'platform', 'status', 'caption', 'hashtags', 'url',
        'scheduled_at', 'published_at', 'views', 'likes', 'comments',
        'shares', 'saves', 'stats_updated_at',
    ];

    protected $casts = [
        'scheduled_at' => 'datetime',
        'published_at' => 'datetime',
        'stats_updated_at' => 'datetime',
    ];

    public function video(): BelongsTo
    {
        return $this->belongsTo(Video::class);
    }

    public function engagement(): int
    {
        return $this->likes + $this->comments + $this->shares + $this->saves;
    }
}
