@php
    $counts = $this->counts;

    $kpis = [
        [
            'key' => 'uptime',
            'label' => __('Uptime 24 jam'),
            'value' => $dayUptime !== null ? $dayUptime.'%' : '—',
            'hint' => $freshness,
            'tone' => $dayUptime !== null ? 'ok' : 'unknown',
            'url' => route('rakaca.landlord.bale-list.index'),
        ],
        [
            'key' => 'aduan',
            'label' => __('Aduan menunggu'),
            'value' => $counts['aduan_pending'],
            'hint' => trans_choice('{0} Tidak ada aduan|[1,*] Dari :count aduan', $counts['aduan_total'], ['count' => $counts['aduan_total']]),
            'tone' => $counts['aduan_pending'] > 0 ? 'attention' : 'ok',
            'url' => \Illuminate\Support\Facades\Route::has('frasasti.aduan-masuk.index') ? route('frasasti.aduan-masuk.index') : '#',
        ],
        [
            'key' => 'review',
            'label' => __('Perlu review'),
            'value' => $counts['pengajuan_review'],
            'hint' => __(':count masuk hari ini', ['count' => $counts['pengajuan_today']]),
            'tone' => $counts['pengajuan_review'] > 0 ? 'attention' : 'ok',
            'url' => route('rakaca.landlord.submission.index'),
        ],
        [
            'key' => 'wara',
            'label' => __('Device Wara siap'),
            'value' => $counts['wara_connected'].' / '.$counts['wara_total'],
            'hint' => $counts['wara_connected'] > 0 ? __('Gateway terhubung') : __('Belum ada device login'),
            'tone' => $counts['wara_total'] === 0 ? 'unknown' : ($counts['wara_connected'] > 0 ? 'ok' : 'down'),
            'url' => \Illuminate\Support\Facades\Route::has('wara.device.index') ? route('wara.device.index') : '#',
        ],
    ];
@endphp

<section class="min-[960px]:col-span-8" aria-labelledby="dashboard-summary">
    <h2 id="dashboard-summary" class="sr-only">{{ __('Ringkasan utama') }}</h2>

    <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
        @foreach ($kpis as $index => $kpi)
            <a href="{{ $kpi['url'] }}" wire:navigate
                class="{{ $card }} {{ $enter }} group relative overflow-hidden p-4 pl-5 motion-safe:transition motion-safe:duration-200 motion-safe:hover:-translate-y-0.5 hover:shadow-md focus:outline-none focus-visible:ring-2 focus-visible:ring-teal-500"
                style="animation-delay: {{ 80 + ($index * 40) }}ms">
                <span aria-hidden="true" class="absolute inset-y-3 left-0 w-1 rounded-full {{ $accent[$kpi['tone']] }}"></span>

                <p class="text-xs font-medium text-gray-500 dark:text-gray-400">{{ $kpi['label'] }}</p>
                <p class="mt-1 text-2xl font-semibold tabular-nums tracking-tight text-gray-900 dark:text-white">
                    {{ $kpi['value'] }}
                </p>
                <p class="mt-0.5 flex items-center gap-1.5 text-[11px] text-gray-500 dark:text-gray-400">
                    <span class="size-1.5 shrink-0 rounded-full {{ $dots[$kpi['tone']] }}"></span>
                    <span class="min-w-0 truncate">{{ $kpi['hint'] }}</span>
                </p>
            </a>
        @endforeach
    </div>
</section>
