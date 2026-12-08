@php
    $card = 'rounded-2xl border border-gray-200 bg-white shadow-sm dark:border-gray-700 dark:bg-gray-800';
    $enter = 'motion-safe:animate-rise';

    $edge = $this->edge;
    $data = $edge['data'];

    $tile = 'rounded-lg border border-gray-100 bg-gray-50/70 px-3 py-2 dark:border-gray-700 dark:bg-gray-900/40';

    $stats = $data === null ? [] : [
        [
            'label' => __('Permintaan/detik'),
            'value' => $data['rps'] === null ? '—' : number_format($data['rps'], 2),
            'tone' => 'text-gray-900 dark:text-white',
        ],
        [
            'label' => __('Galat 5xx'),
            'value' => $data['error_rate'] === null ? '—' : number_format($data['error_rate'] * 100, 2).'%',
            'tone' => ($data['error_rate'] ?? 0) > 0.01
                ? 'text-rose-600 dark:text-rose-400'
                : 'text-gray-900 dark:text-white',
        ],
        [
            'label' => __('Latensi p95'),
            'value' => $data['p95'] === null ? '—' : number_format($data['p95'] * 1000, 0).' ms',
            'tone' => 'text-gray-900 dark:text-white',
        ],
        [
            'label' => __('Diblokir'),
            'value' => number_format($data['bans']),
            'tone' => $data['bans'] > 0
                ? 'text-rose-600 dark:text-rose-400'
                : 'text-gray-900 dark:text-white',
        ],
    ];
@endphp

<section class="{{ $card }} {{ $enter }} flex flex-col min-[960px]:col-span-4" style="animation-delay: 260ms">
    <div class="flex items-baseline justify-between gap-3 border-b border-gray-100 px-4 py-3 dark:border-gray-700">
        <h2 class="text-sm font-semibold text-gray-900 dark:text-white">{{ __('Gateway & keamanan 5 menit') }}</h2>
        @if ($data)
            <span class="text-[11px] tabular-nums text-gray-500 dark:text-gray-400">
                {{ __('Diperbarui :time', ['time' => \Illuminate\Support\Carbon::parse($data['at'])->diffForHumans()]) }}
            </span>
        @endif
    </div>

    @if (! $edge['configured'])
        <div class="px-4 py-6 text-sm text-gray-600 dark:text-gray-300">
            {{ __('Sumber metrik edge belum dikonfigurasi. Isi PROMETHEUS_URL agar trafik dan pemblokiran bisa dipantau.') }}
        </div>
    @elseif ($data === null)
        <div class="px-4 py-6 text-sm text-gray-600 dark:text-gray-300">
            {{ __('Sumber metrik edge tidak dapat dihubungi. Angka akan muncul lagi setelah koneksi pulih.') }}
        </div>
    @else
        <div class="grid grid-cols-2 gap-2 px-4 py-4">
            @foreach ($stats as $stat)
                <div class="{{ $tile }}">
                    <p class="text-[10px] font-medium uppercase tracking-wide text-gray-500 dark:text-gray-400">
                        {{ $stat['label'] }}
                    </p>
                    <p class="mt-1 text-lg font-semibold tabular-nums {{ $stat['tone'] }}">{{ $stat['value'] }}</p>
                </div>
            @endforeach
        </div>

        @if ($data['threats'] !== [])
            <div class="border-t border-gray-100 px-4 py-3 dark:border-gray-700">
                <p class="text-[10px] font-medium uppercase tracking-wide text-gray-500 dark:text-gray-400">
                    {{ __('Ancaman teratas') }}
                </p>
                <ul class="mt-2 space-y-1">
                    @foreach ($data['threats'] as $threat)
                        <li class="flex items-center justify-between gap-2 text-xs">
                            <span class="truncate text-gray-700 dark:text-gray-300">{{ $threat['label'] }}</span>
                            <span class="shrink-0 tabular-nums text-gray-500 dark:text-gray-400">{{ $threat['count'] }}</span>
                        </li>
                    @endforeach
                </ul>
            </div>
        @endif
    @endif
</section>
