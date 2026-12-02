<div>
    <x-core::breadcrumb :items="[
        ['label' => __('Submissions'), 'route' => 'rakaca.landlord.submission.index'],
    ]" :active="__('Detail Submission')" />

    <div class="mt-6 max-w-5xl mx-auto">
        <x-core::page-header :title="__('Detail Pengajuan')" :subtitle="__('Kode: ').$submission->code">
            <x-slot name="action">
                @if ($this->chatVisible)
                    <x-core::button
                        type="button"
                        variant="success"
                        wire:click="openChat"
                        :disabled="! $this->canChat"
                        :label="__('Chat Pemohon')">
                        <x-slot name="icon"><x-lucide-message-circle class="w-4 h-4" /></x-slot>
                    </x-core::button>
                @endif
                <x-core::button type="button" variant="secondary" wire:click="back" :label="__('Kembali')">
                    <x-slot name="icon"><x-lucide-arrow-left class="w-4 h-4" /></x-slot>
                </x-core::button>
            </x-slot>
        </x-core::page-header>

        <div class="mt-6 grid gap-6 lg:grid-cols-3">
            {{-- Main Info --}}
            <div class="lg:col-span-2 space-y-6">
                {{-- Status & Layanan --}}
                <div class="bg-white dark:bg-slate-900 rounded-2xl border border-gray-100 dark:border-slate-800 shadow p-6">
                    <div class="flex items-center justify-between mb-4">
                        <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-semibold border {{ $submission->statusBadgeClass }}">
                            {{ __($submission->statusLabel) }}
                        </span>
                        <span class="text-xs text-gray-500 dark:text-gray-400">{{ $submission->created_at->format('d M Y H:i') }} WIB</span>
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
                        <div class="mb-4 flex flex-wrap items-center gap-3 rounded-xl border border-gray-100 bg-gray-50 p-3 dark:border-slate-800 dark:bg-slate-800/50">
                            <x-lucide-clock class="w-4 h-4 text-indigo-600 dark:text-indigo-400" />
                            <div class="min-w-0 flex-1">
                                <p class="text-xs font-semibold text-gray-700 dark:text-gray-300">
                                    {{ __('SLA: :days hari kerja', ['days' => $submission->sla_target_days]) }}
                                </p>
                                <p class="text-xs text-gray-500 dark:text-gray-400">
                                    {{ __('Tenggat :date', ['date' => $submission->sla_due_at->format('d M Y H:i')]) }}
                                </p>
                            </div>
                            @if ($slaMeta)
                                <span class="inline-flex items-center py-1 px-2.5 rounded-full text-xs font-medium ring-1 ring-inset {{ $slaMeta[1] }}">
                                    {{ $slaMeta[0] }}
                                </span>
                            @endif
                        </div>
                    @endif

                    <div class="grid grid-cols-2 gap-4 text-sm">
                        <div>
                            <p class="text-xs text-gray-500 uppercase tracking-wide">{{ __('Nama Pemohon') }}</p>
                            <p class="font-semibold text-gray-900 dark:text-white">{{ $submission->user?->name ?? $submission->items['data']['nama_lengkap'] ?? $submission->items['data']['nama'] ?? '-' }}</p>
                            <p class="text-xs text-gray-500 dark:text-gray-400">{{ $submission->user?->email ?? '' }}</p>
                        </div>
                        <div>
                            <p class="text-xs text-gray-500 uppercase tracking-wide">{{ __('No. HP') }}</p>
                            <p class="font-mono text-sm text-gray-900 dark:text-white">{{ $submission->user?->profile?->phone ?? '-' }}</p>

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
                                <span class="mt-1.5 inline-flex items-center gap-1 rounded-md border border-gray-200 bg-gray-100 px-2 py-0.5 text-[11px] font-medium text-gray-600 dark:border-gray-600 dark:bg-gray-700 dark:text-gray-300">
                                    <x-lucide-circle-help class="size-3" />
                                    {{ __('Belum dicek') }}
                                </span>
                            @endif
                        </div>
                        <div>
                            <p class="text-xs text-gray-500 uppercase tracking-wide">{{ __('NIP') }}</p>
                            @php
                                $nipRaw = $submission->items['data']['nip'] ?? $submission->items['data']['NIP'] ?? '-';
                                try { $nip = \Illuminate\Support\Facades\Crypt::decryptString($nipRaw); } catch (\Throwable $e) { $nip = $nipRaw; }
                                $nip = \Bale\Core\Support\Sanitize::text((string) $nip);
                            @endphp
                            <p class="font-mono text-sm text-gray-900 dark:text-white">{{ $nip }}</p>
                        </div>
                        <div>
                            <p class="text-xs text-gray-500 uppercase tracking-wide">{{ __('Layanan') }}</p>
                            <p class="font-medium text-indigo-600 dark:text-indigo-400">{{ $submission->form?->service?->name ?? '-' }}</p>
                            <p class="text-xs text-gray-500 dark:text-gray-400">{{ $submission->form?->name ?? '' }}</p>
                        </div>
                        <div>
                            <p class="text-xs text-gray-500 uppercase tracking-wide">{{ __('Kode') }}</p>
                            <p class="font-mono text-sm text-gray-900 dark:text-white">{{ $submission->code }}</p>
                            <p class="text-xs text-gray-500 dark:text-gray-400 mt-1">{{ __('Status berubah') }}: {{ optional($submission->status_changed_at)->format('d M Y H:i') }}</p>
                        </div>
                    </div>
                </div>

                {{-- Form Data --}}
                <div class="bg-white dark:bg-slate-900 rounded-2xl border border-gray-100 dark:border-slate-800 shadow p-6">
                    <h3 class="text-sm font-bold text-gray-900 dark:text-white mb-4 flex items-center gap-2">
                        <x-lucide-list class="w-4 h-4 text-indigo-600 dark:text-indigo-400" /> {{ __('Data Pengajuan') }}
                    </h3>
                    @if(!empty($submission->items['data']))
                        <div class="space-y-3">
                            @foreach($submission->items['data'] as $key => $value)
                                @php
                                    $val = is_string($value) ? \Bale\Core\Support\Sanitize::text($value) : $value;
                                @endphp
                                <div class="flex flex-col sm:flex-row sm:items-start gap-1 sm:gap-3 p-3 bg-gray-50 dark:bg-slate-800/50 rounded-xl">
                                    <span class="text-xs font-semibold text-gray-500 dark:text-gray-400 min-w-[10rem]">{{ ucwords(str_replace('_',' ', $key)) }}</span>
                                    <span class="text-sm text-gray-900 dark:text-white break-all">
                                        @if(is_array($val))
                                            {{ json_encode($val) }}
                                        @elseif(str_contains($val, 'rakaca-submissions/') || str_contains($val, 'rakaca-submission-uploads/'))
                                            <a href="{{ \Paparee\Rakaca\Support\SubmissionStorage::url($val) }}" target="_blank" class="text-indigo-600 dark:text-indigo-400 hover:underline">{{ basename($val) }}</a>
                                        @else
                                            {{ $val }}
                                        @endif
                                    </span>
                                </div>
                            @endforeach
                        </div>
                    @else
                        <p class="text-sm text-gray-500 dark:text-gray-400">{{ __('Tidak ada data.') }}</p>
                    @endif
                </div>

                {{-- Surat Srikandi --}}
                @if(!empty($submission->items['srikandi']))
                    @php $surat = $submission->items['srikandi']; @endphp
                    <div class="bg-white dark:bg-slate-900 rounded-2xl border border-gray-100 dark:border-slate-800 shadow p-6">
                        <h3 class="text-sm font-bold text-gray-900 dark:text-white mb-4 flex items-center gap-2">
                            <x-lucide-mail class="w-4 h-4 text-indigo-600 dark:text-indigo-400" /> {{ __('Surat Srikandi') }}
                        </h3>
                        <div class="space-y-2 text-sm">
                            <p class="font-mono font-semibold text-gray-900 dark:text-white break-all">{{ $surat['nomor_naskah'] ?? '-' }}</p>
                            <p class="text-xs text-gray-500 dark:text-gray-400">{{ !empty($surat['tanggal_naskah']) ? \Illuminate\Support\Carbon::parse($surat['tanggal_naskah'])->translatedFormat('d M Y') : '-' }}</p>
                            <p class="font-medium text-gray-900 dark:text-white">{{ $surat['hal'] ?? '-' }}</p>
                            <p class="text-gray-600 dark:text-gray-400">{{ $surat['ringkasan'] ?? '-' }}</p>
                            <p class="text-xs text-gray-500 dark:text-gray-400">{{ __('Pengirim') }}: {{ $surat['pengirim'] ?? '-' }}</p>
                        </div>
                    </div>
                @endif

                {{-- Uploads Preview Multi --}}
                <div class="bg-white dark:bg-slate-900 rounded-2xl border border-gray-100 dark:border-slate-800 shadow p-6">
                    <h3 class="text-sm font-bold text-gray-900 dark:text-white mb-4 flex items-center gap-2">
                        <x-lucide-file-text class="w-4 h-4 text-amber-600 dark:text-amber-400" /> {{ __('Berkas Pendukung') }} (PDF, max 3)
                    </h3>
                    @if($submission->uploads->isEmpty())
                        <p class="text-sm text-gray-500 dark:text-gray-400">{{ __('Belum ada berkas.') }}</p>
                    @else
                        <div class="grid gap-3">
                            @foreach($submission->uploads as $up)
                                <div class="flex min-w-0 items-center justify-between p-3 bg-amber-50/50 dark:bg-amber-900/10 rounded-xl border border-amber-100 dark:border-amber-800/20">
                                    <div class="min-w-0">
                                        <p class="text-sm font-medium text-gray-900 dark:text-white truncate" title="{{ $up->original_name }}">{{ $up->original_name }}</p>
                                        <p class="text-xs text-gray-500 dark:text-gray-400">{{ number_format($up->size/1024, 1) }} KB · {{ $up->mime_type }} · {{ $up->created_at->format('d M Y H:i') }}</p>
                                    </div>
                                    <a href="{{ \Paparee\Rakaca\Support\SubmissionStorage::url($up->file_path) }}" target="_blank" class="shrink-0 inline-flex items-center gap-1 px-3 py-1.5 text-xs font-semibold text-indigo-600 dark:text-indigo-400 bg-white dark:bg-slate-800 border border-indigo-200 dark:border-indigo-800/40 rounded-lg hover:bg-indigo-50 dark:hover:bg-slate-700">
                                        <x-lucide-eye class="w-3 h-3" /> {{ __('Preview') }}
                                    </a>
                                </div>
                                @if(Str::endsWith($up->file_path, '.pdf'))
                                    <iframe src="{{ \Paparee\Rakaca\Support\SubmissionStorage::url($up->file_path) }}" class="w-full h-[400px] rounded-lg border border-gray-200 dark:border-slate-800" loading="lazy"></iframe>
                                @endif
                            @endforeach
                        </div>
                    @endif
                </div>

                {{-- Riwayat Respon --}}
                @if($submission->response && ($submission->response->rejection_reason || $submission->response->revise_note || $submission->response->resolution_data))
                    <div class="bg-white dark:bg-slate-900 rounded-2xl border border-gray-100 dark:border-slate-800 shadow p-6">
                        <h3 class="text-sm font-bold text-gray-900 dark:text-white mb-4 flex items-center gap-2">
                            <x-lucide-history class="w-4 h-4 text-purple-600 dark:text-purple-400" /> {{ __('Riwayat Respon') }}
                        </h3>
                        <div class="space-y-3">
                            @if($submission->response->rejection_reason)
                                <div class="p-3 bg-red-50 dark:bg-red-900/10 rounded-xl border border-red-100 dark:border-red-800/20">
                                    <p class="text-xs font-semibold text-red-700 dark:text-red-400">{{ __('Alasan Ditolak') }}</p>
                                    <p class="text-sm text-gray-900 dark:text-white mt-1">{{ $submission->response->rejection_reason }}</p>
                                </div>
                            @endif
                            @if($submission->response->revise_note)
                                <div class="p-3 bg-orange-50 dark:bg-orange-900/10 rounded-xl border border-orange-100 dark:border-orange-800/20">
                                    <p class="text-xs font-semibold text-orange-700 dark:text-orange-400">{{ __('Catatan Revisi') }}</p>
                                    <p class="text-sm text-gray-900 dark:text-white mt-1">{{ $submission->response->revise_note }}</p>
                                </div>
                            @endif
                            @if(!empty($submission->response->resolution_data))
                                <div class="p-3 bg-emerald-50 dark:bg-emerald-900/10 rounded-xl border border-emerald-100 dark:border-emerald-800/20">
                                    <p class="text-xs font-semibold text-emerald-700 dark:text-emerald-400 mb-2">{{ __('Hasil Layanan') }}</p>
                                    <dl class="space-y-1.5">
                                        @foreach($submission->response->resolution_data as $rk => $rv)
                                            <div class="flex gap-2 text-sm">
                                                <dt class="text-xs font-semibold text-gray-500 dark:text-gray-400 min-w-[10rem]">{{ Str::headline($rk) }}</dt>
                                                <dd class="text-sm text-gray-900 dark:text-white break-all">{{ is_array($rv) ? json_encode($rv) : $rv }}</dd>
                                            </div>
                                        @endforeach
                                    </dl>
                                    @if($submission->response->resolvedBy)
                                        <p class="text-xs text-gray-500 dark:text-gray-400 mt-2">Diproses oleh {{ $submission->response->resolvedBy?->name ?? $submission->response->resolved_by }} · {{ optional($submission->response->resolved_at)->format('d M Y H:i') }}</p>
                                    @endif
                                </div>
                            @endif
                        </div>
                    </div>
                @endif
            </div>

            {{-- Ticket Action Panel --}}
            <div class="lg:col-span-1">
                <div class="bg-white dark:bg-slate-900 rounded-2xl border border-gray-100 dark:border-slate-800 shadow p-6 sticky top-6 space-y-4"
                    x-data="{ selectedAction: @entangle('selectedAction') }">
                    <h3 class="text-sm font-bold text-gray-900 dark:text-white">{{ __('Aksi Tiket') }}</h3>
                    <p class="text-xs text-gray-500 dark:text-gray-400">{{ __('Status saat ini:') }} <span class="font-semibold text-gray-900 dark:text-white">{{ $submission->statusLabel }}</span></p>

                    @can('submission.update')
                        @if($this->canTakeOver())
                            <x-core::confirm-dialog
                                class="w-full"
                                :title="__('Ambil alih tiket?')"
                                :message="__('Tiket akan ditandai diproses atas nama Anda.')"
                                :confirmLabel="__('Ya, Ambil Alih')"
                                action="takeOver">
                                <x-slot name="trigger">
                                    <x-core::button type="button" variant="primary" :label="__('Ambil Alih & Proses')" class="w-full justify-center">
                                        <x-slot name="icon"><x-lucide-play class="w-4 h-4" /></x-slot>
                                    </x-core::button>
                                </x-slot>
                            </x-core::confirm-dialog>
                        @else
                            {{-- Pilih Aksi (Instant Alpine.js) --}}
                            <div class="space-y-2 pt-2 border-t border-gray-100 dark:border-slate-800">
                                <p class="text-xs font-semibold text-gray-700 dark:text-gray-300">{{ __('Pilih Aksi:') }}</p>
                                <x-core::input-error for="selectedAction" />
                                <div class="grid grid-cols-1 gap-2">
                                    @if($this->canComplete())
                                        <button type="button" @click="selectedAction = (selectedAction === 'complete' ? '' : 'complete')"
                                            class="flex items-center justify-between p-3 rounded-xl border text-xs font-semibold transition-all duration-200 text-left cursor-pointer"
                                            :class="selectedAction === 'complete' ? 'border-emerald-500 bg-emerald-50 dark:bg-emerald-950/40 text-emerald-700 dark:text-emerald-300 ring-2 ring-emerald-500/20' : 'border-gray-200 dark:border-slate-700 bg-white dark:bg-slate-800 text-gray-700 dark:text-gray-300 hover:border-emerald-300'">
                                            <span class="flex items-center gap-2">
                                                <x-lucide-check-circle class="w-4 h-4 text-emerald-600" />
                                                {{ __('Selesaikan Tiket') }}
                                            </span>
                                            <x-lucide-check class="w-4 h-4 text-emerald-600" x-show="selectedAction === 'complete'" x-cloak />
                                        </button>
                                    @endif

                                    @if($this->canRequestRevision())
                                        <button type="button" @click="selectedAction = (selectedAction === 'revise' ? '' : 'revise')"
                                            class="flex items-center justify-between p-3 rounded-xl border text-xs font-semibold transition-all duration-200 text-left cursor-pointer"
                                            :class="selectedAction === 'revise' ? 'border-amber-500 bg-amber-50 dark:bg-amber-950/40 text-amber-700 dark:text-amber-300 ring-2 ring-amber-500/20' : 'border-gray-200 dark:border-slate-700 bg-white dark:bg-slate-800 text-gray-700 dark:text-gray-300 hover:border-amber-300'">
                                            <span class="flex items-center gap-2">
                                                <x-lucide-refresh-ccw class="w-4 h-4 text-amber-600" />
                                                {{ __('Minta Revisi') }}
                                            </span>
                                            <x-lucide-check class="w-4 h-4 text-amber-600" x-show="selectedAction === 'revise'" x-cloak />
                                        </button>
                                    @endif

                                    @if($this->canReject())
                                        <button type="button" @click="selectedAction = (selectedAction === 'reject' ? '' : 'reject')"
                                            class="flex items-center justify-between p-3 rounded-xl border text-xs font-semibold transition-all duration-200 text-left cursor-pointer"
                                            :class="selectedAction === 'reject' ? 'border-red-500 bg-red-50 dark:bg-red-950/40 text-red-700 dark:text-red-300 ring-2 ring-red-500/20' : 'border-gray-200 dark:border-slate-700 bg-white dark:bg-slate-800 text-gray-700 dark:text-gray-300 hover:border-red-300'">
                                            <span class="flex items-center gap-2">
                                                <x-lucide-x class="w-4 h-4 text-red-600" />
                                                {{ __('Tolak Tiket') }}
                                            </span>
                                            <x-lucide-check class="w-4 h-4 text-red-600" x-show="selectedAction === 'reject'" x-cloak />
                                        </button>
                                    @endif
                                </div>
                            </div>

                            {{-- Form Input Berdasarkan Aksi Aktif (Alpine x-show) --}}
                            @if($this->canComplete())
                                <div x-show="selectedAction === 'complete'" x-collapse x-cloak class="pt-3 border-t border-gray-100 dark:border-slate-800 space-y-3">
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
                                                <x-slot name="icon"><x-lucide-check-circle class="w-4 h-4" /></x-slot>
                                            </x-core::button>
                                        </x-slot>
                                    </x-core::confirm-dialog>
                                </div>
                            @endif

                            @if($this->canRequestRevision())
                                <div x-show="selectedAction === 'revise'" x-collapse x-cloak class="pt-3 border-t border-gray-100 dark:border-slate-800 space-y-3">
                                    <x-core::label for="revise_note" class="text-xs font-semibold">
                                        {{ __('Catatan Revisi') }} <span class="text-red-500">*</span>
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
                                                <x-slot name="icon"><x-lucide-send class="w-4 h-4" /></x-slot>
                                            </x-core::button>
                                        </x-slot>
                                    </x-core::confirm-dialog>
                                </div>
                            @endif

                            @if($this->canReject())
                                <div x-show="selectedAction === 'reject'" x-collapse x-cloak class="pt-3 border-t border-gray-100 dark:border-slate-800 space-y-3">
                                    <x-core::label for="reason" class="text-xs font-semibold">
                                        {{ __('Alasan Penolakan') }} <span class="text-red-500">*</span>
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
                                                <x-slot name="icon"><x-lucide-x-circle class="w-4 h-4" /></x-slot>
                                            </x-core::button>
                                        </x-slot>
                                    </x-core::confirm-dialog>
                                </div>
                            @endif
                        @endif
                    @endcan

                    <x-core::button type="button" variant="secondary" wire:click="back" :label="__('Kembali')" class="w-full justify-center">
                        <x-slot name="icon"><x-lucide-arrow-left class="w-4 h-4" /></x-slot>
                    </x-core::button>
                </div>
            </div>
        </div>
    </div>
</div>