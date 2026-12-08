<?php

namespace Paparee\Rakaca\Livewire\Pages\Landlord\Form;

use Bale\Core\Support\Sanitize;
use Bale\Nawasara\Models\NawasaraEndpoint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Paparee\Rakaca\Models\Form as FormModel;
use Paparee\Rakaca\Models\RakacaService;
use Paparee\Rakaca\Support\FieldValidation;

#[Layout('rakaca::layouts.app')]
#[Title('Form Builder')]
class Form extends Component
{
    public ?FormModel $formModel = null;

    public bool $isEdit = false;

    public string $rakaca_service_id = '';

    public string $name = '';

    public string $slug = '';

    public bool $actived = true;

    public array $meta = [
        'fields' => [],
    ];

    public array $fields = [];

    public array $response_fields = [];

    public function mount(?FormModel $form = null): void
    {
        if ($form && $form->exists) {
            if (! auth()->user()->can('form.update')) {
                abort(403);
            }

            $this->isEdit = true;
            $this->formModel = $form;
            $this->rakaca_service_id = $form->rakaca_service_id;
            $this->name = $form->name;
            $this->slug = $form->slug;
            $this->actived = $form->actived;
            $this->meta = $form->meta ?? ['fields' => []];
            $this->fields = $this->withIds($this->meta['fields'] ?? []);
            $this->response_fields = $this->withIds($form->response_form_schema ?? []);
        } else {
            if (! auth()->user()->can('form.create')) {
                abort(403);
            }
            // Add a default field (tanpa toast: halaman baru saja dibuka)
            $this->addField(notify: false);
        }
    }

    public function updatedName(string $value): void
    {
        $this->name = Sanitize::text($value);
        $this->slug = Str::slug($this->name);
    }

    public function updatedSlug(string $value): void
    {
        $this->slug = Str::slug($value);
    }

    /** Stable ids let Alpine x-sort move fields; they are stripped before persisting. */
    private function withIds(array $fields): array
    {
        return array_values(array_map(function (array $field): array {
            if (empty($field['id'])) {
                $field = ['id' => (string) Str::ulid()] + $field;
            }

            $field['validation'] = FieldValidation::normalize($field);

            return $field;
        }, $fields));
    }

    private function moveById(array $items, string $id, int $position): array
    {
        $from = null;

        foreach ($items as $index => $item) {
            if (($item['id'] ?? null) === $id) {
                $from = $index;
                break;
            }
        }

        if ($from === null || $from === $position) {
            return $items;
        }

        $moved = array_splice($items, $from, 1);
        array_splice($items, max(0, min($position, count($items))), 0, $moved);

        return array_values($items);
    }

    public function moveField(string $id, int $position): void
    {
        $this->fields = $this->moveById($this->fields, $id, $position);

        foreach ($this->fields as $index => $field) {
            $this->fields[$index]['order'] = $index + 1;
        }
    }

    public function addField(bool $notify = true): void
    {
        $this->fields[] = [
            'id' => (string) Str::ulid(),
            'key' => '',
            'label' => '',
            'type' => 'string',
            'required' => false,
            'placeholder' => '',
            'options' => [],
            'max_length' => null,
            'validation' => FieldValidation::blank(),
            'preflight_endpoint_id' => '',
            'order' => count($this->fields) + 1,
        ];

        if ($notify) {
            $this->dispatch('toast', message: __('Field input berhasil ditambahkan.'), type: 'info');
        }
    }

    public function duplicateField(int $index): void
    {
        $this->fields = $this->duplicateAt($this->fields, $index);

        foreach ($this->fields as $i => $field) {
            $this->fields[$i]['order'] = $i + 1;
        }
    }

    private function duplicateAt(array $items, int $index): array
    {
        if (! isset($items[$index])) {
            return $items;
        }

        $copy = $items[$index];
        $copy['id'] = (string) Str::ulid();
        $copy['key'] = $this->uniqueKey($copy['key'] ?? '', array_column($items, 'key'));
        $copy['label'] = trim(($copy['label'] ?? '').' (Copy)');

        array_splice($items, $index + 1, 0, [$copy]);

        return array_values($items);
    }

    private function uniqueKey(string $key, array $keys): string
    {
        $base = ($key !== '' ? $key : 'field').'_copy';
        $candidate = $base;
        $suffix = 2;

        while (in_array($candidate, $keys, true)) {
            $candidate = $base.'_'.$suffix++;
        }

        return $candidate;
    }

    public function addOption(int $fieldIndex): void
    {
        if (isset($this->fields[$fieldIndex])) {
            $this->fields[$fieldIndex]['options'][] = '';
        }
    }

    public function removeOption(int $fieldIndex, int $optionIndex): void
    {
        if (isset($this->fields[$fieldIndex]['options'][$optionIndex])) {
            unset($this->fields[$fieldIndex]['options'][$optionIndex]);
            $this->fields[$fieldIndex]['options'] = array_values($this->fields[$fieldIndex]['options']);
        }
    }

    public function removeField(int $index): void
    {
        if (isset($this->fields[$index])) {
            unset($this->fields[$index]);
            $this->fields = array_values($this->fields);
            foreach ($this->fields as $i => $field) {
                $this->fields[$i]['order'] = $i + 1;
            }
        }
    }

    public function updateFieldKeyFromLabel(int $index, string $label): void
    {
        if (isset($this->fields[$index])) {
            $this->fields[$index]['label'] = Sanitize::text($label);
            $this->fields[$index]['key'] = Str::snake(Str::lower($label));
        }
    }

    public function moveResponseField(string $id, int $position): void
    {
        $this->response_fields = $this->moveById($this->response_fields, $id, $position);
    }

    public function addResponseField(): void
    {
        $this->response_fields[] = [
            'id' => (string) Str::ulid(),
            'key' => '',
            'label' => '',
            'type' => 'string',
            'required' => false,
            'placeholder' => '',
            'options' => [],
            'max_length' => null,
            'validation' => FieldValidation::blank(),
        ];

        $this->dispatch('toast', message: __('Field respons berhasil ditambahkan.'), type: 'info');
    }

    public function duplicateResponseField(int $index): void
    {
        $this->response_fields = $this->duplicateAt($this->response_fields, $index);
    }

    public function addResponseOption(int $fieldIndex): void
    {
        if (isset($this->response_fields[$fieldIndex])) {
            $this->response_fields[$fieldIndex]['options'][] = '';
        }
    }

    public function removeResponseOption(int $fieldIndex, int $optionIndex): void
    {
        if (isset($this->response_fields[$fieldIndex]['options'][$optionIndex])) {
            unset($this->response_fields[$fieldIndex]['options'][$optionIndex]);
            $this->response_fields[$fieldIndex]['options'] = array_values($this->response_fields[$fieldIndex]['options']);
        }
    }

    public function removeResponseField(int $index): void
    {
        if (isset($this->response_fields[$index])) {
            unset($this->response_fields[$index]);
            $this->response_fields = array_values($this->response_fields);
        }
    }

    public function updateResponseFieldKeyFromLabel(int $index, string $label): void
    {
        if (isset($this->response_fields[$index])) {
            $this->response_fields[$index]['label'] = Sanitize::text($label);
            $this->response_fields[$index]['key'] = Str::snake(Str::lower($label));
        }
    }

    protected function rules(): array
    {
        $uniqueRule = $this->isEdit
            ? 'required|unique:rakaca_forms,slug,'.$this->formModel->id
            : 'required|unique:rakaca_forms,slug';

        return [
            'rakaca_service_id' => [
                'required',
                'uuid',
                'exists:rakaca_services,id',
                Rule::unique('rakaca_forms', 'rakaca_service_id')->ignore($this->formModel?->id),
            ],
            'name' => 'required|min:3|max:255',
            'slug' => $uniqueRule,
            'actived' => 'boolean',
            'fields' => 'nullable|array',
            'fields.*.key' => 'required|string|distinct|max:255',
            'fields.*.label' => 'required|string|max:255',
            'fields.*.type' => 'required|string|in:string,textarea,number,email,select,radio,checkboxes,checkbox,date,time,file,information',
            'fields.*.required' => 'boolean',
            'fields.*.placeholder' => 'nullable|string|max:255',
            'fields.*.options' => ['nullable', 'array', $this->choiceOptionsRule('fields')],
            'fields.*.options.*' => 'nullable|string|max:255',
            'fields.*.max_length' => 'nullable|integer|min:1|max:10000',
            'fields.*.preflight_endpoint_id' => $this->preflightEndpointRule(),
            ...$this->validationRules('fields'),
            'fields.*.order' => 'required|integer',
            'response_fields' => 'nullable|array',
            'response_fields.*.key' => 'required|string|distinct|max:255',
            'response_fields.*.label' => 'required|string|max:255',
            'response_fields.*.type' => 'required|string|in:string,textarea,number,email,select,radio,checkboxes,checkbox,date,time,information',
            'response_fields.*.required' => 'boolean',
            'response_fields.*.placeholder' => 'nullable|string|max:255',
            'response_fields.*.options' => ['nullable', 'array', $this->choiceOptionsRule('response_fields')],
            'response_fields.*.options.*' => 'nullable|string|max:255',
            'response_fields.*.max_length' => 'nullable|integer|min:1|max:10000',
            ...$this->validationRules('response_fields'),
        ];
    }

    private function preflightEndpointRule(): string
    {
        if (! class_exists(NawasaraEndpoint::class) || ! Schema::hasTable('nawasara_endpoints')) {
            return 'nullable|string|max:36';
        }

        return 'nullable|uuid|exists:nawasara_endpoints,id';
    }

    private function validationRules(string $property): array
    {
        return [
            "{$property}.*.validation" => ['nullable', 'array', $this->validationConfigRule($property)],
            "{$property}.*.validation.rule" => 'nullable|string|in:'.implode(',', FieldValidation::RULES),
            "{$property}.*.validation.min" => 'nullable|integer|min:1|max:10000',
            "{$property}.*.validation.max" => 'nullable|integer|min:1|max:10000',
            "{$property}.*.validation.value" => 'nullable|string|max:1000',
            "{$property}.*.validation.value2" => 'nullable|string|max:1000',
            "{$property}.*.validation.message" => 'nullable|string|max:255',
        ];
    }

    /** Aturan yang tidak bisa dicek oleh rule string biasa (tipe, min<=max, angka, regex). */
    private function validationConfigRule(string $property): \Closure
    {
        return function (string $attribute, mixed $value, \Closure $fail) use ($property): void {
            $index = (int) (explode('.', $attribute)[1] ?? 0);
            $field = $this->{$property}[$index] ?? null;

            if (! is_array($field)) {
                return;
            }

            $type = (string) ($field['type'] ?? 'string');

            if (! in_array($type, FieldValidation::TYPES, true)) {
                return;
            }

            $validation = is_array($value) ? $value : [];
            $rule = (string) ($validation['rule'] ?? '');

            if ($rule === '') {
                return;
            }

            if (! in_array($rule, FieldValidation::allowedFor($type), true)) {
                $fail(__('Validasi tidak sesuai dengan tipe field.'));

                return;
            }

            $min = $validation['min'] ?? null;
            $max = $validation['max'] ?? null;
            $compare = $validation['value'] ?? null;
            $compare2 = $validation['value2'] ?? null;

            if ($rule === 'length') {
                if ($min === null && $max === null) {
                    $fail(__('Isi minimal atau maksimal panjang.'));

                    return;
                }

                if ($min !== null && $max !== null && (int) $min > (int) $max) {
                    $fail(__('Panjang minimal tidak boleh lebih besar dari maksimal.'));

                    return;
                }

                return;
            }

            if (in_array($rule, ['gt', 'gte', 'lt', 'lte', 'eq', 'neq', 'between'], true)) {
                if (! is_numeric($compare)) {
                    $fail(__('Nilai pembanding harus berupa angka.'));

                    return;
                }

                if ($rule === 'between' && ! is_numeric($compare2)) {
                    $fail(__('Batas atas pembanding harus berupa angka.'));
                }

                return;
            }

            if ($rule === 'regex') {
                if (! is_string($compare) || trim($compare) === '') {
                    $fail(__('Pola regex wajib diisi.'));

                    return;
                }

                if (! FieldValidation::regexIsValid($compare)) {
                    $fail(__('Pola regex tidak valid.'));
                }

                return;
            }

            if (in_array($rule, ['contains', 'not_contains'], true) && trim((string) $compare) === '') {
                $fail(__('Teks pembanding wajib diisi.'));
            }
        };
    }

    /** Choice fields need at least one option; an empty list renders an unusable input. */
    private function choiceOptionsRule(string $property): \Closure
    {
        return function (string $attribute, mixed $value, \Closure $fail) use ($property): void {
            $index = (int) (explode('.', $attribute)[1] ?? 0);
            $type = $this->{$property}[$index]['type'] ?? null;

            if (! in_array($type, ['select', 'radio', 'checkboxes'], true)) {
                return;
            }

            $options = array_filter((array) $value, fn ($option) => trim((string) $option) !== '');

            if ($options === []) {
                $fail(__('Tambahkan minimal satu opsi.'));
            }
        };
    }

    protected function validationAttributes(): array
    {
        return [
            'rakaca_service_id' => __('Service'),
            'fields.*.key' => __('Field Key'),
            'fields.*.label' => __('Field Label'),
            'fields.*.type' => __('Field Type'),
        ];
    }

    private function withoutIds(array $fields): array
    {
        return array_map(function ($field) {
            unset($field['id']);

            return $field;
        }, $fields);
    }

    private function sanitizeField(array $field): array
    {
        $field['key'] = Str::snake(Str::lower(Sanitize::text($field['key'])));
        $field['label'] = Sanitize::text($field['label']);
        $field['placeholder'] = Sanitize::text($field['placeholder'] ?? '');
        $field['validation'] = FieldValidation::normalize($field);
        $field['max_length'] = FieldValidation::maxLength($field);

        // Preflight hanya berlaku untuk input teks; tipe lain menyimpan tanpa kunci ini.
        if (array_key_exists('preflight_endpoint_id', $field)) {
            $endpointId = trim((string) ($field['preflight_endpoint_id'] ?? ''));

            if ($endpointId === '' || ! in_array((string) ($field['type'] ?? ''), ['string', 'email'], true)) {
                unset($field['preflight_endpoint_id']);
            } else {
                $field['preflight_endpoint_id'] = $endpointId;
            }
        }

        $field['options'] = isset($field['options']) && is_array($field['options'])
            ? array_values(array_filter(array_map(fn ($o) => Sanitize::text((string) $o), $field['options']), fn ($o) => $o !== ''))
            : [];

        return $field;
    }

    public function save(): void
    {
        $this->name = Sanitize::text($this->name);
        $this->slug = Str::slug($this->slug);

        $this->fields = array_map(fn (array $field) => $this->sanitizeField($field), $this->fields);
        $this->response_fields = array_map(fn (array $field) => $this->sanitizeField($field), $this->response_fields);

        $this->validate();

        // Sync fields into meta; x-sort ids are UI state only.
        $this->meta['fields'] = $this->withoutIds($this->fields);

        $data = [
            'rakaca_service_id' => $this->rakaca_service_id,
            'name' => $this->name,
            'slug' => $this->slug,
            'meta' => $this->meta,
            'response_form_schema' => $this->withoutIds($this->response_fields),
            'actived' => $this->actived,
        ];

        if ($this->isEdit) {
            $this->formModel->update($data);
            session()->flash('success', 'Form updated successfully.');
        } else {
            FormModel::create($data);
            session()->flash('success', 'New form created successfully.');
        }

        $this->redirectRoute('rakaca.landlord.form.index', navigate: true);
    }

    public function render()
    {
        $services = RakacaService::where('actived', true)->withCount('forms')->orderBy('name')->get();

        $serviceOptions = $services->map(function (RakacaService $service): array {
            $isCurrent = $this->formModel && $this->formModel->rakaca_service_id === $service->id;
            $taken = $service->forms_count > 0 && ! $isCurrent;

            return [
                'id' => $service->id,
                'label' => $service->name.($taken ? ' — '.__('sudah punya form') : ''),
                'disabled' => $taken,
            ];
        })->values()->all();

        return view('rakaca::livewire.pages.landlord.form.form', [
            'services' => $services,
            'serviceOptions' => $serviceOptions,
            'preflightEndpoints' => $this->preflightEndpointOptions(),
        ]);
    }

    /** @return array<int, array{id: string, label: string}> */
    private function preflightEndpointOptions(): array
    {
        $model = NawasaraEndpoint::class;

        if (! class_exists($model) || ! Schema::hasTable('nawasara_endpoints')) {
            return [];
        }

        return $model::query()->with('connection')->orderBy('name')->get()
            ->map(fn ($endpoint) => [
                'id' => $endpoint->id,
                'label' => $endpoint->name.($endpoint->connection ? ' — '.$endpoint->connection->name : ''),
            ])->values()->all();
    }
}
