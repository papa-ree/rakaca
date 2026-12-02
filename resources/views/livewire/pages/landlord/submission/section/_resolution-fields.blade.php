{{--
    Partial: _resolution-fields.blade.php
    Di-include langsung di detail.blade.php agar wire:model terikat ke parent component (Detail).
    Variables:
        $schema  - array response_form_schema dari form
        (wire:model mengacu ke `resolution.*` milik parent Detail)
--}}
@if(empty($schema))
    <p class="text-sm text-gray-500 dark:text-gray-400">{{ __('Tidak ada skema hasil layanan. Isi hasil di bawah ini.') }}</p>
    <div class="space-y-1.5">
        <x-core::label for="resolution_manual" :value="__('Hasil Layanan')" class="text-sm font-medium" />
        <x-core::textarea
            id="resolution_manual"
            rows="4"
            wire:model="resolution.manual_result"
            :placeholder="__('Isi hasil layanan...')" />
        <x-core::input-error for="resolution.manual_result" />
    </div>
@else
    @foreach ($schema as $field)
        @php $fieldKey = $field['key'] ?? ''; @endphp
        @if(!$fieldKey) @continue @endif
        @if (($field['type'] ?? 'string') === 'information')
            <div class="flex items-start gap-2.5 rounded-xl border border-indigo-200 bg-indigo-50/60 p-3 dark:border-indigo-800/40 dark:bg-indigo-900/10">
                <x-lucide-info class="mt-0.5 size-4 shrink-0 text-indigo-600 dark:text-indigo-300" />
                <div class="min-w-0">
                    <p class="text-sm font-semibold leading-relaxed text-indigo-900 dark:text-indigo-200">{{ __($field['label'] ?? $fieldKey) }}</p>
                    @if(!empty($field['placeholder']))
                        <p class="mt-0.5 text-xs leading-relaxed text-indigo-900/80 dark:text-indigo-200/80">{{ __($field['placeholder']) }}</p>
                    @endif
                </div>
            </div>
            @continue
        @endif
        <div class="space-y-1.5">
            <x-core::label for="res_{{ $fieldKey }}" class="text-sm font-medium">
                {{ __($field['label'] ?? $fieldKey) }}
                @if(!empty($field['required']))<span class="text-red-500 ml-0.5">*</span>@endif
            </x-core::label>

            @if (($field['type'] ?? 'string') === 'textarea')
                <x-core::textarea
                    id="res_{{ $fieldKey }}"
                    rows="3"
                    wire:model="resolution.{{ $fieldKey }}" />

            @elseif (($field['type'] ?? 'string') === 'number')
                <x-core::input
                    id="res_{{ $fieldKey }}"
                    type="number"
                    inputmode="numeric"
                    wire:model="resolution.{{ $fieldKey }}" />

            @elseif (($field['type'] ?? 'string') === 'email')
                <x-core::input
                    id="res_{{ $fieldKey }}"
                    type="email"
                    inputmode="email"
                    wire:model="resolution.{{ $fieldKey }}" />

            @elseif (($field['type'] ?? 'string') === 'date')
                <x-core::input
                    id="res_{{ $fieldKey }}"
                    type="date"
                    wire:model="resolution.{{ $fieldKey }}" />

            @elseif (($field['type'] ?? 'string') === 'select')
                <select
                    id="res_{{ $fieldKey }}"
                    wire:model="resolution.{{ $fieldKey }}"
                    class="block w-full rounded-xl border-gray-300 dark:border-gray-600 dark:bg-gray-800 dark:text-white bg-white text-gray-900 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:border-transparent py-2.5 px-3 text-sm transition-all duration-200">
                    <option value="">-- {{ __('Pilih') }} --</option>
                    @if(!empty($field['options']))
                        @foreach($field['options'] as $option)
                            <option value="{{ $option }}">{{ $option }}</option>
                        @endforeach
                    @endif
                </select>

            @elseif (($field['type'] ?? 'string') === 'checkbox')
                <label class="flex items-center gap-3 py-2 px-1 cursor-pointer">
                    <x-core::checkbox
                        id="res_{{ $fieldKey }}"
                        wire:model="resolution.{{ $fieldKey }}" />
                    <span class="text-sm font-medium text-gray-700 dark:text-gray-300">
                        {{ __($field['placeholder'] ?? $field['label'] ?? $fieldKey) }}
                    </span>
                </label>

            @else
                <x-core::input
                    id="res_{{ $fieldKey }}"
                    type="text"
                    wire:model="resolution.{{ $fieldKey }}"
                    :placeholder="__($field['placeholder'] ?? '')" />
            @endif

            <x-core::input-error for="resolution.{{ $fieldKey }}" />
        </div>
    @endforeach
@endif
