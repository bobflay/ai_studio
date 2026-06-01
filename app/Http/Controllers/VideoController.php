<?php

namespace App\Http\Controllers;

use App\Jobs\GenerateScriptJob;
use App\Jobs\GenerateVoiceJob;
use App\Models\Publication;
use App\Models\Topic;
use App\Models\Video;
use Illuminate\Http\Request;

class VideoController extends Controller
{
    public function store(Request $request, Topic $topic)
    {
        $data = $request->validate([
            'title' => 'required|string|max:255',
            'type' => 'required|in:'.implode(',', Video::TYPES),
            'language' => 'nullable|string|max:8',
        ]);

        $video = $topic->videos()->create([
            'title' => $data['title'],
            'type' => $data['type'],
            'language' => $data['language'] ?? $topic->language,
            'status' => 'draft',
        ]);

        // Create a draft publication row per platform so stats/status are trackable.
        foreach (config('moviegen.platforms') as $platform) {
            $video->publications()->create(['platform' => $platform, 'status' => 'draft']);
        }

        if ($topic->status === 'idea') {
            $topic->update(['status' => 'in_production']);
        }

        return redirect()->route('videos.show', $video)->with('ok', 'Video created.');
    }

    public function show(Video $video)
    {
        $video->load(['topic', 'assets', 'publications', 'runs']);

        return view('videos.show', compact('video'));
    }

    public function update(Request $request, Video $video)
    {
        $video->update($request->validate([
            'title' => 'sometimes|string|max:255',
            'status' => 'sometimes|in:'.implode(',', Video::STATUSES),
            'script' => 'sometimes|nullable|string',
            'type' => 'sometimes|in:'.implode(',', Video::TYPES),
            'cost_estimate' => 'sometimes|nullable|numeric',
        ]));

        return back()->with('ok', 'Video updated.');
    }

    public function destroy(Video $video)
    {
        $topic = $video->topic;
        $video->delete();

        return redirect()->route('topics.show', $topic)->with('ok', 'Video deleted.');
    }

    /** Kick off AI script generation (queued). */
    public function generateScript(Video $video)
    {
        GenerateScriptJob::dispatch($video->id);

        return back()->with('ok', 'AI script generation queued.');
    }

    /** Kick off voice synthesis from the script (queued, ElevenLabs cloned voice). */
    public function generateVoice(Video $video)
    {
        if (blank($video->script)) {
            return back()->with('error', 'Generate or write a script first.');
        }

        GenerateVoiceJob::dispatch($video->id);

        return back()->with('ok', 'Voice generation queued.');
    }
}
