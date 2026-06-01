@extends('layouts.app')
@section('title', 'Topics · Movie Studio')

@section('content')
<h1 class="text-2xl font-bold mb-6">Topics &amp; ideas</h1>

<div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
    {{-- Left: create + brainstorm --}}
    <div class="space-y-6">
        {{-- New topic --}}
        <div class="rounded-xl bg-white border border-slate-200 shadow-sm">
            <div class="px-5 py-4 border-b border-slate-100"><h2 class="font-semibold">Propose a topic</h2></div>
            <form method="POST" action="{{ route('topics.store') }}" class="p-5 space-y-3">
                @csrf
                <input name="title" placeholder="Title" required value="{{ old('title') }}"
                       class="w-full rounded-lg border-slate-300 text-sm focus:border-brand focus:ring-brand">
                <textarea name="idea" placeholder="The idea / angle" required rows="3"
                          class="w-full rounded-lg border-slate-300 text-sm focus:border-brand focus:ring-brand">{{ old('idea') }}</textarea>
                <div class="grid grid-cols-2 gap-3">
                    <input name="audience" placeholder="Audience" value="{{ old('audience') }}"
                           class="rounded-lg border-slate-300 text-sm focus:border-brand focus:ring-brand">
                    <input name="tone" placeholder="Tone" value="{{ old('tone') }}"
                           class="rounded-lg border-slate-300 text-sm focus:border-brand focus:ring-brand">
                </div>
                <select name="language" class="w-full rounded-lg border-slate-300 text-sm focus:border-brand focus:ring-brand">
                    <option value="en">English</option>
                    <option value="fr">Français</option>
                    <option value="ar">العربية (Lebanese)</option>
                </select>
                <button class="w-full rounded-lg bg-brand px-4 py-2 text-sm font-semibold text-white hover:bg-purple-700">Create topic</button>
            </form>
        </div>

        {{-- AI brainstorm --}}
        <div class="rounded-xl bg-white border border-slate-200 shadow-sm">
            <div class="px-5 py-4 border-b border-slate-100"><h2 class="font-semibold">✨ AI brainstorm</h2></div>
            <form method="POST" action="{{ route('topics.brainstorm') }}" class="p-5 space-y-3">
                @csrf
                <input name="theme" placeholder="Theme, e.g. 'moving from Lebanon to Paris'" required value="{{ $theme ?? '' }}"
                       class="w-full rounded-lg border-slate-300 text-sm focus:border-brand focus:ring-brand">
                <button class="w-full rounded-lg border border-brand px-4 py-2 text-sm font-semibold text-brand hover:bg-purple-50">Generate ideas</button>
            </form>
            @isset($ideas)
                <div class="px-5 pb-5 space-y-3">
                    @foreach ($ideas as $idea)
                        <form method="POST" action="{{ route('topics.store') }}" class="rounded-lg border border-slate-200 p-3">
                            @csrf
                            <input type="hidden" name="title" value="{{ $idea['title'] ?? '' }}">
                            <input type="hidden" name="idea" value="{{ $idea['idea'] ?? '' }}">
                            <input type="hidden" name="tone" value="{{ $idea['tone'] ?? '' }}">
                            <div class="font-medium text-sm">{{ $idea['title'] ?? '' }}</div>
                            <div class="text-xs text-slate-500 mt-1">{{ $idea['idea'] ?? '' }}</div>
                            <button class="mt-2 text-xs font-semibold text-brand hover:underline">+ Add as topic</button>
                        </form>
                    @endforeach
                </div>
            @endisset
        </div>
    </div>

    {{-- Right: topic list --}}
    <div class="lg:col-span-2 rounded-xl bg-white border border-slate-200 shadow-sm">
        <div class="px-5 py-4 border-b border-slate-100"><h2 class="font-semibold">All topics ({{ $topics->count() }})</h2></div>
        <div class="divide-y divide-slate-50">
            @forelse ($topics as $topic)
                <a href="{{ route('topics.show', $topic) }}" class="block px-5 py-4 hover:bg-slate-50">
                    <div class="flex items-center justify-between">
                        <div class="font-medium">{{ $topic->title }}</div>
                        <div class="flex items-center gap-2">
                            <span class="text-xs text-slate-400">{{ $topic->videos_count }} video{{ $topic->videos_count === 1 ? '' : 's' }}</span>
                            <x-badge :value="$topic->status" />
                        </div>
                    </div>
                    <div class="text-sm text-slate-500 mt-1 line-clamp-2">{{ $topic->idea }}</div>
                </a>
            @empty
                <p class="px-5 py-8 text-center text-sm text-slate-500">No topics yet — propose one or brainstorm with AI.</p>
            @endforelse
        </div>
    </div>
</div>
@endsection
