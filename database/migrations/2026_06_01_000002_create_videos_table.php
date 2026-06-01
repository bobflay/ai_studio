<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('videos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('topic_id')->constrained()->cascadeOnDelete();
            $table->string('title');
            // voiceover | talking_head | two_in_one (AI b-roll + your avatar)
            $table->string('type')->default('voiceover');
            $table->string('language', 8)->default('en');
            // draft -> scripting -> script_ready -> producing -> rendered -> ready -> published -> failed
            $table->string('status')->default('draft');
            $table->longText('script')->nullable();     // working narration / script
            $table->json('script_meta')->nullable();    // hook, beats, captions from the AI
            $table->unsignedInteger('duration_seconds')->nullable();
            $table->string('output_path')->nullable();  // final rendered file
            $table->string('thumbnail_path')->nullable();
            $table->string('voice_provider')->nullable();
            $table->decimal('cost_estimate', 8, 2)->nullable();
            $table->json('settings')->nullable();       // provider/aspect/avatar choices
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('videos');
    }
};
