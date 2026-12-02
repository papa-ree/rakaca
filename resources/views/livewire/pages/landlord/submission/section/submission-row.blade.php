@php
    $layanan = $record->form?->service?->name ?? '-';
    $detailUrl = route('rakaca.landlord.submission.detail', $record->id);
@endphp
<tr wire:key="submission-row-{{ $record->id }}"
    class="transition-colors hover:bg-gray-50/80 dark:hover:bg-gray-800/50">
    <td class="w-full max-w-0 px-4 py-3">
        <div class="flex items-center gap-2.5">
            <span
                class="hidden size-8 shrink-0 items-center justify-center rounded-lg bg-indigo-50 text-indigo-600 dark:bg-indigo-900/30 dark:text-indigo-400 sm:flex">
                <x-lucide-file-text class="size-4" />
            </span>
            <div class="min-w-0">
                <a href="{{ $detailUrl }}" wire:navigate
                    class="block truncate text-sm font-semibold text-gray-900 hover:text-indigo-600 hover:underline dark:text-gray-100 dark:hover:text-indigo-400">
                    {{ $record->applicant_name }}
                </a>
                <p class="mt-0.5 truncate font-mono text-[11px] text-gray-500 dark:text-gray-400">
                    {{ $record->code }}
                    <span class="text-gray-300 dark:text-gray-600">·</span>
                    NIP {{ $record->applicant_nip }}
                </p>
            </div>
        </div>
    </td>
    <td class="hidden px-4 py-3 lg:table-cell">
        <div class="max-w-[14rem]">
            <p class="truncate text-sm text-gray-800 dark:text-gray-200">{{ $layanan }}</p>
            <p class="truncate text-xs text-gray-500 dark:text-gray-400">{{ $record->form?->name ?? '' }}</p>
        </div>
    </td>
    <td class="px-4 py-3">
        <span
            class="inline-flex items-center gap-1.5 rounded-full border px-2 py-0.5 text-xs font-medium {{ $record->statusBadgeClass }}">
            <span class="size-1.5 rounded-full bg-current"></span>
            {{ __($record->statusLabel) }}
        </span>
    </td>
    <td class="hidden whitespace-nowrap px-4 py-3 xl:table-cell">
        @php
            $slaMeta = [
                'berjalan' => [__('Berjalan'), 'bg-sky-50 text-sky-700 ring-sky-600/20 dark:bg-sky-900/30 dark:text-sky-400'],
                'jeda' => [__('Jeda'), 'bg-amber-50 text-amber-700 ring-amber-600/20 dark:bg-amber-900/30 dark:text-amber-400'],
                'tepat-waktu' => [__('Tepat waktu'), 'bg-teal-50 text-teal-700 ring-teal-600/20 dark:bg-teal-900/30 dark:text-teal-400'],
                'terlambat' => [__('Terlambat'), 'bg-rose-50 text-rose-700 ring-rose-600/20 dark:bg-rose-900/30 dark:text-rose-400'],
            ][$record->slaState()] ?? null;
        @endphp
        @if ($slaMeta)
            <span class="inline-flex items-center rounded-full px-2 py-0.5 text-xs font-medium ring-1 ring-inset {{ $slaMeta[1] }}">
                {{ $slaMeta[0] }}
            </span>
            <p class="mt-0.5 text-[11px] text-gray-500 dark:text-gray-400">
                {{ __('Tenggat :date', ['date' => $record->sla_due_at->format('d M Y')]) }}
            </p>
        @else
            <span class="text-xs text-gray-400 dark:text-gray-500">-</span>
        @endif
    </td>
    <td class="whitespace-nowrap px-4 py-3">
        <span class="text-sm text-gray-600 dark:text-gray-400">{{ $record->created_at->format('d M Y') }}</span>
    </td>
    <td class="w-px whitespace-nowrap px-4 py-3">
        <div class="flex items-center gap-0.5">
            <a href="{{ $detailUrl }}" wire:navigate title="{{ __('Lihat detail') }}"
                aria-label="{{ __('Lihat detail') }}"
                class="rounded-lg p-2 text-gray-500 transition-colors hover:bg-indigo-50 hover:text-indigo-600 dark:text-gray-400 dark:hover:bg-indigo-900/20 dark:hover:text-indigo-400">
                <x-lucide-eye class="size-4" />
            </a>
            @can('submission.delete')
                <livewire:core.shared-components.item-actions :deleteId="$record->id" :navigate="false"
                    :confirmMessage="__('Hapus pengajuan ini?')"
                    wire:key="submission-actions-{{ $record->id }}" />
            @endcan
        </div>
    </td>
</tr>
