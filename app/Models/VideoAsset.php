<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class VideoAsset extends Model
{
    use HasFactory;

    public const KINDS = [
        'photo', 'ai_clip', 'broll', 'voice_audio', 'avatar_clip', 'music', 'final', 'thumbnail',
    ];

    protected $fillable = [
        'video_id', 'kind', 'label', 'path', 'source', 'status', 'meta', 'position',
    ];

    protected $casts = [
        'meta' => 'array',
    ];

    public function video(): BelongsTo
    {
        return $this->belongsTo(Video::class);
    }
}
