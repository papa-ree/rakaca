<tr wire:key="service-row-{{ $record->id }}"
    class="transition-colors duration-300 hover:bg-slate-50 dark:hover:bg-slate-800 font-normal">
    <td class="py-4 pl-4 pr-3 text-sm font-medium text-gray-900 max-w-0 sm:w-auto sm:max-w-none">
        <div class="flex items-center gap-x-3">
            <div
                class="flex items-center justify-center w-10 h-10 rounded-lg bg-indigo-50 text-indigo-600 dark:bg-indigo-900/30 dark:text-indigo-400 font-semibold p-2 shadow-sm ring-1 ring-inset ring-indigo-500/10">
                @if($record->icon)
                    <x-dynamic-component :component="'lucide-' . $record->icon" class="w-5 h-5" />
                @else
                    <x-lucide-layers class="w-5 h-5" />
                @endif
            </div>
            <span class="block text-sm text-gray-800 dark:text-gray-200 font-bold truncate">{{ $record->name }}</span>
        </div>
    </td>
    <td class="px-3 py-4 text-sm text-gray-500">
        @if($record->group)
            <span class="inline-flex items-center gap-x-1.5 rounded-md border border-gray-200 bg-gray-50 px-2 py-1 text-xs font-medium text-gray-700 dark:border-gray-600 dark:bg-gray-700/50 dark:text-gray-300">
                <x-lucide-folder class="w-3.5 h-3.5" />
                {{ $record->group->name }}
            </span>
        @else
            <span class="text-xs text-gray-400 dark:text-gray-500">{{ __('Tanpa group') }}</span>
        @endif
    </td>
    <td class="px-3 py-4 text-sm text-gray-500">
        <span
            class="text-xs font-mono bg-slate-100 dark:bg-slate-800/50 px-2 py-1 rounded text-slate-600 dark:text-slate-400 border border-slate-200 dark:border-slate-700">
            {{ $record->slug }}
        </span>
    </td>
    <td class="px-3 py-4 text-sm text-gray-500 max-w-xs">
        <p class="truncate" title="{{ $record->description }}">
            {{ $record->description ?? '-' }}
        </p>
    </td>
    <td class="px-3 py-4 text-sm text-gray-500">
        @if ($record->forms_count > 0)
            <span
                class="inline-flex items-center gap-x-1.5 py-1.5 px-3 rounded-full text-xs font-medium bg-teal-50 text-teal-700 ring-1 ring-inset ring-teal-600/20 dark:bg-teal-900/30 dark:text-teal-400">
                <x-lucide-check-circle-2 class="w-3.5 h-3.5" />
                {{ __('Sudah ada form') }} ({{ $record->forms_count }})
            </span>
        @else
            <span
                class="inline-flex items-center gap-x-1.5 py-1.5 px-3 rounded-full text-xs font-medium bg-amber-50 text-amber-700 ring-1 ring-inset ring-amber-600/20 dark:bg-amber-900/30 dark:text-amber-400">
                <x-lucide-alert-circle class="w-3.5 h-3.5" />
                {{ __('Belum ada form') }}
            </span>
        @endif
    </td>
    <td class="px-3 py-4 text-sm text-gray-500">
        @if ($record->sla_days)
            <span
                class="inline-flex items-center gap-x-1.5 py-1.5 px-3 rounded-full text-xs font-medium bg-sky-50 text-sky-700 ring-1 ring-inset ring-sky-600/20 dark:bg-sky-900/30 dark:text-sky-400">
                <x-lucide-clock class="w-3.5 h-3.5" />
                {{ __(':days hari kerja', ['days' => $record->sla_days]) }}
            </span>
        @else
            <span class="text-xs text-gray-400 dark:text-gray-500">{{ __('Tanpa SLA') }}</span>
        @endif
    </td>
    <td class="px-3 py-4 text-sm text-gray-500">
        @if($record->actived)
            <span
                class="inline-flex items-center gap-x-1.5 py-1.5 px-3 rounded-full text-xs font-medium bg-teal-50 text-teal-700 ring-1 ring-inset ring-teal-600/20 dark:bg-teal-900/30 dark:text-teal-400">
                <span class="relative flex h-2 w-2">
                    <span
                        class="animate-ping absolute inline-flex h-full w-full rounded-full bg-teal-400 opacity-75"></span>
                    <span class="relative inline-flex rounded-full h-2 w-2 bg-teal-500"></span>
                </span>
                Active
            </span>
        @else
            <span
                class="inline-flex items-center gap-x-1.5 py-1.5 px-3 rounded-full text-xs font-medium bg-red-50 text-red-700 ring-1 ring-inset ring-red-600/20 dark:bg-red-900/30 dark:text-red-400">
                <span class="h-2 w-2 rounded-full bg-red-500"></span>
                Inactive
            </span>
        @endif
    </td>
    @canany(['service.update', 'service.delete'])
        <td class="px-6 py-1.5 whitespace-nowrap w-px">
            <livewire:core.shared-components.item-actions :editUrl="route('rakaca.landlord.service.edit', $record->id)"
                :deleteId="auth()->user()->can('service.delete') ? $record->id : null" :navigate="true" wire:key="item-actions-{{ $record->id }}"
                confirmMessage="Are you sure you want to delete this service?" />
        </td>
    @endcanany
</tr>