<?php

namespace App\Services;

use App\Models\Topic;
use App\Models\Video;
use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * Thin Gemini client for AI script generation. Reuses the same GEMINI_API_KEY
 * the Python engine uses, so script-writing happens in PHP and the heavy media
 * generation stays in the Python pipeline.
 */
class Gemini
{
    public function __construct(
        private readonly ?string $key = null,
        private readonly string $model = 'gemini-2.5-flash',
    ) {}

    public static function make(): self
    {
        return new self(config('moviegen.gemini.key'), config('moviegen.gemini.model'));
    }

    /**
     * Generate a short-form social video script for a topic.
     * Returns: title, hook, script, beats[], captions[], hashtags[], estimated_seconds.
     */
    public function generateScript(Topic $topic, string $type = 'voiceover'): array
    {
        $typeHint = match ($type) {
            'talking_head' => 'This is an avatar talking-head video: the creator speaks to camera. Write it as natural first-person spoken delivery.',
            'two_in_one' => 'This is a 2-in-1 video: AI-generated b-roll plays while the creator\'s avatar narrates in a corner bubble. Provide voiceover narration AND short b-roll visual cues per beat.',
            default => 'This is a voice-over video: narration plays over visuals (photos/AI clips). Write punchy spoken narration.',
        };

        $prompt = <<<PROMPT
        You are a world-class short-form video scriptwriter (TikTok / Instagram Reels / YouTube Shorts).

        Write a script for this idea.

        TITLE/TOPIC: {$topic->title}
        IDEA / ANGLE: {$topic->idea}
        AUDIENCE: {$topic->audience}
        TONE: {$topic->tone}
        LANGUAGE: write the script in this language code: {$topic->language}

        {$typeHint}

        Requirements:
        - Open with a scroll-stopping hook in the first 2 seconds.
        - Keep it tight: 30-60 seconds of spoken content.
        - Conversational, punchy, no filler.
        - "beats" = the script broken into 4-8 short scenes, each with a visual idea.
        - "captions" = on-screen caption lines, one per beat.
        - "hashtags" = 5-8 relevant hashtags (no # symbol).
        PROMPT;

        $schema = [
            'type' => 'object',
            'properties' => [
                'title' => ['type' => 'string'],
                'hook' => ['type' => 'string'],
                'script' => ['type' => 'string'],
                'beats' => [
                    'type' => 'array',
                    'items' => [
                        'type' => 'object',
                        'properties' => [
                            'text' => ['type' => 'string'],
                            'visual' => ['type' => 'string'],
                        ],
                        'required' => ['text', 'visual'],
                    ],
                ],
                'captions' => ['type' => 'array', 'items' => ['type' => 'string']],
                'hashtags' => ['type' => 'array', 'items' => ['type' => 'string']],
                'estimated_seconds' => ['type' => 'integer'],
            ],
            'required' => ['title', 'hook', 'script', 'beats', 'hashtags', 'estimated_seconds'],
        ];

        return $this->call($prompt, $schema);
    }

    /** Brainstorm N fresh topic ideas around a theme. */
    public function brainstormTopics(string $theme, int $count = 5): array
    {
        $prompt = "Brainstorm {$count} fresh, specific short-form video ideas about: {$theme}. "
            ."Each must have a strong hook angle. Avoid generic ideas.";

        $schema = [
            'type' => 'object',
            'properties' => [
                'ideas' => [
                    'type' => 'array',
                    'items' => [
                        'type' => 'object',
                        'properties' => [
                            'title' => ['type' => 'string'],
                            'idea' => ['type' => 'string'],
                            'tone' => ['type' => 'string'],
                        ],
                        'required' => ['title', 'idea'],
                    ],
                ],
            ],
            'required' => ['ideas'],
        ];

        return $this->call($prompt, $schema)['ideas'] ?? [];
    }

    private function call(string $prompt, array $schema): array
    {
        if (! $this->key) {
            throw new RuntimeException('GEMINI_API_KEY is not configured.');
        }

        $url = "https://generativelanguage.googleapis.com/v1beta/models/{$this->model}:generateContent";

        $response = Http::timeout(120)
            ->withQueryParameters(['key' => $this->key])
            ->post($url, [
                'contents' => [
                    ['parts' => [['text' => $prompt]]],
                ],
                'generationConfig' => [
                    'responseMimeType' => 'application/json',
                    'responseSchema' => $schema,
                    'temperature' => 0.9,
                ],
            ]);

        if ($response->failed()) {
            throw new RuntimeException('Gemini API error: '.$response->status().' '.$response->body());
        }

        $text = data_get($response->json(), 'candidates.0.content.parts.0.text');
        if (! $text) {
            throw new RuntimeException('Gemini returned no content: '.$response->body());
        }

        $decoded = json_decode($text, true);
        if (! is_array($decoded)) {
            throw new RuntimeException('Gemini returned malformed JSON: '.$text);
        }

        return $decoded;
    }
}
