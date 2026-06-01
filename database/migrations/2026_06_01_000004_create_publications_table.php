<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('publications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('video_id')->constrained()->cascadeOnDelete();
            $table->string('platform');                 // tiktok | instagram | youtube
            $table->string('status')->default('draft'); // draft | scheduled | published
            $table->text('caption')->nullable();
            $table->text('hashtags')->nullable();
            $table->string('url')->nullable();
            $table->timestamp('scheduled_at')->nullable();
            $table->timestamp('published_at')->nullable();
            $table->unsignedBigInteger('views')->default(0);
            $table->unsignedBigInteger('likes')->default(0);
            $table->unsignedBigInteger('comments')->default(0);
            $table->unsignedBigInteger('shares')->default(0);
            $table->unsignedBigInteger('saves')->default(0);
            $table->timestamp('stats_updated_at')->nullable();
            $table->timestamps();

            $table->unique(['video_id', 'platform']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('publications');
    }
};
