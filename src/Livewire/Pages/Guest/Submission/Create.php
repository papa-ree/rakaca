<?php

namespace Paparee\Rakaca\Livewire\Pages\Guest\Submission;

use App\Models\User;
use Bale\Core\Support\Sanitize;
use Bale\Nawasara\Models\NawasaraEndpoint;
use Bale\Nawasara\Services\NawasaraClient;
use Bale\Nawasara\Services\PreflightResult;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Livewire\WithFileUploads;
use Paparee\Rakaca\Enums\SubmissionStatus;
use Paparee\Rakaca\Models\Form;
use Paparee\Rakaca\Models\RakacaService;
use Paparee\Rakaca\Models\RakacaServiceGroup;
use Paparee\Rakaca\Models\RakacaSubmission;
use Paparee\Rakaca\Models\RakacaSubmissionUpload;
use Paparee\Rakaca\Models\Setting;
use Paparee\Rakaca\Services\ApplicantWhatsAppService;
use Paparee\Rakaca\Services\TicketWorkflowService;
use Paparee\Rakaca\Support\FieldValidation;
use Paparee\Rakaca\Support\SubmissionStorage;
use Throwable;

#[Layout('rakaca::layouts.app')]
#[Title('New Submission')]
class Create extends Component
{
    use WithFileUploads;

    protected function uploadPath(string $directory): string
    {
        $slug = session('bale_active_slug');

        return $slug ? "{$slug}/{$directory}" : $directory;
    }

    public ?Form $selectedForm = null;

    /** Dropdown tunggal: `group:{id}` atau `service:{id}`. */
    public string $picker = '';

    public string $group_id = '';

    public string $service_id = '';

    public string $form_id = '';

    public array $items = [];

    /** Hasil preflight per key field: value, available, reason, error, status. */
    #[Locked]
    public array $preflight = [];

    /** Form lengkap sudah pernah dibuka lewat pemeriksaan; edit nilai tidak menyembunyikannya lagi. */
    public bool $preflightUnlocked = false;

    public array $uploads = [];

    /** Sumber berkas: `upload` (berkas sendiri) atau `srikandi` (surat masuk). */
    public string $source = 'upload';

    public string $nomor_naskah = '';

    /** Nomor WhatsApp pemohon yang sedang dicek (guest: milik sendiri, admin: milik pemohon). */
    public string $wa_phone = '';

    #[Locked]
    public array $suratResults = [];

    #[Locked]
    public ?array $surat = null;

    public string $suratError = '';

    /**
     * Temporary file upload disk.
     *
     * - Local environment  → 'local'  (server filesystem, simplest)
     * - Production (APP_ENV=production) → 's3'
     *
     * Pair this with LIVEWIRE_TEMPORARY_FILE_UPLOAD_DISK=s3 in production .env
     * so Livewire's chunk-upload endpoints also target the same disk.
     */
    public function temporaryFileUploadDisk(): string
    {
        return app()->isProduction() ? 's3' : 'local';
    }

    public function mount()
    {
        $this->items = [];

        $this->wa_phone = (string) app(ApplicantWhatsAppService::class)->phone(auth()->user());

        // Pre-select via ?group_id=, ?service_id= atau ?form_id= dari card di portal.
        $initialGroupId = Sanitize::text((string) request()->query('group_id', ''));
        $initialFormId = Sanitize::text((string) request()->query('form_id', ''));
        $initialServiceId = Sanitize::text((string) request()->query('service_id', ''));

        if ($initialGroupId !== '' && RakacaServiceGroup::where('actived', true)->whereKey($initialGroupId)->exists()) {
            $this->pickGroup($initialGroupId);
        }

        if ($initialFormId !== '' && Validator::make(['form_id' => $initialFormId], ['form_id' => 'uuid|exists:rakaca_forms,id'])->passes()) {
            $form = Form::where('actived', true)->find($initialFormId);
            if ($form) {
                $this->group_id = '';
                $this->service_id = $form->rakaca_service_id;
                $this->form_id = $form->id;
                $this->picker = $this->pickerForService($this->service_id);
                $this->updatedFormId($this->form_id);

                return;
            }
        }

        if ($initialServiceId !== '' && Validator::make(['service_id' => $initialServiceId], ['service_id' => 'uuid|exists:rakaca_services,id'])->passes()) {
            $this->selectService($initialServiceId);
        }
    }

    /** Group dengan 2+ layanan berform tampil sebagai card; 1 layanan langsung membuka form. */
    public function pickGroup(string $id): void
    {
        if (! RakacaServiceGroup::where('actived', true)->whereKey($id)->exists()) {
            return;
        }

        $services = $this->groupServices($id);

        $this->group_id = $services->count() > 1 ? $id : '';
        $this->picker = 'group:'.$id;
        $this->service_id = '';
        $this->selectedForm = null;
        $this->form_id = '';
        $this->items = [];

        if ($services->count() === 1) {
            $this->selectService($services->first()->id);
        }
    }

    public function updatedPicker(string $value): void
    {
        [$type, $id] = array_pad(explode(':', $value, 2), 2, '');

        if ($type === 'group') {
            $this->pickGroup($id);

            return;
        }

        $this->group_id = '';
        $this->selectService($id);
    }

    public function updatedServiceId($value): void
    {
        if (empty($value)) {
            $this->selectedForm = null;
            $this->form_id = '';
            $this->items = [];

            return;
        }

        $form = Form::where('actived', true)->where('rakaca_service_id', $value)->first();

        if (! $form) {
            $this->selectedForm = null;
            $this->form_id = '';
            $this->items = [];

            return;
        }

        $this->form_id = $form->id;
        $this->updatedFormId($form->id);
    }

    public function selectService(string $id): void
    {
        $this->service_id = $id;
        $this->picker = $this->pickerForService($id);
        $this->updatedServiceId($id);
    }

    public function updatedFormId($value)
    {
        $this->preflight = [];
        $this->preflightUnlocked = false;

        if (empty($value)) {
            $this->selectedForm = null;
            $this->items = [];

            return;
        }

        $this->selectedForm = Form::with('service')->where('actived', true)->find($value);

        if ($this->selectedForm && $this->selectedForm->meta && isset($this->selectedForm->meta['fields'])) {
            $this->items = [];
            foreach ($this->selectedForm->meta['fields'] as $field) {
                if (($field['type'] ?? 'string') === 'information') {
                    continue;
                }

                $this->items[$field['key']] = match ($field['type'] ?? 'string') {
                    'checkbox' => false,
                    'checkboxes' => [],
                    default => '',
                };
            }
        }
    }

    public function updatedItems($value, $key): void
    {
        // Nilai berubah = hasil lama tidak lagi mewakili input, pemeriksaan diulang.
        unset($this->preflight[$key]);
    }

    /** Field yang memerlukan pemeriksaan Nawasara sebelum form bisa dikirim. */
    public function preflightFields(): array
    {
        $fields = [];

        foreach ($this->selectedForm?->meta['fields'] ?? [] as $field) {
            if (($field['preflight_endpoint_id'] ?? '') === '') {
                continue;
            }

            $fields[$field['key']] = $field;
        }

        return $fields;
    }

    public function preflightPassed(): bool
    {
        foreach ($this->preflightFields() as $key => $field) {
            $value = trim((string) ($this->items[$key] ?? ''));

            if ($value === '') {
                if ($field['required'] ?? false) {
                    return false;
                }

                continue;
            }

            $result = $this->preflight[$key] ?? null;

            if (! is_array($result)
                || ($result['value'] ?? null) !== $value
                || ($result['error'] ?? null) !== null
                || ($result['available'] ?? null) !== true) {
                return false;
            }
        }

        return true;
    }

    public function checkPreflight(): void
    {
        $this->resetErrorBag('preflight');

        foreach (array_keys($this->preflightFields()) as $key) {
            $this->validateOnly("items.{$key}");
        }

        if (! $this->runPreflight()) {
            $this->addError('preflight', __('Periksa kembali isian yang ditandai sebelum melanjutkan.'));

            return;
        }

        $this->preflightUnlocked = true;
    }

    public function ubahPreflight(): void
    {
        $this->preflight = [];
        $this->resetErrorBag('preflight');
    }

    /** Jalankan pemeriksaan untuk semua field preflight; simpan hasil per key. */
    protected function runPreflight(): bool
    {
        $passed = true;

        foreach ($this->preflightFields() as $key => $field) {
            $value = trim((string) ($this->items[$key] ?? ''));

            if ($value === '') {
                unset($this->preflight[$key]);

                if ($field['required'] ?? false) {
                    $passed = false;
                }

                continue;
            }

            $result = $this->checkValue($field, $value);

            $this->preflight[$key] = ['value' => $value] + $result->toArray();

            if (! $result->passed()) {
                $passed = false;
            }
        }

        return $passed;
    }

    protected function checkValue(array $field, string $value): PreflightResult
    {
        $model = NawasaraEndpoint::class;

        if (! class_exists($model)) {
            return new PreflightResult(null, null, __('Pemeriksaan Nawasara tidak tersedia.'), 0);
        }

        $endpoint = $model::with('connection')->find($field['preflight_endpoint_id'] ?? '');

        if ($endpoint === null) {
            return new PreflightResult(null, null, __('Endpoint pemeriksaan tidak ditemukan.'), 0);
        }

        return app(NawasaraClient::class)->check($endpoint, $value);
    }

    public function pilihUpload(): void
    {
        $this->source = 'upload';
        $this->resetSurat();
    }

    public function pilihSrikandi(): void
    {
        $this->source = 'srikandi';
        $this->uploads = [];

        foreach ($this->selectedForm?->meta['fields'] ?? [] as $field) {
            if (($field['type'] ?? null) === 'file') {
                $this->items[$field['key']] = '';
            }
        }
    }

    public function cariSurat(): void
    {
        $this->resetSurat();

        $nomor = trim($this->nomor_naskah);

        if ($nomor === '') {
            $this->addError('nomor_naskah', __('Nomor naskah wajib diisi.'));

            return;
        }

        // Nomor harus persis: pencarian LIKE akan membocorkan surat ke siapa pun
        // yang menebak sebagian nomor.
        $this->suratResults = DB::table('srikandi_naskah')
            ->where('sumber', 'rak-srikandi')
            ->where('nomor_naskah', $nomor)
            ->orderByDesc('tanggal_naskah')
            ->limit(3)
            ->get(['id', 'nomor_naskah', 'tanggal_naskah', 'hal', 'ringkasan', 'pengirim'])
            ->map(fn ($row) => (array) $row)
            ->all();

        if ($this->suratResults === []) {
            $this->suratError = __('Surat tidak ditemukan. Pastikan nomor naskah lengkap, atau coba beberapa saat lagi.');
        }
    }

    public function gunakanSurat(string $id): void
    {
        foreach ($this->suratResults as $row) {
            if ((string) $row['id'] === $id) {
                $this->surat = $row + [
                    'sumber' => 'rak-srikandi',
                    'dipilih_pada' => now()->toISOString(),
                ];

                return;
            }
        }
    }

    public function gantiSurat(): void
    {
        $this->resetSurat();
    }

    private function resetSurat(): void
    {
        $this->surat = null;
        $this->suratResults = [];
        $this->suratError = '';
    }

    protected function rules(): array
    {
        $rules = [
            'form_id' => ['required', 'uuid', Rule::exists('rakaca_forms', 'id')->where('actived', true)],
            'source' => 'required|in:upload,srikandi',
            'nomor_naskah' => 'nullable|string|max:191',
            'uploads' => 'nullable|array|max:3',
            'uploads.*' => 'file|mimes:pdf|max:5120',
        ];

        if ($this->selectedForm && $this->selectedForm->meta && isset($this->selectedForm->meta['fields'])) {
            foreach ($this->selectedForm->meta['fields'] as $field) {
                $type = $field['type'] ?? 'string';
                $required = $field['required'] ?? false;
                $maxLength = FieldValidation::maxLength($field) ?? 0;

                if ($type === 'information') {
                    continue;
                }

                if ($type === 'file') {
                    // Surat Srikandi sudah mewakili berkas, jadi field file tidak wajib.
                    $rule = $required && $this->source !== 'srikandi'
                        ? 'required|file|max:10240|mimes:pdf,jpg,jpeg,png,doc,docx,xls,xlsx,zip'
                        : 'nullable|file|max:10240|mimes:pdf,jpg,jpeg,png,doc,docx,xls,xlsx,zip';
                } elseif (in_array($type, ['select', 'radio'], true)) {
                    $options = $field['options'] ?? [];
                    $rule = $required
                        ? 'required|string|in:'.implode(',', $options)
                        : 'nullable|string|in:'.implode(',', $options);
                    if (empty($options)) {
                        $rule = $required ? 'required|string|max:10000' : 'nullable|string|max:10000';
                    }
                } elseif ($type === 'checkboxes') {
                    $options = $field['options'] ?? [];
                    $rule = $required ? 'required|array|min:1' : 'nullable|array';
                    if (! empty($options)) {
                        $rules["items.{$field['key']}.*"] = 'string|in:'.implode(',', $options);
                    }
                } elseif ($type === 'time') {
                    $rule = $required ? 'required|date_format:H:i' : 'nullable|date_format:H:i';
                } else {
                    $prefix = $required ? 'required' : 'nullable';
                    $rule = $prefix.'|string|max:'.($maxLength > 0 ? $maxLength : 10000);
                    if ($type === 'number') {
                        $rule = $maxLength > 0
                            ? $prefix.'|numeric|digits_between:1,'.$maxLength
                            : $prefix.'|numeric';
                    } elseif ($type === 'email') {
                        $rule = $prefix.'|email|max:255';
                    }
                }

                $constraints = is_array($rule) ? $rule : explode('|', $rule);

                if ($constraint = FieldValidation::constraints($field)) {
                    $constraints[] = $constraint;
                }

                $rules["items.{$field['key']}"] = $constraints;
            }
        }

        return $rules;
    }

    protected function validationAttributes(): array
    {
        $attributes = [
            'form_id' => __('Form'),
        ];

        if ($this->selectedForm && $this->selectedForm->meta && isset($this->selectedForm->meta['fields'])) {
            foreach ($this->selectedForm->meta['fields'] as $field) {
                $attributes["items.{$field['key']}"] = $field['label'];
            }
        }

        return $attributes;
    }

    public function save()
    {
        $this->validate();

        // Gerbang nomor WhatsApp: hanya berlaku saat operator menyalakannya.
        if (Setting::whatsappVerificationRequired() && ! $this->waVerified()) {
            $this->addError('wa_phone', __('Nomor WhatsApp pemohon belum terverifikasi.'));

            return;
        }

        // Server-side re-check: nilai bisa berubah setelah pemeriksaan di UI.
        if ($this->preflightFields() !== [] && ! $this->runPreflight()) {
            $this->addError('preflight', __('Isian yang perlu diperiksa belum lolos. Periksa ulang dan coba lagi.'));

            return;
        }

        if ($this->source === 'srikandi' && ! $this->surat) {
            $this->addError('source', __('Pilih salah satu surat yang ditemukan.'));

            return;
        }

        if ($this->source === 'upload' && $this->uploads === []) {
            $this->addError('source', __('Unggah minimal satu berkas atau gunakan surat Srikandi.'));

            return;
        }

        $itemsToSave = $this->items;

        // Sanitize all string inputs
        foreach ($itemsToSave as $key => $value) {
            if (is_string($value)) {
                $itemsToSave[$key] = Sanitize::text($value);
            } elseif (is_bool($value) || is_numeric($value)) {
                // keep as is for checkbox/number
            }
        }

        // Handle file uploads from dynamic fields — store to public disk and replace with path
        foreach ($this->selectedForm?->meta['fields'] ?? [] as $field) {
            $key = $field['key'] ?? null;
            if (($field['type'] ?? null) === 'file' && isset($itemsToSave[$key]) && is_object($itemsToSave[$key])) {
                $file = $itemsToSave[$key];
                if ($file instanceof TemporaryUploadedFile) {
                    $itemsToSave[$key] = $file->store($this->uploadPath('rakaca-submissions'), SubmissionStorage::disk());
                } elseif (method_exists($file, 'store')) {
                    $itemsToSave[$key] = $file->store($this->uploadPath('rakaca-submissions'), SubmissionStorage::disk());
                }
            }
        }

        $items = [
            'id' => Str::uuid()->toString(),
            'created_at' => now()->toISOString(),
            'updated_at' => now()->toISOString(),
            'data' => $itemsToSave,
        ];

        // Salinan metadata surat; baris Srikandi bisa berubah/hilang kapan saja.
        if ($this->surat) {
            $items['srikandi'] = $this->surat;
        }

        // Jejak hasil preflight untuk audit; view detail hanya membaca items['data'].
        if ($this->preflight !== []) {
            $items['_preflight'] = $this->preflight;
        }

        $submission = RakacaSubmission::create([
            'user_uuid' => $this->applicantUuid(),
            'rakaca_form_id' => $this->form_id,
            'code' => strtoupper(uniqid('sub_')),
            'status' => SubmissionStatus::MenungguBerkas->value,
            'items' => $items,
        ]);

        // Handle multi-upload zone (pdf, max 3, 5MB each) — separate table
        foreach ($this->uploads as $file) {
            if ($file instanceof TemporaryUploadedFile) {
                $path = $file->store($this->uploadPath('rakaca-submission-uploads'), SubmissionStorage::disk());
                RakacaSubmissionUpload::create([
                    'rakaca_submission_id' => $submission->id,
                    'user_uuid' => $this->applicantUuid(),
                    'file_path' => $path,
                    'original_name' => Sanitize::text($file->getClientOriginalName()),
                    'mime_type' => $file->getMimeType(),
                    'size' => $file->getSize(),
                ]);
            }
        }

        // Form awal sudah membawa berkas final (upload atau surat Srikandi),
        // jadi langsung masuk antrean review tanpa tahap "lengkapi berkas".
        $notified = app(TicketWorkflowService::class, ['submission' => $submission])->submitFiles();

        if (! $notified) {
            $this->dispatch('toast', message: __('Nomor WhatsApp Anda belum tersedia, notifikasi tidak dikirim.'), type: 'warning');
        }

        $this->afterSave($submission);
    }

    /**
     * Pemilik pengajuan. Halaman guest memakai user yang login; halaman admin
     * meng-override agar pengajuan dibuat atas nama user terdaftar.
     */
    protected function applicantUuid(): string
    {
        return (string) auth()->user()->uuid;
    }

    /** User yang mengajukan: guest = user login, admin = pemohon yang dipilih. */
    protected function applicant(): ?User
    {
        $uuid = auth()->guest() ? '' : $this->applicantUuid();

        return $uuid === '' ? null : User::query()->where('uuid', $uuid)->first();
    }

    protected function waVerified(): bool
    {
        return app(ApplicantWhatsAppService::class)->isVerified($this->applicant());
    }

    /** Data untuk kartu verifikasi WhatsApp di form. */
    protected function whatsappState(): array
    {
        $required = Setting::whatsappVerificationRequired();

        return [
            'whatsappRequired' => $required,
            'waVerified' => $this->waVerified(),
        ];
    }

    /**
     * Cek nomor yang diisi ke GOWA. Status terverifikasi selalu dibaca ulang
     * dari database saat render, jadi tidak ada properti yang bisa basi.
     */
    public function cekWa(): void
    {
        $this->resetErrorBag('wa_phone');
        $this->wa_phone = Sanitize::phone($this->wa_phone);

        $applicant = $this->applicant();

        if ($applicant === null) {
            $this->addError('wa_phone', __('Pemohon tidak ditemukan.'));

            return;
        }

        $service = app(ApplicantWhatsAppService::class);

        if (! $service->waraReady()) {
            $this->addError('wa_phone', __('Gateway WhatsApp belum siap. Coba lagi nanti.'));

            return;
        }

        try {
            $verified = $service->checkAndStore($applicant, $this->wa_phone);
        } catch (Throwable) {
            $this->addError('wa_phone', __('Gagal memeriksa nomor WhatsApp. Coba lagi.'));

            return;
        }

        if (! $verified) {
            $this->addError('wa_phone', __('Nomor tidak terdaftar di WhatsApp. Gunakan nomor Indonesia aktif, contoh 0812xxxx.'));

            return;
        }

        $this->wa_phone = (string) $service->phone($applicant->fresh());
        $this->dispatch('toast', message: __('Nomor WhatsApp terverifikasi.'), type: 'success');
    }

    protected function afterSave(RakacaSubmission $submission): void
    {
        session()->flash('success', 'Pengajuan berhasil dikirim.');
        $this->redirectRoute('rakaca.guest-dashboard.index', navigate: true);
    }

    public function removeFile(int $index): void
    {
        if (isset($this->uploads[$index])) {
            unset($this->uploads[$index]);
            $this->uploads = array_values($this->uploads);
        }

        $this->resetValidation('uploads');
    }

    protected function messages(): array
    {
        return [
            'form_id.required' => __('Formulir wajib dipilih.'),
            'form_id.uuid' => __('Formulir tidak valid.'),
            'form_id.exists' => __('Formulir tidak ditemukan.'),
            'source.required' => __('Pilih sumber berkas.'),
            'source.in' => __('Sumber berkas tidak valid.'),
            'nomor_naskah.max' => __('Nomor naskah terlalu panjang.'),
            'uploads.array' => __('Berkas tidak valid.'),
            'uploads.max' => __('Maksimal 3 berkas.'),
            'uploads.*.file' => __('Berkas tidak valid.'),
            'uploads.*.mimes' => __('Berkas harus berformat PDF.'),
            'uploads.*.max' => __('Ukuran berkas maksimal 5 MB.'),
        ];
    }

    public function render()
    {
        return view('rakaca::livewire.pages.guest.submission.create', [
            'pickerItems' => $this->pickerItems(),
            'preflightFields' => $this->preflightFields(),
            'preflightPassed' => $this->preflightPassed(),
            ...$this->whatsappState(),
            ...$this->selectionData(),
        ]);
    }

    /** Data card layanan saat sebuah group dipilih (2+ layanan). */
    protected function selectionData(): array
    {
        if ($this->group_id === '') {
            return ['group' => null, 'services' => collect()];
        }

        return [
            'group' => RakacaServiceGroup::where('actived', true)->find($this->group_id),
            'services' => $this->groupServices($this->group_id),
        ];
    }

    /** Layanan yang bisa diajukan dalam satu group: aktif dan punya form aktif. */
    protected function groupServices(string $groupId)
    {
        return RakacaService::where('actived', true)
            ->where('rakaca_service_group_id', $groupId)
            ->whereHas('forms', fn ($q) => $q->where('actived', true))
            ->with(['forms' => fn ($q) => $q->where('actived', true)])
            ->orderBy('name')
            ->get();
    }

    protected function pickerForService(string $serviceId): string
    {
        $service = RakacaService::find($serviceId);

        if (! $service) {
            return '';
        }

        return $service->rakaca_service_group_id
            ? 'group:'.$service->rakaca_service_group_id
            : 'service:'.$service->id;
    }

    /** Dropdown: group (dengan jumlah layanan) + layanan tanpa group. */
    protected function pickerItems(): array
    {
        $eligible = fn ($q) => $q->where('actived', true)->whereHas('forms', fn ($f) => $f->where('actived', true));

        $groups = RakacaServiceGroup::where('actived', true)
            ->whereHas('services', $eligible)
            ->withCount(['services' => $eligible])
            ->orderBy('name')
            ->get()
            ->map(fn (RakacaServiceGroup $group): array => [
                'id' => 'group:'.$group->id,
                'label' => $group->name.' ('.$group->services_count.' '.__('layanan').')',
            ]);

        $services = RakacaService::where('actived', true)
            ->whereNull('rakaca_service_group_id')
            ->whereHas('forms', fn ($q) => $q->where('actived', true))
            ->orderBy('name')
            ->get()
            ->map(fn (RakacaService $service): array => [
                'id' => 'service:'.$service->id,
                'label' => $service->name,
            ]);

        return $groups->concat($services)->values()->all();
    }
}
