<template x-for="(field, index) in {{ $source }}" :key="'preview-' + field.id">
    <div>
        <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-300"
            x-show="field.type !== 'information'">
            <span x-text="field.label || '{{ __('Field') }}'"></span>
            <span x-show="field.required" class="text-red-500">*</span>
        </label>

        <div x-show="field.type === 'information'"
            class="flex items-start gap-2.5 rounded-lg border border-gray-200 bg-gray-50 p-3 dark:border-gray-700 dark:bg-gray-900/40">
            <x-lucide-info class="mt-0.5 h-4 w-4 shrink-0 text-gray-500 dark:text-gray-400" />
            <div class="min-w-0">
                <p class="text-sm font-semibold text-gray-900 dark:text-white" x-text="field.label || '{{ __('Informasi') }}'"></p>
                <p x-show="field.placeholder" class="mt-0.5 text-xs text-gray-600 dark:text-gray-400" x-text="field.placeholder"></p>
            </div>
        </div>

        <template x-if="field.type === 'string'">
            <x-core::input type="text" class="block w-full" x-model="{{ $data }}[field.key]"
                x-bind:placeholder="field.placeholder || ''" x-bind:maxlength="maxLength(field) || null" />
        </template>

        <template x-if="field.type === 'textarea'">
            <x-core::textarea rows="3" class="block w-full" x-model="{{ $data }}[field.key]"
                x-bind:placeholder="field.placeholder || ''" x-bind:maxlength="maxLength(field) || null" />
        </template>

        <template x-if="field.type === 'number'">
            <x-core::input type="text" inputmode="numeric" class="block w-full" x-model="{{ $data }}[field.key]"
                x-bind:placeholder="field.placeholder || ''"
                x-mask:dynamic="'9'.repeat(maxLength(field) || 30)" />
        </template>

        <template x-if="field.type === 'email'">
            <x-core::input type="email" class="block w-full" x-model="{{ $data }}[field.key]"
                x-bind:placeholder="field.placeholder || ''" />
        </template>

        <template x-if="field.type === 'date'">
            <x-core::input type="date" class="block w-full" x-model="{{ $data }}[field.key]" />
        </template>

        <template x-if="field.type === 'time'">
            <x-core::input type="time" class="block w-full" x-model="{{ $data }}[field.key]" />
        </template>

        <template x-if="field.type === 'select'">
            <select x-model="{{ $data }}[field.key]"
                class="block w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm text-gray-900 focus:border-purple-500 focus:outline-none focus:ring-2 focus:ring-purple-500/20 dark:border-gray-600 dark:bg-gray-900 dark:text-white">
                <option value="">{{ __('-- Pilih --') }}</option>
                <template x-for="option in (field.options || [])" :key="option">
                    <option :value="option" x-text="option"></option>
                </template>
            </select>
        </template>

        <div x-show="field.type === 'radio'" class="space-y-1" role="radiogroup">
            <template x-for="option in (field.options || [])" :key="'radio-' + option">
                <label class="flex min-h-[44px] cursor-pointer items-center gap-3 rounded-lg px-1 py-2 transition-colors hover:bg-gray-50 dark:hover:bg-gray-800/60">
                    <input type="radio" :value="option" x-model="{{ $data }}[field.key]"
                        class="size-4 border-gray-300 text-purple-600 focus:ring-2 focus:ring-purple-500 dark:border-gray-600 dark:bg-gray-800" />
                    <span class="text-sm text-gray-700 dark:text-gray-300" x-text="option"></span>
                </label>
            </template>
        </div>

        <div x-show="field.type === 'checkboxes'" class="space-y-1" role="group">
            <template x-for="option in (field.options || [])" :key="'check-' + option">
                <label class="flex min-h-[44px] cursor-pointer items-center gap-3 rounded-lg px-1 py-2 transition-colors hover:bg-gray-50 dark:hover:bg-gray-800/60">
                    <x-core::checkbox x-bind:value="option" x-model="{{ $data }}[field.key]" />
                    <span class="text-sm text-gray-700 dark:text-gray-300" x-text="option"></span>
                </label>
            </template>
        </div>

        <label x-show="field.type === 'checkbox'" class="inline-flex min-h-[44px] cursor-pointer items-center gap-3">
            <x-core::checkbox x-model="{{ $data }}[field.key]" />
            <span class="text-sm text-gray-700 dark:text-gray-300" x-text="field.placeholder || field.label"></span>
        </label>

        <template x-if="field.type === 'file'">
            <input type="file"
                class="block w-full rounded-lg border border-gray-300 bg-white text-sm text-gray-600 file:mr-3 file:rounded-md file:border-0 file:bg-gray-100 file:px-3 file:py-2 file:text-sm file:font-medium dark:border-gray-600 dark:bg-gray-900 dark:text-gray-300 dark:file:bg-gray-700 dark:file:text-gray-200" />
        </template>
    </div>
</template>
