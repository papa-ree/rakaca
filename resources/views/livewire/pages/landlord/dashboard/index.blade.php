@php
    $duration = fn (int $seconds): string => \Bale\Niran\Support\UptimeTimeline::duration($seconds);

    $dots = [
        'ok' => 'bg-teal-500',
        'attention' => 'bg-amber-500',
        'down' => 'bg-rose-500',
        'unknown' => 'bg-gray-300 dark:bg-gray-600',
    ];

    $accent = [
        'ok' => 'bg-teal-500',
        'attention' => 'bg-amber-500',
        'down' => 'bg-rose-500',
        'unknown' => 'bg-gray-300 dark:bg-gray-600',
    ];

    $barTone = [
        'up' => 'bg-teal-500',
        'partial' => 'bg-amber-500',
        'down' => 'bg-rose-600',
    ];

    $monitorTone = [
        'up' => 'ok',
        'down' => 'down',
        'pending' => 'attention',
        'paused' => 'unknown',
    ];

    $toneLabel = [
        'ok' => __('Sehat'),
        'attention' => __('Perhatian'),
        'down' => __('Gangguan'),
        'unknown' => __('Belum ada data'),
    ];

    $uptime = $this->uptime;
    $tones = $this->toneCounts;

    $dayUptime = isset($uptime['stats']['overallUptime'])
        ? number_format((float) $uptime['stats']['overallUptime'], 2)
        : null;

    $freshness = ! $uptime['configured']
        ? __('UptimeRobot belum dikonfigurasi')
        : ($uptime['fetched_at']
            ? __('Diperbarui :time', ['time' => $uptime['fetched_at']->diffForHumans()])
            : __('Menunggu sinkronisasi'));

    $inboxUrl = \Illuminate\Support\Facades\Route::has('samvada.inbox') && auth()->user()?->can('samvada.read')
        ? route('samvada.inbox')
        : null;

    $card = 'rounded-2xl border border-gray-200 bg-white shadow-sm dark:border-gray-700 dark:bg-gray-800';
    $enter = 'motion-safe:animate-rise';
@endphp

<div class="relative space-y-4">

    {{-- Cahaya radial halaman; bukan blok hero --}}
    <div aria-hidden="true"
        class="pointer-events-none absolute inset-x-0 -top-10 h-64 bg-[radial-gradient(60%_60%_at_50%_0%,rgba(13,148,136,0.10),transparent_70%)] dark:bg-[radial-gradient(60%_60%_at_50%_0%,rgba(45,212,191,0.08),transparent_70%)]">
    </div>

    <header class="relative flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
        <div class="min-w-0">
            <p class="text-[11px] font-semibold uppercase tracking-[0.14em] text-teal-700 dark:text-teal-400">
                Rakaca · Landlord
            </p>
            <h1 class="mt-1 text-2xl font-semibold tracking-tight text-gray-900 dark:text-white">
                {{ __('Overview') }}
            </h1>
            <p class="mt-1 max-w-3xl text-sm text-gray-600 dark:text-gray-400">{{ $this->finding }}</p>
        </div>

        <div class="flex shrink-0 flex-wrap items-center gap-2">
            <p class="text-xs tabular-nums text-gray-500 dark:text-gray-400">
                {{ now()->translatedFormat('d M Y') }}
            </p>

            @if ($inboxUrl)
                <a href="{{ $inboxUrl }}" wire:navigate
                    class="inline-flex items-center gap-1.5 rounded-full border border-gray-200 bg-white px-3 py-1.5 text-xs font-medium text-gray-700 shadow-sm transition-colors hover:border-teal-300 hover:text-teal-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-teal-500 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-200 dark:hover:border-teal-600 dark:hover:text-teal-300">
                    <x-lucide-message-circle class="size-3.5" />
                    {{ __('Inbox chat') }}
                </a>
            @endif
        </div>
    </header>

    <div class="relative grid grid-cols-1 gap-4 min-[960px]:grid-cols-12">
        @include('rakaca::livewire.pages.landlord.dashboard.sections.platform')
        @include('rakaca::livewire.pages.landlord.dashboard.sections.summary')
        @include('rakaca::livewire.pages.landlord.dashboard.sections.uptime')
        @include('rakaca::livewire.pages.landlord.dashboard.sections.gupa')
        @include('rakaca::livewire.pages.landlord.dashboard.sections.edge')
        @include('rakaca::livewire.pages.landlord.dashboard.sections.health')
        @include('rakaca::livewire.pages.landlord.dashboard.sections.attention')
        @include('rakaca::livewire.pages.landlord.dashboard.sections.activity')
        @include('rakaca::livewire.pages.landlord.dashboard.sections.submissions')
    </div>
</div>
