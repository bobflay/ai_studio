# 🎬 Movie Studio (Laravel control plane)

A dashboard that sits **on top of** the Python `movie_gen` engine (one directory up).
You propose a topic → AI writes a script → AI generates the voice → you produce the
visuals/avatar → you track publishing & stats across **TikTok, Instagram, YouTube**.

- Laravel = control plane (ideas, scripts, status, publishing, stats).
- Python `movie_gen` = generation engine (Veo/Replicate clips, ElevenLabs voice, HeyGen avatar).
- They share the same API keys via the engine's `.env`.

## What works today

- **Topics** — propose ideas manually or **✨ AI-brainstorm** them (Gemini).
- **Videos** per topic, three types:
  - `voiceover` — narration over visuals
  - `talking_head` — your HeyGen avatar to camera
  - `two_in_one` — AI b-roll + your avatar in a bubble
- **AI script generation** (Gemini) → hook, full script, storyboard beats, captions, hashtags.
- **AI voice generation** (ElevenLabs cloned voice) → playable `mp3` in the dashboard.
  Runs as a queued job that shells into `pipeline/tts.py` → `movie_gen.voice`.
- **Publishing tracker** — per-platform status (draft / scheduled / published), caption,
  URL, schedule, and **manual stats** (views/likes/comments/shares/saves).
- **Dashboard** — KPIs, per-platform performance, production funnel, recent activity.

## Architecture

```
studio/                         Laravel app (this folder)
  app/Services/Gemini.php        AI script + brainstorm (Gemini REST, JSON schema)
  app/Services/PipelineRunner    runs pipeline/*.py with the engine's venv
  app/Jobs/GenerateScriptJob     Gemini → video.script (+ hook/beats/captions/hashtags)
  app/Jobs/GenerateVoiceJob      tts.py → ElevenLabs mp3 asset (public disk)
  pipeline/tts.py                thin wrapper importing movie_gen.voice.synthesize
  config/moviegen.php            bridge: engine root, venv python, shared keys
..                              the Python engine (movie_gen/, scripts/, .env, output/)
```

`Gemini` is bound in `AppServiceProvider` via `Gemini::make()` so injected
instances read the key from `config/moviegen.php`.

## Run it

```bash
cd studio
php artisan serve --port=8009     # http://127.0.0.1:8009
php artisan queue:work            # second terminal — runs the AI jobs
```

Seed demo content: `php artisan migrate:fresh --seed`

## Roadmap (not yet wired)

- HeyGen avatar + b-roll compositing jobs (engine code exists in `../movie_gen/heygen.py`).
- Real auto-publish APIs (TikTok / Instagram / YouTube) — each needs an approved
  developer app + OAuth; today publishing is tracked, uploads are manual.
- Auto-pull stats from platform APIs (currently manual entry).
