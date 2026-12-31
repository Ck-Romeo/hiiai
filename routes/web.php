<?php

use App\Data\HiiAiDashboardData;
use App\Http\Controllers\StreamController;
use App\Http\Middleware\EnsureTeamMembership;
use Illuminate\Support\Facades\Route;

Route::view('/', 'welcome')->name('home');

Route::prefix('{current_team}')
    ->middleware(['auth', 'verified', EnsureTeamMembership::class])
    ->group(function () {
        // Full-page Livewire 4 dashboard (SFC: resources/views/pages/⚡vanguard-dashboard.blade.php)
        Route::livewire('dashboard', 'pages::vanguard-dashboard')->name('dashboard');
        Route::livewire('/dashboard/{conversationId}', 'pages::vanguard-dashboard')->name('c.dashboard');

        // AI Research: dedicated 3-column Livewire workspace with DB-backed conversations.
        Route::livewire('ai-research', 'pages::ai-research')->name('ai-research');
        Route::livewire('ai-research/{conversationId}', 'pages::ai-research')->name('ai-research.conversation');

        Route::post('/chat/stream/', StreamController::class)->name('chat.stream');

        // One named Livewire page route per remaining sidebar menu; each renders tabular content.
        foreach ((new HiiAiDashboardData)->menuSlugs() as $menuKey => $slug) {
            if ($menuKey === 'AI Research') {
                continue;
            }

            Route::livewire("menus/{$slug}", 'pages::vanguard-menu')
                ->name("menu.{$slug}")
                ->defaults('menu', $menuKey);
        }
    });

require __DIR__.'/settings.php';
