@php
    $card = 'rounded-2xl border border-gray-200 bg-white shadow-sm dark:border-gray-700 dark:bg-gray-800';
    $enter = 'motion-safe:animate-rise';

    $attention = $this->attention;
    $chips = [
        'down' => 'bg-rose-50 text-rose-700 border-rose-100 dark:bg-rose-900/20 dark:text-rose-300 dark:border-rose-800/40',
        'attention' => 'bg-amber-50 text-amber-700 border-amber-100 dark:bg-amber-900/20 dark:text-amber-300 dark:border-amber-800/40',
    ];
@endphp

<section class="{{ $card }} {{ $enter }} min-[960px]:col-span-6" style="animation-delay: 340ms">
    <div class="flex items-center justify-between gap-3 border-b border-gray-100 px-4 py-3 dark:border-gray-700">
        <h2 class="text-sm font-semibold text-gray-900 dark:text-white">{{ __('Perlu tindakan') }}</h2>
        <span class="text-[11px] tabular-nums text-gray-500 dark:text-gray-400">
            {{ trans_choice('{0} Tidak ada antrean|[1,*] :count antrean', count($attention), ['count' => count($attention)]) }}
        </span>
    </div>

    @if ($attention === [])
        <div class="flex items-center gap-2 px-4 py-6 text-sm text-gray-600 dark:text-gray-300">
            <x-lucide-check-circle-2 class="size-4 shrink-0 text-teal-600 dark:text-teal-400" />
            {{ __('Tidak ada yang menunggu tindakan saat ini.') }}
        </div>
    @else
        <ul class="divide-y divide-gray-100 dark:divide-gray-700">
            @foreach ($attention as $item)
                <li>
                    <a href="{{ $item['url'] }}" wire:navigate
                        class="flex items-center gap-3 px-4 py-3 transition-colors hover:bg-gray-50 dark:hover:bg-gray-700/40">
                        <span class="inline-flex shrink-0 items-center rounded border px-1.5 py-0.5 text-[10px] font-medium uppercase tracking-wide {{ $chips[$item['tone']] ?? $chips['attention'] }}">
                            {{ $item['tone'] === 'down' ? __('Gangguan') : __('Perhatian') }}
                        </span>
                        <span class="min-w-0 flex-1">
                            <span class="block truncate text-sm font-medium text-gray-900 dark:text-white">{{ $item['label'] }}</span>
                            <span class="mt-0.5 block truncate text-xs text-gray-500 dark:text-gray-400">{{ $item['hint'] }}</span>
                        </span>
                        <span class="hidden shrink-0 text-xs tabular-nums text-gray-600 sm:block dark:text-gray-300">
                            {{ $item['value'] }}
                        </span>
                        <x-lucide-chevron-right class="size-4 shrink-0 text-gray-400 dark:text-gray-500" />
                    </a>
                </li>
            @endforeach
        </ul>
    @endif
</section>
