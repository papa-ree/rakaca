<div class="space-y-4 sm:space-y-5">
    <x-core::page-header
        :title="__('Profil Saya')"
        :subtitle="__('Data akun mengikuti identitas SSO. Nomor WhatsApp dapat Anda perbarui sendiri.')" />

    <div class="grid grid-cols-1 gap-4 md:grid-cols-5 lg:grid-cols-3 lg:items-start">
        {{-- Informasi akun: hanya baca, bersumber dari SSO. --}}
        <section aria-labelledby="account-heading"
            class="rounded-xl border border-gray-200 bg-white shadow-sm dark:border-gray-700 dark:bg-gray-800 md:col-span-2 lg:col-span-1">
            <div class="flex items-center gap-3 border-b border-gray-200 px-4 py-4 dark:border-gray-700 sm:px-5">
                <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-gray-100 text-gray-600 dark:bg-gray-700 dark:text-gray-300">
                    <x-lucide-user class="size-4" />
                </div>
                <div class="min-w-0">
                    <h2 id="account-heading" class="text-sm font-semibold text-gray-900 dark:text-white">
                        {{ __('Informasi akun') }}
                    </h2>
                    <p class="mt-0.5 text-xs text-gray-500 dark:text-gray-400">
                        {{ __('Tidak dapat diedit dari halaman ini.') }}
                    </p>
                </div>
            </div>

            <dl class="divide-y divide-gray-100 px-4 dark:divide-gray-700/60 sm:px-5">
                @foreach ([
                    __('Nama') => $user->name,
                    __('Username') => $user->username,
                    __('NIP') => $user->nip,
                    __('Email') => $user->email,
                    __('Asal instansi') => $profile?->asal_instansi,
                ] as $label => $value)
                    <div class="flex flex-col gap-0.5 py-3 sm:flex-row sm:items-baseline sm:justify-between sm:gap-4">
                        <dt class="shrink-0 text-xs font-medium uppercase tracking-wide text-gray-500 dark:text-gray-400">
                            {{ $label }}
                        </dt>
                        <dd class="min-w-0 break-words text-sm font-medium text-gray-900 dark:text-white sm:text-right">
                            {{ filled($value) ? $value : '—' }}
                        </dd>
                    </div>
                @endforeach
            </dl>
        </section>

        {{-- Nomor WhatsApp: satu-satunya data yang bisa diubah. --}}
        <section aria-labelledby="wa-heading"
            class="rounded-xl border border-gray-200 bg-white shadow-sm dark:border-gray-700 dark:bg-gray-800 md:col-span-3 lg:col-span-2">
            <div class="flex flex-col gap-3 border-b border-gray-200 px-4 py-4 dark:border-gray-700 sm:flex-row sm:items-center sm:justify-between sm:px-5">
                <div class="flex items-center gap-3">
                    <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-gray-100 text-gray-600 dark:bg-gray-700 dark:text-gray-300">
                        <x-lucide-message-square class="size-4" />
                    </div>
                    <div class="min-w-0">
                        <h2 id="wa-heading" class="text-sm font-semibold text-gray-900 dark:text-white">
                            {{ __('Nomor WhatsApp') }}
                        </h2>
                        <p class="mt-0.5 text-xs text-gray-500 dark:text-gray-400">
                            {{ __('Dipakai untuk notifikasi status pengajuan.') }}
                        </p>
                    </div>
                </div>

                <span @class([
                    'inline-flex shrink-0 items-center gap-1.5 self-start rounded-full border px-2.5 py-1 text-[10px] font-bold uppercase tracking-wider sm:self-auto',
                    'border-teal-100 bg-teal-50 text-teal-700 dark:border-teal-800/40 dark:bg-teal-900/20 dark:text-teal-300' => $waVerified,
                    'border-amber-100 bg-amber-50 text-amber-700 dark:border-amber-800/40 dark:bg-amber-900/20 dark:text-amber-400' => ! $waVerified && filled($wa_phone),
                    'border-gray-200 bg-gray-100 text-gray-600 dark:border-gray-700 dark:bg-gray-700 dark:text-gray-300' => ! $waVerified && blank($wa_phone),
                ])>
                    <span class="size-1.5 rounded-full {{ $waVerified ? 'bg-teal-500' : 'bg-gray-400 dark:bg-gray-500' }}"></span>
                    {{ $waVerified ? __('Terverifikasi') : (filled($wa_phone) ? __('Belum terverifikasi') : __('Belum ada nomor')) }}
                </span>
            </div>

            <form wire:submit="updateWhatsapp" class="space-y-4 p-4 sm:p-5">
                @if ($waVerified)
                    <div class="flex items-start gap-2 rounded-xl border border-teal-200 bg-teal-50/60 px-4 py-3 dark:border-teal-800/40 dark:bg-teal-900/10" role="status">
                        <x-lucide-shield-check class="mt-0.5 size-4 shrink-0 text-teal-600 dark:text-teal-400" />
                        <p class="text-xs font-medium text-teal-800 dark:text-teal-200">
                            {{ __('Nomor terverifikasi: :phone', ['phone' => $wa_phone]) }}
                        </p>
                    </div>
                @elseif (filled($wa_phone))
                    <div class="flex items-start gap-2 rounded-xl border border-amber-200 bg-amber-50/60 px-4 py-3 dark:border-amber-800/40 dark:bg-amber-900/10" role="status">
                        <x-lucide-alert-triangle class="mt-0.5 size-4 shrink-0 text-amber-600 dark:text-amber-400" />
                        <p class="text-xs font-medium text-amber-800 dark:text-amber-300">
                            {{ __('Nomor tersimpan belum terverifikasi. Periksa ulang nomor yang sama atau ganti dengan nomor aktif.') }}
                        </p>
                    </div>
                @endif

                <div class="flex flex-col gap-2 sm:flex-row sm:items-end">
                    <div class="min-w-0 flex-1">
                        <x-core::label for="wa_phone">{{ __('Nomor WhatsApp') }}</x-core::label>
                        <x-core::input id="wa_phone" type="tel" class="block w-full"
                            wire:model="wa_phone" wire:keydown.enter.prevent="updateWhatsapp"
                            x-mask="99999999999999" inputmode="numeric" maxlength="14"
                            placeholder="0812xxxxxxxx" autocomplete="tel" />
                    </div>
                    <x-core::button type="submit" spinner="updateWhatsapp"
                        label="{{ $waVerified ? __('Ganti Nomor') : __('Cek dan Simpan') }}"
                        class="w-full justify-center sm:w-auto">
                        <x-slot name="icon"><x-lucide-shield-check class="w-4 h-4" /></x-slot>
                    </x-core::button>
                </div>

                <x-core::input-error for="wa_phone" />

                <p class="text-xs leading-relaxed text-gray-500 dark:text-gray-400">
                    {{ __('Nomor Indonesia, contoh 0812xxxxxxxx. Nomor baru berlaku setelah Cek berhasil; nomor lama tetap dipakai sampai itu terjadi.') }}
                </p>

                @unless ($gatewayReady)
                    <p class="flex items-start gap-1.5 rounded-lg border border-amber-200 bg-amber-50 px-3 py-2 text-xs text-amber-800 dark:border-amber-800/40 dark:bg-amber-900/20 dark:text-amber-300">
                        <x-lucide-alert-triangle class="mt-0.5 size-3.5 shrink-0" />
                        <span>{{ __('Gateway WhatsApp belum siap. Nomor tidak dapat diperiksa sampai perangkat Wara login dan route Samvada aktif.') }}</span>
                    </p>
                @endunless
            </form>
        </section>
    </div>
</div>
