@props(['platform'])
@php
    $meta = [
        'tiktok' => ['▶', 'bg-black text-white', 'TikTok'],
        'instagram' => ['◎', 'bg-gradient-to-tr from-amber-500 via-pink-600 to-purple-600 text-white', 'Instagram'],
        'youtube' => ['❏', 'bg-red-600 text-white', 'YouTube'],
    ];
    [$icon, $cls, $label] = $meta[$platform] ?? ['•', 'bg-slate-200', ucfirst($platform)];
@endphp
<span {{ $attributes->merge(['class' => "inline-flex items-center gap-1.5 rounded-md px-2 py-1 text-xs font-semibold $cls"]) }}>
    <span>{{ $icon }}</span> {{ $label }}
</span>
