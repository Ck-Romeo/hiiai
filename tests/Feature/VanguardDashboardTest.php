<?php

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;

beforeEach(function () {
    $this->user = User::factory()->create();
});

test('authenticated users see the three-column dashboard with tabular content and copilot', function () {
    $this->actingAs($this->user)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertSeeText('Command Overview')
        ->assertSeeText('Table View I — Active Deployment & Transaction Ledger')
        ->assertSeeText('Table View II — Regional Unit Readiness Matrix')
        ->assertDontSeeText('Revenue vs. Tactical Expenditure')
        ->assertSeeText('Explore Ideas')
        ->assertSee('Issue command, Analyze Data, or dictate note..');
});

test('navbar search is modelable and reactively filters the operations ledger', function () {
    Livewire::actingAs($this->user)
        ->test('pages::vanguard-dashboard')
        ->assertSee('OP-8841')
        ->assertSee('OP-8842')
        ->set('search', 'Redwood')
        ->assertSee('OP-8842')
        ->assertDontSee('OP-8841')
        ->set('search', '');

    Livewire::actingAs($this->user)
        ->test('vanguard-navbar')
        ->set('search', 'Redwood')
        ->assertSet('search', 'Redwood');
});

test('operations ledger filters by status and dispatches inspect events to the parent', function () {
    Livewire::actingAs($this->user)
        ->test('vanguard-operations-table')
        ->call('setFilter', 'Critical')
        ->assertSee('OP-8842')
        ->assertSee('OP-8845')
        ->assertDontSee('OP-8841')
        ->call('setFilter', 'NON_EXISTENT')
        ->assertSee('No matching operational records found.')
        ->call('inspectOperation', 'OP-8841', 'Northern Ridge')
        ->assertDispatched('vanguard:inspect-operation', id: 'OP-8841', sector: 'Northern Ridge');
});

test('notification counter tracks unread alerts and mark all read clears them', function () {
    $component = Livewire::actingAs($this->user)
        ->test('vanguard-navbar')
        ->assertSet('readNotificationIds', [])
        ->call('toggleNotifications')
        ->assertSet('showNotifications', true)
        ->call('markNotificationRead', 1)
        ->assertSet('readNotificationIds', [1]);

    expect($component->instance()->unreadNotifications)->toHaveCount(3);

    $component->call('markAllNotificationsRead')
        ->assertDispatched('vanguard:toast', message: 'All command alerts marked as read');

    expect($component->instance()->unreadNotifications)->toBeEmpty();

    $component->call('toggleUserMenu')
        ->assertSet('showUserMenu', true)
        ->assertSee('View Profile')
        ->assertSee('Settings')
        ->assertSee('Logout');
});

test('day night toggle persists preference and notifies the parent shell and layout', function () {
    Livewire::actingAs($this->user)
        ->test('vanguard-navbar')
        ->assertSet('darkMode', false)
        ->call('toggleTheme')
        ->assertSet('darkMode', true)
        ->assertDispatched('theme-toggled', dark: true)
        ->assertDispatched('vanguard:theme-toggled', dark: true);

    expect(session('vanguard_dark_mode'))->toBeTrue();

    Livewire::actingAs($this->user)
        ->test('pages::vanguard-dashboard')
        ->dispatch('vanguard:theme-toggled', dark: true)
        ->assertSet('darkMode', true);
});

test('sidebar collapse is modelable and AI Interactions load from the database', function () {
    DB::table('agent_conversations')->insert([
        'id' => 'conv-sidebar-01',
        'participant_type' => $this->user->getMorphClass(),
        'participant_id' => $this->user->getKey(),
        'title' => 'Border logistics review',
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    Livewire::actingAs($this->user)
        ->test('vanguard-sidebar')
        ->call('toggleSidebar')
        ->assertSet('collapsed', true)
        ->call('toggleSidebar')
        ->assertSet('collapsed', false)
        ->assertSee('AI Interactions')
        ->assertSee('Border logistics review')
        ->assertSee(route('ai-research.conversation', ['conversationId' => 'conv-sidebar-01']));
});

test('copilot dispatches a stream directive and finalizes streamed replies', function () {
    $component = Livewire::actingAs($this->user)
        ->test('vanguard-copilot')
        ->call('selectCopilotMode', 'Risk Audit')
        ->assertSet('copilotMode', 'Risk Audit')
        ->set('hiiCommand', 'Summarize critical priority incidents')
        ->call('sendCommand')
        ->assertSet('hiiCommand', '')
        ->assertSee('Summarize critical priority incidents')
        ->assertDispatched('start-stream', message: 'Summarize critical priority incidents');

    expect($component->instance()->chatMessages)->toHaveCount(3)
        ->and($component->instance()->chatMessages[2]['streaming'])->toBeTrue();

    $component->dispatch('stream-complete', text: 'HiiAI briefing: 2 critical incidents require containment.')
        ->assertSee('HiiAI briefing: 2 critical incidents require containment.');

    expect($component->instance()->chatMessages[2]['streaming'])->toBeFalse();

    $component->call('clearChat')
        ->assertSee('Console cleared. Ready for new command.')
        ->assertDispatched('conversation-reset');
});

test('parent inspect action forwards a diagnostic directive to the copilot', function () {
    Livewire::actingAs($this->user)
        ->test('pages::vanguard-dashboard')
        ->call('inspectOperation', 'OP-8841', 'Northern Ridge')
        ->assertDispatched('vanguard:run-prompt', prompt: 'Run tactical diagnostic on OP-8841 (Northern Ridge)')
        ->assertSet('mobilePanel', 'right');

    Livewire::actingAs($this->user)
        ->test('vanguard-copilot')
        ->dispatch('vanguard:run-prompt', prompt: 'Run tactical diagnostic on OP-8841 (Northern Ridge)')
        ->assertSee('Run tactical diagnostic on OP-8841 (Northern Ridge)')
        ->assertDispatched('start-stream', message: 'Run tactical diagnostic on OP-8841 (Northern Ridge)');
});

test('copilot mode dropdown, microphone indicator and toast events work', function () {
    Livewire::actingAs($this->user)
        ->test('vanguard-copilot')
        ->call('toggleModeMenu')
        ->assertSet('showModeMenu', true)
        ->assertSee('Risk Audit Mode')
        ->call('selectCopilotMode', 'Field Brief')
        ->assertSet('copilotMode', 'Field Brief')
        ->assertDispatched('vanguard:toast', message: 'Switched HiiAI to Field Brief mode')
        ->call('toggleRecording')
        ->assertSet('isRecording', true)
        ->assertSee('Listening for voice command...')
        ->call('toggleRecording')
        ->assertSet('isRecording', false)
        ->assertSet('hiiCommand', 'Summarize critical priority incidents')
        ->assertDispatched('vanguard:toast', message: 'Voice dictation captured');

    Livewire::actingAs($this->user)
        ->test('pages::vanguard-dashboard')
        ->dispatch('vanguard:toast', message: 'All command alerts marked as read')
        ->assertSee('All command alerts marked as read')
        ->call('dismissToast')
        ->assertDontSee('All command alerts marked as read');
});

test('export brief streams the operations ledger as CSV', function () {
    Livewire::actingAs($this->user)
        ->test('pages::vanguard-dashboard')
        ->call('exportBrief')
        ->assertFileDownloaded('vanguard-q4-brief.csv');
});
