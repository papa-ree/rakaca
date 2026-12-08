@php
    $card = 'rounded-2xl border border-gray-200 bg-white shadow-sm dark:border-gray-700 dark:bg-gray-800';
    $enter = 'motion-safe:animate-rise';

    $recentSubmissions = $this->recentSubmissions;
@endphp

<section class="{{ $card }} {{ $enter }} min-[960px]:col-span-12" style="animation-delay: 420ms">
    <div class="flex items-center justify-between gap-3 border-b border-gray-100 px-4 py-3 dark:border-gray-700">
        <h2 class="text-sm font-semibold text-gray-900 dark:text-white">{{ __('Pengajuan terbaru') }}</h2>
        <a href="{{ route('rakaca.landlord.submission.index') }}" wire:navigate
            class="text-xs font-medium text-gray-600 hover:text-gray-900 dark:text-gray-300 dark:hover:text-white">
            {{ __('Lihat semua') }}
        </a>
    </div>

    @if ($recentSubmissions->isEmpty())
        <div class="px-4 py-6 text-sm text-gray-600 dark:text-gray-300">
            {{ __('Belum ada pengajuan. Pengajuan dari instansi akan muncul di sini setelah dikirim.') }}
        </div>
    @else
        <ul class="divide-y divide-gray-100 dark:divide-gray-700">
            @foreach ($recentSubmissions as $item)
                <li>
                    <a href="{{ route('rakaca.landlord.submission.detail', $item->id) }}" wire:navigate
                        class="flex items-center gap-3 px-4 py-3 transition-colors hover:bg-gray-50 dark:hover:bg-gray-700/40">
                        <span class="min-w-0 flex-1">
                            <span class="block truncate text-sm text-gray-900 dark:text-white">
                                <span class="font-medium">{{ $item->code }}</span>
                                <span class="text-gray-500 dark:text-gray-400">· {{ $item->form?->service?->name ?? $item->form?->name ?? '—' }}</span>
                            </span>
                            <span class="mt-0.5 block truncate text-xs text-gray-500 dark:text-gray-400">
                                {{ $item->applicant_name }} · {{ $item->created_at->format('d M Y H:i') }}
                            </span>
                        </span>
                        <span class="inline-flex shrink-0 items-center rounded border px-1.5 py-0.5 text-[11px] font-medium {{ $item->statusBadgeClass }}">
                            {{ $item->statusLabel }}
                        </span>
                    </a>
                </li>
            @endforeach
        </ul>
    @endif
</section>
