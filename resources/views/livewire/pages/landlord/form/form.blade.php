<div>
    <x-core::breadcrumb :items="[
        ['label' => __('Forms'), 'route' => 'rakaca.landlord.form.index'],
    ]" :active="$isEdit ? __('Edit Form') : __('Create Form')" />

    <div class="mt-4" x-data="{
            activeTab: 'builder',
            formName: $wire.entangle('name'),
            formSlug: $wire.entangle('slug'),
            actived: $wire.entangle('actived').live,
            fields: $wire.entangle('fields'),
            responseFields: $wire.entangle('response_fields'),
            previewData: {},
            newValidation() {
                return { rule: '', min: null, max: null, value: null, value2: null, message: '' };
            },
            onTypeChange(field) {
                if (['select', 'radio', 'checkboxes'].includes(field.type) && (!field.options || field.options.length === 0)) {
                    field.options = ['Opsi 1', 'Opsi 2'];
                }

                const allowed = ['string', 'textarea'].includes(field.type)
                    ? ['length', 'contains', 'not_contains', 'email', 'url', 'regex']
                    : (field.type === 'number'
                        ? ['length', 'gt', 'gte', 'lt', 'lte', 'eq', 'neq', 'between']
                        : []);

                if (!field.validation) {
                    field.validation = this.newValidation();
                } else if (field.validation.rule && !allowed.includes(field.validation.rule)) {
                    field.validation = this.newValidation();
                }
            },
            initPreview() {
                this.previewData = {};
                (this.fields || []).forEach(field => {
                    this.previewData[field.key] = field.type === 'checkbox'
                        ? false
                        : (field.type === 'checkboxes' ? [] : '');
                });
            },
            maxLength(field) {
                if (field.validation && field.validation.rule === 'length') {
                    return field.validation.max || null;
                }
                if (field.validation && field.validation.rule) {
                    return null;
                }
                return field.max_length || null;
            }
        }">

        <x-core::page-header
            :title="$isEdit ? __('Edit Form') : __('Create Form')" />

        {{-- Tabs --}}
        <div class="mb-3 flex items-center gap-1 overflow-x-auto rounded-lg bg-gray-100 p-1 dark:bg-gray-800">
            <button type="button" @click="activeTab = 'builder'"
                :class="activeTab === 'builder'
                    ? 'bg-white text-gray-900 shadow-sm dark:bg-gray-700 dark:text-white'
                    : 'text-gray-500 hover:text-gray-700 dark:text-gray-400 dark:hover:text-gray-200'"
                class="inline-flex shrink-0 items-center gap-x-2 rounded-md px-3 py-2 text-sm font-medium transition-colors">
                <x-lucide-list class="h-4 w-4" />
                {{ __('Form Fields') }}
            </button>
            <button type="button" @click="activeTab = 'response'"
                :class="activeTab === 'response'
                    ? 'bg-white text-gray-900 shadow-sm dark:bg-gray-700 dark:text-white'
                    : 'text-gray-500 hover:text-gray-700 dark:text-gray-400 dark:hover:text-gray-200'"
                class="inline-flex shrink-0 items-center gap-x-2 rounded-md px-3 py-2 text-sm font-medium transition-colors">
                <x-lucide-clipboard-check class="h-4 w-4" />
                {{ __('Response Schema') }}
            </button>
            <button type="button" @click="activeTab = 'preview'; initPreview()"
                :class="activeTab === 'preview'
                    ? 'bg-white text-gray-900 shadow-sm dark:bg-gray-700 dark:text-white'
                    : 'text-gray-500 hover:text-gray-700 dark:text-gray-400 dark:hover:text-gray-200'"
                class="inline-flex shrink-0 items-center gap-x-2 rounded-md px-3 py-2 text-sm font-medium transition-colors">
                <x-lucide-eye class="h-4 w-4" />
                {{ __('Preview') }}
            </button>
        </div>

        <form wire:submit="save" class="space-y-3">

            @if ($errors->any())
                <div class="rounded-xl border border-rose-200 bg-rose-50 p-4 dark:border-rose-800/40 dark:bg-rose-900/10">
                    <div class="flex gap-2.5">
                        <x-lucide-alert-circle class="mt-0.5 size-4 shrink-0 text-rose-600 dark:text-rose-300" />
                        <div class="min-w-0">
                            <p class="text-sm font-semibold text-rose-800 dark:text-rose-200">{{ __('Periksa kembali formulir.') }}</p>
                            <ul class="mt-1 list-inside list-disc space-y-0.5 text-xs text-rose-700 dark:text-rose-300">
                                @foreach ($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </div>
                    </div>
                </div>
            @endif

            {{-- ==================== BUILDER ==================== --}}
            <div x-show="activeTab === 'builder'" class="space-y-3">

                {{-- Form details --}}
                <div class="rounded-xl border border-gray-200 bg-white p-4 dark:border-gray-700 dark:bg-gray-800 sm:p-5">
                    <h2 class="text-sm font-semibold text-gray-900 dark:text-white">{{ __('Form Details') }}</h2>

                    <div class="mt-3 grid grid-cols-1 gap-3 sm:grid-cols-2">
                        <div>
                            <x-core::label for="name" :value="__('Form Name')" />
                            <x-core::input id="name" type="text" class="mt-1 block w-full" wire:model="name"
                                x-model="formName" required placeholder="{{ __('Contoh: Formulir VPS') }}" />
                            <x-core::input-error for="name" class="mt-2" />
                        </div>

                        <div>
                            <x-core::label for="slug" :value="__('Slug')" />
                            <x-core::input id="slug" type="text" class="mt-1 block w-full" wire:model="slug"
                                x-model="formSlug" x-slug="formName" required placeholder="formulir-vps" />
                            <x-core::input-error for="slug" class="mt-2" />
                        </div>

                        <div>
                            <x-core::label :value="__('Service')" />
                            <div class="mt-1">
                                <x-core::select-dropdown
                                    model="rakaca_service_id"
                                    :items="$serviceOptions"
                                    labelField="label"
                                    valueField="id"
                                    :placeholder="__('Pilih layanan')" />
                            </div>
                            <x-core::input-error for="rakaca_service_id" class="mt-2" />
                        </div>

                        <div>
                            <x-core::label :value="__('Status')" />
                            <label for="form-actived"
                                class="mt-1 flex min-h-[46px] cursor-pointer items-center gap-3 rounded-lg border border-gray-300 px-3 py-2 dark:border-gray-600">
                                <x-core::checkbox id="form-actived" x-model="actived" />
                                <span class="text-sm text-gray-700 dark:text-gray-300">{{ __('Aktif') }}</span>
                            </label>
                            <x-core::input-error for="actived" class="mt-2" />
                        </div>
                    </div>
                </div>

                {{-- Fields --}}
                <div class="rounded-xl border border-gray-200 bg-white dark:border-gray-700 dark:bg-gray-800">
                    <div class="flex items-center justify-between border-b border-gray-200 px-4 py-2.5 dark:border-gray-700">
                        <h2 class="text-sm font-semibold text-gray-900 dark:text-white">{{ __('Form Fields') }}</h2>
                        <button type="button" @click="$wire.addField()"
                            class="inline-flex items-center gap-1.5 rounded-lg px-2.5 py-1.5 text-xs font-medium text-purple-700 hover:bg-purple-50 focus:outline-none focus:ring-2 focus:ring-purple-500/40 dark:text-purple-300 dark:hover:bg-purple-900/20">
                            <x-lucide-plus class="size-3.5" />
                            {{ __('Tambah') }}
                        </button>
                    </div>

                    <div class="space-y-3 p-3 sm:p-4">
                        <p x-show="!fields || fields.length === 0" class="py-6 text-center text-sm text-gray-500 dark:text-gray-400">
                            {{ __('Belum ada field.') }}
                        </p>

                        <div x-sort="$wire.moveField($item, $position)"
                            x-sort:config="{ handle: '.drag-handle' }" class="space-y-3">
                            <template x-for="(field, index) in fields" :key="field.id">
                                @include('rakaca::livewire.pages.landlord.form.section._field-card', [
                                    'duplicateMethod' => 'duplicateField',
                                    'deleteMethod' => 'removeField',
                                    'addOptionMethod' => 'addOption',
                                    'removeOptionMethod' => 'removeOption',
                                    'allowFile' => true,
                                    'allowPreflight' => true,
                                ])
                            </template>
                        </div>
                    </div>
                </div>
            </div>

            {{-- ==================== RESPONSE SCHEMA ==================== --}}
            <div x-show="activeTab === 'response'" x-cloak>
                <div class="rounded-xl border border-gray-200 bg-white dark:border-gray-700 dark:bg-gray-800">
                    <div class="flex items-center justify-between border-b border-gray-200 px-4 py-2.5 dark:border-gray-700">
                        <h2 class="text-sm font-semibold text-gray-900 dark:text-white">{{ __('Response Schema') }}</h2>
                        <button type="button" @click="$wire.addResponseField()"
                            class="inline-flex items-center gap-1.5 rounded-lg px-2.5 py-1.5 text-xs font-medium text-purple-700 hover:bg-purple-50 focus:outline-none focus:ring-2 focus:ring-purple-500/40 dark:text-purple-300 dark:hover:bg-purple-900/20">
                            <x-lucide-plus class="size-3.5" />
                            {{ __('Tambah') }}
                        </button>
                    </div>

                    <div class="space-y-3 p-3 sm:p-4">
                        <p x-show="!responseFields || responseFields.length === 0" class="py-6 text-center text-sm text-gray-500 dark:text-gray-400">
                            {{ __('Belum ada field respons.') }}
                        </p>

                        <div x-sort="$wire.moveResponseField($item, $position)"
                            x-sort:config="{ handle: '.drag-handle' }" class="space-y-3">
                            <template x-for="(field, index) in responseFields" :key="field.id">
                                @include('rakaca::livewire.pages.landlord.form.section._field-card', [
                                    'duplicateMethod' => 'duplicateResponseField',
                                    'deleteMethod' => 'removeResponseField',
                                    'addOptionMethod' => 'addResponseOption',
                                    'removeOptionMethod' => 'removeResponseOption',
                                    'allowFile' => false,
                                    'allowPreflight' => false,
                                ])
                            </template>
                        </div>
                    </div>
                </div>
            </div>

            {{-- ==================== PREVIEW ==================== --}}
            <div x-show="activeTab === 'preview'" x-cloak>
                <div class="rounded-xl border border-gray-200 bg-white p-4 dark:border-gray-700 dark:bg-gray-800 sm:p-5">
                    <div class="mb-3">
                        <h2 class="text-sm font-semibold text-gray-900 dark:text-white">{{ __('Preview') }}</h2>
                    </div>

                    <p x-show="!fields || fields.length === 0" class="py-6 text-center text-sm text-gray-500 dark:text-gray-400">
                        {{ __('Belum ada field untuk dipreview.') }}
                    </p>

                    <div x-show="fields && fields.length > 0" class="space-y-4">
                        <template x-for="(field, index) in fields" :key="'preview-' + field.id">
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
                                    <x-core::input type="text" class="block w-full" x-model="previewData[field.key]"
                                        x-bind:placeholder="field.placeholder || ''" x-bind:maxlength="maxLength(field) || null" />
                                </template>

                                <template x-if="field.type === 'textarea'">
                                    <x-core::textarea rows="3" class="block w-full" x-model="previewData[field.key]"
                                        x-bind:placeholder="field.placeholder || ''" x-bind:maxlength="maxLength(field) || null" />
                                </template>

                                <template x-if="field.type === 'number'">
                                    <x-core::input type="text" inputmode="numeric" class="block w-full" x-model="previewData[field.key]"
                                        x-bind:placeholder="field.placeholder || ''"
                                        x-mask:dynamic="'9'.repeat(maxLength(field) || 30)" />
                                </template>

                                <template x-if="field.type === 'email'">
                                    <x-core::input type="email" class="block w-full" x-model="previewData[field.key]"
                                        x-bind:placeholder="field.placeholder || ''" />
                                </template>

                                <template x-if="field.type === 'date'">
                                    <x-core::input type="date" class="block w-full" x-model="previewData[field.key]" />
                                </template>

                                <template x-if="field.type === 'time'">
                                    <x-core::input type="time" class="block w-full" x-model="previewData[field.key]" />
                                </template>

                                <template x-if="field.type === 'select'">
                                    <select x-model="previewData[field.key]"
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
                                            <input type="radio" :value="option" x-model="previewData[field.key]"
                                                class="size-4 border-gray-300 text-purple-600 focus:ring-2 focus:ring-purple-500 dark:border-gray-600 dark:bg-gray-800" />
                                            <span class="text-sm text-gray-700 dark:text-gray-300" x-text="option"></span>
                                        </label>
                                    </template>
                                </div>

                                <div x-show="field.type === 'checkboxes'" class="space-y-1" role="group">
                                    <template x-for="option in (field.options || [])" :key="'check-' + option">
                                        <label class="flex min-h-[44px] cursor-pointer items-center gap-3 rounded-lg px-1 py-2 transition-colors hover:bg-gray-50 dark:hover:bg-gray-800/60">
                                            <x-core::checkbox x-bind:value="option" x-model="previewData[field.key]" />
                                            <span class="text-sm text-gray-700 dark:text-gray-300" x-text="option"></span>
                                        </label>
                                    </template>
                                </div>

                                <label x-show="field.type === 'checkbox'" class="inline-flex min-h-[44px] cursor-pointer items-center gap-3">
                                    <x-core::checkbox x-model="previewData[field.key]" />
                                    <span class="text-sm text-gray-700 dark:text-gray-300" x-text="field.placeholder || field.label"></span>
                                </label>

                                <template x-if="field.type === 'file'">
                                    <input type="file"
                                        class="block w-full rounded-lg border border-gray-300 bg-white text-sm text-gray-600 file:mr-3 file:rounded-md file:border-0 file:bg-gray-100 file:px-3 file:py-2 file:text-sm file:font-medium dark:border-gray-600 dark:bg-gray-900 dark:text-gray-300 dark:file:bg-gray-700 dark:file:text-gray-200" />
                                </template>
                            </div>
                        </template>
                    </div>
                </div>
            </div>

            {{-- Actions --}}
            <div class="sticky bottom-0 z-10 flex items-center justify-between gap-3 rounded-xl border border-gray-200 bg-white/95 px-4 py-3 shadow-sm backdrop-blur dark:border-gray-700 dark:bg-gray-800/95">
                <x-core::secondary-button link href="{{ route('rakaca.landlord.form.index') }}" label="{{ __('Batal') }}" />
                <x-core::button type="submit" wire:loading.attr="disabled" wire:target="save"
                    label="{{ $isEdit ? __('Perbarui Form') : __('Simpan Form') }}">
                    <x-slot name="icon">
                        <x-lucide-check class="h-4 w-4" />
                    </x-slot>
                </x-core::button>
            </div>
        </form>
    </div>
</div>
