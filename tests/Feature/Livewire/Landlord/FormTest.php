<?php

namespace Paparee\Rakaca\Tests\Feature\Livewire\Landlord;

use App\Models\User;
use Illuminate\Support\Str;
use Livewire\Livewire;
use Paparee\Rakaca\Livewire\Pages\Landlord\Form\Form as FormComponent;
use Paparee\Rakaca\Livewire\Pages\Landlord\Form\Index as FormIndex;
use Paparee\Rakaca\Models\Form as FormModel;
use Paparee\Rakaca\Models\RakacaService;
use Spatie\Permission\Models\Permission;

beforeEach(function () {
    foreach (['form.read', 'form.create', 'form.update', 'form.delete'] as $perm) {
        Permission::firstOrCreate(['name' => $perm, 'guard_name' => 'web']);
    }
    foreach (['service.read'] as $perm) {
        Permission::firstOrCreate(['name' => $perm, 'guard_name' => 'web']);
    }
});

function formUser(array $perms = ['form.read']): User
{
    $user = User::factory()->create();
    $user->givePermissionTo($perms);

    return $user;
}

it('menolak akses form index tanpa permission', function () {
    $user = User::factory()->create();

    Livewire::actingAs($user)
        ->test(FormIndex::class)
        ->assertForbidden();
});

it('menampilkan form index dengan permission', function () {
    $user = formUser(['form.read']);

    Livewire::actingAs($user)
        ->test(FormIndex::class)
        ->assertOk();
});

it('validasi form create wajib service dan name', function () {
    $user = formUser(['form.create', 'form.read']);

    Livewire::actingAs($user)
        ->test(FormComponent::class)
        ->set('name', '')
        ->set('rakaca_service_id', '')
        ->call('save')
        ->assertHasErrors(['name', 'rakaca_service_id']);
});

it('berhasil membuat form dengan field string dan select options', function () {
    $service = RakacaService::create([
        'id' => (string) Str::uuid(),
        'name' => 'Test Service',
        'slug' => 'test-service',
        'actived' => true,
    ]);

    $user = formUser(['form.create', 'form.read']);

    Livewire::actingAs($user)
        ->test(FormComponent::class)
        ->set('rakaca_service_id', $service->id)
        ->set('name', 'Form Test')
        ->set('slug', 'form-test')
        ->set('actived', true)
        ->set('fields', [
            [
                'key' => 'nama_lengkap',
                'label' => 'Nama Lengkap',
                'type' => 'string',
                'required' => true,
                'placeholder' => 'Masukkan nama',
                'options' => [],
                'order' => 1,
            ],
            [
                'key' => 'kategori',
                'label' => 'Kategori',
                'type' => 'select',
                'required' => true,
                'placeholder' => '',
                'options' => ['Option A', 'Option B', 'Option C'],
                'order' => 2,
            ],
        ])
        ->call('save')
        ->assertHasNoErrors();

    $form = FormModel::where('slug', 'form-test')->first();
    expect($form)->not->toBeNull()
        ->and($form->rakaca_service_id)->toBe($service->id)
        ->and($form->meta['fields'])->toHaveCount(2)
        ->and($form->meta['fields'][1]['options'])->toBe(['Option A', 'Option B', 'Option C']);
});

it('berhasil membuat form dengan 9 tipe field', function () {
    $service = RakacaService::create([
        'id' => (string) Str::uuid(),
        'name' => 'Service 8',
        'slug' => 'service-8',
        'actived' => true,
    ]);
    $user = formUser(['form.create', 'form.read']);

    $fields = [
        ['key' => 'f_string', 'label' => 'F String', 'type' => 'string', 'required' => true, 'placeholder' => '', 'options' => [], 'order' => 1],
        ['key' => 'f_textarea', 'label' => 'F Textarea', 'type' => 'textarea', 'required' => false, 'placeholder' => '', 'options' => [], 'order' => 2],
        ['key' => 'f_number', 'label' => 'F Number', 'type' => 'number', 'required' => false, 'placeholder' => '', 'options' => [], 'order' => 3],
        ['key' => 'f_email', 'label' => 'F Email', 'type' => 'email', 'required' => false, 'placeholder' => '', 'options' => [], 'order' => 4],
        ['key' => 'f_select', 'label' => 'F Select', 'type' => 'select', 'required' => false, 'placeholder' => '', 'options' => ['A', 'B'], 'order' => 5],
        ['key' => 'f_checkbox', 'label' => 'F Checkbox', 'type' => 'checkbox', 'required' => false, 'placeholder' => '', 'options' => [], 'order' => 6],
        ['key' => 'f_date', 'label' => 'F Date', 'type' => 'date', 'required' => false, 'placeholder' => '', 'options' => [], 'order' => 7],
        ['key' => 'f_file', 'label' => 'F File', 'type' => 'file', 'required' => false, 'placeholder' => '', 'options' => [], 'order' => 8],
        ['key' => 'f_information', 'label' => 'F Information', 'type' => 'information', 'required' => false, 'placeholder' => '', 'options' => [], 'order' => 9],
    ];

    Livewire::actingAs($user)
        ->test(FormComponent::class)
        ->set('rakaca_service_id', $service->id)
        ->set('name', 'Form 8 Types')
        ->set('slug', 'form-8-types')
        ->set('fields', $fields)
        ->call('save')
        ->assertHasNoErrors();

    $form = FormModel::where('slug', 'form-8-types')->first();
    expect($form->meta['fields'])->toHaveCount(9);
});

it('berhasil mengupdate form', function () {
    $service = RakacaService::create([
        'id' => (string) Str::uuid(),
        'name' => 'Srv',
        'slug' => 'srv',
        'actived' => true,
    ]);
    $form = FormModel::create([
        'id' => (string) Str::uuid(),
        'rakaca_service_id' => $service->id,
        'name' => 'Old Form',
        'slug' => 'old-form',
        'meta' => ['fields' => []],
        'actived' => true,
    ]);

    $user = formUser(['form.update', 'form.read']);

    Livewire::actingAs($user)
        ->test(FormComponent::class, ['form' => $form])
        ->set('name', 'Updated Form')
        ->set('slug', 'updated-form')
        ->call('save')
        ->assertHasNoErrors();

    expect($form->fresh()->name)->toBe('Updated Form');
});

it('menyimpan max_length hanya untuk tipe string, textarea, dan number', function () {
    $service = RakacaService::create([
        'id' => (string) Str::uuid(),
        'name' => 'Service Max',
        'slug' => 'service-max',
        'actived' => true,
    ]);
    $user = formUser(['form.create', 'form.read']);

    Livewire::actingAs($user)
        ->test(FormComponent::class)
        ->set('rakaca_service_id', $service->id)
        ->set('name', 'Form Max')
        ->set('slug', 'form-max')
        ->set('fields', [
            ['key' => 'f_string', 'label' => 'F String', 'type' => 'string', 'required' => true, 'placeholder' => '', 'options' => [], 'max_length' => 5, 'order' => 1],
            ['key' => 'f_textarea', 'label' => 'F Textarea', 'type' => 'textarea', 'required' => false, 'placeholder' => '', 'options' => [], 'max_length' => 10, 'order' => 2],
            ['key' => 'f_number', 'label' => 'F Number', 'type' => 'number', 'required' => false, 'placeholder' => '', 'options' => [], 'max_length' => 3, 'order' => 3],
            ['key' => 'f_email', 'label' => 'F Email', 'type' => 'email', 'required' => false, 'placeholder' => '', 'options' => [], 'max_length' => 7, 'order' => 4],
            ['key' => 'f_info', 'label' => 'F Info', 'type' => 'information', 'required' => false, 'placeholder' => '', 'options' => [], 'max_length' => 4, 'order' => 5],
        ])
        ->call('save')
        ->assertHasNoErrors();

    $fields = FormModel::where('slug', 'form-max')->first()->meta['fields'];

    expect($fields[0]['max_length'])->toBe(5)
        ->and($fields[1]['max_length'])->toBe(10)
        ->and($fields[2]['max_length'])->toBe(3)
        ->and($fields[3]['max_length'])->toBeNull()
        ->and($fields[4]['max_length'])->toBeNull()
        ->and($fields[0])->not->toHaveKey('id');
});

it('menyimpan aturan validasi dan menurunkan max_length dari aturan panjang', function () {
    $service = RakacaService::create([
        'id' => (string) Str::uuid(),
        'name' => 'Service Validation',
        'slug' => 'service-validation',
        'actived' => true,
    ]);
    $user = formUser(['form.create', 'form.read']);

    Livewire::actingAs($user)
        ->test(FormComponent::class)
        ->set('rakaca_service_id', $service->id)
        ->set('name', 'Form Validation')
        ->set('slug', 'form-validation')
        ->set('fields', [
            [
                'key' => 'nama',
                'label' => 'Nama',
                'type' => 'string',
                'required' => true,
                'placeholder' => '',
                'options' => [],
                'max_length' => null,
                'validation' => ['rule' => 'length', 'min' => 2, 'max' => 5, 'value' => null, 'value2' => null, 'message' => 'Nama 2-5 karakter.'],
                'order' => 1,
            ],
            [
                'key' => 'umur',
                'label' => 'Umur',
                'type' => 'number',
                'required' => false,
                'placeholder' => '',
                'options' => [],
                'max_length' => null,
                'validation' => ['rule' => 'gt', 'min' => null, 'max' => null, 'value' => '17', 'value2' => null, 'message' => ''],
                'order' => 2,
            ],
        ])
        ->call('save')
        ->assertHasNoErrors();

    $fields = FormModel::where('slug', 'form-validation')->first()->meta['fields'];

    expect($fields[0]['validation']['rule'])->toBe('length')
        ->and($fields[0]['validation']['message'])->toBe('Nama 2-5 karakter.')
        ->and($fields[0]['max_length'])->toBe(5)
        ->and($fields[1]['validation']['rule'])->toBe('gt')
        ->and($fields[1]['validation']['value'])->toBe('17')
        ->and($fields[1]['max_length'])->toBeNull();
});

it('memindahkan max_length lama ke validasi saat form dibuka', function () {
    $service = RakacaService::create([
        'id' => (string) Str::uuid(),
        'name' => 'Service Legacy',
        'slug' => 'service-legacy',
        'actived' => true,
    ]);
    $form = FormModel::create([
        'id' => (string) Str::uuid(),
        'rakaca_service_id' => $service->id,
        'name' => 'Legacy Form',
        'slug' => 'legacy-form',
        'meta' => ['fields' => [
            ['key' => 'nama', 'label' => 'Nama', 'type' => 'string', 'required' => false, 'placeholder' => '', 'options' => [], 'max_length' => 7, 'order' => 1],
        ]],
        'actived' => true,
    ]);

    $test = Livewire::actingAs(formUser(['form.update', 'form.read']))
        ->test(FormComponent::class, ['form' => $form]);

    $field = $test->get('fields')[0];

    expect($field['validation']['rule'])->toBe('length')
        ->and($field['validation']['max'])->toBe(7);
});

it('menolak konfigurasi validasi yang tidak valid', function () {
    $service = RakacaService::create([
        'id' => (string) Str::uuid(),
        'name' => 'Service Invalid Validation',
        'slug' => 'service-invalid-validation',
        'actived' => true,
    ]);
    $user = formUser(['form.create', 'form.read']);

    Livewire::actingAs($user)
        ->test(FormComponent::class)
        ->set('rakaca_service_id', $service->id)
        ->set('name', 'Form Invalid Validation')
        ->set('slug', 'form-invalid-validation')
        ->set('fields', [
            [
                'key' => 'panjang', 'label' => 'Panjang', 'type' => 'string', 'required' => false,
                'placeholder' => '', 'options' => [], 'max_length' => null,
                'validation' => ['rule' => 'length', 'min' => 10, 'max' => 3, 'message' => ''],
                'order' => 1,
            ],
            [
                'key' => 'angka', 'label' => 'Angka', 'type' => 'number', 'required' => false,
                'placeholder' => '', 'options' => [], 'max_length' => null,
                'validation' => ['rule' => 'gt', 'value' => 'bukan-angka'],
                'order' => 2,
            ],
            [
                'key' => 'pola', 'label' => 'Pola', 'type' => 'string', 'required' => false,
                'placeholder' => '', 'options' => [], 'max_length' => null,
                'validation' => ['rule' => 'regex', 'value' => '('],
                'order' => 3,
            ],
            [
                'key' => 'tipe', 'label' => 'Tipe', 'type' => 'number', 'required' => false,
                'placeholder' => '', 'options' => [], 'max_length' => null,
                'validation' => ['rule' => 'contains', 'value' => 'x'],
                'order' => 4,
            ],
        ])
        ->call('save')
        ->assertHasErrors([
            'fields.0.validation',
            'fields.1.validation',
            'fields.2.validation',
            'fields.3.validation',
        ]);

    expect(FormModel::where('slug', 'form-invalid-validation')->exists())->toBeFalse();
});

it('berhasil menyimpan tipe radio, checkboxes, dan time', function () {
    $service = RakacaService::create([
        'id' => (string) Str::uuid(),
        'name' => 'Service Choice',
        'slug' => 'service-choice',
        'actived' => true,
    ]);
    $user = formUser(['form.create', 'form.read']);

    Livewire::actingAs($user)
        ->test(FormComponent::class)
        ->set('rakaca_service_id', $service->id)
        ->set('name', 'Form Choice')
        ->set('slug', 'form-choice')
        ->set('fields', [
            ['key' => 'pilihan', 'label' => 'Pilihan', 'type' => 'radio', 'required' => true, 'placeholder' => '', 'options' => ['A', 'B'], 'order' => 1],
            ['key' => 'centang', 'label' => 'Centang', 'type' => 'checkboxes', 'required' => false, 'placeholder' => '', 'options' => ['X', 'Y'], 'order' => 2],
            ['key' => 'waktu', 'label' => 'Waktu', 'type' => 'time', 'required' => false, 'placeholder' => '', 'options' => [], 'order' => 3],
        ])
        ->call('save')
        ->assertHasNoErrors();

    $fields = FormModel::where('slug', 'form-choice')->first()->meta['fields'];

    expect(array_column($fields, 'type'))->toBe(['radio', 'checkboxes', 'time'])
        ->and($fields[1]['options'])->toBe(['X', 'Y']);
});

it('menampilkan toast info saat menambah field input dan field respons', function () {
    $user = formUser(['form.create', 'form.read']);

    $test = Livewire::actingAs($user)->test(FormComponent::class);

    // Field default saat mount tidak boleh memunculkan toast.
    $test->assertNotDispatched('toast');

    $test->call('addField')
        ->assertDispatched('toast', fn ($name, $params) => ($params['type'] ?? null) === 'info');

    $test->call('addResponseField')
        ->assertDispatched('toast', fn ($name, $params) => ($params['type'] ?? null) === 'info');
});

it('menampilkan pratinjau form isian pemohon dan admin di tab preview', function () {
    $user = formUser(['form.create', 'form.read']);

    Livewire::actingAs($user)
        ->test(FormComponent::class)
        ->set('fields', [
            ['key' => 'nama', 'label' => 'Nama', 'type' => 'string', 'required' => true, 'placeholder' => '', 'options' => [], 'order' => 1],
        ])
        ->set('response_fields', [
            ['key' => 'nomor', 'label' => 'Nomor Surat', 'type' => 'string', 'required' => true, 'placeholder' => '', 'options' => [], 'order' => 1],
        ])
        ->assertSee('Form Isian Pemohon')
        ->assertSee('Form Isian Admin');
});

it('menolak field pilihan tanpa opsi', function () {
    $service = RakacaService::create([
        'id' => (string) Str::uuid(),
        'name' => 'Service Empty Options',
        'slug' => 'service-empty-options',
        'actived' => true,
    ]);
    $user = formUser(['form.create', 'form.read']);

    Livewire::actingAs($user)
        ->test(FormComponent::class)
        ->set('rakaca_service_id', $service->id)
        ->set('name', 'Form Empty Options')
        ->set('slug', 'form-empty-options')
        ->set('fields', [
            ['key' => 'pilihan', 'label' => 'Pilihan', 'type' => 'radio', 'required' => false, 'placeholder' => '', 'options' => [], 'order' => 1],
        ])
        ->call('save')
        ->assertHasErrors(['fields.0.options']);
});

it('menduplikat field dengan key unik dan urutan baru', function () {
    $service = RakacaService::create([
        'id' => (string) Str::uuid(),
        'name' => 'Service Duplicate',
        'slug' => 'service-duplicate',
        'actived' => true,
    ]);
    $user = formUser(['form.create', 'form.read']);

    $test = Livewire::actingAs($user)
        ->test(FormComponent::class)
        ->set('fields', [
            ['id' => (string) Str::ulid(), 'key' => 'nama', 'label' => 'Nama', 'type' => 'string', 'required' => false, 'placeholder' => '', 'options' => [], 'max_length' => null, 'order' => 1],
            ['id' => (string) Str::ulid(), 'key' => 'nama_copy', 'label' => 'Nama Copy', 'type' => 'string', 'required' => false, 'placeholder' => '', 'options' => [], 'max_length' => null, 'order' => 2],
        ]);

    $test->call('duplicateField', 0);

    $fields = $test->get('fields');

    expect(array_column($fields, 'key'))->toBe(['nama', 'nama_copy_2', 'nama_copy'])
        ->and(array_column($fields, 'order'))->toBe([1, 2, 3])
        ->and($fields[1]['label'])->toBe('Nama (Copy)');
});

it('mengurutkan field dan menomori ulang order', function () {
    $service = RakacaService::create([
        'id' => (string) Str::uuid(),
        'name' => 'Service Sort',
        'slug' => 'service-sort',
        'actived' => true,
    ]);
    $user = formUser(['form.create', 'form.read']);

    $ids = [(string) Str::ulid(), (string) Str::ulid(), (string) Str::ulid()];

    $test = Livewire::actingAs($user)
        ->test(FormComponent::class)
        ->set('fields', [
            ['id' => $ids[0], 'key' => 'a', 'label' => 'A', 'type' => 'string', 'required' => false, 'placeholder' => '', 'options' => [], 'max_length' => null, 'order' => 1],
            ['id' => $ids[1], 'key' => 'b', 'label' => 'B', 'type' => 'string', 'required' => false, 'placeholder' => '', 'options' => [], 'max_length' => null, 'order' => 2],
            ['id' => $ids[2], 'key' => 'c', 'label' => 'C', 'type' => 'string', 'required' => false, 'placeholder' => '', 'options' => [], 'max_length' => null, 'order' => 3],
        ]);

    $test->call('moveField', $ids[2], 0);

    $fields = $test->get('fields');

    expect(array_column($fields, 'key'))->toBe(['c', 'a', 'b'])
        ->and(array_column($fields, 'order'))->toBe([1, 2, 3]);
});

it('mengurutkan field respons tanpa mengubah order field utama', function () {
    $service = RakacaService::create([
        'id' => (string) Str::uuid(),
        'name' => 'Service Sort Response',
        'slug' => 'service-sort-response',
        'actived' => true,
    ]);
    $user = formUser(['form.create', 'form.read']);

    $ids = [(string) Str::ulid(), (string) Str::ulid()];

    $test = Livewire::actingAs($user)
        ->test(FormComponent::class)
        ->set('response_fields', [
            ['id' => $ids[0], 'key' => 'x', 'label' => 'X', 'type' => 'string', 'required' => false, 'placeholder' => '', 'options' => [], 'max_length' => null],
            ['id' => $ids[1], 'key' => 'y', 'label' => 'Y', 'type' => 'string', 'required' => false, 'placeholder' => '', 'options' => [], 'max_length' => null],
        ]);

    $test->call('moveResponseField', $ids[1], 0);

    expect(array_column($test->get('response_fields'), 'key'))->toBe(['y', 'x']);
});

it('berhasil menghapus form via delete', function () {
    $service = RakacaService::create([
        'id' => (string) Str::uuid(),
        'name' => 'Srv Del',
        'slug' => 'srv-del',
        'actived' => true,
    ]);
    $form = FormModel::create([
        'id' => (string) Str::uuid(),
        'rakaca_service_id' => $service->id,
        'name' => 'To Delete',
        'slug' => 'to-delete',
        'meta' => ['fields' => []],
        'actived' => true,
    ]);

    $user = formUser(['form.read', 'form.delete']);

    Livewire::actingAs($user)
        ->test(FormIndex::class)
        ->call('deleteForm', $form->id)
        ->assertDispatched('toast');

    expect(FormModel::where('id', $form->id)->exists())->toBeFalse();
});

it('menolak form kedua untuk layanan yang sudah punya form', function () {
    $service = RakacaService::create([
        'id' => (string) Str::uuid(),
        'name' => 'Srv Satu Form',
        'slug' => 'srv-satu-form',
        'actived' => true,
    ]);

    FormModel::create([
        'id' => (string) Str::uuid(),
        'rakaca_service_id' => $service->id,
        'name' => 'Form Pertama',
        'slug' => 'form-pertama',
        'meta' => ['fields' => []],
        'actived' => true,
    ]);

    $user = formUser(['form.create', 'form.read']);

    Livewire::actingAs($user)
        ->test(FormComponent::class)
        ->set('rakaca_service_id', $service->id)
        ->set('name', 'Form Kedua')
        ->set('slug', 'form-kedua')
        ->call('save')
        ->assertHasErrors(['rakaca_service_id']);

    expect(FormModel::where('rakaca_service_id', $service->id)->count())->toBe(1);
});
