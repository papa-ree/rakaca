@php
    $rows = $this->rows;
    $totalCount = $rows->count();
@endphp

<div id="services" class="rounded-xl border border-gray-200 bg-white shadow-sm dark:border-gray-700 dark:bg-gray-800"
    x-data="{
        q: '',
        names: @js($rows->pluck('search')->all()),
        visible(index) {
            const key = this.q.trim().toLowerCase();
            return key === '' || (this.names[index] ?? '').includes(key);
        },
        get hits() {
            const key = this.q.trim().toLowerCase();
            return this.names.filter((name) => name.includes(key)).length;
        }
    }">
    {{-- Card header --}}
    <div class="flex flex-col gap-3 border-b border-gray-200 px-5 py-4 sm:flex-row sm:items-center sm:justify-between dark:border-gray-700">
        <div class="flex items-center gap-3">
            <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-gray-100 text-gray-600 dark:bg-gray-700 dark:text-gray-300">
                <x-lucide-layers class="size-4" />
            </div>
            <div class="min-w-0">
                <h2 class="text-sm font-semibold text-gray-900 dark:text-white">{{ __('Pilih Layanan') }}</h2>
                <p class="mt-0.5 text-xs text-gray-500 dark:text-gray-400">
                    {{ __(':count pilihan tersedia. Pilih satu untuk mulai mengajukan.', ['count' => $totalCount]) }}
                </p>
            </div>
        </div>

        @if($totalCount > 3)
            <div class="w-full sm:w-64">
                <x-core::input type="search" x-model="q" :placeholder="__('Cari layanan…')" class="py-2! text-sm!" />
            </div>
        @endif
    </div>

    <div class="p-2 sm:p-3">
        @if($totalCount === 0)
            <div class="flex flex-col items-center justify-center py-8 text-center">
                <span class="flex size-12 items-center justify-center rounded-full bg-gray-100 text-gray-500 dark:bg-gray-800 dark:text-gray-400">
                    <x-lucide-inbox class="size-6" />
                </span>
                <p class="mt-3 text-sm font-medium text-gray-700 dark:text-gray-300">{{ __('Belum ada layanan tersedia.') }}</p>
                <p class="mt-1 max-w-sm text-xs text-gray-500 dark:text-gray-400">
                    {{ __('Layanan sedang disiapkan. Hubungi support bila Anda membutuhkan layanan segera.') }}
                </p>
            </div>
        @else
            <div class="grid grid-cols-1 gap-2 sm:grid-cols-2">
                @foreach($rows as $row)
                    <a href="{{ $row['url'] }}" wire:navigate
                        x-show="visible({{ $loop->index }})"
                        class="group flex items-start gap-3 rounded-lg border border-gray-200 p-3 transition-colors hover:border-gray-300 hover:bg-gray-50 dark:border-gray-700 dark:hover:border-gray-600 dark:hover:bg-gray-700/40">
                        <span class="flex size-10 shrink-0 items-center justify-center rounded-lg bg-gradient-to-br {{ $row['palette']['icon'] }}">
                            <x-dynamic-component :component="'lucide-' . $row['icon']" class="size-5 text-white" />
                        </span>

                        <span class="min-w-0 flex-1">
                            <span class="block truncate text-sm font-semibold text-gray-900 transition-colors dark:text-white {{ $row['palette']['title'] }}">{{ $row['name'] }}</span>
                            <span class="mt-0.5 block truncate text-xs text-gray-500 dark:text-gray-400">
                                {{ $row['description'] ?: __('Layanan TIK untuk instansi Anda.') }}
                            </span>
                            <span class="mt-1 inline-flex items-center gap-1 text-[11px] font-medium text-gray-400 dark:text-gray-500">
                                <x-lucide-layers class="size-3" />
                                {{ $row['count_label'] }}
                            </span>
                        </span>

                        <x-lucide-chevron-right class="mt-1 size-4 shrink-0 text-gray-300 transition-transform group-hover:translate-x-0.5 group-hover:text-gray-500 dark:text-gray-600 dark:group-hover:text-gray-300" />
                    </a>
                @endforeach
            </div>

            <div x-show="hits === 0" x-cloak class="flex flex-col items-center justify-center py-8 text-center">
                <span class="flex size-12 items-center justify-center rounded-full bg-gray-100 text-gray-500 dark:bg-gray-800 dark:text-gray-400">
                    <x-lucide-search-x class="size-6" />
                </span>
                <p class="mt-3 text-sm font-medium text-gray-700 dark:text-gray-300">{{ __('Layanan tidak ditemukan.') }}</p>
                <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">{{ __('Coba kata kunci lain, atau hubungi support.') }}</p>
            </div>
        @endif
    </div>
</div>
