@php
    $card = 'rounded-2xl border border-gray-200 bg-white shadow-sm dark:border-gray-700 dark:bg-gray-800';
    $enter = 'motion-safe:animate-rise';

    $recentActivity = $this->recentActivity;

    $edge = [
        'sky' => 'border-sky-200 text-sky-600 dark:border-sky-800 dark:text-sky-400',
        'amber' => 'border-amber-200 text-amber-600 dark:border-amber-800 dark:text-amber-400',
        'rose' => 'border-rose-200 text-rose-600 dark:border-rose-800 dark:text-rose-400',
        'teal' => 'border-teal-200 text-teal-600 dark:border-teal-800 dark:text-teal-400',
    ];
@endphp

<section class="{{ $card }} {{ $enter }} min-[960px]:col-span-6" style="animation-delay: 380ms">
    <div class="border-b border-gray-100 px-4 py-3 dark:border-gray-700">
        <h2 class="text-sm font-semibold text-gray-900 dark:text-white">{{ __('Aktivitas terbaru') }}</h2>
    </div>

    @if ($recentActivity === [])
        <div class="px-4 py-6 text-sm text-gray-600 dark:text-gray-300">
            {{ __('Belum ada aktivitas dari layanan mana pun.') }}
        </div>
    @else
        <ol class="relative space-y-4 px-4 py-4">
            <span aria-hidden="true" class="absolute bottom-6 left-[30px] top-6 w-px bg-gray-100 dark:bg-gray-700"></span>

            @foreach ($recentActivity as $event)
                @php
                    $tag = $event['url'] ? 'a' : 'div';
                @endphp

                <li class="relative">
                    <{{ $tag }} @if ($event['url']) href="{{ $event['url'] }}" wire:navigate @endif
                        class="flex items-start gap-3 rounded-lg focus:outline-none focus-visible:ring-2 focus-visible:ring-teal-500">
                        <span class="relative z-10 flex size-7 shrink-0 items-center justify-center rounded-full border bg-white {{ $edge[$event['tone']] ?? $edge['sky'] }} dark:bg-gray-800">
                            <x-dynamic-component :component="'lucide-'.$event['icon']" class="size-3.5" />
                        </span>
                        <span class="min-w-0 flex-1 pt-0.5">
                            <span class="block text-xs text-gray-700 dark:text-gray-200">{{ $event['title'] }}</span>
                            <span class="mt-0.5 block text-[11px] tabular-nums text-gray-500 dark:text-gray-400">
                                {{ $event['actor'] }} · {{ $event['at']->diffForHumans() }}
                            </span>
                        </span>
                    </{{ $tag }}>
                </li>
            @endforeach
        </ol>
    @endif
</section>
