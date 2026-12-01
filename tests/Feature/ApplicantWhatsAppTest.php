<?php

namespace Paparee\Rakaca\Tests\Feature;

use App\Models\User;
use Bale\Core\Models\UserProfile;
use Bale\Wara\WaraManager;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Str;
use Mockery;
use Paparee\Rakaca\Enums\SubmissionStatus;
use Paparee\Rakaca\Jobs\VerifyApplicantWhatsApp;
use Paparee\Rakaca\Models\ApplicantVerification;
use Paparee\Rakaca\Models\Form;
use Paparee\Rakaca\Models\RakacaService;
use Paparee\Rakaca\Models\RakacaSubmission;
use Paparee\Rakaca\Services\ApplicantWhatsAppService;

function applicantWhatsAppFixture(?string $phone = '081234567890', SubmissionStatus $status = SubmissionStatus::MenungguBerkas): RakacaSubmission
{
    $service = RakacaService::create([
        'id' => (string) Str::uuid(),
        'name' => 'Layanan Chat',
        'slug' => 'layanan-chat-'.Str::random(6),
        'actived' => true,
    ]);

    $form = Form::create([
        'id' => (string) Str::uuid(),
        'rakaca_service_id' => $service->id,
        'name' => 'Form Chat',
        'slug' => 'form-chat-'.Str::random(6),
        'meta' => ['fields' => []],
        'response_form_schema' => [],
        'actived' => true,
    ]);

    $user = User::factory()->create();

    if ($phone !== null) {
        UserProfile::create([
            'user_uuid' => $user->uuid,
            'phone' => $phone,
        ]);
    }

    return RakacaSubmission::create([
        'user_uuid' => $user->uuid,
        'rakaca_form_id' => $form->id,
        'code' => 'TKT-'.Str::upper(Str::random(8)),
        'status' => $status,
        'items' => [],
    ]);
}

it('menyimpan hasil verifikasi WhatsApp pemohon', function () {
    $submission = applicantWhatsAppFixture();
    $user = $submission->user;

    $manager = Mockery::mock(WaraManager::class);
    $manager->shouldReceive('isOnWhatsApp')
        ->once()
        ->with('6281234567890', 'samvada', null, null)
        ->andReturn(true);

    app()->instance(WaraManager::class, $manager);

    app(ApplicantWhatsAppService::class)->verify($user->uuid);

    $verification = ApplicantVerification::query()->where('user_uuid', $user->uuid)->first();

    expect($verification)->not->toBeNull()
        ->and($verification->is_on_whatsapp)->toBeTrue()
        ->and($verification->phone)->toBe('6281234567890')
        ->and($verification->checked_at)->not->toBeNull();
});

it('kegagalan gateway tidak menulis state palsu', function () {
    $submission = applicantWhatsAppFixture();

    $manager = Mockery::mock(WaraManager::class);
    $manager->shouldReceive('isOnWhatsApp')->andThrow(new \RuntimeException('gateway down'));

    app()->instance(WaraManager::class, $manager);

    expect(fn () => app(ApplicantWhatsAppService::class)->verify($submission->user_uuid))
        ->toThrow(\RuntimeException::class);

    expect(ApplicantVerification::query()->count())->toBe(0);
});

it('verifikasi hanya dianggap berlaku selama nomornya sama', function () {
    $submission = applicantWhatsAppFixture();
    $user = $submission->user;

    ApplicantVerification::query()->create([
        'user_uuid' => $user->uuid,
        'phone' => '6281111111111',
        'is_on_whatsapp' => true,
        'checked_at' => now(),
    ]);

    $service = app(ApplicantWhatsAppService::class);

    expect($service->isVerified($user))->toBeFalse()
        ->and($service->needsVerification($user))->toBeTrue();
});

it('command mengantrekan verifikasi hanya untuk pengajuan non-final', function () {
    $pending = applicantWhatsAppFixture();
    applicantWhatsAppFixture('081299999999', SubmissionStatus::Selesai);

    $service = Mockery::mock(ApplicantWhatsAppService::class);
    $service->shouldReceive('waraReady')->andReturn(true);
    app()->instance(ApplicantWhatsAppService::class, $service);

    Queue::fake();

    $this->artisan('rakaca:verify-whatsapp')->assertSuccessful();

    Queue::assertPushed(VerifyApplicantWhatsApp::class, 1);
    Queue::assertPushed(
        VerifyApplicantWhatsApp::class,
        fn (VerifyApplicantWhatsApp $job) => $job->userUuid === $pending->user_uuid,
    );
});
