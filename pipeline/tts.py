#!/usr/bin/env python
"""Studio wrapper: synthesize narration audio from a script using the existing
movie_gen ElevenLabs voice (the creator's cloned voice).

Called by Laravel's PipelineRunner. Reads text from a file (UTF-8), writes an
mp3, prints a JSON line describing the result on stdout.

Usage:
    python tts.py --text-file /path/script.txt --out /path/voice.mp3 [--voice-id ID]
"""
from __future__ import annotations

import argparse
import json
import subprocess
import sys
import tempfile
from pathlib import Path

# The engine root is the CWD (PipelineRunner runs us from there) and is on
# PYTHONPATH, so movie_gen imports and .env loading work.
from movie_gen.voice import synthesize


def duration_seconds(path: str) -> float | None:
    try:
        out = subprocess.run(
            ["ffprobe", "-v", "error", "-show_entries", "format=duration",
             "-of", "default=noprint_wrappers=1:nokey=1", path],
            capture_output=True, text=True, timeout=30,
        )
        return round(float(out.stdout.strip()), 2)
    except Exception:
        return None


def main() -> int:
    ap = argparse.ArgumentParser()
    ap.add_argument("--text-file", required=True)
    ap.add_argument("--out", required=True)
    ap.add_argument("--voice-id", default=None)
    args = ap.parse_args()

    text = Path(args.text_file).read_text(encoding="utf-8").strip()
    if not text:
        print(json.dumps({"ok": False, "error": "empty script"}))
        return 2

    out = Path(args.out)
    out.parent.mkdir(parents=True, exist_ok=True)

    # synthesize() writes a 24kHz mono PCM WAV; transcode to mp3 for compact,
    # browser-friendly playback in the dashboard.
    tmp_wav = Path(tempfile.gettempdir()) / (out.stem + "_studio_tts.wav")
    synthesize(text, tmp_wav, voice_id=args.voice_id)
    subprocess.run(
        ["ffmpeg", "-y", "-i", str(tmp_wav), "-ac", "1", "-ar", "44100",
         "-b:a", "192k", str(out)],
        check=True, stdout=subprocess.DEVNULL, stderr=subprocess.DEVNULL,
    )
    tmp_wav.unlink(missing_ok=True)

    result = {
        "ok": True,
        "path": str(out),
        "bytes": out.stat().st_size if out.exists() else 0,
        "duration_seconds": duration_seconds(str(out)),
    }
    print(json.dumps(result))
    return 0


if __name__ == "__main__":
    sys.exit(main())
