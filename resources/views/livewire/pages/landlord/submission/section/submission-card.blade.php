{{-- Kartu mobile: isinya sama dengan submission-row.blade.php. --}}
@php
    $layanan = $record->form?->service?->name ?? '-';
    $detailUrl = route('rakaca.landlord.submission.detail', $record->id);
@endphp
<div wire:key="submission-card-{{ $record->id }}" class="p-4">
    <div class="flex items-start gap-3">
        <span
            class="flex size-9 shrink-0 items-center justify-center rounded-lg bg-indigo-50 text-indigo-600 dark:bg-indigo-900/30 dark:text-indigo-400">
            <x-lucide-file-text class="size-4" />
        </span>

        <div class="min-w-0 flex-1">
            <div class="flex items-start justify-between gap-2">
                <a href="{{ $detailUrl }}" wire:navigate
                    class="truncate text-sm font-semibold text-gray-900 dark:text-gray-100">
                    {{ $record->applicant_name }}
                </a>
                <span
                    class="inline-flex shrink-0 items-center gap-1.5 rounded-full border px-2 py-0.5 text-[11px] font-medium {{ $record->statusBadgeClass }}">
                    <span class="size-1.5 rounded-full bg-current"></span>
                    {{ __($record->statusLabel) }}
                </span>
            </div>

            <p class="mt-0.5 truncate text-xs text-gray-500 dark:text-gray-400">
                {{ $layanan }}
                <span class="text-gray-300 dark:text-gray-600">·</span>
                {{ $record->form?->name ?? '' }}
            </p>
            <p class="mt-0.5 truncate font-mono text-[11px] text-gray-500 dark:text-gray-400">
                {{ $record->code }}
                <span class="text-gray-300 dark:text-gray-600">·</span>
                NIP {{ $record->applicant_nip }}
            </p>

            <div class="mt-2 flex items-center justify-between gap-2">
                <p class="truncate text-[11px] text-gray-500 dark:text-gray-400">
                    {{ $record->created_at->format('d M Y') }}
                    <span class="text-gray-300 dark:text-gray-600">·</span>
                    {{ __('SLA') }} {{ $record->slaLabel() ?? '-' }}
                </p>

                <div class="flex shrink-0 items-center gap-0.5">
                    <a href="{{ $detailUrl }}" wire:navigate title="{{ __('Lihat detail') }}"
                        aria-label="{{ __('Lihat detail') }}"
                        class="rounded-lg p-2 text-gray-500 transition-colors hover:bg-indigo-50 hover:text-indigo-600 dark:text-gray-400 dark:hover:bg-indigo-900/20 dark:hover:text-indigo-400">
                        <x-lucide-eye class="size-4" />
                    </a>
                    @can('submission.delete')
                        <livewire:core.shared-components.item-actions :deleteId="$record->id" :navigate="false"
                            :confirmMessage="__('Hapus pengajuan ini?')"
                            wire:key="submission-card-actions-{{ $record->id }}" />
                    @endcan
                </div>
            </div>
        </div>
    </div>
</div>
