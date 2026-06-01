<?php

namespace App\Http\Controllers;

use App\Models\Topic;
use App\Services\Gemini;
use Illuminate\Http\Request;
use Throwable;

class TopicController extends Controller
{
    public function index(Request $request)
    {
        $topics = Topic::withCount('videos')
            ->when($request->status, fn ($q, $s) => $q->where('status', $s))
            ->latest()
            ->get();

        return view('topics.index', compact('topics'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'title' => 'required|string|max:255',
            'idea' => 'required|string',
            'audience' => 'nullable|string|max:255',
            'tone' => 'nullable|string|max:255',
            'language' => 'nullable|string|max:8',
        ]);
        $data['language'] = $data['language'] ?? 'en';

        $topic = Topic::create($data);

        return redirect()->route('topics.show', $topic)->with('ok', 'Topic created.');
    }

    public function show(Topic $topic)
    {
        $topic->load(['videos.publications', 'videos.assets', 'videos.runs']);

        return view('topics.show', compact('topic'));
    }

    public function update(Request $request, Topic $topic)
    {
        $topic->update($request->validate([
            'title' => 'required|string|max:255',
            'idea' => 'required|string',
            'audience' => 'nullable|string|max:255',
            'tone' => 'nullable|string|max:255',
            'language' => 'nullable|string|max:8',
            'status' => 'nullable|in:'.implode(',', Topic::STATUSES),
            'notes' => 'nullable|string',
        ]));

        return back()->with('ok', 'Topic updated.');
    }

    public function destroy(Topic $topic)
    {
        $topic->delete();

        return redirect()->route('topics.index')->with('ok', 'Topic deleted.');
    }

    /** AI brainstorm: generate idea suggestions for a theme. */
    public function brainstorm(Request $request, Gemini $gemini)
    {
        $data = $request->validate([
            'theme' => 'required|string|max:255',
            'count' => 'nullable|integer|min:1|max:10',
        ]);

        try {
            $ideas = $gemini->brainstormTopics($data['theme'], $data['count'] ?? 5);
        } catch (Throwable $e) {
            return back()->with('error', 'Brainstorm failed: '.$e->getMessage());
        }

        return view('topics.index', [
            'topics' => Topic::withCount('videos')->latest()->get(),
            'ideas' => $ideas,
            'theme' => $data['theme'],
        ]);
    }
}
