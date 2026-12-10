<?php

namespace Paparee\Rakaca\Tests\Feature;

use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;
use Paparee\Rakaca\Enums\SubmissionStatus;
use Paparee\Rakaca\Models\Form;
use Paparee\Rakaca\Models\RakacaFormResponse;
use Paparee\Rakaca\Models\RakacaService;
use Paparee\Rakaca\Models\RakacaSubmission;
use Paparee\Rakaca\Notifications\NewSubmissionWebPush;
use Paparee\Rakaca\Services\TicketWorkflowService;
use Spatie\Permission\Models\Permission;
use Symfony\Component\HttpKernel\Exception\HttpException;

function rakacaSubmission(?int $slaDays = null): RakacaSubmission
{
    $service = RakacaService::create([
        'id' => (string) Str::uuid(),
        'name' => 'Service Testing',
        'slug' => 'service-testing',
        'actived' => true,
        'sla_days' => $slaDays,
    ]);

    $form = Form::create([
        'id' => (string) Str::uuid(),
        'rakaca_service_id' => $service->id,
        'name' => 'Form Testing',
        'slug' => 'form-testing',
        'meta' => ['fields' => []],
        'response_form_schema' => [],
        'actived' => true,
    ]);

    $user = User::factory()->create();

    return RakacaSubmission::create([
        'user_uuid' => $user->uuid,
        'rakaca_form_id' => $form->id,
        'code' => 'TKT-'.Str::upper(Str::random(8)),
        'status' => SubmissionStatus::MenungguBerkas,
        'items' => [],
    ]);
}

it('submitFiles memfinalisasi berkas dan pindah ke siap-direview', function () {
    $submission = rakacaSubmission();

    app(TicketWorkflowService::class, ['submission' => $submission])->submitFiles();

    expect($submission->fresh()->status)->toBe(SubmissionStatus::SiapDireview)
        ->and($submission->fresh()->files_finalized_at)->not->toBeNull();
});

it('takeOver membuat response dan pindah ke diproses', function () {
    $submission = rakacaSubmission();
    $submission->update(['status' => SubmissionStatus::SiapDireview]);

    $user = User::factory()->create();
    $this->actingAs($user);

    app(TicketWorkflowService::class, ['submission' => $submission])->takeOver();

    expect($submission->fresh()->status)->toBe(SubmissionStatus::Diproses);

    $response = RakacaFormResponse::where('rakaca_submission_id', $submission->id)->first();
    expect($response)->not->toBeNull()
        ->and($response->processed_by)->toBe($user->uuid)
        ->and($response->processed_at)->not->toBeNull();
});

it('reject menolak tiket dengan alasan', function () {
    $submission = rakacaSubmission();
    $submission->update(['status' => SubmissionStatus::SiapDireview]);

    $user = User::factory()->create();
    $this->actingAs($user);

    app(TicketWorkflowService::class, ['submission' => $submission])->reject('Alasan penolakan jelas');

    expect($submission->fresh()->status)->toBe(SubmissionStatus::Ditolak);

    $response = RakacaFormResponse::where('rakaca_submission_id', $submission->id)->first();
    expect($response->rejection_reason)->toBe('Alasan penolakan jelas')
        ->and($response->rejected_at)->not->toBeNull();
});

it('requestRevision meminta revisi saat diproses', function () {
    $submission = rakacaSubmission();
    $submission->update(['status' => SubmissionStatus::Diproses]);

    app(TicketWorkflowService::class, ['submission' => $submission])->requestRevision('Lengkapi dokumen KTP.');

    expect($submission->fresh()->status)->toBe(SubmissionStatus::MenungguRevisi);

    $response = RakacaFormResponse::where('rakaca_submission_id', $submission->id)->first();
    expect($response->revise_note)->toBe('Lengkapi dokumen KTP.')
        ->and($response->requested_revision_at)->not->toBeNull();
});

it('complete menyelesaikan tiket dengan data resolusi', function () {
    $submission = rakacaSubmission();
    $submission->update(['status' => SubmissionStatus::Diproses]);

    $user = User::factory()->create();
    $this->actingAs($user);

    app(TicketWorkflowService::class, ['submission' => $submission])->complete([
        'disetujui' => true,
        'catatan' => 'Dokumen diterima',
    ]);

    expect($submission->fresh()->status)->toBe(SubmissionStatus::Selesai);

    $response = RakacaFormResponse::where('rakaca_submission_id', $submission->id)->first();
    expect($response->resolution_data)->toMatchArray([
        'disetujui' => true,
        'catatan' => 'Dokumen diterima',
    ])->and($response->resolved_at)->not->toBeNull()
        ->and($response->resolved_by)->toBe($user->uuid);
});

it('userCancel hanya oleh pemilik tiket', function () {
    $submission = rakacaSubmission();
    $submission->update(['status' => SubmissionStatus::MenungguBerkas]);

    $owner = User::where('uuid', $submission->user_uuid)->first();
    $this->actingAs($owner);

    app(TicketWorkflowService::class, ['submission' => $submission])->userCancel();

    expect($submission->fresh()->status)->toBe(SubmissionStatus::Dibatalkan);

    $response = RakacaFormResponse::where('rakaca_submission_id', $submission->id)->first();
    expect($response->cancelled_reason)->toBe('user');
});

it('userCancel ditolak untuk non-owner', function () {
    $submission = rakacaSubmission();
    $submission->update(['status' => SubmissionStatus::MenungguBerkas]);

    $stranger = User::factory()->create();
    $this->actingAs($stranger);

    try {
        app(TicketWorkflowService::class, ['submission' => $submission])->userCancel();
        $this->fail('Harusnya abort 403.');
    } catch (HttpException $e) {
        expect($e->getStatusCode())->toBe(403);
    }

    expect($submission->fresh()->status)->toBe(SubmissionStatus::MenungguBerkas);
});

it('autoCancel membatalkan tiket menunggu berkas', function () {
    $submission = rakacaSubmission();
    $submission->update(['status' => SubmissionStatus::MenungguBerkas]);

    app(TicketWorkflowService::class, ['submission' => $submission])->autoCancel();

    expect($submission->fresh()->status)->toBe(SubmissionStatus::Dibatalkan);

    $response = RakacaFormResponse::where('rakaca_submission_id', $submission->id)->first();
    expect($response->cancelled_reason)->toContain('auto-cancel');
});

it('membekukan snapshot SLA saat berkas final pertama', function () {
    Carbon::setTestNow(Carbon::parse('2026-11-09 14:00:00', 'Asia/Jakarta'));

    $submission = rakacaSubmission(2);
    app(TicketWorkflowService::class, ['submission' => $submission])->submitFiles();

    $fresh = $submission->fresh();

    expect($fresh->sla_target_days)->toBe(2)
        ->and($fresh->sla_started_at?->format('Y-m-d H:i'))->toBe('2026-11-09 14:00')
        ->and($fresh->sla_due_at?->format('Y-m-d H:i'))->toBe('2026-11-11 15:45');

    Carbon::setTestNow();
});

it('tidak membuat snapshot SLA untuk layanan tanpa SLA', function () {
    $submission = rakacaSubmission();

    app(TicketWorkflowService::class, ['submission' => $submission])->submitFiles();

    expect($submission->fresh()->sla_due_at)->toBeNull();
});

it('menjeda SLA saat revisi dan menggeser tenggat saat kirim ulang', function () {
    Carbon::setTestNow(Carbon::parse('2026-11-09 14:00:00', 'Asia/Jakarta'));

    $submission = rakacaSubmission(2);
    app(TicketWorkflowService::class, ['submission' => $submission])->submitFiles();

    $submission = $submission->fresh();
    $submission->update(['status' => SubmissionStatus::Diproses]);

    Carbon::setTestNow(Carbon::parse('2026-11-11 09:00:00', 'Asia/Jakarta'));
    app(TicketWorkflowService::class, ['submission' => $submission])->requestRevision('Lengkapi berkas.');

    expect($submission->fresh()->sla_paused_at)->not->toBeNull();

    Carbon::setTestNow(Carbon::parse('2026-11-12 09:00:00', 'Asia/Jakarta'));
    app(TicketWorkflowService::class, ['submission' => $submission->fresh()])->submitFiles();

    $fresh = $submission->fresh();

    expect($fresh->sla_due_at?->format('Y-m-d H:i'))->toBe('2026-11-12 15:45')
        ->and($fresh->sla_paused_at)->toBeNull();

    Carbon::setTestNow();
});

it('memblokir transisi ilegal dengan 403', function () {
    $submission = rakacaSubmission();
    $submission->update(['status' => SubmissionStatus::MenungguBerkas]);

    // MenungguBerkas -> Selesai tidak diizinkan
    try {
        app(TicketWorkflowService::class, ['submission' => $submission])->complete(['x' => 1]);
        $this->fail('Harusnya abort 403.');
    } catch (HttpException $e) {
        expect($e->getStatusCode())->toBe(403);
    }

    expect($submission->fresh()->status)->toBe(SubmissionStatus::MenungguBerkas);
});

it('mengirim web push saat berkas pertama difinalisasi', function () {
    Notification::fake();

    $user = User::factory()->create();
    Permission::findOrCreate('submission.read');
    $user->givePermissionTo('submission.read');

    $submission = rakacaSubmission();
    app(TicketWorkflowService::class, ['submission' => $submission])->submitFiles();

    Notification::assertSentTo($user, NewSubmissionWebPush::class, function (NewSubmissionWebPush $notification) use ($submission) {
        return $notification->submission->is($submission);
    });
});

it('tidak mengirim web push saat pengajuan revisi difinalisasi ulang', function () {
    Notification::fake();

    $user = User::factory()->create();
    Permission::findOrCreate('submission.read');
    $user->givePermissionTo('submission.read');

    $submission = rakacaSubmission();
    $submission->update(['status' => SubmissionStatus::MenungguRevisi]);

    app(TicketWorkflowService::class, ['submission' => $submission])->submitFiles();

    Notification::assertNotSentTo($user, NewSubmissionWebPush::class);
});
