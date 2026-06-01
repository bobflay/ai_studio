<?php

namespace App\Jobs;

use App\Models\PipelineRun;
use App\Models\Video;
use App\Services\Gemini;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Throwable;

class GenerateScriptJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $timeout = 180;

    public function __construct(public int $videoId) {}

    public function handle(Gemini $gemini): void
    {
        $video = Video::with('topic')->findOrFail($this->videoId);

        $run = PipelineRun::create([
            'video_id' => $video->id,
            'topic_id' => $video->topic_id,
            'action' => 'generate_script',
            'status' => 'running',
            'started_at' => now(),
        ]);

        $video->update(['status' => 'scripting']);

        try {
            $result = $gemini->generateScript($video->topic, $video->type);

            $video->update([
                'title' => $result['title'] ?? $video->title,
                'script' => $result['script'] ?? '',
                'script_meta' => [
                    'hook' => $result['hook'] ?? null,
                    'beats' => $result['beats'] ?? [],
                    'captions' => $result['captions'] ?? [],
                    'hashtags' => $result['hashtags'] ?? [],
                ],
                'duration_seconds' => $result['estimated_seconds'] ?? null,
                'status' => 'script_ready',
            ]);

            // Seed publication drafts with AI hashtags as caption seeds.
            $hashtags = collect($result['hashtags'] ?? [])->map(fn ($h) => '#'.ltrim($h, '#'))->implode(' ');
            foreach ($video->publications as $pub) {
                if (blank($pub->caption)) {
                    $pub->update(['caption' => ($result['hook'] ?? '')."\n\n".$hashtags]);
                }
            }

            $run->markDone(0, 'Script generated ('.strlen($result['script'] ?? '').' chars).');
        } catch (Throwable $e) {
            $video->update(['status' => 'failed']);
            $run->markDone(1, $e->getMessage());
            throw $e;
        }
    }
}
