<?php

// Paths + provider settings that bridge the Laravel control plane to the
// existing Python generation engine living one directory up (movie_gen/).
$root = env('MOVIEGEN_ROOT', dirname(base_path()));

return [
    // Root of the Python movie_generator project (holds movie_gen/, scripts/, .env, output/).
    'root' => $root,

    // Python interpreter from that project's virtualenv (has google-genai, requests, dotenv...).
    'python' => env('MOVIEGEN_PYTHON', $root.'/.venv/bin/python'),

    // Where the engine writes finished media; we also drop studio-generated assets here.
    'output' => env('MOVIEGEN_OUTPUT', $root.'/output'),

    // Studio-owned pipeline wrappers (thin scripts that import movie_gen).
    'pipeline' => base_path('pipeline'),

    // AI script generation (Gemini, reusing the engine's key).
    'gemini' => [
        'key' => env('GEMINI_API_KEY'),
        'model' => env('GEMINI_MODEL', 'gemini-2.5-flash'),
    ],

    'elevenlabs' => [
        'voice_id' => env('ELEVENLABS_VOICE_ID'),
    ],

    // The platforms we track publication + stats for.
    'platforms' => ['tiktok', 'instagram', 'youtube'],
];
