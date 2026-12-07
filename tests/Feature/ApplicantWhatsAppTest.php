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

it('checkAndStore menyimpan nomor yang terdaftar dan menjadikannya nomor profil', function () {
    $submission = applicantWhatsAppFixture('081200000000');
    $user = $submission->user;

    $manager = Mockery::mock(WaraManager::class);
    $manager->shouldReceive('isOnWhatsApp')
        ->once()
        ->with('6281298765432', 'samvada', null, null)
        ->andReturn(true);

    app()->instance(WaraManager::class, $manager);

    $verified = app(ApplicantWhatsAppService::class)->checkAndStore($user, '0812-9876-5432');

    expect($verified)->toBeTrue()
        ->and(UserProfile::query()->where('user_uuid', $user->uuid)->value('phone'))->toBe('6281298765432')
        ->and(ApplicantVerification::query()->where('user_uuid', $user->uuid)->value('is_on_whatsapp'))->toBeTrue();
});

it('checkAndStore menolak nomor yang tidak terdaftar tanpa mengubah nomor profil', function () {
    $submission = applicantWhatsAppFixture('081200000000');
    $user = $submission->user;

    $manager = Mockery::mock(WaraManager::class);
    $manager->shouldReceive('isOnWhatsApp')->once()->andReturn(false);

    app()->instance(WaraManager::class, $manager);

    $verified = app(ApplicantWhatsAppService::class)->checkAndStore($user, '081298765432');

    expect($verified)->toBeFalse()
        ->and(UserProfile::query()->where('user_uuid', $user->uuid)->value('phone'))->toBe('6281200000000')
        ->and(ApplicantVerification::query()->where('user_uuid', $user->uuid)->value('is_on_whatsapp'))->toBeFalse();
});

it('checkAndStore menolak format non-Indonesia tanpa memanggil gateway', function () {
    $submission = applicantWhatsAppFixture('081200000000');
    $user = $submission->user;

    $manager = Mockery::mock(WaraManager::class);
    $manager->shouldNotReceive('isOnWhatsApp');

    app()->instance(WaraManager::class, $manager);

    $service = app(ApplicantWhatsAppService::class);

    expect($service->checkAndStore($user, '0812'))->toBeFalse()
        ->and($service->checkAndStore($user, '+14155552671'))->toBeFalse()
        ->and(ApplicantVerification::query()->count())->toBe(0);
});

it('checkAndStore membiarkan kegagalan gateway naik tanpa menulis state', function () {
    $submission = applicantWhatsAppFixture('081200000000');

    $manager = Mockery::mock(WaraManager::class);
    $manager->shouldReceive('isOnWhatsApp')->andThrow(new \RuntimeException('gateway down'));

    app()->instance(WaraManager::class, $manager);

    expect(fn () => app(ApplicantWhatsAppService::class)
        ->checkAndStore($submission->user, '081298765432'))
        ->toThrow(\RuntimeException::class);

    expect(ApplicantVerification::query()->count())->toBe(0)
        ->and(UserProfile::query()->value('phone'))->toBe('6281200000000');
});
