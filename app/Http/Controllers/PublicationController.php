<?php

namespace App\Http\Controllers;

use App\Models\Publication;
use App\Models\Video;
use Illuminate\Http\Request;

class PublicationController extends Controller
{
    public function update(Request $request, Publication $publication)
    {
        $data = $request->validate([
            'status' => 'required|in:'.implode(',', Publication::STATUSES),
            'caption' => 'nullable|string',
            'hashtags' => 'nullable|string',
            'url' => 'nullable|url',
            'scheduled_at' => 'nullable|date',
            'published_at' => 'nullable|date',
        ]);

        // Auto-stamp published_at when flipping to published.
        if ($data['status'] === 'published' && blank($publication->published_at) && blank($data['published_at'] ?? null)) {
            $data['published_at'] = now();
        }

        $publication->update($data);

        $this->syncVideoStatus($publication->video);

        return back()->with('ok', ucfirst($publication->platform).' publication updated.');
    }

    /** Manually record / refresh stats (manual entry for v1 — no platform API yet). */
    public function stats(Request $request, Publication $publication)
    {
        $data = $request->validate([
            'views' => 'nullable|integer|min:0',
            'likes' => 'nullable|integer|min:0',
            'comments' => 'nullable|integer|min:0',
            'shares' => 'nullable|integer|min:0',
            'saves' => 'nullable|integer|min:0',
        ]);
        $data['stats_updated_at'] = now();

        $publication->update($data);

        return back()->with('ok', 'Stats updated.');
    }

    private function syncVideoStatus(Video $video): void
    {
        $video->refresh()->load('publications');
        if ($video->publications->contains(fn ($p) => $p->status === 'published')) {
            $video->update(['status' => 'published']);
            if ($video->topic && $video->topic->status !== 'published') {
                $video->topic->update(['status' => 'published']);
            }
        }
    }
}
