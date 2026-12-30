<?php

use App\Http\Controllers\StreamController;
use App\Http\Middleware\EnsureTeamMembership;
use Illuminate\Support\Facades\Route;

Route::view('/', 'welcome')->name('home');

Route::prefix('{current_team}')
    ->middleware(['auth', 'verified', EnsureTeamMembership::class])
    ->group(function () {
        // Full-page Livewire 4 dashboard (SFC: resources/views/pages/⚡vanguard-dashboard.blade.php)
        Route::livewire('dashboard', 'pages::vanguard-dashboard')->name('dashboard');

        Route::post('/chat/stream/',StreamController::class)->name('chat.stream');

        Route::livewire('/dashboard/{conversationId}', 'pages::vanguard-dashboard')->name('c.dashboard');
    });

require __DIR__.'/settings.php';
