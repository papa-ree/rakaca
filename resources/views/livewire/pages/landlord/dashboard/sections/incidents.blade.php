@php
    $days = $this->incidentDays;
    $minutes = array_map(fn (array $day): int => (int) round($day['down'] / 60), $days);
    $peak = $minutes === [] ? 0 : max($minutes);
    $total = array_sum($minutes);
@endphp

<section class="{{ $card }} {{ $enter }} flex flex-col min-[960px]:col-span-4" style="animation-delay: 240ms">
    <div class="flex items-baseline justify-between gap-3 border-b border-gray-100 px-4 py-3 dark:border-gray-700">
        <h2 class="text-sm font-semibold text-gray-900 dark:text-white">{{ __('Insiden 7 hari') }}</h2>
        @if ($days !== [])
            <span class="text-[11px] tabular-nums text-gray-500 dark:text-gray-400">
                {{ __(':total menit mati', ['total' => $total]) }}
            </span>
        @endif
    </div>

    @if ($days === [])
        <div class="px-4 py-6 text-sm text-gray-600 dark:text-gray-300">
            {{ __('Data insiden tidak tersedia.') }}
        </div>
    @else
        <div class="px-4 py-4">
            <svg viewBox="0 0 280 132" class="h-36 w-full" role="img"
                aria-label="{{ __('Total menit mati per hari, 7 hari terakhir') }}">
                <line x1="4" y1="100" x2="276" y2="100" class="stroke-gray-200 dark:stroke-gray-700" stroke-width="1" />

                @foreach ($days as $index => $day)
                    @php
                        $value = $minutes[$index];
                        $height = $peak > 0 ? round($value / $peak * 72, 1) : 0;
                        $x = 8 + ($index * 38);
                    @endphp

                    @if ($value > 0)
                        <rect x="{{ $x }}" y="{{ 100 - $height }}" width="26" height="{{ $height }}"
                            rx="3" class="fill-rose-500/80 dark:fill-rose-400/80">
                            <title>{{ $day['at']->translatedFormat('d M') }}: {{ $value }} {{ __('menit') }}</title>
                        </rect>
                        <text x="{{ $x + 13 }}" y="{{ 96 - $height }}" text-anchor="middle"
                            class="fill-gray-500 text-[9px] tabular-nums dark:fill-gray-400">{{ $value }}m</text>
                    @endif

                    <text x="{{ $x + 13 }}" y="118" text-anchor="middle"
                        class="fill-gray-500 text-[9px] dark:fill-gray-400">{{ $day['at']->translatedFormat('D') }}</text>
                @endforeach
            </svg>
        </div>
    @endif
</section>
