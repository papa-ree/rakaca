@php
    $maxLength = \Paparee\Rakaca\Support\FieldValidation::maxLength($field);
    $type = $field['type'] ?? 'string';
@endphp

<div class="space-y-1.5">
    <x-core::label :for="'items_' . $field['key']" class="text-sm font-medium">
        {{ __($field['label']) }}
        @if(!empty($field['required']))<span class="text-red-500 ml-0.5">*</span>@endif
    </x-core::label>

    @if ($type === 'string')
        <x-core::input
            :id="'items_' . $field['key']"
            type="text"
            class="block w-full rounded-xl py-3"
            wire:model="items.{{ $field['key'] }}"
            :maxlength="$maxLength"
            :placeholder="__($field['placeholder'] ?? '')"
        />

    @elseif ($type === 'textarea')
        <x-core::textarea
            :id="'items_' . $field['key']"
            class="block w-full rounded-xl"
            wire:model="items.{{ $field['key'] }}"
            :maxlength="$maxLength"
            :placeholder="__($field['placeholder'] ?? '')"
            rows="4"
        />

    @elseif ($type === 'number')
        <x-core::input
            :id="'items_' . $field['key']"
            type="text"
            inputmode="numeric"
            class="block w-full rounded-xl py-3"
            wire:model="items.{{ $field['key'] }}"
            x-mask="{{ str_repeat('9', $maxLength ?? 30) }}"
            :placeholder="__($field['placeholder'] ?? '')"
        />

    @elseif ($type === 'email')
        <x-core::input
            :id="'items_' . $field['key']"
            type="email"
            inputmode="email"
            class="block w-full rounded-xl py-3"
            wire:model="items.{{ $field['key'] }}"
            :placeholder="__($field['placeholder'] ?? '')"
        />

    @elseif ($type === 'date')
        <x-core::date-picker
            :model="'items.' . $field['key']"
            :name="'items_' . $field['key']"
            mode="date"
        />

    @elseif ($type === 'select')
        <x-core::select-dropdown
            :model="'items.' . $field['key']"
            :items="collect($field['options'] ?? [])->map(fn ($option) => ['value' => $option, 'label' => $option])->values()->all()"
            labelField="label"
            valueField="value"
            :key-prefix="$field['key'] . '-'"
            :id="'items_' . $field['key']"
            :placeholder="__('Pilih')" />

    @elseif ($type === 'radio')
        <div class="space-y-1" role="radiogroup" aria-label="{{ __($field['label']) }}">
            @foreach($field['options'] ?? [] as $option)
                <label class="flex min-h-[44px] cursor-pointer items-center gap-3 rounded-lg px-1 py-2 transition-colors hover:bg-gray-50 dark:hover:bg-gray-800/60">
                    <input type="radio" value="{{ $option }}" wire:model="items.{{ $field['key'] }}"
                        class="size-4 border-gray-300 text-purple-600 focus:ring-2 focus:ring-purple-500 dark:border-gray-600 dark:bg-gray-800" />
                    <span class="text-sm text-gray-700 dark:text-gray-300">{{ $option }}</span>
                </label>
            @endforeach
        </div>

    @elseif ($type === 'checkboxes')
        <div class="space-y-1" role="group" aria-label="{{ __($field['label']) }}">
            @foreach($field['options'] ?? [] as $option)
                <label class="flex min-h-[44px] cursor-pointer items-center gap-3 rounded-lg px-1 py-2 transition-colors hover:bg-gray-50 dark:hover:bg-gray-800/60">
                    <x-core::checkbox value="{{ $option }}" wire:model="items.{{ $field['key'] }}" />
                    <span class="text-sm text-gray-700 dark:text-gray-300">{{ $option }}</span>
                </label>
            @endforeach
        </div>

    @elseif ($type === 'time')
        <x-core::input
            :id="'items_' . $field['key']"
            type="time"
            class="block w-full rounded-xl py-3"
            wire:model="items.{{ $field['key'] }}"
        />

    @elseif ($type === 'checkbox')
        <label class="flex items-center gap-3 py-2.5 px-1 cursor-pointer min-h-[44px]">
            <x-core::checkbox
                :id="'items_' . $field['key']"
                wire:model="items.{{ $field['key'] }}"
            />
            <span class="text-sm font-medium text-gray-700 dark:text-gray-300">{{ __($field['placeholder'] ?? $field['label']) }}</span>
        </label>

    @elseif ($type === 'file' && $source !== 'srikandi')
        <input
            type="file"
            id="items_{{ $field['key'] }}"
            wire:model="items.{{ $field['key'] }}"
            accept=".pdf,.jpg,.jpeg,.png,.doc,.docx"
            class="block w-full text-sm file:mr-3 file:py-2.5 file:px-4 file:rounded-xl file:border-0 file:text-sm file:font-semibold file:bg-purple-50 file:text-purple-700 dark:file:bg-purple-900/30 dark:file:text-purple-300 hover:file:bg-purple-100 dark:hover:file:bg-purple-900/40 file:cursor-pointer cursor-pointer py-1"
        />
        <p class="text-xs text-gray-500 dark:text-gray-400">{{ __('PDF/JPG/PNG/DOC, max 10MB') }}</p>
    @endif

    @if($maxLength !== null)
        <p class="text-xs text-gray-500 dark:text-gray-400">
            {{ $type === 'number'
                ? __('Maks. :n digit', ['n' => $maxLength])
                : __('Maks. :n karakter', ['n' => $maxLength]) }}
        </p>
    @endif

    <x-core::input-error :for="'items.' . $field['key']" />
    @if ($type === 'checkboxes')
        <x-core::input-error :for="'items.' . $field['key'] . '.*'" />
    @endif
</div>
