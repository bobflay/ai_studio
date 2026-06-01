<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('video_assets', function (Blueprint $table) {
            $table->id();
            $table->foreignId('video_id')->constrained()->cascadeOnDelete();
            // photo | ai_clip | broll | voice_audio | avatar_clip | music | final | thumbnail
            $table->string('kind');
            $table->string('label')->nullable();
            $table->string('path')->nullable();
            $table->string('source')->nullable();       // veo | replicate | elevenlabs | heygen | upload
            $table->string('status')->default('pending'); // pending | generating | ready | failed
            $table->json('meta')->nullable();
            $table->unsignedInteger('position')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('video_assets');
    }
};
