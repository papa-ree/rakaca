<div>
    <x-core::breadcrumb :items="[
        ['label' => __('Submissions'), 'route' => 'rakaca.landlord.submission.index'],
    ]" :active="__('Detail Submission')" />

    <div class="mx-auto mt-6 max-w-5xl space-y-4">
        <div class="grid gap-4 lg:grid-cols-3">
            <div class="space-y-4 lg:col-span-2">
                {{-- Identitas Pemohon --}}
                <div class="rounded-xl border border-gray-200 bg-white shadow-sm dark:border-gray-700 dark:bg-gray-800">
                    <div class="p-4 sm:p-6">
                        <div class="flex flex-wrap items-start justify-between gap-3">
                            <div class="min-w-0">
                                <h1 class="break-words text-lg font-semibold text-gray-900 dark:text-white">
                                    {{ $submission->applicant_name }}
                                </h1>
                                <div class="mt-1 flex flex-wrap items-center gap-x-3 gap-y-1 text-xs">
                                    <span class="font-mono text-gray-500 dark:text-gray-400">{{ $submission->code }}</span>
                                    @if ($submission->user?->email)
                                        <span class="break-all text-gray-500 dark:text-gray-400">{{ $submission->user->email }}</span>
                                    @endif
                                </div>
                            </div>
                            <div class="flex flex-col items-start gap-1 sm:items-end">
                                <span class="inline-flex items-center rounded-md border px-2 py-0.5 text-xs font-medium {{ $submission->statusBadgeClass }}">
                                    {{ __($submission->statusLabel) }}
                                </span>
                                <span class="text-xs text-gray-500 dark:text-gray-400">{{ $submission->created_at->format('d M Y H:i') }}</span>
                            </div>
                        </div>

                        <dl class="mt-4 grid grid-cols-1 gap-4 border-t border-gray-100 pt-4 dark:border-gray-700 sm:grid-cols-2">
                            <div>
                                <dt class="text-xs text-gray-500 dark:text-gray-400">{{ __('NIP') }}</dt>
                                <dd class="mt-0.5 font-mono text-sm text-gray-900 dark:text-white">{{ $submission->applicant_nip }}</dd>
                            </div>

                            <div>
                                <dt class="text-xs text-gray-500 dark:text-gray-400">{{ __('No. HP') }}</dt>
                                <dd class="mt-0.5 flex flex-wrap items-center gap-2">
                                    <span class="font-mono text-sm text-gray-900 dark:text-white">{{ $submission->user?->profile?->phone ?? '-' }}</span>

                                    @if ($this->chatVisible)
                                        <x-core::button
                                            type="button"
                                            variant="success"
                                            wire:click="openChat"
                                            :disabled="! $this->canChat"
                                            :title="! $this->canChat ? __('Nomor belum terverifikasi di WhatsApp') : null"
                                            :label="__('Chat')"
                                            class="rounded-lg! px-3! py-2! text-xs!">
                                            <x-slot name="icon"><x-lucide-message-circle class="size-3.5" /></x-slot>
                                        </x-core::button>
                                    @endif
                                </dd>

                                @if ($this->whatsappStatus === 'verified')
                                    <span class="mt-1.5 inline-flex items-center gap-1 rounded-md border border-teal-100 bg-teal-50 px-2 py-0.5 text-[11px] font-medium text-teal-700 dark:border-teal-800/40 dark:bg-teal-900/20 dark:text-teal-300">
                                        <x-lucide-badge-check class="size-3" />
                                        {{ __('WhatsApp terverifikasi') }}
                                    </span>
                                @elseif ($this->whatsappStatus === 'unverified')
                                    <span class="mt-1.5 inline-flex items-center gap-1 rounded-md border border-rose-100 bg-rose-50 px-2 py-0.5 text-[11px] font-medium text-rose-700 dark:border-rose-800/40 dark:bg-rose-900/20 dark:text-rose-400">
                                        <x-lucide-shield-alert class="size-3" />
                                        {{ __('Belum terverifikasi') }}
                                    </span>
                                @elseif ($this->whatsappStatus === 'unchecked')
                                    <div class="mt-1.5 flex items-center gap-2">
                                        <span class="inline-flex items-center gap-1 rounded-md border border-gray-200 bg-gray-100 px-2 py-0.5 text-[11px] font-medium text-gray-600 dark:border-gray-600 dark:bg-gray-700 dark:text-gray-300">
                                            <x-lucide-circle-help class="size-3" />
                                            {{ __('Belum dicek') }}
                                        </span>
                                        <x-core::button
                                            type="button"
                                            variant="secondary"
                                            wire:click="checkWhatsAppVerification"
                                            wire:loading.attr="disabled"
                                            wire:target="checkWhatsAppVerification"
                                            :label="__('Cek WhatsApp')"
                                            class="rounded-lg! px-3! py-2! text-xs!">
                                            <x-slot name="icon"><x-lucide-refresh-cw class="size-3.5" /></x-slot>
                                        </x-core::button>
                                    </div>
                                @endif
                            </div>

                            <div class="sm:col-span-2">
                                <dt class="text-xs text-gray-500 dark:text-gray-400">{{ __('Layanan') }}</dt>
                                <dd class="mt-0.5 text-sm font-medium text-gray-900 dark:text-white">{{ $submission->form?->service?->name ?? '-' }}</dd>
                                <p class="text-xs text-gray-500 dark:text-gray-400">{{ $submission->form?->name ?? '' }}</p>
                            </div>
                        </dl>
                    </div>

                    @if ($submission->sla_due_at)
                        @php
                            $sla = $submission->slaState();
                            $slaMeta = [
                                'berjalan' => [__('Berjalan'), 'bg-sky-50 text-sky-700 ring-sky-600/20 dark:bg-sky-900/30 dark:text-sky-400'],
                                'jeda' => [__('Jeda'), 'bg-amber-50 text-amber-700 ring-amber-600/20 dark:bg-amber-900/30 dark:text-amber-400'],
                                'tepat-waktu' => [__('Tepat waktu'), 'bg-teal-50 text-teal-700 ring-teal-600/20 dark:bg-teal-900/30 dark:text-teal-400'],
                                'terlambat' => [__('Terlambat'), 'bg-rose-50 text-rose-700 ring-rose-600/20 dark:bg-rose-900/30 dark:text-rose-400'],
                            ][$sla] ?? null;
                        @endphp
                        <div class="flex flex-wrap items-center gap-x-3 gap-y-1 border-t border-gray-100 px-4 py-3 dark:border-gray-700 sm:px-6">
                            <x-lucide-clock class="size-4 shrink-0 text-gray-400 dark:text-gray-500" />
                            <p class="text-xs text-gray-600 dark:text-gray-300">
                                {{ __('SLA :days hari kerja', ['days' => $submission->sla_target_days]) }}
                            </p>
                            <span class="text-xs text-gray-400 dark:text-gray-500">
                                {{ __('Tenggat :date', ['date' => $submission->sla_due_at->format('d M Y H:i')]) }}
                            </span>
                            @if ($slaMeta)
                                <span class="ml-auto inline-flex items-center rounded-full px-2.5 py-1 text-xs font-medium ring-1 ring-inset {{ $slaMeta[1] }}">
                                    {{ $slaMeta[0] }}
                                </span>
                            @endif
                        </div>
                    @endif
                </div>

                {{-- Data Pengajuan --}}
                <div class="rounded-xl border border-gray-200 bg-white shadow-sm dark:border-gray-700 dark:bg-gray-800">
                    <div class="border-b border-gray-200 px-4 py-3 dark:border-gray-700 sm:px-6">
                        <h2 class="flex items-center gap-2 text-sm font-semibold text-gray-900 dark:text-white">
                            <x-lucide-list class="size-4 text-gray-400 dark:text-gray-500" /> {{ __('Data Pengajuan') }}
                        </h2>
                    </div>
                    <div class="p-4 sm:p-6">
                        @if (! empty($submission->items['data']))
                            <dl class="divide-y divide-gray-100 dark:divide-gray-700">
                                @foreach ($submission->items['data'] as $key => $value)
                                    @php
                                        $val = is_string($value) ? \Bale\Core\Support\Sanitize::text($value) : $value;
                                    @endphp
                                    <div class="grid grid-cols-1 gap-1 py-2.5 sm:grid-cols-3 sm:gap-4">
                                        <dt class="text-xs font-medium text-gray-500 dark:text-gray-400">{{ ucwords(str_replace('_', ' ', $key)) }}</dt>
                                        <dd class="break-all text-sm text-gray-900 dark:text-white sm:col-span-2">
                                            @if (is_array($val))
                                                {{ collect($val)->flatten()->implode(', ') }}
                                            @elseif (is_string($val) && (str_contains($val, 'rakaca-submissions/') || str_contains($val, 'rakaca-submission-uploads/')))
                                                <a href="{{ \Paparee\Rakaca\Support\SubmissionStorage::url($val) }}" target="_blank" class="text-purple-600 hover:underline dark:text-purple-400">{{ basename($val) }}</a>
                                            @else
                                                {{ $val }}
                                            @endif
                                        </dd>
                                    </div>
                                @endforeach
                            </dl>
                        @else
                            <p class="text-sm text-gray-500 dark:text-gray-400">{{ __('Tidak ada data.') }}</p>
                        @endif
                    </div>
                </div>

                {{-- Hasil Layanan (read-only, dari response schema) --}}
                @php $resolutionRows = $submission->resolutionRows(); @endphp
                @if (! empty($resolutionRows))
                    <div class="rounded-xl border border-gray-200 bg-white shadow-sm dark:border-gray-700 dark:bg-gray-800">
                        <div class="border-b border-gray-200 px-4 py-3 dark:border-gray-700 sm:px-6">
                            <h2 class="flex items-center gap-2 text-sm font-semibold text-gray-900 dark:text-white">
                                <x-lucide-check-circle class="size-4 text-emerald-500" /> {{ __('Hasil Layanan') }}
                            </h2>
                        </div>
                        <div class="p-4 sm:p-6">
                            <dl class="divide-y divide-gray-100 dark:divide-gray-700">
                                @foreach ($resolutionRows as $row)
                                    <div class="grid grid-cols-1 gap-1 py-2.5 sm:grid-cols-3 sm:gap-4">
                                        <dt class="text-xs font-medium text-gray-500 dark:text-gray-400">{{ $row['label'] }}</dt>
                                        <dd class="break-all text-sm text-gray-900 dark:text-white sm:col-span-2">
                                            @if ($row['file'])
                                                <a href="{{ \Paparee\Rakaca\Support\SubmissionStorage::url($row['value']) }}" target="_blank" class="text-purple-600 hover:underline dark:text-purple-400">{{ basename($row['value']) }}</a>
                                            @elseif (! empty($row['items']))
                                                <span class="flex flex-wrap gap-1.5">
                                                    @foreach ($row['items'] as $item)
                                                        <span class="inline-flex items-center rounded-md border border-gray-200 bg-gray-100 px-2 py-0.5 text-xs font-medium text-gray-700 dark:border-gray-600 dark:bg-gray-700 dark:text-gray-300">{{ $item }}</span>
                                                    @endforeach
                                                </span>
                                            @else
                                                {{ $row['value'] }}
                                            @endif
                                        </dd>
                                    </div>
                                @endforeach
                            </dl>
                            @if ($submission->response?->resolvedBy || $submission->response?->resolved_at)
                                <p class="mt-3 border-t border-gray-100 pt-3 text-xs text-gray-500 dark:border-gray-700 dark:text-gray-400">
                                    {{ __('Diproses oleh :name', ['name' => $submission->response->resolvedBy?->name ?? $submission->response->resolved_by]) }}
                                    · {{ optional($submission->response->resolved_at)->format('d M Y H:i') }}
                                </p>
                            @endif
                        </div>
                    </div>
                @endif

                {{-- Surat Srikandi --}}
                @if (! empty($submission->items['srikandi']))
                    @php $surat = $submission->items['srikandi']; @endphp
                    <div class="rounded-xl border border-gray-200 bg-white shadow-sm dark:border-gray-700 dark:bg-gray-800">
                        <div class="border-b border-gray-200 px-4 py-3 dark:border-gray-700 sm:px-6">
                            <h2 class="flex items-center gap-2 text-sm font-semibold text-gray-900 dark:text-white">
                                <x-lucide-mail class="size-4 text-gray-400 dark:text-gray-500" /> {{ __('Surat Srikandi') }}
                            </h2>
                        </div>
                        <div class="space-y-2 p-4 text-sm sm:p-6">
                            <p class="break-all font-mono font-semibold text-gray-900 dark:text-white">{{ $surat['nomor_naskah'] ?? '-' }}</p>
                            <p class="text-xs text-gray-500 dark:text-gray-400">{{ ! empty($surat['tanggal_naskah']) ? \Illuminate\Support\Carbon::parse($surat['tanggal_naskah'])->translatedFormat('d M Y') : '-' }}</p>
                            <p class="font-medium text-gray-900 dark:text-white">{{ $surat['hal'] ?? '-' }}</p>
                            <p class="text-gray-600 dark:text-gray-300">{{ $surat['ringkasan'] ?? '-' }}</p>
                            <p class="text-xs text-gray-500 dark:text-gray-400">{{ __('Pengirim') }}: {{ $surat['pengirim'] ?? '-' }}</p>
                        </div>
                    </div>
                @endif

                {{-- Berkas Pendukung --}}
                <div class="rounded-xl border border-gray-200 bg-white shadow-sm dark:border-gray-700 dark:bg-gray-800">
                    <div class="border-b border-gray-200 px-4 py-3 dark:border-gray-700 sm:px-6">
                        <h2 class="flex items-center gap-2 text-sm font-semibold text-gray-900 dark:text-white">
                            <x-lucide-file-text class="size-4 text-gray-400 dark:text-gray-500" /> {{ __('Berkas Pendukung') }}
                        </h2>
                        <p class="mt-0.5 text-xs text-gray-500 dark:text-gray-400">{{ __('PDF, maksimal 3 berkas.') }}</p>
                    </div>
                    <div class="p-4 sm:p-6">
                        @if ($submission->uploads->isEmpty())
                            <p class="text-sm text-gray-500 dark:text-gray-400">{{ __('Belum ada berkas.') }}</p>
                        @else
                            <div class="space-y-3">
                                @foreach ($submission->uploads as $up)
                                    <div class="rounded-lg border border-gray-200 bg-gray-50/50 p-3 dark:border-gray-700 dark:bg-gray-900/40">
                                        <div class="flex items-start gap-3">
                                            <span class="flex size-9 shrink-0 items-center justify-center rounded-lg bg-gray-100 text-gray-500 dark:bg-gray-700 dark:text-gray-300">
                                                <x-lucide-file-text class="size-4" />
                                            </span>
                                            <div class="min-w-0 flex-1">
                                                <p class="line-clamp-2 break-words text-sm font-medium text-gray-900 dark:text-white" title="{{ $up->original_name }}">
                                                    {{ $up->original_name }}
                                                </p>
                                                <p class="mt-0.5 text-xs text-gray-500 dark:text-gray-400">
                                                    {{ number_format($up->size / 1024, 1) }} KB · {{ $up->mime_type }} · {{ $up->created_at->format('d M Y H:i') }}
                                                </p>
                                                <div class="mt-2">
                                                    <x-core::button
                                                        link-reload
                                                        :href="\Paparee\Rakaca\Support\SubmissionStorage::url($up->file_path)"
                                                        target="_blank"
                                                        variant="secondary"
                                                        :label="__('Preview')"
                                                        class="rounded-lg! px-3! py-2! text-xs!">
                                                        <x-slot name="icon"><x-lucide-eye class="size-3.5" /></x-slot>
                                                    </x-core::button>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        @endif
                    </div>
                </div>

                {{-- Riwayat Respon --}}
                @if ($submission->response && ($submission->response->rejection_reason || $submission->response->revise_note))
                    <div class="rounded-xl border border-gray-200 bg-white shadow-sm dark:border-gray-700 dark:bg-gray-800">
                        <div class="border-b border-gray-200 px-4 py-3 dark:border-gray-700 sm:px-6">
                            <h2 class="flex items-center gap-2 text-sm font-semibold text-gray-900 dark:text-white">
                                <x-lucide-history class="size-4 text-gray-400 dark:text-gray-500" /> {{ __('Riwayat Respon') }}
                            </h2>
                        </div>
                        <div class="space-y-3 p-4 sm:p-6">
                            @if ($submission->response->rejection_reason)
                                <div class="rounded-lg border border-rose-100 bg-rose-50 p-3 dark:border-rose-800/40 dark:bg-rose-900/20">
                                    <p class="text-xs font-semibold text-rose-700 dark:text-rose-300">{{ __('Alasan Ditolak') }}</p>
                                    <p class="mt-1 text-sm text-gray-900 dark:text-white">{{ $submission->response->rejection_reason }}</p>
                                </div>
                            @endif
                            @if ($submission->response->revise_note)
                                <div class="rounded-lg border border-amber-100 bg-amber-50 p-3 dark:border-amber-800/40 dark:bg-amber-900/20">
                                    <p class="text-xs font-semibold text-amber-700 dark:text-amber-300">{{ __('Catatan Revisi') }}</p>
                                    <p class="mt-1 text-sm text-gray-900 dark:text-white">{{ $submission->response->revise_note }}</p>
                                </div>
                            @endif
                        </div>
                    </div>
                @endif

                {{-- Riwayat Status --}}
                <div class="rounded-xl border border-gray-200 bg-white shadow-sm dark:border-gray-700 dark:bg-gray-800">
                    <div class="border-b border-gray-200 px-4 py-3 dark:border-gray-700 sm:px-6">
                        <h2 class="flex items-center gap-2 text-sm font-semibold text-gray-900 dark:text-white">
                            <x-lucide-activity class="size-4 text-gray-400 dark:text-gray-500" /> {{ __('Riwayat Status') }}
                        </h2>
                    </div>
                    <div class="p-4 sm:p-6">
                        @php $history = $submission->statusHistory(); @endphp
                        @if ($history->isEmpty())
                            <p class="text-sm text-gray-500 dark:text-gray-400">{{ __('Belum ada riwayat status.') }}</p>
                        @else
                            <ol class="relative space-y-4 border-s border-gray-200 ps-5 dark:border-gray-700">
                                @foreach ($history as $row)
                                    <li class="relative">
                                        <span class="absolute -start-[27px] top-1 flex size-3.5 items-center justify-center rounded-full border-2 border-white bg-purple-500 dark:border-gray-800"></span>
                                        <div class="flex flex-wrap items-center gap-2">
                                            <span class="inline-flex items-center rounded-md border px-2 py-0.5 text-xs font-medium {{ $row['status']->badgeClass() }}">
                                                {{ __($row['status']->label()) }}
                                            </span>
                                            <span class="text-xs font-medium text-gray-700 dark:text-gray-300">
                                                {{ $row['actor'] ?? __('Sistem') }}
                                            </span>
                                            <span class="text-xs text-gray-500 dark:text-gray-400">
                                                · {{ $row['at']?->format('d M Y H:i') }}
                                            </span>
                                        </div>
                                    </li>
                                @endforeach
                            </ol>
                        @endif
                    </div>
                </div>
            </div>

            {{-- Aksi Tiket --}}
            <div class="lg:col-span-1">
                <div class="space-y-4 rounded-xl border border-gray-200 bg-white p-4 shadow-sm dark:border-gray-700 dark:bg-gray-800 sm:p-6 lg:sticky lg:top-6"
                    x-data="{ selectedAction: @entangle('selectedAction') }">
                    <div>
                        <h2 class="text-sm font-semibold text-gray-900 dark:text-white">{{ __('Aksi Tiket') }}</h2>
                        <p class="mt-0.5 text-xs text-gray-500 dark:text-gray-400">
                            {{ __('Status saat ini:') }}
                            <span class="font-semibold text-gray-900 dark:text-white">{{ $submission->statusLabel }}</span>
                        </p>
                    </div>

                    @can('submission.update')
                        @if ($this->canTakeOver())
                            <x-core::confirm-dialog
                                class="w-full"
                                :title="__('Ambil alih tiket?')"
                                :message="__('Tiket akan ditandai diproses atas nama Anda.')"
                                :confirmLabel="__('Ya, Ambil Alih')"
                                action="takeOver">
                                <x-slot name="trigger">
                                    <x-core::button type="button" variant="primary" :label="__('Ambil Alih & Proses')" class="w-full justify-center">
                                        <x-slot name="icon"><x-lucide-play class="size-4" /></x-slot>
                                    </x-core::button>
                                </x-slot>
                            </x-core::confirm-dialog>
                        @else
                            {{-- Pilih Aksi (Instant Alpine.js) --}}
                            <div class="space-y-2 border-t border-gray-100 pt-3 dark:border-gray-700">
                                <p class="text-xs font-semibold text-gray-700 dark:text-gray-300">{{ __('Pilih Aksi:') }}</p>
                                <x-core::input-error for="selectedAction" />
                                <div class="grid grid-cols-1 gap-2">
                                    @if ($this->canComplete())
                                        <button type="button" @click="selectedAction = (selectedAction === 'complete' ? '' : 'complete')"
                                            class="flex cursor-pointer items-center justify-between rounded-lg border p-3 text-left text-xs font-semibold transition-all duration-200"
                                            :class="selectedAction === 'complete' ? 'border-emerald-500 bg-emerald-50 text-emerald-700 ring-2 ring-emerald-500/20 dark:bg-emerald-950/40 dark:text-emerald-300' : 'border-gray-200 bg-white text-gray-700 hover:border-emerald-300 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-300'">
                                            <span class="flex items-center gap-2">
                                                <x-lucide-check-circle class="size-4 text-emerald-600" />
                                                {{ __('Selesaikan Tiket') }}
                                            </span>
                                            <x-lucide-check class="size-4 text-emerald-600" x-show="selectedAction === 'complete'" x-cloak />
                                        </button>
                                    @endif

                                    @if ($this->canRequestRevision())
                                        <button type="button" @click="selectedAction = (selectedAction === 'revise' ? '' : 'revise')"
                                            class="flex cursor-pointer items-center justify-between rounded-lg border p-3 text-left text-xs font-semibold transition-all duration-200"
                                            :class="selectedAction === 'revise' ? 'border-amber-500 bg-amber-50 text-amber-700 ring-2 ring-amber-500/20 dark:bg-amber-950/40 dark:text-amber-300' : 'border-gray-200 bg-white text-gray-700 hover:border-amber-300 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-300'">
                                            <span class="flex items-center gap-2">
                                                <x-lucide-refresh-ccw class="size-4 text-amber-600" />
                                                {{ __('Minta Revisi') }}
                                            </span>
                                            <x-lucide-check class="size-4 text-amber-600" x-show="selectedAction === 'revise'" x-cloak />
                                        </button>
                                    @endif

                                    @if ($this->canReject())
                                        <button type="button" @click="selectedAction = (selectedAction === 'reject' ? '' : 'reject')"
                                            class="flex cursor-pointer items-center justify-between rounded-lg border p-3 text-left text-xs font-semibold transition-all duration-200"
                                            :class="selectedAction === 'reject' ? 'border-rose-500 bg-rose-50 text-rose-700 ring-2 ring-rose-500/20 dark:bg-rose-950/40 dark:text-rose-300' : 'border-gray-200 bg-white text-gray-700 hover:border-rose-300 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-300'">
                                            <span class="flex items-center gap-2">
                                                <x-lucide-x class="size-4 text-rose-600" />
                                                {{ __('Tolak Tiket') }}
                                            </span>
                                            <x-lucide-check class="size-4 text-rose-600" x-show="selectedAction === 'reject'" x-cloak />
                                        </button>
                                    @endif
                                </div>
                            </div>

                            {{-- Form Input Berdasarkan Aksi Aktif (Alpine x-show) --}}
                            @if ($this->canComplete())
                                <div x-show="selectedAction === 'complete'" x-collapse x-cloak class="space-y-3 border-t border-gray-100 pt-3 dark:border-gray-700">
                                    <p class="text-xs font-semibold text-gray-700 dark:text-gray-300">{{ __('Isi Hasil Layanan') }}</p>
                                    @include('rakaca::livewire.pages.landlord.submission.section._resolution-fields', [
                                        'schema' => $submission->form?->response_form_schema ?? [],
                                    ])

                                    <x-core::confirm-dialog
                                        variant="success"
                                        class="w-full"
                                        :title="__('Selesaikan tiket?')"
                                        :message="__('Pastikan hasil layanan sudah benar. Status tiket akan berubah menjadi selesai dan SLA dihitung.')"
                                        :confirmLabel="__('Ya, Selesaikan')"
                                        action="executeAction">
                                        <x-slot name="trigger">
                                            <x-core::button type="button" variant="success" :label="__('Simpan & Selesaikan')" class="w-full justify-center">
                                                <x-slot name="icon"><x-lucide-check-circle class="size-4" /></x-slot>
                                            </x-core::button>
                                        </x-slot>
                                    </x-core::confirm-dialog>
                                </div>
                            @endif

                            @if ($this->canRequestRevision())
                                <div x-show="selectedAction === 'revise'" x-collapse x-cloak class="space-y-3 border-t border-gray-100 pt-3 dark:border-gray-700">
                                    <x-core::label for="revise_note" class="text-xs font-semibold">
                                        {{ __('Catatan Revisi') }} <span class="text-rose-500">*</span>
                                    </x-core::label>
                                    <x-core::textarea wire:model="revise_note" id="revise_note" rows="4" :placeholder="__('Tulis catatan revisi untuk pemohon...')" />
                                    <x-core::input-error for="revise_note" />

                                    <x-core::confirm-dialog
                                        class="w-full"
                                        :title="__('Kirim permintaan revisi?')"
                                        :message="__('Pemohon akan menerima catatan revisi dan harus mengunggah berkas ulang. SLA dijeda sampai berkas dikirim ulang.')"
                                        :confirmLabel="__('Ya, Kirim')"
                                        action="executeAction">
                                        <x-slot name="trigger">
                                            <x-core::button type="button" variant="primary" :label="__('Kirim Revisi')" class="w-full justify-center">
                                                <x-slot name="icon"><x-lucide-send class="size-4" /></x-slot>
                                            </x-core::button>
                                        </x-slot>
                                    </x-core::confirm-dialog>
                                </div>
                            @endif

                            @if ($this->canReject())
                                <div x-show="selectedAction === 'reject'" x-collapse x-cloak class="space-y-3 border-t border-gray-100 pt-3 dark:border-gray-700">
                                    <x-core::label for="reason" class="text-xs font-semibold">
                                        {{ __('Alasan Penolakan') }} <span class="text-rose-500">*</span>
                                    </x-core::label>
                                    <x-core::textarea wire:model="reason" id="reason" rows="4" :placeholder="__('Tulis alasan penolakan...')" />
                                    <x-core::input-error for="reason" />

                                    <x-core::confirm-dialog
                                        variant="danger"
                                        class="w-full"
                                        :title="__('Tolak tiket?')"
                                        :message="__('Tiket akan ditolak dengan alasan yang Anda tulis dan tidak dapat dikembalikan.')"
                                        :confirmLabel="__('Ya, Tolak')"
                                        action="executeAction">
                                        <x-slot name="trigger">
                                            <x-core::button type="button" variant="danger" :label="__('Konfirmasi Penolakan')" class="w-full justify-center">
                                                <x-slot name="icon"><x-lucide-x-circle class="size-4" /></x-slot>
                                            </x-core::button>
                                        </x-slot>
                                    </x-core::confirm-dialog>
                                </div>
                            @endif
                        @endif
                    @endcan

                    <x-core::button type="button" variant="secondary" wire:click="back" :label="__('Kembali')" class="w-full justify-center">
                        <x-slot name="icon"><x-lucide-arrow-left class="size-4" /></x-slot>
                    </x-core::button>
                </div>
            </div>
        </div>
    </div>
</div>
