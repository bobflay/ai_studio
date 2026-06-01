<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Video extends Model
{
    use HasFactory;

    public const TYPES = ['voiceover', 'talking_head', 'two_in_one'];

    public const TYPE_LABELS = [
        'voiceover' => 'Voice-over',
        'talking_head' => 'Avatar talking-head',
        'two_in_one' => '2-in-1 (AI b-roll + your avatar)',
    ];

    public const STATUSES = [
        'draft', 'scripting', 'script_ready', 'producing', 'rendered', 'ready', 'published', 'failed',
    ];

    protected $fillable = [
        'topic_id', 'title', 'type', 'language', 'status', 'script', 'script_meta',
        'duration_seconds', 'output_path', 'thumbnail_path', 'voice_provider',
        'cost_estimate', 'settings',
    ];

    protected $casts = [
        'script_meta' => 'array',
        'settings' => 'array',
        'cost_estimate' => 'decimal:2',
    ];

    public function topic(): BelongsTo
    {
        return $this->belongsTo(Topic::class);
    }

    public function assets(): HasMany
    {
        return $this->hasMany(VideoAsset::class)->orderBy('position');
    }

    public function publications(): HasMany
    {
        return $this->hasMany(Publication::class);
    }

    public function runs(): HasMany
    {
        return $this->hasMany(PipelineRun::class)->latest();
    }

    public function typeLabel(): string
    {
        return self::TYPE_LABELS[$this->type] ?? $this->type;
    }

    public function isPublishedAnywhere(): bool
    {
        return $this->publications->contains(fn ($p) => $p->status === 'published');
    }
}
