<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PipelineRun extends Model
{
    use HasFactory;

    protected $fillable = [
        'video_id', 'topic_id', 'action', 'status', 'command',
        'output', 'exit_code', 'started_at', 'finished_at',
    ];

    protected $casts = [
        'started_at' => 'datetime',
        'finished_at' => 'datetime',
    ];

    public function video(): BelongsTo
    {
        return $this->belongsTo(Video::class);
    }

    public function markRunning(?string $command = null): void
    {
        $this->update(['status' => 'running', 'command' => $command, 'started_at' => now()]);
    }

    public function markDone(int $exitCode, ?string $output = null): void
    {
        $this->update([
            'status' => $exitCode === 0 ? 'success' : 'failed',
            'exit_code' => $exitCode,
            'output' => $output,
            'finished_at' => now(),
        ]);
    }
}
