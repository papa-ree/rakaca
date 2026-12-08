@php
    $card = 'rounded-2xl border border-gray-200 bg-white shadow-sm dark:border-gray-700 dark:bg-gray-800';
    $enter = 'motion-safe:animate-rise';

    $dots = [
        'ok' => 'bg-teal-500',
        'attention' => 'bg-amber-500',
        'down' => 'bg-rose-500',
        'unknown' => 'bg-gray-300 dark:bg-gray-600',
    ];

    $health = $this->health;
@endphp

<section class="min-[960px]:col-span-8" aria-labelledby="dashboard-health">
    <h2 id="dashboard-health" class="sr-only">{{ __('Kesehatan layanan') }}</h2>

    <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
        @foreach ($health as $index => $item)
            <a href="{{ $item['url'] }}" wire:navigate
                class="{{ $card }} {{ $enter }} group flex flex-col gap-2 p-3.5 motion-safe:transition motion-safe:duration-200 motion-safe:hover:-translate-y-0.5 hover:shadow-md focus:outline-none focus-visible:ring-2 focus-visible:ring-teal-500"
                style="animation-delay: {{ 300 + ($index * 30) }}ms">
                <div class="flex items-center gap-2">
                    <span class="flex size-7 shrink-0 items-center justify-center rounded-lg bg-gray-50 text-gray-500 dark:bg-gray-700/60 dark:text-gray-300">
                        <x-dynamic-component :component="'lucide-'.$item['icon']" class="size-4" />
                    </span>
                    <span class="min-w-0 flex-1 truncate text-xs font-medium text-gray-600 dark:text-gray-300">
                        {{ $item['label'] }}
                    </span>
                    <x-lucide-chevron-right class="size-3.5 shrink-0 text-gray-300 transition-colors group-hover:text-gray-500 dark:text-gray-600 dark:group-hover:text-gray-400" />
                </div>

                <p class="flex items-center gap-1.5 text-lg font-semibold tabular-nums leading-tight text-gray-900 dark:text-white">
                    <span class="size-1.5 shrink-0 rounded-full {{ $dots[$item['tone']] ?? $dots['unknown'] }}"></span>
                    <span class="min-w-0 truncate">{{ $item['value'] }}</span>
                </p>

                <p class="min-w-0 truncate text-[11px] text-gray-500 dark:text-gray-400">{{ $item['hint'] }}</p>
            </a>
        @endforeach
    </div>
</section>
