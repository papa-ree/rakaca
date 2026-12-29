<?php

namespace Paparee\Rakaca\Tests\Feature;

use App\Models\User;
use Illuminate\Support\Facades\Storage;
use Paparee\Rakaca\Support\SubmissionStorage;

it('memilih disk dari konfigurasi, lalu dari environment', function () {
    app()['env'] = 'local';
    expect(SubmissionStorage::disk())->toBe('public');

    app()['env'] = 'production';
    expect(SubmissionStorage::disk())->toBe('s3');

    config(['rakaca.submission_disk' => 'privat']);
    expect(SubmissionStorage::disk())->toBe('privat');
});

it('tidak membuat url untuk path kosong', function () {
    expect(SubmissionStorage::url(null))->toBeNull()
        ->and(SubmissionStorage::url(''))->toBeNull();
});

it('membuka berkas hanya untuk user yang mendapat tautannya', function () {
    Storage::fake('public');
    Storage::disk('public')->put('dinas/rakaca-submission-uploads/a.pdf', 'isi');

    $this->actingAs(User::factory()->create());
    $url = SubmissionStorage::url('dinas/rakaca-submission-uploads/a.pdf');

    $response = $this->get($url)->assertOk()->assertHeader('Content-Type', 'application/pdf');
    expect($response->streamedContent())->toBe('isi');

    $this->get(str_replace('a.pdf', 'b.pdf', $url))->assertForbidden();

    $this->actingAs(User::factory()->create())->get($url)->assertForbidden();
});

it('menolak tautan berkas yang kedaluwarsa atau tanpa login', function () {
    Storage::fake('public');
    Storage::disk('public')->put('rakaca-submissions/a.pdf', 'isi');

    $this->actingAs(User::factory()->create());
    $url = SubmissionStorage::url('rakaca-submissions/a.pdf');

    $this->travel(3)->hours();
    $this->get($url)->assertForbidden();
    $this->travelBack();

    auth()->logout();
    $this->get($url)->assertRedirect();
});

it('mengunduh tipe berkas yang bisa memuat skrip dan menolak path lain', function () {
    Storage::fake('public');
    Storage::disk('public')->put('rakaca-submissions/a.svg', '<svg/>');
    Storage::disk('public')->put('lain/a.pdf', 'isi');

    $this->actingAs(User::factory()->create());

    $this->get(SubmissionStorage::url('rakaca-submissions/a.svg'))->assertOk()->assertHeader('Content-Disposition', 'attachment');
    $this->get(SubmissionStorage::url('lain/a.pdf'))->assertNotFound();
    $this->get(SubmissionStorage::url('rakaca-submissions/../lain/a.pdf'))->assertNotFound();
    $this->get(SubmissionStorage::url('rakaca-submissions/hilang.pdf'))->assertNotFound();
});
