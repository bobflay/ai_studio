@extends('layouts.app')
@section('title', $video->title.' · Movie Studio')

@php
    $isBusy = in_array($video->status, ['scripting', 'producing']) || $video->runs->contains(fn ($r) => $r->status === 'running');
    $meta = $video->script_meta ?? [];
    $voice = $video->assets->firstWhere('kind', 'voice_audio');
@endphp

@section('content')
@if ($isBusy)
    {{-- A job is in flight; auto-refresh so status/assets update without manual reload. --}}
    <meta http-equiv="refresh" content="6">
@endif

<div class="mb-2 text-sm"><a href="{{ route('topics.show', $video->topic) }}" class="text-brand hover:underline">← {{ $video->topic->title }}</a></div>

<div class="flex items-start justify-between mb-6">
    <div>
        <h1 class="text-2xl font-bold">{{ $video->title }}</h1>
        <div class="mt-1 flex items-center gap-2 text-sm text-slate-500">
            <span>{{ $video->typeLabel() }}</span>
            <span>·</span>
            <span class="uppercase">{{ $video->language }}</span>
            @if ($video->duration_seconds)<span>·</span><span>~{{ $video->duration_seconds }}s</span>@endif
        </div>
    </div>
    <x-badge :value="$video->status" />
</div>

<div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
    {{-- LEFT: script + production --}}
    <div class="lg:col-span-2 space-y-6">
        {{-- AI actions --}}
        <div class="rounded-xl bg-white border border-slate-200 shadow-sm p-5">
            <div class="flex flex-wrap items-center gap-3">
                <form method="POST" action="{{ route('videos.generate-script', $video) }}">
                    @csrf
                    <button class="rounded-lg bg-brand px-4 py-2 text-sm font-semibold text-white hover:bg-purple-700">
                        ✨ {{ $video->script ? 'Regenerate' : 'Generate' }} script (Gemini)
                    </button>
                </form>
                <form method="POST" action="{{ route('videos.generate-voice', $video) }}">
                    @csrf
                    <button @disabled(blank($video->script))
                        class="rounded-lg bg-slate-800 px-4 py-2 text-sm font-semibold text-white hover:bg-slate-900 disabled:opacity-40 disabled:cursor-not-allowed">
                        🎙️ Generate voice (ElevenLabs)
                    </button>
                </form>
                @if ($isBusy)
                    <span class="text-sm text-amber-700 animate-pulse">⏳ working… (auto-refreshing)</span>
                @endif
            </div>
            @if (in_array($video->type, ['talking_head', 'two_in_one']))
                <p class="mt-3 text-xs text-slate-500">
                    {{ $video->typeLabel() }}: after voice is generated, the HeyGen avatar render uses your cloned face
                    (talking-photo id in the engine .env). Avatar + b-roll compositing runs in the Python engine.
                </p>
            @endif
        </div>

        {{-- Script editor --}}
        <div class="rounded-xl bg-white border border-slate-200 shadow-sm">
            <div class="px-5 py-4 border-b border-slate-100 flex items-center justify-between">
                <h2 class="font-semibold">Script</h2>
                @if (!empty($meta['hook']))<span class="text-xs text-slate-500">Hook: "{{ \Illuminate\Support\Str::limit($meta['hook'], 60) }}"</span>@endif
            </div>
            <form method="POST" action="{{ route('videos.update', $video) }}" class="p-5 space-y-3">
                @csrf @method('PATCH')
                <textarea name="script" rows="10" placeholder="Write a script, or generate one with AI above…"
                          class="w-full rounded-lg border-slate-300 text-sm font-mono leading-relaxed focus:border-brand focus:ring-brand">{{ $video->script }}</textarea>
                <div class="flex items-center justify-between">
                    <select name="status" class="rounded-lg border-slate-300 text-sm">
                        @foreach (\App\Models\Video::STATUSES as $s)
                            <option value="{{ $s }}" @selected($video->status === $s)>{{ str_replace('_',' ',$s) }}</option>
                        @endforeach
                    </select>
                    <button class="rounded-lg bg-slate-800 px-4 py-2 text-sm font-semibold text-white hover:bg-slate-900">Save script</button>
                </div>
            </form>
        </div>

        {{-- Beats / storyboard --}}
        @if (!empty($meta['beats']))
            <div class="rounded-xl bg-white border border-slate-200 shadow-sm">
                <div class="px-5 py-4 border-b border-slate-100"><h2 class="font-semibold">Storyboard / beats</h2></div>
                <ol class="divide-y divide-slate-50">
                    @foreach ($meta['beats'] as $i => $beat)
                        <li class="px-5 py-3 text-sm flex gap-3">
                            <span class="shrink-0 w-6 h-6 rounded-full bg-purple-100 text-brand text-xs font-bold grid place-items-center">{{ $i + 1 }}</span>
                            <div>
                                <div>{{ $beat['text'] ?? '' }}</div>
                                @if (!empty($beat['visual']))<div class="text-xs text-slate-500 mt-0.5">🎬 {{ $beat['visual'] }}</div>@endif
                            </div>
                        </li>
                    @endforeach
                </ol>
            </div>
        @endif

        {{-- Assets --}}
        <div class="rounded-xl bg-white border border-slate-200 shadow-sm">
            <div class="px-5 py-4 border-b border-slate-100"><h2 class="font-semibold">Assets</h2></div>
            <div class="p-5 space-y-4">
                @if ($voice && $voice->status === 'ready' && $voice->path)
                    <div>
                        <div class="text-sm font-medium mb-1">🎙️ Narration ({{ $voice->source }})</div>
                        <audio controls src="{{ Storage::disk('public')->url($voice->path) }}" class="w-full"></audio>
                    </div>
                @elseif ($voice && $voice->status === 'generating')
                    <p class="text-sm text-amber-700">Voice generating…</p>
                @endif

                @php $others = $video->assets->whereNotIn('kind', ['voice_audio']); @endphp
                @forelse ($others as $asset)
                    <div class="flex items-center justify-between text-sm border-t border-slate-50 pt-3">
                        <span>{{ $asset->label ?? $asset->kind }} <span class="text-slate-400">({{ $asset->kind }})</span></span>
                        <x-badge :value="$asset->status" />
                    </div>
                @empty
                    @unless ($voice) <p class="text-sm text-slate-500">No assets yet — generate a voice or add visuals.</p> @endunless
                @endforelse
            </div>
        </div>
    </div>

    {{-- RIGHT: publishing + stats + activity --}}
    <div class="space-y-6">
        {{-- Publications --}}
        @foreach ($video->publications->sortBy('platform') as $pub)
            <div class="rounded-xl bg-white border border-slate-200 shadow-sm">
                <div class="px-5 py-4 border-b border-slate-100 flex items-center justify-between">
                    <x-platform-icon :platform="$pub->platform" />
                    <x-badge :value="$pub->status" />
                </div>
                <form method="POST" action="{{ route('publications.update', $pub) }}" class="p-5 space-y-3">
                    @csrf @method('PATCH')
                    <select name="status" class="w-full rounded-lg border-slate-300 text-sm">
                        @foreach (\App\Models\Publication::STATUSES as $s)
                            <option value="{{ $s }}" @selected($pub->status === $s)>{{ $s }}</option>
                        @endforeach
                    </select>
                    <textarea name="caption" rows="2" placeholder="Caption" class="w-full rounded-lg border-slate-300 text-sm">{{ $pub->caption }}</textarea>
                    <input name="url" value="{{ $pub->url }}" placeholder="Posted URL" class="w-full rounded-lg border-slate-300 text-sm">
                    <input type="datetime-local" name="scheduled_at" value="{{ optional($pub->scheduled_at)->format('Y-m-d\TH:i') }}" class="w-full rounded-lg border-slate-300 text-sm">
                    <button class="text-xs font-semibold text-brand hover:underline">Save {{ $pub->platform }}</button>
                </form>
                {{-- Stats --}}
                <form method="POST" action="{{ route('publications.stats', $pub) }}" class="px-5 pb-5 border-t border-slate-50 pt-4">
                    @csrf @method('PATCH')
                    <div class="grid grid-cols-3 gap-2">
                        @foreach (['views','likes','comments','shares','saves'] as $f)
                            <label class="text-xs text-slate-500">{{ ucfirst($f) }}
                                <input type="number" min="0" name="{{ $f }}" value="{{ $pub->$f }}" class="mt-0.5 w-full rounded-md border-slate-300 text-sm">
                            </label>
                        @endforeach
                        <div class="self-end"><button class="w-full rounded-md bg-slate-100 px-2 py-1.5 text-xs font-semibold hover:bg-slate-200">Update</button></div>
                    </div>
                    @if ($pub->stats_updated_at)<p class="text-[11px] text-slate-400 mt-2">Updated {{ $pub->stats_updated_at->diffForHumans() }}</p>@endif
                </form>
            </div>
        @endforeach

        {{-- Pipeline activity --}}
        <div class="rounded-xl bg-white border border-slate-200 shadow-sm">
            <div class="px-5 py-4 border-b border-slate-100"><h2 class="font-semibold">Pipeline activity</h2></div>
            <div class="divide-y divide-slate-50 max-h-80 overflow-auto">
                @forelse ($video->runs as $run)
                    <div class="px-5 py-3 text-sm">
                        <div class="flex items-center justify-between">
                            <span class="font-medium">{{ str_replace('_',' ',$run->action) }}</span>
                            <x-badge :value="$run->status" />
                        </div>
                        <div class="text-xs text-slate-500">{{ $run->created_at->diffForHumans() }}</div>
                        @if ($run->output)<pre class="mt-1 text-[11px] bg-slate-50 rounded p-2 whitespace-pre-wrap text-slate-600 max-h-24 overflow-auto">{{ \Illuminate\Support\Str::limit($run->output, 400) }}</pre>@endif
                    </div>
                @empty
                    <p class="px-5 py-6 text-center text-sm text-slate-500">No runs yet.</p>
                @endforelse
            </div>
        </div>

        <form method="POST" action="{{ route('videos.destroy', $video) }}" onsubmit="return confirm('Delete this video?')">
            @csrf @method('DELETE')
            <button class="text-xs text-rose-600 hover:underline">Delete video</button>
        </form>
    </div>
</div>
@endsection
