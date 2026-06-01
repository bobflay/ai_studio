<?php

namespace Database\Seeders;

use App\Models\Publication;
use App\Models\Topic;
use App\Models\Video;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(UserSeeder::class);

        // A realistic seed mirroring the creator's actual content lanes.
        $topics = [
            [
                'title' => 'Lebanon → Paris: the real story',
                'idea' => 'First-person story-time of leaving Beirut to study in Paris — the visa fight, the loneliness, the bittersweet return. Honest, not triumphant.',
                'audience' => 'Lebanese diaspora, immigrants, students',
                'tone' => 'story-time, bittersweet',
                'language' => 'ar',
                'status' => 'in_production',
                'videos' => [
                    [
                        'title' => 'Part 1 — The impossible visa',
                        'type' => 'voiceover',
                        'status' => 'ready',
                        'duration_seconds' => 52,
                        'voice_provider' => 'elevenlabs',
                        'pubs' => [
                            ['platform' => 'tiktok', 'status' => 'published', 'views' => 48200, 'likes' => 6100, 'comments' => 220, 'shares' => 540, 'saves' => 980, 'url' => 'https://www.tiktok.com/@you/video/123'],
                            ['platform' => 'instagram', 'status' => 'published', 'views' => 21000, 'likes' => 2300, 'comments' => 95, 'shares' => 110, 'saves' => 410],
                            ['platform' => 'youtube', 'status' => 'scheduled'],
                        ],
                    ],
                    [
                        'title' => 'Part 2 — Paris broke me',
                        'type' => 'two_in_one',
                        'status' => 'producing',
                        'duration_seconds' => 58,
                        'pubs' => [
                            ['platform' => 'tiktok', 'status' => 'draft'],
                            ['platform' => 'instagram', 'status' => 'draft'],
                            ['platform' => 'youtube', 'status' => 'draft'],
                        ],
                    ],
                ],
            ],
            [
                'title' => 'How I clone my own voice with AI',
                'idea' => 'Behind-the-scenes: using ElevenLabs to clone my Lebanese voice + HeyGen avatar, explained on camera.',
                'audience' => 'creators, AI-curious',
                'tone' => 'educational, energetic',
                'language' => 'en',
                'status' => 'scripted',
                'videos' => [
                    [
                        'title' => 'My AI twin explains itself',
                        'type' => 'talking_head',
                        'status' => 'script_ready',
                        'pubs' => [
                            ['platform' => 'tiktok', 'status' => 'draft'],
                            ['platform' => 'instagram', 'status' => 'draft'],
                            ['platform' => 'youtube', 'status' => 'draft'],
                        ],
                    ],
                ],
            ],
            [
                'title' => 'AI travel reels from old photos',
                'idea' => 'Turn dusty 2014 travel photos into cinematic AI clips — show the before/after magic.',
                'audience' => 'travel + nostalgia audience',
                'tone' => 'cinematic, nostalgic',
                'language' => 'en',
                'status' => 'idea',
                'videos' => [],
            ],
        ];

        foreach ($topics as $t) {
            $videos = $t['videos'];
            unset($t['videos']);
            $topic = Topic::create($t);

            foreach ($videos as $v) {
                $pubs = $v['pubs'];
                unset($v['pubs']);
                $video = $topic->videos()->create($v);

                foreach ($pubs as $p) {
                    if (($p['status'] ?? null) === 'published') {
                        $p['published_at'] = now()->subDays(rand(1, 14));
                        $p['stats_updated_at'] = now()->subHours(rand(1, 48));
                    }
                    $video->publications()->create($p);
                }
            }
        }
    }
}
