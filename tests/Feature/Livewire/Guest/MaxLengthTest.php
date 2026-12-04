<?php

namespace Paparee\Rakaca\Tests\Feature\Livewire\Guest;

use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Livewire\Livewire;
use Paparee\Rakaca\Livewire\Pages\Guest\Submission\Create;
use Paparee\Rakaca\Models\Form;
use Paparee\Rakaca\Models\RakacaService;
use Paparee\Rakaca\Models\RakacaSubmission;

function maxLengthFormFixture(): Form
{
    $service = RakacaService::create([
        'id' => (string) Str::uuid(),
        'name' => 'Layanan Max',
        'slug' => 'layanan-max-'.Str::random(6),
        'actived' => true,
    ]);

    return Form::create([
        'id' => (string) Str::uuid(),
        'rakaca_service_id' => $service->id,
        'name' => 'Form Max',
        'slug' => 'form-max-'.Str::random(6),
        'meta' => ['fields' => [
            ['key' => 'nama', 'label' => 'Nama', 'type' => 'string', 'required' => true, 'placeholder' => '', 'options' => [], 'max_length' => 5, 'order' => 1],
            ['key' => 'catatan', 'label' => 'Catatan', 'type' => 'textarea', 'required' => false, 'placeholder' => '', 'options' => [], 'max_length' => 4, 'order' => 2],
            ['key' => 'jumlah', 'label' => 'Jumlah', 'type' => 'number', 'required' => false, 'placeholder' => '', 'options' => [], 'max_length' => 3, 'order' => 3],
        ]],
        'response_form_schema' => [],
        'actived' => true,
    ]);
}

it('menolak nilai melebihi max_length pada pengajuan', function () {
    Storage::fake('public');
    Storage::fake('local');

    $form = maxLengthFormFixture();

    Livewire::actingAs(User::factory()->create())
        ->test(Create::class)
        ->set('form_id', $form->id)
        ->set('items.nama', 'abcdef')
        ->set('items.catatan', 'abcde')
        ->set('items.jumlah', '1234')
        ->set('uploads', [UploadedFile::fake()->create('berkas.pdf', 10, 'application/pdf')])
        ->call('save')
        ->assertHasErrors(['items.nama', 'items.catatan', 'items.jumlah']);

    expect(RakacaSubmission::count())->toBe(0);
});

it('menerapkan batas dari validation.max ke atribut maxlength', function () {
    $service = RakacaService::create([
        'id' => (string) Str::uuid(),
        'name' => 'Layanan Validasi',
        'slug' => 'layanan-validasi-'.Str::random(6),
        'actived' => true,
    ]);

    $form = Form::create([
        'id' => (string) Str::uuid(),
        'rakaca_service_id' => $service->id,
        'name' => 'Form Validasi',
        'slug' => 'form-validasi-'.Str::random(6),
        'meta' => ['fields' => [
            ['key' => 'nama', 'label' => 'Nama', 'type' => 'string', 'required' => true, 'placeholder' => '', 'options' => [], 'order' => 1, 'validation' => ['rule' => 'length', 'min' => null, 'max' => 7, 'value' => null, 'value2' => null, 'message' => '']],
        ]],
        'response_form_schema' => [],
        'actived' => true,
    ]);

    Livewire::actingAs(User::factory()->create())
        ->test(Create::class)
        ->set('form_id', $form->id)
        ->assertSeeHtml('maxlength="7"');
});

it('menerima nilai dalam batas max_length', function () {
    Storage::fake('public');
    Storage::fake('local');

    $form = maxLengthFormFixture();

    Livewire::actingAs(User::factory()->create())
        ->test(Create::class)
        ->set('form_id', $form->id)
        ->set('items.nama', 'abcde')
        ->set('items.catatan', 'abcd')
        ->set('items.jumlah', '123')
        ->set('uploads', [UploadedFile::fake()->create('berkas.pdf', 10, 'application/pdf')])
        ->call('save')
        ->assertHasNoErrors();

    expect(RakacaSubmission::count())->toBe(1);
});
