@extends('layouts.app')
@section('title', 'Dashboard · Movie Studio')

@section('content')
<div class="flex items-center justify-between mb-6">
    <h1 class="text-2xl font-bold">Dashboard</h1>
    <a href="{{ route('topics.index') }}" class="rounded-lg bg-brand px-4 py-2 text-sm font-semibold text-white hover:bg-purple-700">+ New topic</a>
</div>

{{-- KPI cards --}}
<div class="grid grid-cols-2 lg:grid-cols-4 gap-4 mb-8">
    @foreach ([
        ['Topics', $stats['topics'], 'slate'],
        ['Videos', $stats['videos'], 'indigo'],
        ['Ready to post', $stats['ready'], 'cyan'],
        ['Published', $stats['published'], 'emerald'],
    ] as [$label, $val, $color])
        <div class="rounded-xl bg-white border border-slate-200 p-5 shadow-sm">
            <div class="text-sm text-slate-500">{{ $label }}</div>
            <div class="mt-1 text-3xl font-bold text-{{ $color }}-600">{{ number_format($val) }}</div>
        </div>
    @endforeach
</div>

<div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
    {{-- Platform stats --}}
    <div class="lg:col-span-2 rounded-xl bg-white border border-slate-200 shadow-sm">
        <div class="px-5 py-4 border-b border-slate-100 flex items-center justify-between">
            <h2 class="font-semibold">Performance by platform</h2>
            <span class="text-sm text-slate-500">{{ number_format($totalViews) }} views · {{ number_format($totalEngagement) }} engagements</span>
        </div>
        <table class="w-full text-sm">
            <thead class="text-left text-slate-500">
                <tr class="border-b border-slate-100">
                    <th class="px-5 py-2 font-medium">Platform</th>
                    <th class="px-5 py-2 font-medium">Published</th>
                    <th class="px-5 py-2 font-medium">Views</th>
                    <th class="px-5 py-2 font-medium">Likes</th>
                    <th class="px-5 py-2 font-medium">Comments</th>
                    <th class="px-5 py-2 font-medium">Shares</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($platforms as $p)
                    @php $row = $byPlatform[$p]; @endphp
                    <tr class="border-b border-slate-50">
                        <td class="px-5 py-3"><x-platform-icon :platform="$p" /></td>
                        <td class="px-5 py-3">{{ $row->published ?? 0 }} / {{ $row->posts ?? 0 }}</td>
                        <td class="px-5 py-3 font-medium">{{ number_format($row->views ?? 0) }}</td>
                        <td class="px-5 py-3">{{ number_format($row->likes ?? 0) }}</td>
                        <td class="px-5 py-3">{{ number_format($row->comments ?? 0) }}</td>
                        <td class="px-5 py-3">{{ number_format($row->shares ?? 0) }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    {{-- Production funnel --}}
    <div class="rounded-xl bg-white border border-slate-200 shadow-sm">
        <div class="px-5 py-4 border-b border-slate-100"><h2 class="font-semibold">Production pipeline</h2></div>
        <div class="p-5 space-y-2">
            @php $maxF = max(1, $funnel->max()); @endphp
            @foreach ($funnel as $status => $count)
                <div class="flex items-center gap-3">
                    <div class="w-28 shrink-0"><x-badge :value="$status" /></div>
                    <div class="flex-1 h-2 rounded-full bg-slate-100 overflow-hidden">
                        <div class="h-full bg-brand" style="width: {{ $count ? max(6, $count / $maxF * 100) : 0 }}%"></div>
                    </div>
                    <div class="w-8 text-right text-sm text-slate-600">{{ $count }}</div>
                </div>
            @endforeach
        </div>
    </div>
</div>

<div class="grid grid-cols-1 lg:grid-cols-3 gap-6 mt-6">
    {{-- Recent videos --}}
    <div class="lg:col-span-2 rounded-xl bg-white border border-slate-200 shadow-sm">
        <div class="px-5 py-4 border-b border-slate-100"><h2 class="font-semibold">Recent videos</h2></div>
        <div class="divide-y divide-slate-50">
            @forelse ($recentVideos as $video)
                <a href="{{ route('videos.show', $video) }}" class="flex items-center justify-between px-5 py-3 hover:bg-slate-50">
                    <div>
                        <div class="font-medium">{{ $video->title }}</div>
                        <div class="text-xs text-slate-500">{{ $video->typeLabel() }} · {{ $video->topic->title }}</div>
                    </div>
                    <div class="flex items-center gap-2">
                        @foreach ($video->publications->where('status', 'published') as $pub)
                            <x-platform-icon :platform="$pub->platform" />
                        @endforeach
                        <x-badge :value="$video->status" />
                    </div>
                </a>
            @empty
                <p class="px-5 py-8 text-center text-sm text-slate-500">No videos yet. <a href="{{ route('topics.index') }}" class="text-brand font-medium">Start with a topic →</a></p>
            @endforelse
        </div>
    </div>

    {{-- Recent AI runs --}}
    <div class="rounded-xl bg-white border border-slate-200 shadow-sm">
        <div class="px-5 py-4 border-b border-slate-100"><h2 class="font-semibold">AI pipeline activity</h2></div>
        <div class="divide-y divide-slate-50">
            @forelse ($recentRuns as $run)
                <div class="px-5 py-3 text-sm">
                    <div class="flex items-center justify-between">
                        <span class="font-medium">{{ str_replace('_', ' ', $run->action) }}</span>
                        <x-badge :value="$run->status" />
                    </div>
                    <div class="text-xs text-slate-500">{{ $run->video?->title ?? '—' }} · {{ $run->created_at->diffForHumans() }}</div>
                </div>
            @empty
                <p class="px-5 py-8 text-center text-sm text-slate-500">No pipeline runs yet.</p>
            @endforelse
        </div>
    </div>
</div>
@endsection
