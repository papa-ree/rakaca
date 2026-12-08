<?php

namespace Paparee\Rakaca\Tests\Feature\Livewire\Guest;

use App\Models\User;
use Illuminate\Support\Str;
use Livewire\Livewire;
use Paparee\Rakaca\Enums\SubmissionStatus;
use Paparee\Rakaca\Livewire\Pages\Guest\Submission\Show;
use Paparee\Rakaca\Models\Form;
use Paparee\Rakaca\Models\RakacaService;
use Paparee\Rakaca\Models\RakacaSubmission;

it('menampilkan hasil layanan dan pilihan pemohon di halaman detail', function () {
    $service = RakacaService::create([
        'id' => (string) Str::uuid(),
        'name' => 'Layanan Hasil',
        'slug' => 'layanan-hasil-'.Str::random(6),
        'actived' => true,
    ]);

    $form = Form::create([
        'id' => (string) Str::uuid(),
        'rakaca_service_id' => $service->id,
        'name' => 'Form Hasil',
        'slug' => 'form-hasil-'.Str::random(6),
        'meta' => ['fields' => [
            ['key' => 'setuju', 'label' => 'Setuju', 'type' => 'checkbox', 'required' => false, 'placeholder' => '', 'options' => [], 'order' => 1],
            ['key' => 'centang', 'label' => 'Pilihan Berkas', 'type' => 'checkboxes', 'required' => false, 'placeholder' => '', 'options' => ['KTP', 'NPWP'], 'order' => 2],
        ]],
        'response_form_schema' => [
            ['key' => 'nomor_surat', 'label' => 'Nomor Surat', 'type' => 'string'],
        ],
        'actived' => true,
    ]);

    $user = User::factory()->create();

    $submission = RakacaSubmission::create([
        'user_uuid' => $user->uuid,
        'rakaca_form_id' => $form->id,
        'code' => 'TKT-'.Str::upper(Str::random(8)),
        'status' => SubmissionStatus::Selesai,
        'items' => ['data' => ['setuju' => false, 'centang' => ['KTP', 'NPWP']]],
    ]);

    $submission->response()->create([
        'resolution_data' => ['nomor_surat' => 'B-777'],
        'resolved_at' => now(),
    ]);

    Livewire::actingAs($user)
        ->test(Show::class, ['submission' => $submission->fresh()])
        ->assertSee('Hasil Layanan')
        ->assertSee('Nomor Surat')
        ->assertSee('B-777')
        ->assertSee('Pilihan Berkas')
        ->assertSee('KTP')
        ->assertSee('NPWP')
        ->assertSee('Tidak');
});
