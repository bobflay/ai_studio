<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('topics', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->text('idea');                       // the proposed idea / angle
            $table->string('audience')->nullable();
            $table->string('tone')->nullable();         // e.g. story-time, inspirational
            $table->string('language', 8)->default('en');
            // idea -> scripted -> in_production -> ready -> published -> archived
            $table->string('status')->default('idea');
            $table->text('notes')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('topics');
    }
};
