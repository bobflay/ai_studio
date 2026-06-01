<?php

namespace App\Jobs;

use App\Models\PipelineRun;
use App\Models\Video;
use App\Models\VideoAsset;
use App\Services\PipelineRunner;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Storage;
use Throwable;

class GenerateVoiceJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $timeout = 600;

    public function __construct(public int $videoId) {}

    public function handle(PipelineRunner $runner): void
    {
        $video = Video::findOrFail($this->videoId);

        if (blank($video->script)) {
            return;
        }

        $run = PipelineRun::create([
            'video_id' => $video->id,
            'topic_id' => $video->topic_id,
            'action' => 'generate_voice',
            'status' => 'queued',
        ]);

        // Public disk so the dashboard can play it back (needs `storage:link`).
        $relDir = "assets/video_{$video->id}";
        Storage::disk('public')->makeDirectory($relDir);
        $scriptTxt = Storage::disk('public')->path("$relDir/script.txt");
        file_put_contents($scriptTxt, $video->script);
        $outMp3 = Storage::disk('public')->path("$relDir/voice.mp3");

        $asset = VideoAsset::updateOrCreate(
            ['video_id' => $video->id, 'kind' => 'voice_audio'],
            ['source' => 'elevenlabs', 'status' => 'generating', 'label' => 'Narration']
        );

        try {
            $exit = $runner->runWrapper('tts.py', [
                '--text-file', $scriptTxt,
                '--out', $outMp3,
            ], $run);

            if ($exit !== 0) {
                $asset->update(['status' => 'failed']);
                return;
            }

            // tts.py prints a JSON line; pull duration from it if present.
            $duration = null;
            if (preg_match('/\{.*\}/s', $run->output ?? '', $m)) {
                $duration = data_get(json_decode($m[0], true), 'duration_seconds');
            }

            $asset->update([
                'status' => 'ready',
                'path' => "$relDir/voice.mp3",
                'meta' => ['duration_seconds' => $duration],
            ]);

            $video->update([
                'voice_provider' => 'elevenlabs',
                'duration_seconds' => $duration ? (int) round($duration) : $video->duration_seconds,
                'status' => $video->status === 'script_ready' ? 'producing' : $video->status,
            ]);
        } catch (Throwable $e) {
            $asset->update(['status' => 'failed']);
            $run->markDone(1, $e->getMessage());
            throw $e;
        }
    }
}
