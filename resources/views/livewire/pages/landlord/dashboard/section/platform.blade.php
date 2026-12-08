@php
    $card = 'rounded-2xl border border-gray-200 bg-white shadow-sm dark:border-gray-700 dark:bg-gray-800';
    $enter = 'motion-safe:animate-rise';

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

    $toneLabel = [
        'ok' => __('Sehat'),
        'attention' => __('Perhatian'),
        'down' => __('Gangguan'),
        'unknown' => __('Belum ada data'),
    ];

    $tones = $this->toneCounts;

    $circumference = 2 * M_PI * 42;
    $offset = $circumference * (1 - $tones['ok_percent'] / 100);
    $ringStroke = [
        'ok' => 'stroke-teal-500',
        'attention' => 'stroke-amber-500',
        'down' => 'stroke-rose-500',
        'unknown' => 'stroke-gray-400 dark:stroke-gray-500',
    ];
@endphp

<section class="{{ $card }} {{ $enter }} min-[960px]:col-span-4" style="animation-delay: 40ms">
    <div class="border-b border-gray-100 px-4 py-3 dark:border-gray-700">
        <h2 class="text-sm font-semibold text-gray-900 dark:text-white">{{ __('Kondisi platform') }}</h2>
        <p class="mt-0.5 text-xs text-gray-500 dark:text-gray-400">
            {{ __(':ok dari :total layanan sehat', ['ok' => $tones['ok'], 'total' => $tones['total']]) }}
        </p>
    </div>

    <div class="flex items-center gap-4 px-4 py-4">
        <div class="relative size-28 shrink-0">
            <svg viewBox="0 0 100 100" class="size-28 -rotate-90" role="img"
                aria-label="{{ __(':ok dari :total layanan sehat', ['ok' => $tones['ok'], 'total' => $tones['total']]) }}">
                <circle cx="50" cy="50" r="42" fill="none" stroke-width="10" class="stroke-gray-100 dark:stroke-gray-700" />
                <circle cx="50" cy="50" r="42" fill="none" stroke-width="10" stroke-linecap="round"
                    stroke-dasharray="{{ $circumference }}" stroke-dashoffset="{{ $offset }}"
                    class="{{ $ringStroke[$tones['worst']] ?? $ringStroke['unknown'] }} motion-safe:transition-[stroke-dashoffset] motion-safe:duration-700" />
            </svg>
            <div class="absolute inset-0 flex flex-col items-center justify-center">
                <span class="text-xl font-semibold tabular-nums text-gray-900 dark:text-white">
                    {{ $tones['worst'] === 'unknown' ? '—' : $tones['ok_percent'].'%' }}
                </span>
                <span class="text-[10px] text-gray-500 dark:text-gray-400">{{ __('sehat') }}</span>
            </div>
        </div>

        <dl class="min-w-0 flex-1 space-y-1.5 text-[11px]">
            @foreach (['ok', 'attention', 'down', 'unknown'] as $tone)
                <div class="flex items-center gap-1.5">
                    <span class="size-1.5 shrink-0 rounded-full {{ $dots[$tone] }}"></span>
                    <dt class="min-w-0 flex-1 truncate text-gray-600 dark:text-gray-300">{{ $toneLabel[$tone] }}</dt>
                    <dd class="shrink-0 font-medium tabular-nums text-gray-900 dark:text-white">{{ $tones[$tone] }}</dd>
                </div>
            @endforeach
        </dl>
    </div>

    <div class="px-4 pb-4">
        <div class="flex h-2 overflow-hidden rounded-full bg-gray-100 dark:bg-gray-700"
            role="img" aria-label="{{ __('Distribusi kondisi layanan') }}">
            @foreach (['ok', 'attention', 'down', 'unknown'] as $tone)
                @if ($tones[$tone] > 0)
                    <span class="{{ $accent[$tone] }}" style="width: {{ round($tones[$tone] / max(1, $tones['total']) * 100, 2) }}%"></span>
                @endif
            @endforeach
        </div>
    </div>
</section>
