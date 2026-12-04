<?php

namespace Paparee\Rakaca\Livewire\Pages\Guest\Submission;

use Bale\Core\Support\Sanitize;
use Illuminate\Support\Facades\Storage;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithFileUploads;
use Paparee\Rakaca\Enums\SubmissionStatus;
use Paparee\Rakaca\Models\RakacaSubmission;
use Paparee\Rakaca\Models\RakacaSubmissionUpload;
use Paparee\Rakaca\Services\TicketWorkflowService;
use Paparee\Rakaca\Support\FieldValidation;
use Paparee\Rakaca\Support\SubmissionStorage;

#[Layout('rakaca::layouts.app')]
#[Title('Upload Berkas')]
class Edit extends Component
{
    use WithFileUploads;

    public ?RakacaSubmission $submission = null;

    public array $items = [];

    public array $uploads = [];

    public ?array $surat = null;

    protected function uploadPath(string $directory): string
    {
        $slug = session('bale_active_slug');

        return $slug ? "{$slug}/{$directory}" : $directory;
    }

    public function mount(RakacaSubmission $submission)
    {
        if ($submission->user_uuid !== auth()->user()->uuid) {
            abort(403);
        }

        if (! in_array($submission->status, [SubmissionStatus::MenungguBerkas, SubmissionStatus::MenungguRevisi], true)) {
            session()->flash('error', 'Hanya tiket dengan status Menunggu Berkas atau Menunggu Revisi yang bisa dilengkapi.');
            $this->redirectRoute('rakaca.guest.submission.index', navigate: true);

            return;
        }

        $this->submission = $submission->load(['form', 'uploads', 'response']);
        $this->items = $submission->items['data'] ?? [];
        $this->surat = $submission->items['srikandi'] ?? null;

        // Field yang ditambahkan setelah pengajuan dibuat belum punya nilai.
        foreach ($this->submission->form?->meta['fields'] ?? [] as $field) {
            $key = $field['key'] ?? null;

            if ($key === null || $key === '' || array_key_exists($key, $this->items) || ($field['type'] ?? 'string') === 'information') {
                continue;
            }

            $this->items[$key] = match ($field['type'] ?? 'string') {
                'checkbox' => false,
                'checkboxes' => [],
                default => '',
            };
        }
    }

    protected function rules(): array
    {
        $rules = [
            'uploads' => 'nullable|array|max:3',
            'uploads.*' => 'file|mimes:pdf|max:5120',
        ];

        if ($this->submission && $this->submission->form && $this->submission->form->meta && isset($this->submission->form->meta['fields'])) {
            foreach ($this->submission->form->meta['fields'] as $field) {
                $type = $field['type'] ?? 'string';
                $required = $field['required'] ?? false;
                $maxLength = FieldValidation::maxLength($field) ?? 0;

                if ($type === 'information') {
                    continue;
                }

                if ($type === 'file') {
                    // Surat Srikandi sudah mewakili berkas, jadi field file tidak diminta.
                    if ($this->surat) {
                        continue;
                    }

                    $current = $this->items[$field['key']] ?? null;
                    $isExistingPath = is_string($current) && ! empty($current);
                    if ($required && ! $isExistingPath) {
                        $rule = 'required|file|max:10240|mimes:pdf,jpg,jpeg,png,doc,docx,xls,xlsx,zip';
                    } elseif ($isExistingPath) {
                        $rule = is_object($current)
                            ? 'nullable|file|max:10240|mimes:pdf,jpg,jpeg,png,doc,docx,xls,xlsx,zip'
                            : 'nullable|string|max:10000';
                    } else {
                        $rule = 'nullable|file|max:10240|mimes:pdf,jpg,jpeg,png,doc,docx,xls,xlsx,zip';
                    }
                } elseif (in_array($type, ['select', 'radio'], true)) {
                    $options = $field['options'] ?? [];
                    $rule = ! empty($options)
                        ? ($required ? 'required|string|in:'.implode(',', $options) : 'nullable|string|in:'.implode(',', $options))
                        : ($required ? 'required|string|max:10000' : 'nullable|string|max:10000');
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
                    $rule = match ($type) {
                        'number' => $maxLength > 0
                            ? $prefix.'|numeric|digits_between:1,'.$maxLength
                            : $prefix.'|numeric',
                        'email' => $prefix.'|email|max:255',
                        default => $prefix.'|string|max:'.($maxLength > 0 ? $maxLength : 10000),
                    };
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
        $attributes = [];

        if ($this->submission && $this->submission->form && $this->submission->form->meta && isset($this->submission->form->meta['fields'])) {
            foreach ($this->submission->form->meta['fields'] as $field) {
                $attributes["items.{$field['key']}"] = $field['label'];
            }
        }

        return $attributes;
    }

    public function saveItems()
    {
        if (! in_array($this->submission->status, [SubmissionStatus::MenungguBerkas, SubmissionStatus::MenungguRevisi], true)) {
            abort(403);
        }

        $this->validate();

        $itemsToSave = $this->items;

        foreach ($itemsToSave as $key => $value) {
            if (is_string($value)) {
                $itemsToSave[$key] = Sanitize::text($value);
            }
        }

        foreach ($this->submission?->form?->meta['fields'] ?? [] as $field) {
            $key = $field['key'] ?? null;
            if (($field['type'] ?? null) === 'file' && isset($itemsToSave[$key]) && is_object($itemsToSave[$key])) {
                $file = $itemsToSave[$key];
                if (method_exists($file, 'store')) {
                    $itemsToSave[$key] = $file->store($this->uploadPath('rakaca-submissions'), SubmissionStorage::disk());
                }
            }
        }

        $items = [
            'id' => $this->submission->items['id'] ?? $this->submission->id,
            'created_at' => $this->submission->items['created_at'] ?? $this->submission->created_at->toISOString(),
            'updated_at' => now()->toISOString(),
            'data' => $itemsToSave,
        ];

        // Snapshot surat jangan hilang saat form disimpan ulang.
        if ($this->surat) {
            $items['srikandi'] = $this->surat;
        }

        $this->submission->update(['items' => $items]);

        $existingCount = $this->submission->uploads()->count();
        $remaining = 3 - $existingCount;
        foreach (array_slice($this->uploads, 0, $remaining) as $file) {
            if (method_exists($file, 'store')) {
                $path = $file->store($this->uploadPath('rakaca-submission-uploads'), SubmissionStorage::disk());
                RakacaSubmissionUpload::create([
                    'rakaca_submission_id' => $this->submission->id,
                    'user_uuid' => auth()->user()->uuid,
                    'file_path' => $path,
                    'original_name' => Sanitize::text($file->getClientOriginalName()),
                    'mime_type' => $file->getMimeType(),
                    'size' => $file->getSize(),
                ]);
            }
        }

        $this->dispatch('toast', message: 'Data berhasil disimpan.', type: 'success');
    }

    public function submitFiles()
    {
        if (! in_array($this->submission->status, [SubmissionStatus::MenungguBerkas, SubmissionStatus::MenungguRevisi], true)) {
            abort(403);
        }

        $this->saveItems();

        $notified = app(TicketWorkflowService::class, ['submission' => $this->submission])->submitFiles();

        $this->dispatch('toast', message: 'Berkas berhasil dikirim untuk review.', type: 'success');

        if (! $notified) {
            $this->dispatch('toast', message: __('Nomor WhatsApp Anda belum tersedia, notifikasi tidak dikirim.'), type: 'warning');
        }

        $this->redirectRoute('rakaca.guest.submission.index', navigate: true);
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
            'uploads.array' => __('Berkas tidak valid.'),
            'uploads.max' => __('Maksimal 3 berkas.'),
            'uploads.*.file' => __('Berkas tidak valid.'),
            'uploads.*.mimes' => __('Berkas harus berformat PDF.'),
            'uploads.*.max' => __('Ukuran berkas maksimal 5 MB.'),
        ];
    }

    public function deleteExistingUpload(string $uploadId): void
    {
        $upload = RakacaSubmissionUpload::where('id', $uploadId)
            ->where('rakaca_submission_id', $this->submission->id)
            ->where('user_uuid', auth()->user()->uuid)
            ->first();

        if ($upload) {
            Storage::disk(SubmissionStorage::disk())->delete($upload->file_path);
            $upload->delete();
        }
    }

    public function render()
    {
        return view('rakaca::livewire.pages.guest.submission.edit');
    }
}
