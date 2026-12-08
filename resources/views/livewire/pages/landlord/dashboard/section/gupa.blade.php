@php
    $card = 'rounded-2xl border border-gray-200 bg-white shadow-sm dark:border-gray-700 dark:bg-gray-800';
    $enter = 'motion-safe:animate-rise';

    $gupa = $this->gupaDaily;
    $days = $gupa['days'];

    $series = [
        [
            'key' => 'requests',
            'label' => __('Request log'),
            'bar' => 'fill-teal-500/80 dark:fill-teal-400/80',
            'dot' => 'bg-teal-500',
        ],
        [
            'key' => 'blocked',
            'label' => __('IP diblokir'),
            'bar' => 'fill-rose-500/80 dark:fill-rose-400/80',
            'dot' => 'bg-rose-500',
        ],
    ];

    $maxima = collect($series)->mapWithKeys(
        fn (array $item): array => [$item['key'] => $days === [] ? 0 : max(array_column($days, $item['key']))]
    );

    $totals = collect($series)->mapWithKeys(
        fn (array $item): array => [$item['key'] => $days === [] ? 0 : array_sum(array_column($days, $item['key']))]
    );
@endphp

<section class="{{ $card }} {{ $enter }} flex flex-col min-[960px]:col-span-4" style="animation-delay: 240ms">
    <div class="flex items-baseline justify-between gap-3 border-b border-gray-100 px-4 py-3 dark:border-gray-700">
        <h2 class="text-sm font-semibold text-gray-900 dark:text-white">{{ __('Gupa Panel 7 hari') }}</h2>
        @if ($gupa['available'])
            <span class="text-[11px] tabular-nums text-gray-500 dark:text-gray-400">
                {{ __(':requests request · :blocked IP', ['requests' => $totals['requests'], 'blocked' => $totals['blocked']]) }}
            </span>
        @endif
    </div>

    @if (! $gupa['available'])
        <div class="px-4 py-6 text-sm text-gray-600 dark:text-gray-300">
            {{ __('Data Gupa tidak tersedia.') }}
        </div>
    @else
        <div class="space-y-4 px-4 py-4">
            @foreach ($series as $item)
                <div>
                    <div class="flex items-center gap-2">
                        <span aria-hidden="true" class="size-2 rounded-full {{ $item['dot'] }}"></span>
                        <span class="text-[11px] font-medium text-gray-600 dark:text-gray-300">{{ $item['label'] }}</span>
                        <span class="ml-auto text-[11px] tabular-nums text-gray-500 dark:text-gray-400">{{ $totals[$item['key']] }}</span>
                    </div>

                    <svg viewBox="0 0 280 88" class="mt-1 h-24 w-full" role="img"
                        aria-label="{{ __(':label per hari, 7 hari terakhir', ['label' => $item['label']]) }}">
                        <line x1="4" y1="60" x2="276" y2="60" class="stroke-gray-200 dark:stroke-gray-700" stroke-width="1" />

                        @foreach ($days as $index => $day)
                            @php
                                $value = $day[$item['key']];
                                $peak = $maxima[$item['key']];
                                $height = $peak > 0 ? round($value / $peak * 48, 1) : 0;
                                $x = 8 + ($index * 38);
                                $date = \Illuminate\Support\Carbon::parse($day['at']);
                            @endphp

                            @if ($value > 0)
                                <rect x="{{ $x }}" y="{{ 60 - $height }}" width="26" height="{{ $height }}"
                                    rx="3" class="{{ $item['bar'] }}">
                                    <title>{{ $date->translatedFormat('d M') }}: {{ $value }}</title>
                                </rect>
                                <text x="{{ $x + 13 }}" y="{{ 56 - $height }}" text-anchor="middle"
                                    class="fill-gray-500 text-[9px] tabular-nums dark:fill-gray-400">{{ $value }}</text>
                            @endif

                            <text x="{{ $x + 13 }}" y="78" text-anchor="middle"
                                class="fill-gray-500 text-[9px] dark:fill-gray-400">{{ $date->translatedFormat('D') }}</text>
                        @endforeach
                    </svg>
                </div>
            @endforeach
        </div>
    @endif
</section>
