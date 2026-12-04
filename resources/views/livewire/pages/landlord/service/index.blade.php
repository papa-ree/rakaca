<div class="space-y-4">
    <x-core::page-header gradient title="Service Management" subtitle="Kelola layanan Rakaca">
        <x-slot name="action">
            @can('service.create')
                <x-core::button link href="{{ route('rakaca.landlord.service.create') }}" label="Add New Service">
                    <x-slot name="icon">
                        <x-lucide-plus class="w-5 h-5" />
                    </x-slot>
                </x-core::button>
            @endcan
        </x-slot>
    </x-core::page-header>

    {{-- Group Management --}}
    <div class="rounded-xl border border-gray-200 bg-white shadow-sm dark:border-gray-700 dark:bg-gray-800">
        <div class="flex flex-col gap-3 border-b border-gray-200 px-5 py-4 sm:flex-row sm:items-center sm:justify-between dark:border-gray-700">
            <div class="flex items-center gap-3">
                <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-gray-100 text-gray-600 dark:bg-gray-700 dark:text-gray-300">
                    <x-lucide-folder-tree class="size-4" />
                </div>
                <div class="min-w-0">
                    <h2 class="text-sm font-semibold text-gray-900 dark:text-white">{{ __('Group Layanan') }}</h2>
                    <p class="mt-0.5 text-xs text-gray-500 dark:text-gray-400">
                        {{ __('Kelompokkan layanan agar pengguna memilih group terlebih dahulu.') }}
                    </p>
                </div>
            </div>

            @can('service.create')
                <x-core::button type="button" wire:click="createGroup" label="{{ __('Tambah Group') }}" class="w-full justify-center sm:w-auto">
                    <x-slot name="icon"><x-lucide-plus class="size-4" /></x-slot>
                </x-core::button>
            @endcan
        </div>

        <div class="p-4 sm:p-5">
            @if($this->groups->isEmpty())
                <div class="flex flex-col items-center justify-center py-6 text-center">
                    <span class="flex size-11 items-center justify-center rounded-full bg-gray-100 text-gray-500 dark:bg-gray-700 dark:text-gray-300">
                        <x-lucide-folder-plus class="size-5" />
                    </span>
                    <p class="mt-3 text-sm font-medium text-gray-700 dark:text-gray-300">{{ __('Belum ada group.') }}</p>
                    <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">{{ __('Layanan tanpa group tetap tampil di portal pengguna.') }}</p>
                </div>
            @else
                <div class="grid grid-cols-1 gap-3 md:grid-cols-2">
                    @foreach($this->groups as $group)
                        @php $groupPalette = \Paparee\Rakaca\Support\ServicePalette::get($group->color); @endphp
                        <div wire:key="group-{{ $group->id }}"
                            class="flex items-start gap-3 rounded-lg border border-gray-200 px-3 py-3 dark:border-gray-700">
                            <span class="flex size-10 shrink-0 items-center justify-center rounded-lg bg-gradient-to-br {{ $groupPalette['icon'] }}">
                                <x-dynamic-component :component="'lucide-' . ($group->icon ?: 'folder')" class="size-5 text-white" />
                            </span>
                            <div class="min-w-0 flex-1">
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="truncate text-sm font-semibold text-gray-900 dark:text-white">{{ $group->name }}</span>
                                    @if(! $group->actived)
                                        <span class="inline-flex items-center rounded-md border border-gray-200 bg-gray-100 px-1.5 py-0.5 text-[10px] font-medium text-gray-600 dark:border-gray-600 dark:bg-gray-700 dark:text-gray-300">
                                            {{ __('Nonaktif') }}
                                        </span>
                                    @endif
                                </div>
                                <p class="mt-0.5 truncate text-xs text-gray-500 dark:text-gray-400">
                                    {{ $group->description ?: $group->slug }}
                                </p>
                                <p class="mt-1 text-[11px] font-medium text-gray-400 dark:text-gray-500">
                                    {{ __(':count layanan', ['count' => $group->services_count]) }}
                                </p>
                            </div>
                            <div class="flex shrink-0 items-center gap-1">
                                @can('service.update')
                                    <button type="button" wire:click="editGroup('{{ $group->id }}')"
                                        class="rounded-lg p-1.5 text-gray-400 transition-colors hover:bg-gray-100 hover:text-gray-600 dark:hover:bg-gray-700 dark:hover:text-gray-200"
                                        title="{{ __('Edit') }}" aria-label="{{ __('Edit group :name', ['name' => $group->name]) }}">
                                        <x-lucide-pencil class="size-4" />
                                    </button>
                                @endcan
                                @can('service.delete')
                                    <button type="button" wire:click="deleteGroup('{{ $group->id }}')"
                                        wire:confirm="{{ __('Yakin ingin menghapus group ini?') }}"
                                        class="rounded-lg p-1.5 text-gray-400 transition-colors hover:bg-rose-50 hover:text-rose-600 dark:hover:bg-rose-900/20 dark:hover:text-rose-400"
                                        title="{{ __('Hapus') }}" aria-label="{{ __('Hapus group :name', ['name' => $group->name]) }}">
                                        <x-lucide-trash-2 class="size-4" />
                                    </button>
                                @endcan
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif

            @if($showGroupForm)
                <form wire:submit="saveGroup"
                    x-data="{ groupName: $wire.entangle('groupName'), groupSlug: $wire.entangle('groupSlug') }"
                    class="mt-4 space-y-3 rounded-xl border border-gray-200 bg-gray-50/60 p-4 dark:border-gray-700 dark:bg-gray-900/30">
                    <h3 class="text-sm font-semibold text-gray-900 dark:text-white">
                        {{ $editingGroupId ? __('Edit Group') : __('Group Baru') }}
                    </h3>

                    <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                        <div>
                            <x-core::label :value="__('Nama Group')" />
                            <x-core::input type="text" class="mt-1 block w-full" wire:model="groupName"
                                x-model="groupName" x-on:input="$nextTick(() => groupSlug = $refs.groupSlugField.value)"
                                required placeholder="{{ __('Contoh: Layanan Infrastruktur') }}" />
                            <x-core::input-error for="groupName" class="mt-1" />
                        </div>
                        <div>
                            <x-core::label :value="__('Slug')" />
                            <x-core::input type="text" class="mt-1 block w-full" wire:model="groupSlug"
                                x-model="groupSlug" x-ref="groupSlugField" x-slug.lazy="groupName"
                                required placeholder="layanan-infrastruktur" />
                            <x-core::input-error for="groupSlug" class="mt-1" />
                        </div>
                        <div>
                            <x-core::label :value="__('Icon (Lucide)')" />
                            <x-core::input type="text" class="mt-1 block w-full" wire:model="groupIcon"
                                placeholder="folder, server, wifi" />
                            <x-core::input-error for="groupIcon" class="mt-1" />
                        </div>
                        <div>
                            <x-core::label :value="__('Warna')" />
                            <div class="mt-2 flex flex-wrap gap-2">
                                @foreach($palette as $tone => $style)
                                    <button type="button" wire:click="$set('groupColor', '{{ $tone }}')"
                                        title="{{ $style['label'] }}" aria-label="{{ $style['label'] }}"
                                        @class([
                                            'flex h-7 w-7 items-center justify-center rounded-full ring-offset-2 ring-offset-white transition dark:ring-offset-gray-900',
                                            $style['swatch'],
                                            'ring-2 ring-gray-900 dark:ring-white' => $groupColor === $tone,
                                            'ring-1 ring-black/5 hover:ring-gray-400 dark:ring-white/10' => $groupColor !== $tone,
                                        ])>
                                        @if($groupColor === $tone)
                                            <x-lucide-check class="size-3.5 text-white" />
                                        @endif
                                    </button>
                                @endforeach
                            </div>
                            <x-core::input-error for="groupColor" class="mt-1" />
                        </div>
                    </div>

                    <div>
                        <x-core::label :value="__('Deskripsi')" />
                        <x-core::textarea class="mt-1 block w-full" wire:model="groupDescription" rows="2"
                            placeholder="{{ __('Ringkasan singkat group ini.') }}" />
                        <x-core::input-error for="groupDescription" class="mt-1" />
                    </div>

                    <label class="flex cursor-pointer items-center gap-3">
                        <x-core::checkbox wire:model="groupActived" />
                        <span class="text-sm text-gray-700 dark:text-gray-300">{{ __('Aktifkan group di portal pengguna') }}</span>
                    </label>

                    <div class="flex items-center justify-end gap-2 border-t border-gray-200 pt-3 dark:border-gray-700">
                        <x-core::secondary-button type="button" wire:click="cancelGroup" label="{{ __('Batal') }}" />
                        <x-core::button type="submit" spinner="saveGroup" label="{{ $editingGroupId ? __('Perbarui Group') : __('Simpan Group') }}">
                            <x-slot name="icon"><x-lucide-check class="size-4" /></x-slot>
                        </x-core::button>
                    </div>
                </form>
            @endif
        </div>
    </div>

    <livewire:core-shared-components::data-table
        model="Paparee\Rakaca\Models\RakacaService"
        rowView="rakaca::livewire.pages.landlord.service.section.service-row"
        :columns="[
            [
                'key'      => 'name',
                'label'    => __('Service Name'),
                'sortable' => true,
            ],
            [
                'key'      => 'group',
                'label'    => __('Group'),
                'sortable' => false,
            ],
            [
                'key'      => 'slug',
                'label'    => __('Slug'),
                'sortable' => true,
            ],
            [
                'key'      => 'description',
                'label'    => __('Description'),
                'sortable' => false,
            ],
            [
                'key'      => 'forms_count',
                'label'    => __('Form'),
                'sortable' => false,
            ],
            [
                'key'      => 'sla_days',
                'label'    => __('SLA'),
                'sortable' => false,
            ],
            [
                'key'      => 'actived',
                'label'    => __('Status'),
                'sortable' => true,
            ],
            [
                'key'      => 'actions',
                'label'    => '',
                'sortable' => false,
            ],
        ]"
        :searchable="['name', 'slug', 'description']"
        sortField="name"
        sortDirection="asc"
        :perPage="20"
    />
</div>
