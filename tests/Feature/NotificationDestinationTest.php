<?php

namespace Paparee\Rakaca\Tests\Feature;

use App\Models\User;
use Bale\Core\Models\UserProfile;
use Bale\Wara\Models\WaraClient;
use Illuminate\Support\Facades\Notification as NotificationFacade;
use Illuminate\Support\Str;
use Livewire\Livewire;
use Paparee\Rakaca\Enums\SubmissionStatus;
use Paparee\Rakaca\Livewire\Pages\Landlord\Notification\Index;
use Paparee\Rakaca\Models\Form;
use Paparee\Rakaca\Models\NotificationDestination;
use Paparee\Rakaca\Models\RakacaService;
use Paparee\Rakaca\Models\RakacaSubmission;
use Paparee\Rakaca\Models\Setting;
use Paparee\Rakaca\Notifications\SubmissionStatusChanged;
use Paparee\Rakaca\Services\TicketWorkflowService;
use Spatie\Permission\Models\Permission;

beforeEach(function () {
    foreach (['notification.read', 'notification.update'] as $permission) {
        Permission::firstOrCreate(['name' => $permission, 'guard_name' => 'web']);
    }

    $this->user = User::factory()->create();
    $this->user->givePermissionTo(['notification.read', 'notification.update']);

    Livewire::actingAs($this->user);

    NotificationFacade::fake();
    config()->set('rakaca.notify.enabled', true);
    config()->set('rakaca.notify.client_name', 'Rakaca (Package)');

    WaraClient::query()->create([
        'type' => WaraClient::TYPE_SERVICE,
        'name' => 'Rakaca (Package)',
        'is_active' => true,
    ]);
});

it('settings menambah tujuan telepon dan grup', function () {
    Livewire::test(Index::class)
        ->set('type', 'phone')
        ->set('value', '081200000001')
        ->call('add')
        ->set('type', 'group')
        ->set('value', '120363025982934543@g.us')
        ->call('add')
        ->assertHasNoErrors();

    expect(NotificationDestination::query()->where('type', 'phone')->where('value', '6281200000001')->exists())->toBeTrue()
        ->and(NotificationDestination::query()->where('type', 'group')->where('value', '120363025982934543@g.us')->exists())->toBeTrue();
});

it('settings menolak grup tanpa suffix @g.us', function () {
    Livewire::test(Index::class)
        ->set('type', 'group')
        ->set('value', '120363025982934543')
        ->call('add')
        ->assertHasErrors('value');

    expect(NotificationDestination::query()->count())->toBe(0);
});

it('settings menghapus satu tujuan tanpa menyentuh yang lain', function () {
    $first = NotificationDestination::query()->create([
        'type' => 'phone',
        'value' => '6281200000001',
        'is_active' => true,
    ]);
    $second = NotificationDestination::query()->create([
        'type' => 'group',
        'value' => '120363025982934543@g.us',
        'is_active' => true,
    ]);

    Livewire::test(Index::class)
        ->call('remove', $first->getKey());

    expect(NotificationDestination::query()->whereKey($first->getKey())->exists())->toBeFalse()
        ->and(NotificationDestination::query()->whereKey($second->getKey())->exists())->toBeTrue();
});

it('route settings hanya untuk permission notification.read', function () {
    $this->actingAs(User::factory()->create())
        ->get('/rakaca/notifications')
        ->assertForbidden();

    $this->actingAs($this->user)
        ->get('/rakaca/notifications')
        ->assertOk()
        ->assertSee('Notifikasi WhatsApp');
});

it('settings menyimpan sakelar syarat verifikasi WhatsApp', function () {
    Livewire::test(Index::class)
        ->assertSet('requireWhatsappVerification', false)
        ->set('requireWhatsappVerification', true);

    expect(Setting::whatsappVerificationRequired())->toBeTrue();

    Livewire::test(Index::class)
        ->assertSet('requireWhatsappVerification', true)
        ->set('requireWhatsappVerification', false);

    expect(Setting::whatsappVerificationRequired())->toBeFalse()
        ->and(Setting::query()->count())->toBe(1);
});

it('pengaturan umum dibaca dan ditulis sebagai key-value', function () {
    expect(Setting::get('belum-ada', 'cadangan'))->toBe('cadangan')
        ->and(Setting::bool('belum-ada'))->toBeFalse()
        ->and(Setting::bool('belum-ada', true))->toBeTrue();

    Setting::put('contoh', 'awal');
    Setting::put('contoh', 'baru');
    Setting::put('saklar', '1');

    expect(Setting::get('contoh'))->toBe('baru')
        ->and(Setting::bool('saklar'))->toBeTrue()
        ->and(Setting::query()->count())->toBe(2);
});

it('menolak perubahan sakelar verifikasi tanpa permission notification.update', function () {
    try {
        Livewire::actingAs(User::factory()->create())
            ->test(Index::class)
            ->set('requireWhatsappVerification', true);
    } catch (\Throwable) {
        // Hook menolak dengan abort(403); yang penting tidak ada yang tersimpan.
    }

    expect(Setting::whatsappVerificationRequired())->toBeFalse();
});

it('tujuan grup aktif menerima notifikasi status', function () {
    NotificationDestination::query()->create([
        'type' => 'group',
        'value' => '120363025982934543@g.us',
        'is_active' => true,
    ]);
    NotificationDestination::query()->create([
        'type' => 'group',
        'value' => '999@g.us',
        'is_active' => false,
    ]);

    [$submission] = notificationDestinationSubmission();

    app(TicketWorkflowService::class, ['submission' => $submission])->submitFiles();

    NotificationFacade::assertSentOnDemandTimes(SubmissionStatusChanged::class, 2);
    NotificationFacade::assertSentOnDemand(
        SubmissionStatusChanged::class,
        fn ($notification, $channels, $notifiable) => $notifiable->routes['wara'] === '120363025982934543@g.us'
    );
});

function notificationDestinationSubmission(): array
{
    $service = RakacaService::create([
        'id' => (string) Str::uuid(),
        'name' => 'Service Notifikasi',
        'slug' => 'service-notifikasi-'.Str::random(6),
        'actived' => true,
    ]);

    $form = Form::create([
        'id' => (string) Str::uuid(),
        'rakaca_service_id' => $service->id,
        'name' => 'Form Notifikasi',
        'slug' => 'form-notifikasi-'.Str::random(6),
        'meta' => ['fields' => []],
        'response_form_schema' => [],
        'actived' => true,
    ]);

    $user = User::factory()->create();
    UserProfile::create([
        'user_uuid' => $user->uuid,
        'phone' => '081234567890',
    ]);

    $submission = RakacaSubmission::create([
        'user_uuid' => $user->uuid,
        'rakaca_form_id' => $form->id,
        'code' => 'TKT-'.Str::upper(Str::random(8)),
        'status' => SubmissionStatus::MenungguBerkas,
        'items' => [],
    ]);

    return [$submission];
}
