<?php

use App\Data\VanguardDashboardData;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Modelable;
use Livewire\Component;

/**
 * Top navbar: global search, notifications counter/dropdown, day/night toggle,
 * mobile drawer triggers, and the logged-in user menu.
 *
 * Communication contract:
 * - `wire:model.live.debounce.250ms="search"` on the parent binds search both ways.
 * - `theme-toggled` is a browser event consumed by layouts/vanguard.blade.php.
 * - `vanguard:theme-toggled`, `vanguard:mobile-panel`, and `vanguard:toast` sync
 *   the parent shell (header theme, drawer visibility, toast).
 */
new class extends Component
{
    /** Two-way bound to the parent dashboard's `$search` property. */
    #[Modelable]
    public string $search = '';

    public bool $darkMode = false;
    public bool $showNotifications = false;
    public bool $showUserMenu = false;
    /** @var array<int, int> IDs of notifications already acknowledged */
    public array $readNotificationIds = [];

    public function mount(): void
    {
        $this->darkMode = (bool) session('vanguard_dark_mode', false);
    }

    #[Computed]
    public function notifications(): array
    {
        return app(VanguardDashboardData::class)->notifications();
    }

    /** @return array<int, array{id: int, title: string, desc: string, time: string, type: string}> */
    #[Computed]
    public function unreadNotifications(): array
    {
        return array_values(array_filter(
            $this->notifications,
            fn (array $item): bool => ! in_array($item['id'], $this->readNotificationIds, true),
        ));
    }

    public function toggleTheme(): void
    {
        $this->darkMode = ! $this->darkMode;
        session(['vanguard_dark_mode' => $this->darkMode]);

        // Browser event for the standalone layout's Alpine dark class.
        $this->dispatch('theme-toggled', dark: $this->darkMode);
        // Livewire event so the parent shell mirrors the preference.
        $this->dispatch('vanguard:theme-toggled', dark: $this->darkMode);
    }

    public function toggleNotifications(): void
    {
        $this->showNotifications = ! $this->showNotifications;
        $this->showUserMenu = false;
    }

    public function toggleUserMenu(): void
    {
        $this->showUserMenu = ! $this->showUserMenu;
        $this->showNotifications = false;
    }

    public function markNotificationRead(int $id): void
    {
        if (! in_array($id, $this->readNotificationIds, true)) {
            $this->readNotificationIds[] = $id;
        }
        // TODO: Persist read_at on the notifications table for the authenticated user.
    }

    public function markAllNotificationsRead(): void
    {
        $this->readNotificationIds = array_column($this->notifications, 'id');
        $this->dispatch('vanguard:toast', message: 'All command alerts marked as read');
    }

    public function closeMenus(): void
    {
        $this->showNotifications = false;
        $this->showUserMenu = false;
    }

    public function showActivityLog(): void
    {
        $this->showNotifications = false;
        $this->dispatch('vanguard:toast', message: 'Viewing full system audit log');
    }

    public function toggleMobilePanel(string $panel): void
    {
        $this->dispatch('vanguard:mobile-panel', panel: $panel);
    }
};
?>

<header class="z-30 flex h-16 shrink-0 items-center justify-between gap-3 border-b border-slate-200 bg-white px-3 dark:border-slate-800 dark:bg-slate-900 sm:px-5"
         x-data
         @keydown.window="if (($event.metaKey || $event.ctrlKey) && $event.key.toLowerCase() === 'k') { $event.preventDefault(); $refs.globalSearch.focus() }">
    {{-- Left: mobile triggers + global search space --}}
    <div class="flex flex-1 items-center gap-3 max-w-xl">
        <button type="button" wire:click="toggleMobilePanel('left')" class="rounded-xl p-2 text-slate-600 transition hover:bg-slate-100 dark:text-slate-300 dark:hover:bg-slate-800 lg:hidden" aria-label="Open left navigation">
            <x-vanguard.icon name="menu" />
        </button>

        <div class="group relative flex-1">
            <x-vanguard.icon name="search" class="pointer-events-none absolute top-1/2 left-3.5 size-4 -translate-y-1/2 text-slate-400 transition-colors group-focus-within:text-army-600 dark:group-focus-within:text-army-400" />
            <input x-ref="globalSearch" type="text" wire:model.live.debounce.250ms="search"
                   placeholder="Search operations, units, reports, or metrics..."
                   class="w-full rounded-xl border border-transparent bg-slate-100/90 py-2 pr-14 pl-10 text-sm text-slate-800 placeholder-slate-400 transition-all focus:border-army-600/50 focus:bg-white focus:ring-2 focus:ring-army-600/15 focus:outline-none dark:bg-slate-800/80 dark:text-slate-100 dark:focus:border-army-500/50 dark:focus:bg-slate-800"
                   aria-label="Global search">
            <kbd class="pointer-events-none absolute top-1/2 right-2.5 hidden -translate-y-1/2 rounded-md border border-slate-200 bg-white px-1.5 py-0.5 text-[10px] font-semibold text-slate-500 dark:border-slate-600 dark:bg-slate-700 dark:text-slate-400 sm:block">⌘K</kbd>
        </div>
    </div>

    {{-- Right: mobile copilot trigger, notifications, theme, user menu --}}
    <div class="flex items-center gap-2 sm:gap-3">
        <button type="button" wire:click="toggleMobilePanel('right')" class="relative rounded-xl p-2 text-slate-600 transition hover:bg-slate-100 dark:text-slate-300 dark:hover:bg-slate-800 xl:hidden" title="Toggle Copilot Panel">
            <x-vanguard.icon name="bot" class="text-army-600 dark:text-army-400" />
        </button>

        {{-- Notification counter + dropdown list --}}
        <div class="relative" wire:click.outside="closeMenus">
            <button type="button" wire:click.stop="toggleNotifications"
                    class="relative rounded-xl bg-slate-100/80 p-2.5 text-slate-700 transition hover:bg-slate-200/70 focus:ring-2 focus:ring-crimson-700/30 focus:outline-none dark:bg-slate-800 dark:text-slate-200 dark:hover:bg-slate-700/80"
                    aria-label="Notifications">
                <x-vanguard.icon name="bell" />
                @if (count($this->unreadNotifications) > 0)
                    <span class="absolute -top-1 -right-1 flex h-[19px] min-w-[19px] items-center justify-center rounded-full bg-crimson-800 px-1 text-[10px] font-bold text-white shadow-sm ring-2 ring-white dark:ring-slate-900">
                        {{ count($this->unreadNotifications) }}
                    </span>
                @endif
            </button>

            @if ($showNotifications)
                <div class="absolute right-0 z-50 mt-2.5 w-80 overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-xl dark:border-slate-800 dark:bg-slate-900 sm:w-96">
                    <div class="flex items-center justify-between border-b border-slate-200 bg-slate-50/80 px-4 py-3 dark:border-slate-800 dark:bg-slate-800/60">
                        <div class="flex items-center gap-2">
                            <span class="size-2 rounded-full bg-crimson-700"></span>
                            <h3 class="text-xs font-bold tracking-wider text-slate-700 uppercase dark:text-slate-200">Command Alerts</h3>
                        </div>
                        <button type="button" wire:click="markAllNotificationsRead" class="text-xs font-medium text-army-600 hover:underline dark:text-army-400">Mark all read</button>
                    </div>
                    <div class="vanguard-scroll max-h-72 divide-y divide-slate-100 overflow-y-auto dark:divide-slate-800">
                        @forelse ($this->notifications as $item)
                            <button type="button" wire:click="markNotificationRead({{ $item['id'] }})"
                                    wire:key="notification-{{ $item['id'] }}"
                                    class="flex w-full items-start gap-3 p-3.5 text-left transition hover:bg-slate-50 dark:hover:bg-slate-800/70 {{ ! in_array($item['id'], $readNotificationIds, true) ? 'bg-army-50/30 dark:bg-slate-800/30' : '' }}">
                                <span class="mt-0.5 size-2 shrink-0 rounded-full {{ $item['type'] === 'critical' ? 'bg-crimson-700' : 'bg-army-600' }}"></span>
                                <div class="min-w-0 flex-1">
                                    <div class="flex items-center justify-between gap-2">
                                        <p class="truncate text-xs font-semibold text-slate-800 dark:text-slate-100">{{ $item['title'] }}</p>
                                        <span class="shrink-0 text-[10px] text-slate-400">{{ $item['time'] }}</span>
                                    </div>
                                    <p class="mt-0.5 text-[11px] leading-snug text-slate-500 dark:text-slate-400">{{ $item['desc'] }}</p>
                                </div>
                            </button>
                        @empty
                            <p class="p-6 text-center text-xs text-slate-400">No command alerts.</p>
                        @endforelse
                    </div>
                    <div class="border-t border-slate-200 bg-slate-50 px-4 py-2.5 text-center dark:border-slate-800 dark:bg-slate-800/40">
                        <button type="button" wire:click="showActivityLog" class="text-xs font-semibold text-slate-600 transition hover:text-army-600 dark:text-slate-300 dark:hover:text-army-400">View All Activity Logs →</button>
                    </div>
                </div>
            @endif
        </div>

        {{-- Day / night toggle --}}
        <button type="button" wire:click="toggleTheme" class="rounded-xl bg-slate-100/80 p-2.5 text-slate-700 transition hover:bg-slate-200/70 focus:ring-2 focus:ring-army-600/30 focus:outline-none dark:bg-slate-800 dark:text-slate-200 dark:hover:bg-slate-700/80" title="Toggle Day / Night Mode" aria-label="Toggle theme">
            @if ($darkMode)
                <x-vanguard.icon name="sun" class="text-amber-400" />
            @else
                <x-vanguard.icon name="moon" />
            @endif
        </button>

        <div class="mx-0.5 h-6 w-px bg-slate-200 dark:bg-slate-800"></div>

        {{-- Logged-in user image + dropdown (View Profile / Settings / Logout) --}}
        <div class="relative" wire:click.outside="closeMenus">
            <button type="button" wire:click.stop="toggleUserMenu" class="flex items-center gap-2.5 rounded-xl p-1 pr-2 transition hover:bg-slate-100 focus:outline-none dark:hover:bg-slate-800" aria-label="User menu">
                <div class="relative">
                    @if (auth()->user()?->profile_photo_url)
                        <img src="{{ auth()->user()->profile_photo_url }}" alt="{{ auth()->user()->name }}" class="size-9 rounded-xl border-2 border-army-600 object-cover dark:border-army-500">
                    @else
                        <div class="flex size-9 items-center justify-center rounded-xl border-2 border-army-600 bg-army-700 text-xs font-bold text-white dark:border-army-500">
                            {{ auth()->user()?->initials() ?? 'MV' }}
                        </div>
                    @endif
                    <span class="absolute -right-0.5 -bottom-0.5 size-2.5 rounded-full bg-army-600 ring-2 ring-white dark:ring-slate-900"></span>
                </div>
                <div class="hidden text-left md:block">
                    <p class="text-xs leading-tight font-semibold text-slate-800 dark:text-slate-100">{{ auth()->user()?->name ?? 'Cmdr. M. Vance' }}</p>
                    <p class="text-[11px] leading-tight text-slate-500 dark:text-slate-400">{{ auth()->user()?->currentTeam?->name ?? 'Ops Director' }}</p>
                </div>
                <x-vanguard.icon name="chevron-down" class="hidden size-3.5 text-slate-400 md:block" />
            </button>

            @if ($showUserMenu)
                <div class="absolute right-0 z-50 mt-2.5 w-56 rounded-2xl border border-slate-200 bg-white py-1.5 shadow-xl dark:border-slate-800 dark:bg-slate-900">
                    <div class="border-b border-slate-100 px-4 py-2.5 dark:border-slate-800">
                        <p class="text-xs font-bold text-slate-800 dark:text-slate-100">{{ auth()->user()?->name ?? 'Cmdr. Maya Vance' }}</p>
                        <p class="truncate text-[11px] text-slate-500 dark:text-slate-400">{{ auth()->user()?->email ?? 'm.vance@vanguard-ops.io' }}</p>
                    </div>
                    <div class="space-y-0.5 p-1.5">
                        <a href="{{ route('profile.edit') }}" wire:navigate class="flex w-full items-center gap-2.5 rounded-xl px-3 py-2 text-xs font-medium text-slate-700 transition hover:bg-army-50 hover:text-army-700 dark:text-slate-200 dark:hover:bg-slate-800 dark:hover:text-army-400">
                            <x-vanguard.icon name="user" class="text-army-600 dark:text-army-400" /> <span>View Profile</span>
                        </a>
                        <a href="{{ route('profile.edit') }}" wire:navigate class="flex w-full items-center gap-2.5 rounded-xl px-3 py-2 text-xs font-medium text-slate-700 transition hover:bg-army-50 hover:text-army-700 dark:text-slate-200 dark:hover:bg-slate-800 dark:hover:text-army-400">
                            <x-vanguard.icon name="settings" class="text-slate-500 dark:text-slate-400" /> <span>Settings</span>
                        </a>
                    </div>
                    <div class="border-t border-slate-100 p-1.5 dark:border-slate-800">
                        <form method="POST" action="{{ route('logout') }}" class="w-full">
                            @csrf
                            <button type="submit" class="flex w-full items-center gap-2.5 rounded-xl px-3 py-2 text-xs font-semibold text-crimson-800 transition hover:bg-crimson-50 dark:text-crimson-400 dark:hover:bg-crimson-950/40">
                                <x-vanguard.icon name="log-out" /> <span>Logout</span>
                            </button>
                        </form>
                    </div>
                </div>
            @endif
        </div>
    </div>
</header>
