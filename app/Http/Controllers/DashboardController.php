<?php

namespace App\Http\Controllers;

use App\Models\PipelineRun;
use App\Models\Publication;
use App\Models\Topic;
use App\Models\Video;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function index()
    {
        $platforms = config('moviegen.platforms');

        $stats = [
            'topics' => Topic::count(),
            'videos' => Video::count(),
            'ready' => Video::whereIn('status', ['ready', 'rendered'])->count(),
            'published' => Publication::where('status', 'published')->distinct('video_id')->count('video_id'),
        ];

        // Per-platform totals (views/engagement) across published posts.
        $byPlatform = collect($platforms)->mapWithKeys(function ($p) {
            $row = Publication::where('platform', $p)->selectRaw(
                "COUNT(*) as posts,
                 SUM(CASE WHEN status = 'published' THEN 1 ELSE 0 END) as published,
                 COALESCE(SUM(views),0) as views,
                 COALESCE(SUM(likes),0) as likes,
                 COALESCE(SUM(comments),0) as comments,
                 COALESCE(SUM(shares),0) as shares"
            )->first();

            return [$p => $row];
        });

        $totalViews = Publication::sum('views');
        $totalEngagement = Publication::sum(DB::raw('likes + comments + shares + saves'));

        $recentVideos = Video::with('topic', 'publications')->latest()->limit(8)->get();
        $recentRuns = PipelineRun::with('video')->latest()->limit(8)->get();

        // Production pipeline funnel.
        $funnel = collect(Video::STATUSES)->mapWithKeys(
            fn ($s) => [$s => Video::where('status', $s)->count()]
        );

        return view('dashboard', compact(
            'stats', 'byPlatform', 'totalViews', 'totalEngagement',
            'recentVideos', 'recentRuns', 'funnel', 'platforms'
        ));
    }
}
