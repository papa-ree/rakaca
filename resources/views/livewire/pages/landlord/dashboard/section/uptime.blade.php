@php
    $card = 'rounded-2xl border border-gray-200 bg-white shadow-sm dark:border-gray-700 dark:bg-gray-800';
    $enter = 'motion-safe:animate-rise';

    $duration = fn (int $seconds): string => \Bale\Niran\Support\UptimeTimeline::duration($seconds);

    $dots = [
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

    $uptime = $this->uptime;
    $axisStart = now()->startOfHour()->subHours(23);
@endphp

<section class="{{ $card }} {{ $enter }} flex flex-col min-[960px]:col-span-8" style="animation-delay: 200ms">
    <div class="flex items-baseline justify-between gap-3 border-b border-gray-100 px-4 py-3 dark:border-gray-700">
        <h2 class="text-sm font-semibold text-gray-900 dark:text-white">{{ __('Uptime tenant 24 jam') }}</h2>
        <span class="text-[11px] tabular-nums text-gray-500 dark:text-gray-400">
            {{ count($uptime['rows']) }} {{ __('tenant dipantau') }}
        </span>
    </div>

    @if (! $uptime['configured'])
        <div class="px-4 py-6 text-sm text-gray-600 dark:text-gray-300">
            {{ __('UptimeRobot belum dikonfigurasi. Isi NIRAN_API_KEY agar status tenant bisa dipantau.') }}
        </div>
    @elseif ($uptime['rows'] === [])
        <div class="px-4 py-6 text-sm text-gray-600 dark:text-gray-300">
            {{ __('Belum ada tenant yang dipetakan ke monitor.') }}
            <a href="{{ route('rakaca.landlord.bale-list.index') }}" wire:navigate
                class="font-medium text-gray-900 underline underline-offset-2 hover:no-underline dark:text-white">
                {{ __('Atur di Bale List') }}
            </a>
        </div>
    @else
        <div class="flex items-center gap-2 px-4 pt-3">
            <span class="w-24 shrink-0 sm:w-32"></span>
            <div class="flex flex-1 justify-between text-[10px] tabular-nums text-gray-500 dark:text-gray-400">
                @for ($i = 0; $i < 24; $i += 6)
                    <span>{{ $axisStart->copy()->addHours($i)->format('H:00') }}</span>
                @endfor
            </div>
            <span class="w-12 shrink-0"></span>
        </div>

        <ul class="scrollbar-thin scrollbar-thumb-gray-400 scrollbar-thumb-rounded-full max-h-72 divide-y divide-gray-100 overflow-y-auto dark:divide-gray-700 dark:scrollbar-thumb-gray-600">
            @foreach ($uptime['rows'] as $row)
                @php
                    $percent = $row['bars'] === []
                        ? null
                        : max(0, min(100, (1 - $row['down'] / 86400) * 100));
                @endphp
                <li class="flex items-center gap-2 px-4 py-2">
                    <span class="flex w-24 shrink-0 items-center gap-1.5 sm:w-32">
                        <span aria-hidden="true"
                            class="size-1.5 shrink-0 rounded-full {{ $dots[$monitorTone[$row['status']] ?? 'unknown'] }}"></span>
                        <span class="min-w-0 truncate text-sm font-medium text-gray-900 dark:text-white"
                            title="{{ $row['tenant'] }}">{{ $row['tenant'] }}</span>
                        <span class="sr-only">{{ $row['label'] }}</span>
                    </span>

                    @if ($row['bars'] === [])
                        <span class="flex h-5 min-w-0 flex-1 items-center text-[11px] text-gray-400 dark:text-gray-500">
                            {{ __('Data tidak tersedia') }}
                        </span>
                        <span class="w-12 shrink-0"></span>
                    @else
                        <div class="flex h-5 min-w-0 flex-1 items-stretch gap-[2px]" role="img"
                            aria-label="{{ __(':tenant, 24 jam terakhir, uptime :percent persen, mati :duration', ['tenant' => $row['tenant'], 'percent' => number_format($percent, 2), 'duration' => $duration($row['down'])]) }}">
                            @foreach ($row['bars'] as $bar)
                                @php
                                    $tip = $bar['at']->format('H:00').'–'.$bar['at']->copy()->addHour()->format('H:00');
                                    $tip .= match ($bar['state']) {
                                        'down' => ' · '.__('Mati :duration', ['duration' => $duration($bar['down'])]),
                                        'partial' => ' · '.__('Mati sebagian :duration', ['duration' => $duration($bar['down'])]),
                                        default => ' · '.__('Operasional'),
                                    };
                                    $tip .= $bar['reason'] ? ' · '.$bar['reason'] : '';
                                @endphp
                                <span aria-hidden="true" title="{{ $tip }}"
                                    class="min-w-0 flex-1 rounded-[2px] {{ $barTone[$bar['state']] ?? $barTone['up'] }}"></span>
                            @endforeach
                        </div>

                        <span class="w-12 shrink-0 text-right text-[11px] tabular-nums text-gray-500 dark:text-gray-400">
                            {{ number_format($percent, 2) }}%
                        </span>
                    @endif
                </li>
            @endforeach
        </ul>

        <div class="mt-auto flex flex-wrap items-center gap-x-3 gap-y-1 border-t border-gray-100 px-4 py-2.5 text-[11px] text-gray-500 dark:border-gray-700 dark:text-gray-400">
            <span class="inline-flex items-center gap-1.5">
                <span class="size-2 rounded-[2px] bg-teal-500"></span>{{ __('Operasional') }}
            </span>
            <span class="inline-flex items-center gap-1.5">
                <span class="size-2 rounded-[2px] bg-amber-500"></span>{{ __('Mati sebagian') }}
            </span>
            <span class="inline-flex items-center gap-1.5">
                <span class="size-2 rounded-[2px] bg-rose-600"></span>{{ __('Mati') }}
            </span>
        </div>
    @endif
</section>
