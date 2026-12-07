<div class="space-y-4">
    <x-core::page-header
        :title="__('Notifikasi WhatsApp')"
        :subtitle="__('Kelola tujuan notifikasi status pengajuan dan pengingat SLA.')" />

    <div class="rounded-xl border border-gray-200 bg-white shadow-sm dark:border-gray-700 dark:bg-gray-800">
        <div class="flex flex-col gap-3 border-b border-gray-200 px-5 py-4 dark:border-gray-700 sm:flex-row sm:items-center sm:justify-between">
            <div class="flex items-center gap-3">
                <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-gray-100 text-gray-600 dark:bg-gray-700 dark:text-gray-300">
                    <x-lucide-shield-check class="size-4" />
                </div>
                <div class="min-w-0">
                    <h2 class="text-sm font-semibold text-gray-900 dark:text-white">{{ __('Syarat pengajuan baru') }}</h2>
                    <p class="mt-0.5 text-xs text-gray-500 dark:text-gray-400">
                        {{ __('Nomor WhatsApp pemohon harus terverifikasi sebelum pengajuan dikirim.') }}
                    </p>
                </div>
            </div>

            <span @class([
                'inline-flex shrink-0 items-center gap-1.5 self-start rounded-full border px-2.5 py-1 text-[10px] font-bold uppercase tracking-wider sm:self-auto',
                'border-teal-100 bg-teal-50 text-teal-700 dark:border-teal-800/40 dark:bg-teal-900/20 dark:text-teal-300' => $requireWhatsappVerification,
                'border-gray-200 bg-gray-100 text-gray-600 dark:border-gray-700 dark:bg-gray-700 dark:text-gray-300' => ! $requireWhatsappVerification,
            ])>
                <span class="size-1.5 rounded-full {{ $requireWhatsappVerification ? 'bg-teal-500' : 'bg-gray-400 dark:bg-gray-500' }}"></span>
                {{ $requireWhatsappVerification ? __('Aktif') : __('Nonaktif') }}
            </span>
        </div>

        <div class="space-y-3 p-4 sm:p-5">
            <label class="inline-flex cursor-pointer items-center gap-2.5">
                <x-core::checkbox wire:model.live="requireWhatsappVerification" />
                <span class="text-sm font-medium text-gray-900 dark:text-white">{{ __('Wajibkan verifikasi WhatsApp') }}</span>
            </label>

            <p class="text-xs leading-relaxed text-gray-500 dark:text-gray-400">
                {{ __('Saat aktif, penyimpanan pengajuan baru ditolak sampai nomor WhatsApp pemohon terverifikasi lewat gateway. Tiket lama yang sedang melengkapi berkas tidak terpengaruh.') }}
            </p>

            @if ($requireWhatsappVerification)
                <p class="flex items-start gap-1.5 rounded-lg border border-amber-200 bg-amber-50 px-3 py-2 text-xs text-amber-800 dark:border-amber-800/40 dark:bg-amber-900/20 dark:text-amber-300">
                    <x-lucide-alert-triangle class="mt-0.5 size-3.5 shrink-0" />
                    <span>{{ __('Pastikan perangkat Wara sudah login dan route Samvada aktif, karena pengajuan akan terblokir bila gateway belum siap.') }}</span>
                </p>
            @endif
        </div>
    </div>

    <div class="rounded-xl border border-gray-200 bg-white shadow-sm dark:border-gray-700 dark:bg-gray-800">
        <div class="flex flex-col gap-3 border-b border-gray-200 px-5 py-4 dark:border-gray-700 sm:flex-row sm:items-center sm:justify-between">
            <div class="flex items-center gap-3">
                <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-gray-100 text-gray-600 dark:bg-gray-700 dark:text-gray-300">
                    <x-lucide-message-square class="size-4" />
                </div>
                <div class="min-w-0">
                    <h2 class="text-sm font-semibold text-gray-900 dark:text-white">{{ __('Tambah tujuan') }}</h2>
                    <p class="mt-0.5 text-xs text-gray-500 dark:text-gray-400">
                        {{ __('Nomor telepon dinormalisasi otomatis. Grup harus memakai JID @g.us.') }}
                    </p>
                </div>
            </div>
        </div>

        <form wire:submit="add" class="grid gap-4 p-4 sm:p-5 md:grid-cols-[minmax(0,14rem)_minmax(0,1fr)_auto] md:items-end">
            <div>
                <x-core::select-dropdown
                    :label="__('Jenis tujuan')"
                    :items="$this->typeOptions"
                    model="type" />

                @error('type')
                    <p class="mt-1 text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <x-core::input
                    wire:model="value"
                    type="text"
                    label="{{ __('Nilai tujuan') }}"
                    placeholder="08xxxxxxxxxx atau 120363...@g.us"
                    autocomplete="off" />

                @error('value')
                    <p class="mt-1 text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p>
                @enderror
            </div>

            <x-core::button type="submit" label="{{ __('Tambah') }}">
                <x-slot name="icon"><x-lucide-plus class="size-4" /></x-slot>
            </x-core::button>
        </form>
    </div>

    <div class="rounded-xl border border-gray-200 bg-white shadow-sm dark:border-gray-700 dark:bg-gray-800">
        <div class="flex flex-col gap-3 border-b border-gray-200 px-5 py-4 dark:border-gray-700 sm:flex-row sm:items-center sm:justify-between">
            <div class="flex items-center gap-3">
                <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-gray-100 text-gray-600 dark:bg-gray-700 dark:text-gray-300">
                    <x-lucide-list class="size-4" />
                </div>
                <div class="min-w-0">
                    <h2 class="text-sm font-semibold text-gray-900 dark:text-white">{{ __('Daftar tujuan') }}</h2>
                    <p class="mt-0.5 text-xs text-gray-500 dark:text-gray-400">
                        {{ __('Hanya tujuan aktif yang menerima notifikasi.') }}
                    </p>
                </div>
            </div>

            <span class="inline-flex shrink-0 items-center self-start rounded-full bg-gray-100 px-2.5 py-1 text-[10px] font-bold uppercase tracking-wider text-gray-600 dark:bg-gray-700 dark:text-gray-300 sm:self-auto">
                {{ $this->destinations->count() }} {{ __('tujuan') }}
            </span>
        </div>

        <div class="p-4 sm:p-5">
            <livewire:rakaca.pages.landlord.notification.section.notification-table />
        </div>
    </div>
</div>
