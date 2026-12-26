<?php

use App\Ai\Agents\HiiAI;
use App\Models\User;
use Livewire\Livewire;

beforeEach(function () {
    $this->user = User::factory()->create();
    HiiAI::fake();
});

test('authenticated users see the full three-column dashboard with charts, tables and copilot', function () {
    $this->actingAs($this->user)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertSee('VANGUARD')
        ->assertSee('Command Overview')
        ->assertSeeText('Revenue vs. Tactical Expenditure')
        ->assertSeeText('Division Resource Allocation')
        ->assertSeeText('Telemetry Efficiency & Risk Index')
        ->assertSeeText('Table View I — Active Deployment & Transaction Ledger')
        ->assertSeeText('Table View II — Regional Unit Readiness Matrix')
        ->assertSee('Tactical Copilot')
        ->assertSee('Issue command, query telemetry, or dictate note...');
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

test('sidebar collapse is modelable and menu selection updates the parent header', function () {
    Livewire::actingAs($this->user)
        ->test('vanguard-sidebar')
        ->call('toggleSidebar')
        ->assertSet('collapsed', true)
        ->call('selectMenu', 'Threat & Risk Audit')
        ->assertDispatched('vanguard:menu-selected', key: 'Threat & Risk Audit');

    Livewire::actingAs($this->user)
        ->test('pages::vanguard-dashboard')
        ->dispatch('vanguard:menu-selected', key: 'Threat & Risk Audit')
        ->assertSet('activeMenu', 'Threat & Risk Audit')
        ->assertSee('Threat & Risk Audit');
});

test('telemetry timeframe binds to the parent and switches chart buckets', function () {
    Livewire::actingAs($this->user)
        ->test('vanguard-telemetry-chart')
        ->call('setTimeframe', '30D')
        ->assertSet('timeframe', '30D')
        ->assertSee('Wk 1');

    Livewire::actingAs($this->user)
        ->test('pages::vanguard-dashboard')
        ->set('lineTimeframe', '30D')
        ->assertSee('Wk 1');
});

test('copilot sends directives to HiiAI, appends the response and can be cleared', function () {
    HiiAI::fake(['HiiAI briefing: 2 critical incidents require containment.']);

    $component = Livewire::actingAs($this->user)
        ->test('vanguard-copilot')
        ->call('selectCopilotMode', 'Risk Audit')
        ->assertSet('copilotMode', 'Risk Audit')
        ->set('copilotMessage', 'Summarize critical priority incidents')
        ->call('sendCommand')
        ->assertSet('copilotMessage', '')
        ->assertSee('Summarize critical priority incidents')
        ->assertSee('HiiAI briefing: 2 critical incidents require containment.');

    HiiAI::assertPrompted('Summarize critical priority incidents');
    expect($component->instance()->chatMessages)->toHaveCount(3);

    $component->call('clearChat')
        ->assertSet('conversationId', null)
        ->assertSee('Console cleared. Ready for new tactical queries.');
});

test('parent inspect action forwards a diagnostic directive to the copilot', function () {
    HiiAI::fake(['Diagnostic complete for OP-8841.']);

    Livewire::actingAs($this->user)
        ->test('pages::vanguard-dashboard')
        ->call('inspectOperation', 'OP-8841', 'Northern Ridge')
        ->assertDispatched('vanguard:run-prompt', prompt: 'Run tactical diagnostic on OP-8841 (Northern Ridge)')
        ->assertSet('mobilePanel', 'right');

    Livewire::actingAs($this->user)
        ->test('vanguard-copilot')
        ->dispatch('vanguard:run-prompt', prompt: 'Run tactical diagnostic on OP-8841 (Northern Ridge)')
        ->assertSee('Diagnostic complete for OP-8841.');
});

test('copilot mode dropdown, microphone indicator and toast events work', function () {
    Livewire::actingAs($this->user)
        ->test('vanguard-copilot')
        ->call('toggleModeMenu')
        ->assertSet('showModeMenu', true)
        ->assertSee('Risk Audit Mode')
        ->call('selectCopilotMode', 'Field Brief')
        ->assertSet('copilotMode', 'Field Brief')
        ->assertDispatched('vanguard:toast', message: 'Switched Copilot to Field Brief mode')
        ->call('toggleRecording')
        ->assertSet('isRecording', true)
        ->assertSee('Listening for voice command...')
        ->call('toggleRecording')
        ->assertSet('isRecording', false)
        ->assertSet('copilotMessage', 'Summarize critical priority incidents')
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
