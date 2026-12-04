<div>
    <x-core::breadcrumb :items="[
        ['label' => __('Services'), 'route' => 'rakaca.landlord.service.index'],
    ]"    :active="$isEdit ? __('Edit Service') : __('Create Service')" />

    <div class="mt-6" x-data="{
            serviceName: $wire.entangle('name'),
            serviceSlug: $wire.entangle('slug'),
            serviceIcon: $wire.entangle('icon'),
            actived: $wire.entangle('actived').live
        }">
        <div class="flex flex-col lg:flex-row gap-6">

            {{-- Form Main --}}
            <div
                class="flex-1 min-w-0 bg-white dark:bg-slate-900 rounded-2xl border border-gray-100 dark:border-slate-800 shadow-xl overflow-hidden">
                <form wire:submit="save" class="p-8 space-y-6">

                    {{-- Section: Basic Info --}}
                    <div>
                        <div class="flex items-center gap-3 mb-4">
                            <div class="p-2 bg-indigo-50 dark:bg-indigo-900/20 rounded-lg">
                                <x-lucide-info class="w-5 h-5 text-indigo-600 dark:text-indigo-400" />
                            </div>
                            <div>
                                <h4 class="text-sm font-bold text-gray-900 dark:text-white">
                                    {{ __('Basic Information') }}</h4>
                                <p class="text-[10px] text-gray-500 dark:text-gray-500 uppercase tracking-wider">
                                    {{ __('Core service identity and naming') }}
                                </p>
                            </div>
                        </div>

                        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                            {{-- Name --}}
                            <div>
                                <x-core::label for="name" :value="__('Service Name')" />
                                <x-core::input id="name" type="text" class="block w-full mt-1" wire:model="name"
                                    x-model="serviceName" x-on:input="$nextTick(() => serviceSlug = $refs.slugField.value)"
                                    required placeholder="e.g. Internet Desa" />
                                <x-core::input-error for="name" class="mt-2" />
                            </div>

                            {{-- Slug --}}
                            <div>
                                <x-core::label for="slug" :value="__('Slug')" />
                                <x-core::input id="slug" type="text" class="block w-full mt-1" wire:model="slug"
                                    x-model="serviceSlug" x-ref="slugField" x-slug.lazy="serviceName" required placeholder="internet-desa" />
                                <p class="mt-1 text-[10px] text-gray-500 dark:text-gray-500 uppercase tracking-wider">
                                    {{ $isEdit ? __('Unique identifier for the service') : __('Auto-generated from service name') }}
                                </p>
                                <x-core::input-error for="slug" class="mt-2" />
                            </div>
                        </div>
                    </div>

                    {{-- Section: Description --}}
                    <div>
                        <div class="flex items-center gap-3 mb-4">
                            <div class="p-2 bg-purple-50 dark:bg-purple-900/20 rounded-lg">
                                <x-lucide-file-text class="w-5 h-5 text-purple-600 dark:text-purple-400" />
                            </div>
                            <div>
                                <h4 class="text-sm font-bold text-gray-900 dark:text-white">{{ __('Description') }}</h4>
                                <p class="text-[10px] text-gray-500 dark:text-gray-500 uppercase tracking-wider">
                                    {{ __('Brief explanation of what this service provides') }}
                                </p>
                            </div>
                        </div>

                        <div>
                            <x-core::textarea wire:model="description" :label="__('Service Description')" rows="2"
                                placeholder="e.g. Layanan internet desa untuk meningkatkan konektivitas masyarakat..." />
                            <x-core::input-error for="description" class="mt-2" />
                        </div>

                        <div class="mt-6">
                            <x-core::label :value="__('Group Layanan')" />
                            <div class="mt-1">
                                <x-core::select-dropdown
                                    model="rakaca_service_group_id"
                                    :items="$groups"
                                    labelField="label"
                                    valueField="id"
                                    :placeholder="__('Tanpa group')" />
                            </div>
                            <p class="mt-1 text-[10px] text-gray-500 dark:text-gray-500 uppercase tracking-wider">
                                {{ __('Opsional. Layanan tanpa group tetap tampil langsung di portal pengguna.') }}
                            </p>
                            <x-core::input-error for="rakaca_service_group_id" class="mt-2" />
                        </div>

                        <div class="mt-6">
                            <x-core::label for="sla_days" :value="__('SLA (hari kerja)')" />
                            <x-core::input id="sla_days" type="number" min="1" max="365" step="1"
                                class="block w-full mt-1" wire:model="sla_days"
                                placeholder="e.g. 3" />
                            <p class="mt-1 text-[10px] text-gray-500 dark:text-gray-500 uppercase tracking-wider">
                                {{ __('Kosongkan bila layanan tanpa SLA. Dihitung dari berkas final hingga selesai, Senin–Jumat 07.30–15.45.') }}
                            </p>
                            <x-core::input-error for="sla_days" class="mt-2" />
                        </div>
                    </div>

                    {{-- Section: Visual Identity --}}
                    <div>
                        <div class="flex items-center gap-3 mb-4">
                            <div class="p-2 bg-amber-50 dark:bg-amber-900/20 rounded-lg">
                                <x-lucide-palette class="w-5 h-5 text-amber-600 dark:text-amber-400" />
                            </div>
                            <div>
                                <h4 class="text-sm font-bold text-gray-900 dark:text-white">{{ __('Visual Identity') }}
                                </h4>
                                <p class="text-[10px] text-gray-500 dark:text-gray-500 uppercase tracking-wider">
                                    {{ __('Icon and display settings') }}
                                </p>
                            </div>
                        </div>

                        {{-- Icon --}}
                        <div>
                            <x-core::label for="icon" :value="__('Icon (Lucide Name)')" />
                            <div class="flex gap-x-4 items-center mt-1">
                                <div class="relative grow">
                                    <x-core::input id="icon" type="text" class="block w-full" wire:model.live="icon"
                                        x-model="serviceIcon" placeholder="e.g. globe, activity, users" />
                                </div>
                                <div
                                    class="shrink-0 w-12 h-12 rounded-xl bg-linear-to-br {{ \Paparee\Rakaca\Support\ServicePalette::get($color)['icon'] }} flex items-center justify-center shadow-sm">
                                    <span class="text-white">
                                        <template x-if="serviceIcon">
                                            <x-dynamic-component component="lucide-help-circle"
                                                x-bind:is="'x-lucide-' + serviceIcon.replace('lucide-', '')"
                                                class="w-6 h-6" />
                                        </template>
                                        <template x-if="!serviceIcon">
                                            <x-lucide-help-circle class="w-6 h-6 text-slate-400" />
                                        </template>
                                    </span>
                                </div>
                            </div>
                            <x-core::input-error for="icon" class="mt-2" />
                        </div>

                        {{-- Color --}}
                        <div class="mt-4">
                            <x-core::label :value="__('Service Color')" />
                            <div class="flex flex-wrap gap-2 mt-2">
                                @foreach($palette as $tone => $style)
                                    <button type="button" wire:click="$set('color', '{{ $tone }}')"
                                        title="{{ $style['label'] }}" aria-label="{{ $style['label'] }}"
                                        @class([
                                            'flex h-8 w-8 items-center justify-center rounded-full ring-offset-2 ring-offset-white transition dark:ring-offset-slate-900',
                                            $style['swatch'],
                                            'ring-2 ring-slate-900 dark:ring-white' => $color === $tone,
                                            'ring-1 ring-black/5 hover:ring-slate-400 dark:ring-white/10' => $color !== $tone,
                                        ])>
                                        @if($color === $tone)
                                            <x-lucide-check class="w-4 h-4 text-white" />
                                        @endif
                                    </button>
                                @endforeach
                            </div>
                            <p class="mt-2 text-xs text-gray-500 dark:text-gray-400">
                                {{ __('Warna dipakai pada card layanan di portal pengguna.') }}
                            </p>
                            <x-core::input-error for="color" class="mt-2" />
                        </div>
                    </div>

                    {{-- Section: Status --}}
                    <div>
                        <div
                            class="flex items-center justify-between p-4 bg-slate-50 dark:bg-slate-800/30 rounded-xl border border-slate-100 dark:border-slate-800">
                            <div class="flex items-center gap-3">
                                <div class="p-2 bg-emerald-50 dark:bg-emerald-900/20 rounded-lg">
                                    <x-lucide-toggle-right class="w-5 h-5 text-emerald-600 dark:text-emerald-400" />
                                </div>
                                <div>
                                    <label for="service-active-toggle"
                                        class="text-sm font-bold text-gray-900 dark:text-white cursor-pointer">
                                        {{ __('Enable Service') }}
                                    </label>
                                    <p class="text-[10px] text-gray-500 dark:text-gray-500 uppercase tracking-wider">
                                        {{ __('Show this service in the customer portal') }}
                                    </p>
                                </div>
                            </div>
                            <label for="service-active-toggle" class="relative inline-block w-12 h-6 cursor-pointer">
                                <input type="checkbox" id="service-active-toggle" x-model="actived"
                                    class="peer sr-only">
                                <span
                                    class="absolute inset-0 bg-gray-300 dark:bg-slate-700 rounded-full transition-colors duration-300 peer-checked:bg-emerald-500"></span>
                                <span
                                    class="absolute top-0.5 left-0.5 w-5 h-5 bg-white rounded-full shadow-sm transition-transform duration-300 peer-checked:translate-x-6"></span>
                            </label>
                        </div>
                        <x-core::input-error for="actived" class="mt-2" />
                    </div>

                    {{-- Actions --}}
                    <div class="flex items-center justify-between pt-6 border-t border-gray-100 dark:border-slate-800">
                        <x-core::secondary-button link href="{{ route('rakaca.landlord.service.index') }}"
                            label="{{ __('Cancel') }}" />

                        <x-core::button type="submit" spinner="save"
                            label="{{ $isEdit ? __('Update Service') : __('Create Service') }}">
                            <x-slot name="icon">
                                @if ($isEdit)
                                    <x-lucide-check class="w-4 h-4" />
                                @else
                                    <x-lucide-plus class="w-4 h-4" />
                                @endif
                            </x-slot>
                        </x-core::button>
                    </div>
                </form>
            </div>

            {{-- Sidebar --}}
            <div class="w-full lg:w-80 shrink-0">
                <div
                    class="bg-linear-to-b from-indigo-50/80 to-purple-50/80 dark:from-indigo-900/15 dark:to-purple-900/15 rounded-2xl border border-indigo-100 dark:border-indigo-800/30 shadow-xl overflow-hidden lg:sticky lg:top-6">

                    {{-- Sidebar Header --}}
                    <div class="p-6 border-b border-indigo-100/60 dark:border-indigo-800/20">
                        <div class="flex items-center gap-3">
                            <div
                                class="p-2.5 bg-linear-to-br from-indigo-500 to-purple-600 rounded-xl shadow-lg shadow-indigo-500/25">
                                @if ($isEdit)
                                    <x-lucide-settings class="w-5 h-5 text-white" />
                                @else
                                    <x-lucide-plus-circle class="w-5 h-5 text-white" />
                                @endif
                            </div>
                            <div>
                                <h3 class="text-base font-bold text-gray-900 dark:text-white">
                                    {{ $isEdit ? __('Edit Service') : __('New Service') }}
                                </h3>
                                <p
                                    class="text-[10px] text-indigo-600 dark:text-indigo-400 uppercase tracking-wider font-medium">
                                    {{ $isEdit ? __('Updating existing') : __('Creating new') }}
                                </p>
                            </div>
                        </div>
                    </div>

                    {{-- Sidebar Body --}}
                    <div class="p-6 space-y-5">
                        {{-- Description --}}
                        <div>
                            <h4 class="text-xs font-bold text-gray-900 dark:text-white uppercase tracking-wider mb-1">
                                {{ $isEdit ? __('About Edit') : __('About Create') }}
                            </h4>
                            <p class="text-sm text-gray-600 dark:text-gray-400 leading-relaxed">
                                {{ $isEdit
    ? __('Update the service information and settings. Changes will be reflected immediately in the customer portal.')
    : __('Define the technical details and visual identifier for the new Rakaca service. Fill in all required fields to activate the service.') }}
                            </p>
                        </div>

                        {{-- Quick Tips --}}
                        <div>
                            <h4 class="text-xs font-bold text-gray-900 dark:text-white uppercase tracking-wider mb-3">
                                {{ __('Quick Tips') }}
                            </h4>
                            <ul class="space-y-2.5">
                                <li class="flex items-start gap-2.5">
                                    <div class="shrink-0 mt-0.5 w-1.5 h-1.5 rounded-full bg-indigo-500"></div>
                                    <span class="text-sm text-gray-600 dark:text-gray-400">
                                        {{ __('Use Lucide icon names (e.g. globe, users)') }}
                                    </span>
                                </li>
                                <li class="flex items-start gap-2.5">
                                    <div class="shrink-0 mt-0.5 w-1.5 h-1.5 rounded-full bg-purple-500"></div>
                                    <span class="text-sm text-gray-600 dark:text-gray-400">
                                        {{ __('Slug is auto-generated from the name') }}
                                    </span>
                                </li>
                                <li class="flex items-start gap-2.5">
                                    <div class="shrink-0 mt-0.5 w-1.5 h-1.5 rounded-full bg-emerald-500"></div>
                                    <span class="text-sm text-gray-600 dark:text-gray-400">
                                        {{ __('Toggle status to show/hide in portal') }}
                                    </span>
                                </li>
                            </ul>
                        </div>
                    </div>

                    {{-- Sidebar Footer --}}
                    <div class="px-6 py-4 border-t border-indigo-100/60 dark:border-indigo-800/20">
                        <div class="flex items-center gap-2">
                            <div
                                class="shrink-0 w-8 h-8 rounded-lg bg-indigo-100 dark:bg-indigo-900/30 flex items-center justify-center">
                                <x-lucide-shield-check class="w-4 h-4 text-indigo-600 dark:text-indigo-400" />
                            </div>
                            <p class="text-xs text-gray-500 dark:text-gray-500">
                                {{ __('Requires :permission permission', ['permission' => $isEdit ? 'service.update' : 'service.create']) }}
                            </p>
                        </div>
                    </div>
                </div>
            </div>

        </div>
    </div>
</div>