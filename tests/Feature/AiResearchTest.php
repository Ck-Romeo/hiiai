<?php

use App\Ai\Agents\HiiAI;
use App\Data\HiiAiConversationData;
use App\Data\HiiAiDashboardData;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

beforeEach(function () {
    $this->user = User::factory()->create();
    Storage::fake('local');
});

function seedResearchConversation(User $user, string $id = 'conv-research-01'): void
{
    $now = now();

    DB::table('agent_conversations')->insert([
        'id' => $id,
        'participant_type' => $user->getMorphClass(),
        'participant_id' => $user->getKey(),
        'title' => 'Northern corridor assessment',
        'created_at' => $now->copy()->subMinutes(10),
        'updated_at' => $now,
    ]);

    DB::table('agent_conversation_messages')->insert([
        [
            'id' => 'msg-research-user',
            'conversation_id' => $id,
            'participant_type' => $user->getMorphClass(),
            'participant_id' => $user->getKey(),
            'agent' => 'HiiAI',
            'role' => 'user',
            'content' => 'Assess the northern corridor supply status',
            'attachments' => json_encode([[
                'type' => 'stored-document',
                'name' => 'corridor-report.pdf',
                'path' => 'hiiai/attachments/'.$id.'/corridor-report.pdf',
                'disk' => 'local',
                'mime' => 'application/pdf',
                'size' => 2048,
            ]]),
            'steps' => '[]',
            'usage' => '[]',
            'meta' => '[]',
            'status' => 'completed',
            'created_at' => $now->copy()->subMinutes(9),
            'updated_at' => $now->copy()->subMinutes(9),
        ],
        [
            'id' => 'msg-research-assistant',
            'conversation_id' => $id,
            'participant_type' => $user->getMorphClass(),
            'participant_id' => $user->getKey(),
            'agent' => 'HiiAI',
            'role' => 'assistant',
            'content' => 'Northern corridor supplies are at 89% integrity.',
            'attachments' => json_encode([[
                'type' => 'stored-document',
                'name' => 'HiiAI-Brief-20261231.md',
                'path' => 'hiiai/documents/'.$id.'/HiiAI-Brief-20261231.md',
                'disk' => 'local',
                'mime' => 'text/markdown',
                'size' => 55,
                'generated' => true,
            ]]),
            'steps' => '[]',
            'usage' => '[]',
            'meta' => '[]',
            'status' => 'completed',
            'created_at' => $now->copy()->subMinutes(8),
            'updated_at' => $now->copy()->subMinutes(8),
        ],
    ]);
}

test('guests cannot access AI Research or menu pages', function (string $routeName) {
    $this->get(route($routeName))
        ->assertRedirect(route('login'));
})->with(['ai-research', 'menu.units', 'menu.system-diagnostics']);

test('AI Research renders its dedicated three-column workspace with App Menu and DB history', function () {
    seedResearchConversation($this->user);

    $this->actingAs($this->user)
        ->get(route('ai-research'))
        ->assertOk()
        ->assertSeeText('AI Research')
        ->assertSeeText('App Menu')
        ->assertSeeText('AI Interactions')
        ->assertSeeText('Northern corridor assessment')
        ->assertSeeText('Documents & Files')
        ->assertSee('Ask HiiAI anything, attach documents, or issue a research directive...')
        ->assertSee(route('ai-research.conversation', ['conversationId' => 'conv-research-01']));
});

test('opening a saved AI Interaction loads its conversation messages and documents', function () {
    seedResearchConversation($this->user);

    $this->actingAs($this->user)
        ->get(route('ai-research.conversation', ['conversationId' => 'conv-research-01']))
        ->assertOk()
        ->assertSeeText('Assess the northern corridor supply status')
        ->assertSee('Northern corridor supplies are at 89% integrity.')
        ->assertSeeText('corridor-report.pdf')
        ->assertSeeText('HiiAI-Brief-20261231.md');
});

test('AI Research sidebar collapses and toggles the App Menu independently', function () {
    Livewire::actingAs($this->user)
        ->test('ai-research-sidebar')
        ->assertSet('appMenuOpen', true)
        ->assertSeeText('AI Interactions')
        ->call('toggleAppMenu')
        ->assertSet('appMenuOpen', false)
        ->call('toggleAppMenu')
        ->assertSet('appMenuOpen', true)
        ->call('toggleSidebar')
        ->assertSet('collapsed', true)
        ->call('toggleAppMenu')
        ->assertSet('collapsed', false)
        ->assertSet('appMenuOpen', true);
});

test('AI Research chat creates a conversation and dispatches a stream with uploaded files', function () {
    $streamEvent = [];

    $component = Livewire::actingAs($this->user)
        ->test('ai-research-chat')
        ->set('hiiCommand', 'Compare Q4 expenditure')
        ->set('attachments', [UploadedFile::fake()->createWithContent('ledger.csv', 'vote,amount')]);

    $component->call('sendCommand')
        ->assertSet('hiiCommand', '')
        ->assertDispatched('start-stream', function ($name, $params) use (&$streamEvent): bool {
            $streamEvent = $params;

            return true;
        })
        ->assertDispatched('ai-research:conversation-started');

    $conversationId = $component->get('conversationId');

    expect($conversationId)->not->toBeNull();
    $this->assertDatabaseHas('agent_conversations', [
        'id' => $conversationId,
        'title' => 'Compare Q4 expenditure',
    ]);

    expect($streamEvent['conversationId'])->toBe($conversationId)
        ->and($streamEvent['attachments'])->toHaveCount(1)
        ->and($streamEvent['attachments'][0]['name'])->toBe('ledger.csv');

    Storage::disk('local')->assertExists($streamEvent['attachments'][0]['path']);
});

test('streaming a prompt persists the conversation and both sent and generated documents', function () {
    HiiAI::fake(['Northern corridor assessment is stable.']);

    $conversationData = new HiiAiConversationData;
    $conversationId = $conversationData->ensureConversation(null, $this->user, 'Assess corridor');
    Storage::disk('local')->put('hiiai/attachments/'.$conversationId.'/field-notes.txt', 'notes');

    $response = $this->actingAs($this->user)->postJson(route('chat.stream'), [
        'message' => 'Assess corridor',
        'conversation_id' => $conversationId,
        'attachments' => [[
            'type' => 'stored-document',
            'name' => 'field-notes.txt',
            'path' => 'hiiai/attachments/'.$conversationId.'/field-notes.txt',
            'disk' => 'local',
            'mime' => 'text/plain',
            'size' => 5,
        ]],
    ]);

    $response->assertOk();
    expect($response->streamedContent())->toContain('data: [DONE]');
    HiiAI::assertPrompted('Assess corridor');

    $documents = $conversationData->documents($conversationId);

    expect(collect($documents)->pluck('name')->all())->toContain('field-notes.txt')
        ->and(collect($documents)->where('origin', 'Generated')->pluck('name'))->not->toBeEmpty();

    Livewire::actingAs($this->user)
        ->test('vanguard-documents', ['conversationId' => $conversationId])
        ->assertSeeText('field-notes.txt');
});

test('documents panel filters sent and generated files and downloads their content', function () {
    seedResearchConversation($this->user);
    Storage::disk('local')->put('hiiai/documents/conv-research-01/HiiAI-Brief-20261231.md', '# Brief Content');

    Livewire::actingAs($this->user)
        ->test('vanguard-documents', ['conversationId' => 'conv-research-01'])
        ->assertSeeText('corridor-report.pdf')
        ->assertSeeText('HiiAI-Brief-20261231.md')
        ->call('setFilter', 'Generated')
        ->assertSeeText('HiiAI-Brief-20261231.md')
        ->assertDontSeeText('corridor-report.pdf')
        ->call('downloadDocument', 'msg-research-assistant-0')
        ->assertFileDownloaded('HiiAI-Brief-20261231.md');
});

test('every sidebar menu renders a dedicated tabular page with the standard shell', function () {
    $menus = (new HiiAiDashboardData)->menuSlugs();

    expect($menus)->toHaveCount(17);

    foreach ($menus as $menuKey => $slug) {
        if ($menuKey === 'AI Research') {
            continue;
        }

        $table = (new HiiAiDashboardData)->menuTable($menuKey);

        $this->actingAs($this->user)
            ->get(route("menu.{$slug}"))
            ->assertOk()
            ->assertSeeText($menuKey)
            ->assertSeeText($table['title'])
            ->assertSeeText($table['columns'][0])
            ->assertSeeText('Explore Ideas');
    }
});

test('menu table reactively filters rows from parent search and forwards inspect directives', function () {
    Livewire::actingAs($this->user)
        ->test('pages::vanguard-menu', ['menu' => 'Units'])
        ->assertSee('U-101')
        ->set('search', 'Redwood')
        ->assertSee('U-204')
        ->assertDontSee('U-101');

    Livewire::actingAs($this->user)
        ->test('vanguard-menu-table', ['menu' => 'Units'])
        ->call('inspectRow', 1)
        ->assertDispatched('vanguard:run-prompt', prompt: 'Run tactical diagnostic on U-204 (Units)');
});
