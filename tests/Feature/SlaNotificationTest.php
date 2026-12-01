<?php

namespace Paparee\Rakaca\Tests\Feature;

use App\Models\User;
use Bale\Core\Models\UserProfile;
use Bale\Wara\Models\WaraClient;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\Facades\Notification as NotificationFacade;
use Illuminate\Support\Str;
use Paparee\Rakaca\Enums\SubmissionStatus;
use Paparee\Rakaca\Models\Form;
use Paparee\Rakaca\Models\NotificationDestination;
use Paparee\Rakaca\Models\RakacaService;
use Paparee\Rakaca\Models\RakacaSubmission;
use Paparee\Rakaca\Notifications\SubmissionStatusChanged;

function slaReminderSubmission(SubmissionStatus $status = SubmissionStatus::Diproses, ?\DateTimeInterface $due = null): RakacaSubmission
{
    $service = RakacaService::create([
        'id' => (string) Str::uuid(),
        'name' => 'Service SLA',
        'slug' => 'service-sla-'.Str::random(6),
        'actived' => true,
    ]);

    $form = Form::create([
        'id' => (string) Str::uuid(),
        'rakaca_service_id' => $service->id,
        'name' => 'Form SLA',
        'slug' => 'form-sla-'.Str::random(6),
        'meta' => ['fields' => []],
        'response_form_schema' => [],
        'actived' => true,
    ]);

    $user = User::factory()->create();
    UserProfile::create([
        'user_uuid' => $user->uuid,
        'phone' => '081234567890',
    ]);

    return RakacaSubmission::create([
        'user_uuid' => $user->uuid,
        'rakaca_form_id' => $form->id,
        'code' => 'SLA-'.Str::upper(Str::random(8)),
        'status' => $status,
        'status_changed_at' => now(),
        'items' => [],
        'sla_due_at' => $due ?? now()->addHours(23),
    ]);
}

beforeEach(function () {
    NotificationFacade::fake();

    config()->set('rakaca.notify.enabled', true);
    config()->set('rakaca.notify.client_name', 'Rakaca (Package)');

    WaraClient::query()->create([
        'type' => WaraClient::TYPE_SERVICE,
        'name' => 'Rakaca (Package)',
        'is_active' => true,
    ]);

    NotificationDestination::query()->create([
        'type' => 'group',
        'value' => '120363025982934543@g.us',
        'is_active' => true,
    ]);
});

it('rakaca:notify-sla mengingatkan tenggat dalam 24 jam ke depan', function () {
    $submission = slaReminderSubmission();

    $this->artisan('rakaca:notify-sla')->assertExitCode(0);

    expect($submission->fresh()->sla_reminded_at)->not->toBeNull();

    NotificationFacade::assertSentOnDemandTimes(SubmissionStatusChanged::class, 2);
    NotificationFacade::assertSentOnDemand(
        SubmissionStatusChanged::class,
        fn ($notification, $channels, $notifiable) => $notifiable->routes['wara'] === '120363025982934543@g.us'
    );
});

it('pesan pengingat SLA menyebut pengajuan', function () {
    $submission = slaReminderSubmission();

    $this->artisan('rakaca:notify-sla')->assertExitCode(0);

    NotificationFacade::assertSentOnDemand(
        SubmissionStatusChanged::class,
        fn ($notification, $channels, $notifiable) => str_contains($notification->toWara($notifiable), 'Pengingat SLA')
            && str_contains($notification->toWara($notifiable), $submission->code)
    );
});

it('rakaca:notify-sla hanya mengingatkan sekali per pengajuan', function () {
    $submission = slaReminderSubmission();

    $this->artisan('rakaca:notify-sla')->assertExitCode(0);
    $this->artisan('rakaca:notify-sla')->assertExitCode(0);

    expect($submission->fresh()->sla_reminded_at)->not->toBeNull();

    NotificationFacade::assertSentOnDemandTimes(SubmissionStatusChanged::class, 2);
});

it('rakaca:notify-sla mengabaikan tenggat lebih dari 24 jam', function () {
    $submission = slaReminderSubmission(due: now()->addHours(25));

    $this->artisan('rakaca:notify-sla')->assertExitCode(0);

    expect($submission->fresh()->sla_reminded_at)->toBeNull();

    NotificationFacade::assertNothingSent();
});

it('rakaca:notify-sla mengabaikan status selesai', function () {
    $submission = slaReminderSubmission(status: SubmissionStatus::Selesai);

    $this->artisan('rakaca:notify-sla')->assertExitCode(0);

    expect($submission->fresh()->sla_reminded_at)->toBeNull();

    NotificationFacade::assertNothingSent();
});

it('rakaca:notify-sla mengabaikan status menunggu revisi', function () {
    $submission = slaReminderSubmission(status: SubmissionStatus::MenungguRevisi);

    $this->artisan('rakaca:notify-sla')->assertExitCode(0);

    expect($submission->fresh()->sla_reminded_at)->toBeNull();

    NotificationFacade::assertNothingSent();
});

it('rakaca:notify-sla terdaftar di scheduler bersama auto-cancel', function () {
    $events = $this->app->make(Schedule::class)->events();

    $commands = array_map(fn ($event) => (string) $event->command, $events);

    expect(collect($commands)->contains(fn ($command) => str_contains($command, 'rakaca:notify-sla')))->toBeTrue()
        ->and(collect($commands)->contains(fn ($command) => str_contains($command, 'rakaca:auto-cancel')))->toBeTrue();
});
