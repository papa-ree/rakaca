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

function choiceFieldsFormFixture(): Form
{
    $service = RakacaService::create([
        'id' => (string) Str::uuid(),
        'name' => 'Layanan Pilihan',
        'slug' => 'layanan-pilihan-'.Str::random(6),
        'actived' => true,
    ]);

    return Form::create([
        'id' => (string) Str::uuid(),
        'rakaca_service_id' => $service->id,
        'name' => 'Form Pilihan',
        'slug' => 'form-pilihan-'.Str::random(6),
        'meta' => ['fields' => [
            ['key' => 'pilihan', 'label' => 'Pilihan', 'type' => 'radio', 'required' => true, 'placeholder' => '', 'options' => ['A', 'B'], 'order' => 1],
            ['key' => 'centang', 'label' => 'Centang', 'type' => 'checkboxes', 'required' => true, 'placeholder' => '', 'options' => ['X', 'Y'], 'order' => 2],
            ['key' => 'waktu', 'label' => 'Waktu', 'type' => 'time', 'required' => false, 'placeholder' => '', 'options' => [], 'order' => 3],
            ['key' => 'dropdown', 'label' => 'Dropdown', 'type' => 'select', 'required' => false, 'placeholder' => '', 'options' => ['Satu', 'Dua'], 'order' => 4],
        ]],
        'response_form_schema' => [],
        'actived' => true,
    ]);
}

it('menolak radio, checkboxes kosong, dan waktu tidak valid', function () {
    Storage::fake('public');
    Storage::fake('local');

    $form = choiceFieldsFormFixture();

    Livewire::actingAs(User::factory()->create())
        ->test(Create::class)
        ->set('form_id', $form->id)
        ->set('items.pilihan', 'Z')
        ->set('items.centang', [])
        ->set('items.waktu', '25:00')
        ->set('uploads', [UploadedFile::fake()->create('berkas.pdf', 10, 'application/pdf')])
        ->call('save')
        ->assertHasErrors(['items.pilihan', 'items.centang', 'items.waktu']);

    expect(RakacaSubmission::count())->toBe(0);
});

it('merender tipe select memakai dropdown bale', function () {
    $form = choiceFieldsFormFixture();

    Livewire::actingAs(User::factory()->create())
        ->test(Create::class)
        ->set('form_id', $form->id)
        ->assertSee('Dropdown')
        ->assertSee('Satu')
        ->assertSeeHtml('x-text="selectedLabel"')
        ->assertDontSeeHtml('<select');
});

it('menerima radio, checkboxes, dan waktu yang valid', function () {
    Storage::fake('public');
    Storage::fake('local');

    $form = choiceFieldsFormFixture();

    Livewire::actingAs(User::factory()->create())
        ->test(Create::class)
        ->set('form_id', $form->id)
        ->set('items.pilihan', 'A')
        ->set('items.centang', ['X', 'Y'])
        ->set('items.waktu', '09:30')
        ->set('uploads', [UploadedFile::fake()->create('berkas.pdf', 10, 'application/pdf')])
        ->call('save')
        ->assertHasNoErrors();

    expect(RakacaSubmission::count())->toBe(1);
});
