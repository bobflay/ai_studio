<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\PublicationController;
use App\Http\Controllers\TopicController;
use App\Http\Controllers\VideoController;
use Illuminate\Support\Facades\Route;

// Authentication
Route::get('login', [AuthController::class, 'showLogin'])->name('login');
Route::post('login', [AuthController::class, 'login'])->middleware('throttle:10,1');
Route::post('logout', [AuthController::class, 'logout'])->name('logout');

Route::middleware('auth')->group(function () {
    Route::get('/', [DashboardController::class, 'index'])->name('dashboard');

    // Topics (ideas) + AI brainstorm
    Route::post('topics/brainstorm', [TopicController::class, 'brainstorm'])->name('topics.brainstorm');
    Route::resource('topics', TopicController::class)->except(['create', 'edit']);

    // Videos
    Route::post('topics/{topic}/videos', [VideoController::class, 'store'])->name('videos.store');
    Route::get('videos/{video}', [VideoController::class, 'show'])->name('videos.show');
    Route::patch('videos/{video}', [VideoController::class, 'update'])->name('videos.update');
    Route::delete('videos/{video}', [VideoController::class, 'destroy'])->name('videos.destroy');
    Route::post('videos/{video}/generate-script', [VideoController::class, 'generateScript'])->name('videos.generate-script');
    Route::post('videos/{video}/generate-voice', [VideoController::class, 'generateVoice'])->name('videos.generate-voice');

    // Publications (per-platform status + stats)
    Route::patch('publications/{publication}', [PublicationController::class, 'update'])->name('publications.update');
    Route::patch('publications/{publication}/stats', [PublicationController::class, 'stats'])->name('publications.stats');
});
