<?php

namespace Paparee\Rakaca\Tests\Feature\Livewire\Guest;

use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Livewire\Livewire;
use Paparee\Rakaca\Enums\SubmissionStatus;
use Paparee\Rakaca\Livewire\Pages\Guest\Submission\Create;
use Paparee\Rakaca\Livewire\Pages\Guest\Submission\Edit;
use Paparee\Rakaca\Models\Form;
use Paparee\Rakaca\Models\RakacaService;
use Paparee\Rakaca\Models\RakacaSubmission;

function fieldValidationFormFixture(): Form
{
    $service = RakacaService::create([
        'id' => (string) Str::uuid(),
        'name' => 'Layanan Validasi',
        'slug' => 'layanan-validasi-'.Str::random(6),
        'actived' => true,
    ]);

    return Form::create([
        'id' => (string) Str::uuid(),
        'rakaca_service_id' => $service->id,
        'name' => 'Form Validasi',
        'slug' => 'form-validasi-'.Str::random(6),
        'meta' => ['fields' => [
            ['key' => 'nama', 'label' => 'Nama', 'type' => 'string', 'required' => true, 'placeholder' => '', 'options' => [], 'order' => 1,
                'validation' => ['rule' => 'length', 'min' => 2, 'max' => 4, 'value' => null, 'value2' => null, 'message' => '']],
            ['key' => 'catatan', 'label' => 'Catatan', 'type' => 'textarea', 'required' => false, 'placeholder' => '', 'options' => [], 'order' => 2,
                'validation' => ['rule' => 'contains', 'min' => null, 'max' => null, 'value' => 'penting', 'value2' => null, 'message' => 'Catatan harus memuat kata penting.']],
            ['key' => 'jumlah', 'label' => 'Jumlah', 'type' => 'number', 'required' => false, 'placeholder' => '', 'options' => [], 'order' => 3,
                'validation' => ['rule' => 'gt', 'min' => null, 'max' => null, 'value' => '10', 'value2' => null, 'message' => '']],
            ['key' => 'kode', 'label' => 'Kode', 'type' => 'string', 'required' => false, 'placeholder' => '', 'options' => [], 'order' => 4,
                'validation' => ['rule' => 'regex', 'min' => null, 'max' => null, 'value' => '^[A-Z]{3}$', 'value2' => null, 'message' => '']],
            ['key' => 'surel', 'label' => 'Surel', 'type' => 'string', 'required' => false, 'placeholder' => '', 'options' => [], 'order' => 5,
                'validation' => ['rule' => 'email', 'min' => null, 'max' => null, 'value' => null, 'value2' => null, 'message' => '']],
            ['key' => 'digit', 'label' => 'Digit', 'type' => 'number', 'required' => false, 'placeholder' => '', 'options' => [], 'order' => 6,
                'validation' => ['rule' => 'length', 'min' => 2, 'max' => 3, 'value' => null, 'value2' => null, 'message' => '']],
        ]],
        'response_form_schema' => [],
        'actived' => true,
    ]);
}

it('menolak jawaban yang melanggar aturan validasi', function () {
    Storage::fake('public');
    Storage::fake('local');

    $form = fieldValidationFormFixture();

    $test = Livewire::actingAs(User::factory()->create())
        ->test(Create::class)
        ->set('form_id', $form->id)
        ->set('items.nama', 'a')
        ->set('items.catatan', 'biasa saja')
        ->set('items.jumlah', '10')
        ->set('items.kode', 'abc')
        ->set('items.surel', 'bukan-email')
        ->set('items.digit', '1')
        ->set('uploads', [UploadedFile::fake()->create('berkas.pdf', 10, 'application/pdf')])
        ->call('save')
        ->assertHasErrors(['items.nama', 'items.catatan', 'items.jumlah', 'items.kode', 'items.surel', 'items.digit']);

    expect($test->errors()->first('items.catatan'))->toBe('Catatan harus memuat kata penting.')
        ->and(RakacaSubmission::count())->toBe(0);
});

it('menerima jawaban yang memenuhi aturan validasi', function () {
    Storage::fake('public');
    Storage::fake('local');

    $form = fieldValidationFormFixture();

    Livewire::actingAs(User::factory()->create())
        ->test(Create::class)
        ->set('form_id', $form->id)
        ->set('items.nama', 'abcd')
        ->set('items.catatan', 'ini penting')
        ->set('items.jumlah', '11')
        ->set('items.kode', 'ABC')
        ->set('items.surel', 'nama@contoh.test')
        ->set('items.digit', '123')
        ->set('uploads', [UploadedFile::fake()->create('berkas.pdf', 10, 'application/pdf')])
        ->call('save')
        ->assertHasNoErrors();

    expect(RakacaSubmission::count())->toBe(1);
});

it('menegakkan aturan validasi saat pemohon melengkapi berkas', function () {
    $form = fieldValidationFormFixture();
    $user = User::factory()->create();

    $submission = RakacaSubmission::create([
        'user_uuid' => $user->uuid,
        'rakaca_form_id' => $form->id,
        'code' => 'VAL_'.Str::upper(Str::random(8)),
        'status' => SubmissionStatus::MenungguBerkas,
        'items' => ['data' => ['nama' => 'abcd']],
    ]);

    Livewire::actingAs($user)
        ->test(Edit::class, ['submission' => $submission])
        ->set('items.nama', 'a')
        ->call('saveItems')
        ->assertHasErrors(['items.nama']);

    expect($submission->fresh()->items['data']['nama'])->toBe('abcd');
});
