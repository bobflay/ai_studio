@props(['value' => '', 'type' => 'status'])
@php
    $map = [
        // video / topic statuses
        'idea' => 'bg-slate-100 text-slate-700',
        'draft' => 'bg-slate-100 text-slate-700',
        'scripting' => 'bg-amber-100 text-amber-800',
        'scripted' => 'bg-indigo-100 text-indigo-800',
        'script_ready' => 'bg-indigo-100 text-indigo-800',
        'in_production' => 'bg-blue-100 text-blue-800',
        'producing' => 'bg-blue-100 text-blue-800',
        'rendered' => 'bg-cyan-100 text-cyan-800',
        'ready' => 'bg-emerald-100 text-emerald-800',
        'published' => 'bg-emerald-600 text-white',
        'scheduled' => 'bg-amber-100 text-amber-800',
        'archived' => 'bg-slate-200 text-slate-500',
        'failed' => 'bg-rose-100 text-rose-800',
        // run statuses
        'queued' => 'bg-slate-100 text-slate-600',
        'running' => 'bg-amber-100 text-amber-800',
        'success' => 'bg-emerald-100 text-emerald-800',
        // asset
        'pending' => 'bg-slate-100 text-slate-600',
        'generating' => 'bg-amber-100 text-amber-800',
    ];
    $cls = $map[$value] ?? 'bg-slate-100 text-slate-700';
@endphp
<span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-medium {{ $cls }}">{{ str_replace('_', ' ', $value) }}</span>
