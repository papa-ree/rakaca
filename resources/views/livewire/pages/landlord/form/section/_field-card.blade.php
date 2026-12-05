{{--
    Satu kartu field untuk builder form (dipakai tab Pertanyaan dan Schema Hasil).
    Variabel: $duplicateMethod, $deleteMethod, $addOptionMethod, $removeOptionMethod
    Data field berasal dari Alpine x-for (bukan variabel Blade).
--}}
<div x-sort:item="field.id"
    class="rounded-xl border border-gray-200 bg-white shadow-sm transition-shadow focus-within:border-purple-300 focus-within:ring-2 focus-within:ring-purple-500/10 dark:border-gray-700 dark:bg-gray-800">
    <div class="flex flex-wrap items-center gap-2 border-b border-gray-200 px-3 py-1.5 dark:border-gray-700">
        <button type="button" class="drag-handle cursor-grab rounded-md p-1 text-gray-400 hover:bg-gray-100 hover:text-gray-600 focus:outline-none focus:ring-2 focus:ring-purple-500/40 dark:hover:bg-gray-700 dark:hover:text-gray-200"
            aria-label="{{ __('Geser untuk mengurutkan') }}">
            <x-lucide-grip-vertical class="size-4" />
        </button>
        <span class="text-xs font-medium text-gray-400 dark:text-gray-500" x-text="index + 1"></span>

        <div class="ml-auto flex items-center gap-1">
            <select x-model="field.type" x-on:change="onTypeChange(field)"
                aria-label="{{ __('Tipe field') }}"
                class="rounded-lg border border-gray-300 bg-white px-2 py-1 text-xs text-gray-700 focus:border-purple-500 focus:outline-none focus:ring-2 focus:ring-purple-500/20 dark:border-gray-600 dark:bg-gray-900 dark:text-gray-200">
                <option value="string">{{ __('Jawaban singkat') }}</option>
                <option value="textarea">{{ __('Paragraf') }}</option>
                <option value="radio">{{ __('Pilihan ganda') }}</option>
                <option value="checkboxes">{{ __('Kotak centang') }}</option>
                <option value="select">{{ __('Dropdown') }}</option>
                <option value="number">{{ __('Angka') }}</option>
                <option value="email">{{ __('Email') }}</option>
                <option value="date">{{ __('Tanggal') }}</option>
                <option value="time">{{ __('Waktu') }}</option>
                @if ($allowFile ?? false)
                    <option value="file">{{ __('Unggah berkas') }}</option>
                @endif
                <option value="checkbox">{{ __('Centang persetujuan') }}</option>
                <option value="information">{{ __('Teks informasi') }}</option>
            </select>

            <button type="button" x-on:click="$wire.{{ $duplicateMethod }}(index)"
                class="rounded-md p-1.5 text-gray-400 hover:bg-gray-100 hover:text-gray-700 focus:outline-none focus:ring-2 focus:ring-purple-500/40 dark:hover:bg-gray-700 dark:hover:text-gray-200"
                aria-label="{{ __('Duplikat pertanyaan') }}" title="{{ __('Duplikat') }}">
                <x-lucide-copy class="size-4" />
            </button>
            <button type="button" x-on:click="$wire.{{ $deleteMethod }}(index)"
                class="rounded-md p-1.5 text-gray-400 hover:bg-rose-50 hover:text-rose-600 focus:outline-none focus:ring-2 focus:ring-rose-500/40 dark:hover:bg-rose-900/20 dark:hover:text-rose-300"
                aria-label="{{ __('Hapus pertanyaan') }}" title="{{ __('Hapus') }}">
                <x-lucide-trash-2 class="size-4" />
            </button>
        </div>
    </div>

    <div class="space-y-2.5 p-3">
        <x-core::input type="text" class="block w-full text-base font-medium" x-model="field.label"
            x-on:input="field.key = $event.target.value.toLowerCase().replace(/[^a-z0-9]+/g, '_').replace(/^_|_$/g, '')"
            placeholder="{{ __('Pertanyaan tanpa judul') }}" />

        {{-- Teks informasi --}}
        <div x-show="field.type === 'information'">
            <x-core::textarea rows="2" class="block w-full" x-model="field.placeholder"
                aria-label="{{ __('Teks informasi') }}"
                placeholder="{{ __('Contoh: Bawa berkas asli saat pengambilan.') }}" />
        </div>

        {{-- Opsi pilihan --}}
        <div x-show="['select', 'radio', 'checkboxes'].includes(field.type)" class="space-y-2">
            <template x-for="(option, optionIndex) in (field.options || [])" :key="optionIndex">
                <div class="flex items-center gap-2">
                    <span class="size-4 shrink-0 border-2 border-gray-300 dark:border-gray-600"
                        x-bind:class="field.type === 'radio' ? 'rounded-full' : 'rounded'"></span>
                    <x-core::input type="text" class="block w-full" x-model="field.options[optionIndex]"
                        placeholder="{{ __('Opsi') }}" />
                    <button type="button" x-on:click="$wire.{{ $removeOptionMethod }}(index, optionIndex)"
                        class="shrink-0 rounded-md p-1.5 text-gray-400 hover:bg-rose-50 hover:text-rose-600 focus:outline-none focus:ring-2 focus:ring-rose-500/40 dark:hover:bg-rose-900/20 dark:hover:text-rose-300"
                        aria-label="{{ __('Hapus opsi') }}">
                        <x-lucide-x class="size-4" />
                    </button>
                </div>
            </template>

            <div class="flex flex-wrap items-center gap-3">
                <button type="button" x-on:click="$wire.{{ $addOptionMethod }}(index)"
                    class="inline-flex items-center gap-1.5 rounded-md px-2 py-1 text-xs font-medium text-purple-700 hover:bg-purple-50 focus:outline-none focus:ring-2 focus:ring-purple-500/40 dark:text-purple-300 dark:hover:bg-purple-900/20">
                    <x-lucide-plus class="size-3.5" />
                    {{ __('Tambah opsi') }}
                </button>
            </div>
        </div>

        {{-- Placeholder untuk input teks/centang --}}
        <div x-show="['string', 'textarea', 'number', 'email', 'checkbox'].includes(field.type)">
            <x-core::input type="text" class="block w-full" x-model="field.placeholder"
                aria-label="{{ __('Teks bantuan') }}"
                x-bind:placeholder="field.type === 'checkbox' ? '{{ __('Saya menyetujui ketentuan') }}' : '{{ __('Contoh: Masukkan nama lengkap') }}'" />
        </div>

        <details class="rounded-lg border border-gray-200 dark:border-gray-700">
            <summary class="cursor-pointer select-none px-3 py-2 text-xs font-medium text-gray-600 dark:text-gray-300">
                {{ __('Pengaturan lanjutan') }}
            </summary>
            <div class="grid grid-cols-1 gap-3 border-t border-gray-200 px-3 py-3 dark:border-gray-700 sm:grid-cols-2">
                <div class="space-y-1.5">
                    <x-core::label :value="__('Kunci data')" />
                    <x-core::input type="text" class="block w-full" x-model="field.key" placeholder="nama_lengkap" />
                </div>

                @if ($allowPreflight ?? false)
                    @php
                        $endpointOptions = $preflightEndpoints ?? [];
                    @endphp
                    <div class="space-y-1.5" x-show="['string', 'email'].includes(field.type)">
                        <x-core::label :value="__('Pemeriksaan Nawasara')" />
                        <select x-model="field.preflight_endpoint_id"
                            aria-label="{{ __('Endpoint pemeriksaan') }}"
                            class="block w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm text-gray-700 focus:border-purple-500 focus:outline-none focus:ring-2 focus:ring-purple-500/20 dark:border-gray-600 dark:bg-gray-900 dark:text-gray-200">
                            <option value="">{{ __('Tanpa pemeriksaan') }}</option>
                            @foreach ($endpointOptions as $endpoint)
                                <option value="{{ $endpoint['id'] }}">{{ $endpoint['label'] }}</option>
                            @endforeach
                        </select>
                        @if (empty($endpointOptions))
                            <p class="text-xs text-amber-600 dark:text-amber-400">
                                {{ __('Belum ada endpoint. Tambahkan di menu Nawasara → Endpoint.') }}
                            </p>
                        @endif
                    </div>
                @endif

                <div x-show="['string', 'textarea', 'number'].includes(field.type)"
                    class="space-y-2 border-t border-gray-200 pt-3 dark:border-gray-700 sm:col-span-2">
                    <x-core::label :value="__('Validasi jawaban')" />

                    <template x-if="['string', 'textarea'].includes(field.type)">
                        <select x-model="field.validation.rule" aria-label="{{ __('Aturan validasi') }}"
                            class="block w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm text-gray-700 focus:border-purple-500 focus:outline-none focus:ring-2 focus:ring-purple-500/20 dark:border-gray-600 dark:bg-gray-900 dark:text-gray-200">
                            <option value="">{{ __('Tanpa validasi') }}</option>
                            <option value="length">{{ __('Panjang teks') }}</option>
                            <option value="contains">{{ __('Memuat teks') }}</option>
                            <option value="not_contains">{{ __('Tidak memuat teks') }}</option>
                            <option value="email">{{ __('Format email') }}</option>
                            <option value="url">{{ __('Format URL') }}</option>
                            <option value="regex">{{ __('Pola regex') }}</option>
                        </select>
                    </template>

                    <template x-if="field.type === 'number'">
                        <select x-model="field.validation.rule" aria-label="{{ __('Aturan validasi') }}"
                            class="block w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm text-gray-700 focus:border-purple-500 focus:outline-none focus:ring-2 focus:ring-purple-500/20 dark:border-gray-600 dark:bg-gray-900 dark:text-gray-200">
                            <option value="">{{ __('Tanpa validasi') }}</option>
                            <option value="length">{{ __('Jumlah digit') }}</option>
                            <option value="gt">{{ __('Lebih dari') }}</option>
                            <option value="gte">{{ __('Minimal') }}</option>
                            <option value="lt">{{ __('Kurang dari') }}</option>
                            <option value="lte">{{ __('Maksimal') }}</option>
                            <option value="eq">{{ __('Sama dengan') }}</option>
                            <option value="neq">{{ __('Tidak sama dengan') }}</option>
                            <option value="between">{{ __('Di antara') }}</option>
                        </select>
                    </template>

                    <div x-show="field.validation.rule === 'length'" class="grid grid-cols-2 gap-3">
                        <div class="space-y-1.5">
                            <x-core::label :value="__('Minimal')" />
                            <x-core::input type="number" min="1" max="10000" class="block w-full" x-model="field.validation.min"
                                placeholder="{{ __('Tanpa batas') }}" />
                        </div>
                        <div class="space-y-1.5">
                            <x-core::label :value="__('Maksimal')" />
                            <x-core::input type="number" min="1" max="10000" class="block w-full" x-model="field.validation.max"
                                placeholder="{{ __('Tanpa batas') }}" />
                        </div>
                    </div>

                    <div x-show="['contains', 'not_contains', 'regex'].includes(field.validation.rule)" class="space-y-1.5">
                        <x-core::label x-text="field.validation.rule === 'regex' ? '{{ __('Pola regex') }}' : '{{ __('Teks pembanding') }}'"></x-core::label>
                        <x-core::input type="text" class="block w-full" x-model="field.validation.value"
                            x-bind:placeholder="field.validation.rule === 'regex' ? '^[A-Z]{3}$' : '{{ __('Contoh: kata kunci') }}'" />
                    </div>

                    <div x-show="['gt', 'gte', 'lt', 'lte', 'eq', 'neq'].includes(field.validation.rule)" class="space-y-1.5">
                        <x-core::label :value="__('Nilai pembanding')" />
                        <x-core::input type="number" step="any" class="block w-full" x-model="field.validation.value" />
                    </div>

                    <div x-show="field.validation.rule === 'between'" class="grid grid-cols-2 gap-3">
                        <div class="space-y-1.5">
                            <x-core::label :value="__('Batas bawah')" />
                            <x-core::input type="number" step="any" class="block w-full" x-model="field.validation.value" />
                        </div>
                        <div class="space-y-1.5">
                            <x-core::label :value="__('Batas atas')" />
                            <x-core::input type="number" step="any" class="block w-full" x-model="field.validation.value2" />
                        </div>
                    </div>

                    <div x-show="field.validation.rule !== ''" class="space-y-1.5">
                        <x-core::label :value="__('Pesan kesalahan')" />
                        <x-core::input type="text" maxlength="255" class="block w-full" x-model="field.validation.message"
                            placeholder="{{ __('Kosongkan untuk pesan bawaan.') }}" />
                    </div>
                </div>
            </div>
        </details>
    </div>

    <div x-show="field.type !== 'information'" class="flex items-center justify-between gap-2 border-t border-gray-200 px-3 py-1.5 dark:border-gray-700">
        <label class="inline-flex min-h-[32px] cursor-pointer items-center gap-2">
            <x-core::checkbox x-model="field.required" />
            <span class="text-xs font-medium text-gray-600 dark:text-gray-300">{{ __('Wajib diisi') }}</span>
        </label>
    </div>
</div>
