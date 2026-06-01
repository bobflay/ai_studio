@extends('layouts.app')
@section('title', $topic->title.' · Movie Studio')

@section('content')
<div class="mb-2 text-sm"><a href="{{ route('topics.index') }}" class="text-brand hover:underline">← Topics</a></div>

<div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
    {{-- Topic detail / edit --}}
    <div class="rounded-xl bg-white border border-slate-200 shadow-sm h-fit">
        <div class="px-5 py-4 border-b border-slate-100 flex items-center justify-between">
            <h2 class="font-semibold">Topic</h2>
            <x-badge :value="$topic->status" />
        </div>
        <form method="POST" action="{{ route('topics.update', $topic) }}" class="p-5 space-y-3">
            @csrf @method('PATCH')
            <input name="title" value="{{ $topic->title }}" class="w-full rounded-lg border-slate-300 text-sm font-medium">
            <textarea name="idea" rows="4" class="w-full rounded-lg border-slate-300 text-sm">{{ $topic->idea }}</textarea>
            <div class="grid grid-cols-2 gap-3">
                <input name="audience" placeholder="Audience" value="{{ $topic->audience }}" class="rounded-lg border-slate-300 text-sm">
                <input name="tone" placeholder="Tone" value="{{ $topic->tone }}" class="rounded-lg border-slate-300 text-sm">
            </div>
            <select name="status" class="w-full rounded-lg border-slate-300 text-sm">
                @foreach (\App\Models\Topic::STATUSES as $s)
                    <option value="{{ $s }}" @selected($topic->status === $s)>{{ str_replace('_',' ',$s) }}</option>
                @endforeach
            </select>
            <textarea name="notes" rows="2" placeholder="Notes" class="w-full rounded-lg border-slate-300 text-sm">{{ $topic->notes }}</textarea>
            <button class="rounded-lg bg-slate-800 px-4 py-2 text-sm font-semibold text-white hover:bg-slate-900">Save topic</button>
        </form>
        <form method="POST" action="{{ route('topics.destroy', $topic) }}" class="px-5 pb-5" onsubmit="return confirm('Delete this topic and all its videos?')">
            @csrf @method('DELETE')
            <button class="text-xs text-rose-600 hover:underline">Delete topic</button>
        </form>
    </div>

    {{-- Videos under this topic --}}
    <div class="lg:col-span-2 space-y-6">
        <div class="rounded-xl bg-white border border-slate-200 shadow-sm">
            <div class="px-5 py-4 border-b border-slate-100"><h2 class="font-semibold">+ New video for this topic</h2></div>
            <form method="POST" action="{{ route('videos.store', $topic) }}" class="p-5 grid grid-cols-1 sm:grid-cols-3 gap-3">
                @csrf
                <input name="title" placeholder="Video title" required value="{{ $topic->title }}" class="sm:col-span-1 rounded-lg border-slate-300 text-sm">
                <select name="type" class="rounded-lg border-slate-300 text-sm">
                    @foreach (\App\Models\Video::TYPE_LABELS as $val => $label)
                        <option value="{{ $val }}">{{ $label }}</option>
                    @endforeach
                </select>
                <button class="rounded-lg bg-brand px-4 py-2 text-sm font-semibold text-white hover:bg-purple-700">Create video</button>
            </form>
        </div>

        <div class="rounded-xl bg-white border border-slate-200 shadow-sm">
            <div class="px-5 py-4 border-b border-slate-100"><h2 class="font-semibold">Videos ({{ $topic->videos->count() }})</h2></div>
            <div class="divide-y divide-slate-50">
                @forelse ($topic->videos as $video)
                    <a href="{{ route('videos.show', $video) }}" class="block px-5 py-4 hover:bg-slate-50">
                        <div class="flex items-center justify-between">
                            <div class="font-medium">{{ $video->title }}</div>
                            <div class="flex items-center gap-2">
                                @foreach ($video->publications->where('status','published') as $pub)
                                    <x-platform-icon :platform="$pub->platform" />
                                @endforeach
                                <x-badge :value="$video->status" />
                            </div>
                        </div>
                        <div class="text-xs text-slate-500 mt-1">{{ $video->typeLabel() }}@if($video->duration_seconds) · ~{{ $video->duration_seconds }}s @endif</div>
                    </a>
                @empty
                    <p class="px-5 py-8 text-center text-sm text-slate-500">No videos yet for this topic.</p>
                @endforelse
            </div>
        </div>
    </div>
</div>
@endsection
