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

it('menampilkan field informasi tanpa memblokir pengajuan', function () {
    Storage::fake('public');
    Storage::fake('local');

    $service = RakacaService::create([
        'id' => (string) Str::uuid(),
        'name' => 'Layanan Info',
        'slug' => 'layanan-info-'.Str::random(6),
        'actived' => true,
    ]);

    $form = Form::create([
        'id' => (string) Str::uuid(),
        'rakaca_service_id' => $service->id,
        'name' => 'Form Info',
        'slug' => 'form-info-'.Str::random(6),
        'meta' => ['fields' => [
            [
                'key' => 'info_berkas',
                'label' => 'Siapkan berkas sebelum mengirim.',
                'type' => 'information',
                'required' => true,
                'placeholder' => 'Bawa berkas asli saat pengambilan.',
                'options' => [],
                'order' => 1,
            ],
        ]],
        'response_form_schema' => [],
        'actived' => true,
    ]);

    Livewire::actingAs(User::factory()->create())
        ->test(Create::class)
        ->set('form_id', $form->id)
        ->assertSee('Siapkan berkas sebelum mengirim.')
        ->assertSee('Bawa berkas asli saat pengambilan.')
        ->assertDontSee('wire:model="items.info_berkas"', false)
        ->set('uploads', [UploadedFile::fake()->create('berkas.pdf', 10, 'application/pdf')])
        ->call('save')
        ->assertHasNoErrors();

    expect(RakacaSubmission::firstOrFail()->items['data'])->not->toHaveKey('info_berkas');
});
