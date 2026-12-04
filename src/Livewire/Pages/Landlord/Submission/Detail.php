<?php

namespace Paparee\Rakaca\Livewire\Pages\Landlord\Submission;

use Bale\Core\Support\Sanitize;
use Illuminate\Support\Facades\Route;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Paparee\Rakaca\Enums\SubmissionStatus;
use Paparee\Rakaca\Models\RakacaSubmission;
use Paparee\Rakaca\Services\ApplicantWhatsAppService;
use Paparee\Rakaca\Services\TicketWorkflowService;
use Paparee\Rakaca\Support\FieldValidation;

#[Layout('rakaca::layouts.app')]
#[Title('Detail Pengajuan')]
class Detail extends Component
{
    public RakacaSubmission $submission;

    public string $selectedAction = '';

    public array $resolution = [];

    public string $reason = '';

    public string $revise_note = '';

    protected function rules(): array
    {
        $minChars = config('rakaca.ticket.rejection_min_chars', 10);

        $rules = [
            'selectedAction' => 'required|in:complete,revise,reject',
            'reason' => [
                'exclude_unless:selectedAction,reject',
                'required',
                'string',
                "min:{$minChars}",
                'max:5000',
            ],
            'revise_note' => [
                'exclude_unless:selectedAction,revise',
                'required',
                'string',
                'min:5',
                'max:5000',
            ],
        ];

        $fields = $this->fields();

        if (empty($fields)) {
            $rules['resolution.manual_result'] = [
                'exclude_unless:selectedAction,complete',
                'required',
                'string',
                'max:10000',
            ];
        } else {
            foreach ($fields as $field) {
                $key = (string) ($field['key'] ?? '');
                if ($key === '') {
                    continue;
                }

                $type = $field['type'] ?? 'string';
                $fieldRequired = (bool) ($field['required'] ?? false);
                $maxLength = FieldValidation::maxLength($field) ?? 0;

                if ($type === 'information') {
                    continue;
                }

                $constraints = match ($type) {
                    'number' => $maxLength > 0
                        ? ['numeric', 'digits_between:1,'.$maxLength]
                        : ['numeric'],
                    'email' => ['email', 'max:255'],
                    'date' => ['date'],
                    'time' => ['date_format:H:i'],
                    'select', 'radio' => ! empty($field['options'])
                        ? ['string', 'in:'.implode(',', $field['options'])]
                        : ['string'],
                    'checkboxes' => ['array'],
                    'checkbox' => ['boolean'],
                    default => ['string', 'max:'.($maxLength > 0 ? $maxLength : 10000)],
                };

                if ($type === 'checkboxes' && ! empty($field['options'])) {
                    $rules["resolution.{$key}.*"] = ['string', 'in:'.implode(',', $field['options'])];
                }

                $base = $fieldRequired
                    ? ['exclude_unless:selectedAction,complete', 'required']
                    : ['nullable'];

                $rules["resolution.{$key}"] = array_merge($base, $constraints);

                if ($constraint = FieldValidation::constraints($field)) {
                    $rules["resolution.{$key}"][] = $constraint;
                }
            }
        }

        return $rules;
    }

    protected function messages(): array
    {
        return [
            'selectedAction.required' => __('Pilih aksi tiket terlebih dahulu.'),
            'selectedAction.in' => __('Aksi tiket tidak valid.'),
            'reason.required' => __('Alasan penolakan wajib diisi.'),
            'reason.min' => __('Alasan penolakan minimal :min karakter.'),
            'revise_note.required' => __('Catatan revisi wajib diisi.'),
            'revise_note.min' => __('Catatan revisi minimal :min karakter.'),
            'resolution.manual_result.required' => __('Hasil layanan wajib diisi untuk menyelesaikan tiket.'),
        ];
    }

    protected function validationAttributes(): array
    {
        $attributes = [
            'selectedAction' => __('Aksi Tiket'),
            'reason' => __('Alasan Penolakan'),
            'revise_note' => __('Catatan Revisi'),
        ];

        foreach ($this->fields() as $field) {
            $attributes["resolution.{$field['key']}"] = $field['label'] ?? $field['key'];
        }

        return $attributes;
    }

    public function selectAction(string $action): void
    {
        if ($this->selectedAction === $action) {
            $this->selectedAction = '';
        } else {
            $this->selectedAction = $action;
        }

        $this->resetValidation();
    }

    public function mount(RakacaSubmission $submission): void
    {
        if (! auth()->user()->can('submission.read')) {
            abort(403);
        }

        $this->submission = $submission->load([
            'form.service',
            'user.profile',
            'uploads',
            'response.processedBy',
            'response.resolvedBy',
        ]);

        // Nomor bisa berubah sejak pengajuan dibuat; periksa ulang hanya bila
        // hasil yang tersimpan sudah tidak cocok. Tombol tetap nonaktif sampai
        // job selesai — tidak ada polling.
        app(ApplicantWhatsAppService::class)->queueVerification($this->submission->user);

        $this->resolution = $this->submission->response?->resolution_data ?? [];
        $this->reason = $this->submission->response?->rejection_reason ?? '';
        $this->revise_note = $this->submission->response?->revise_note ?? '';
    }

    public function getStatusAttr(): SubmissionStatus
    {
        $status = $this->submission->status;

        return $status instanceof SubmissionStatus
            ? $status
            : SubmissionStatus::fromLegacy((string) $this->submission->getRawOriginal('status'));
    }

    public function fields(): array
    {
        return $this->submission->form?->response_form_schema ?? [];
    }

    public function canTakeOver(): bool
    {
        return $this->getStatusAttr() === SubmissionStatus::SiapDireview;
    }

    public function canReject(): bool
    {
        return in_array($this->getStatusAttr(), [SubmissionStatus::SiapDireview, SubmissionStatus::Diproses], true);
    }

    public function canRequestRevision(): bool
    {
        return $this->getStatusAttr() === SubmissionStatus::Diproses;
    }

    public function canComplete(): bool
    {
        return $this->getStatusAttr() === SubmissionStatus::Diproses;
    }

    public function takeOver(): void
    {
        if (! auth()->user()->can('submission.update')) {
            abort(403);
        }

        app(TicketWorkflowService::class, ['submission' => $this->submission])->takeOver();

        $this->dispatch('toast', message: __('Tiket diambil alih (diproses).'), type: 'success');
        $this->redirectRoute('rakaca.landlord.submission.detail', ['submission' => $this->submission->id], navigate: true);
    }

    /**
     * Tombol chat hanya tampil bila nomor ada dan Samvada bisa dibuka.
     */
    public function getChatVisibleProperty(): bool
    {
        return Route::has('samvada.inbox')
            && auth()->user()?->can('samvada.read')
            && filled($this->submission->user?->profile?->phone);
    }

    /**
     * Tombol aktif hanya setelah nomor terverifikasi ada di WhatsApp.
     */
    public function getCanChatProperty(): bool
    {
        return $this->chatVisible
            && app(ApplicantWhatsAppService::class)->isVerified($this->submission->user);
    }

    /**
     * Status verifikasi WhatsApp nomor profil pemohon.
     *
     * `null` = nomor profil kosong (badge tidak ditampilkan).
     *
     * @return 'unchecked'|'verified'|'unverified'|null
     */
    public function getWhatsappStatusProperty(): ?string
    {
        $service = app(ApplicantWhatsAppService::class);
        $user = $this->submission->user;

        if ($service->phone($user) === null) {
            return null;
        }

        if ($service->needsVerification($user)) {
            return 'unchecked';
        }

        return $service->isVerified($user) ? 'verified' : 'unverified';
    }

    public function checkWhatsAppVerification(): void
    {
        if (! auth()->user()->can('submission.read')) {
            abort(403);
        }

        $service = app(ApplicantWhatsAppService::class);

        if (! $service->waraReady()) {
            $this->dispatch('toast', message: __('Gateway WhatsApp belum siap.'), type: 'error');

            return;
        }

        try {
            $service->verify($this->submission->user->uuid);
        } catch (\Throwable $e) {
            report($e);
            $this->dispatch('toast', message: __('Gagal memeriksa WhatsApp, coba lagi.'), type: 'error');

            return;
        }

        $this->dispatch('toast', message: $service->isVerified($this->submission->user)
            ? __('Nomor WhatsApp terverifikasi.')
            : __('Nomor tidak terdaftar di WhatsApp.'), type: 'success');
    }

    public function openChat(): void
    {
        if (! $this->canChat) {
            abort(403);
        }

        $url = app(ApplicantWhatsAppService::class)->chatUrl($this->submission);

        if ($url === null) {
            $this->dispatch('toast', message: __('Samvada belum tersedia.'), type: 'error');

            return;
        }

        $this->redirect($url, navigate: true);
    }

    public function executeAction(): void
    {
        if (! auth()->user()->can('submission.update')) {
            abort(403);
        }

        $this->validate();

        $service = app(TicketWorkflowService::class, ['submission' => $this->submission]);
        $notified = true;

        if ($this->selectedAction === 'complete') {
            if (! $this->canComplete()) {
                abort(403, __('Hanya tiket diproses yang bisa diselesaikan.'));
            }

            $resolution = [];
            foreach ($this->resolution as $key => $value) {
                $resolution[$key] = is_string($value) ? Sanitize::text($value) : $value;
            }

            $notified = $service->complete($resolution);
            $this->dispatch('toast', message: __('Tiket diselesaikan.'), type: 'success');
        } elseif ($this->selectedAction === 'revise') {
            if (! $this->canRequestRevision()) {
                abort(403, __('Hanya tiket diproses yang bisa diminta revisi.'));
            }

            $note = Sanitize::text($this->revise_note);
            $notified = $service->requestRevision($note);
            $this->dispatch('toast', message: __('Permintaan revisi dikirim.'), type: 'success');
        } elseif ($this->selectedAction === 'reject') {
            if (! $this->canReject()) {
                abort(403, __('Hanya tiket siap-direview atau diproses yang bisa ditolak.'));
            }

            $reason = Sanitize::text($this->reason);
            $notified = $service->reject($reason);
            $this->dispatch('toast', message: __('Tiket ditolak.'), type: 'success');
        }

        if (! $notified) {
            $this->dispatch('toast', message: __('Nomor WhatsApp pemohon kosong, notifikasi tidak dikirim.'), type: 'warning');
        }

        $this->redirectRoute('rakaca.landlord.submission.detail', ['submission' => $this->submission->id], navigate: true);
    }

    public function back(): void
    {
        $this->redirectRoute('rakaca.landlord.submission.index', navigate: true);
    }

    public function render()
    {
        return view('rakaca::livewire.pages.landlord.submission.detail');
    }
}
