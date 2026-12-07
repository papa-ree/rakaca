<?php

namespace Paparee\Rakaca\Tests\Feature\Livewire;

use App\Models\User;
use Bale\Core\Models\UserProfile;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Livewire\Livewire;
use Mockery;
use Paparee\Rakaca\Livewire\Pages\Guest\Submission\Create as GuestSubmissionCreate;
use Paparee\Rakaca\Livewire\Pages\Landlord\Submission\Create as LandlordSubmissionCreate;
use Paparee\Rakaca\Models\ApplicantVerification;
use Paparee\Rakaca\Models\Form;
use Paparee\Rakaca\Models\RakacaService;
use Paparee\Rakaca\Models\RakacaSubmission;
use Paparee\Rakaca\Models\Setting;
use Paparee\Rakaca\Services\ApplicantWhatsAppService;
use Spatie\Permission\Models\Permission;

function whatsappSubmissionForm(): Form
{
    $service = RakacaService::create([
        'id' => (string) Str::uuid(),
        'name' => 'Layanan WA',
        'slug' => 'layanan-wa-'.Str::random(6),
        'actived' => true,
    ]);

    return Form::create([
        'id' => (string) Str::uuid(),
        'rakaca_service_id' => $service->id,
        'name' => 'Form WA',
        'slug' => 'form-wa-'.Str::random(6),
        'meta' => ['fields' => []],
        'response_form_schema' => [],
        'actived' => true,
    ]);
}

function requireWhatsappVerification(bool $required = true): void
{
    Setting::put('require_whatsapp_verification', $required ? '1' : '0');
}

function verifiedWhatsappApplicant(string $phone = '081234567890'): User
{
    $user = User::factory()->create();

    UserProfile::create(['user_uuid' => $user->uuid, 'phone' => $phone]);

    ApplicantVerification::query()->create([
        'user_uuid' => $user->uuid,
        'phone' => '6281234567890',
        'is_on_whatsapp' => true,
        'checked_at' => now(),
    ]);

    return $user;
}

function whatsappSubmissionComponent(User $user, Form $form)
{
    Storage::fake('public');
    Storage::fake('local');

    return Livewire::actingAs($user)
        ->test(GuestSubmissionCreate::class)
        ->set('form_id', $form->id)
        ->set('uploads', [UploadedFile::fake()->create('berkas.pdf', 10, 'application/pdf')]);
}

it('memblokir pengajuan baru tanpa nomor WhatsApp terverifikasi', function () {
    requireWhatsappVerification();

    $user = User::factory()->create();

    whatsappSubmissionComponent($user, whatsappSubmissionForm())
        ->call('save')
        ->assertHasErrors(['wa_phone']);

    expect(RakacaSubmission::count())->toBe(0);
});

it('mengizinkan pengajuan baru setelah nomor terverifikasi', function () {
    requireWhatsappVerification();

    $user = verifiedWhatsappApplicant();

    whatsappSubmissionComponent($user, whatsappSubmissionForm())
        ->call('save')
        ->assertHasNoErrors()
        ->assertRedirect(route('rakaca.guest-dashboard.index'));

    expect(RakacaSubmission::count())->toBe(1);
});

it('tidak menghalangi pengajuan saat sakelar nonaktif', function () {
    requireWhatsappVerification(false);

    $user = User::factory()->create();

    whatsappSubmissionComponent($user, whatsappSubmissionForm())
        ->call('save')
        ->assertHasNoErrors();

    expect(RakacaSubmission::count())->toBe(1);
});

it('admin memakai verifikasi milik pemohon, bukan milik admin', function () {
    requireWhatsappVerification();

    Permission::firstOrCreate(['name' => 'submission.create', 'guard_name' => 'web']);
    Permission::firstOrCreate(['name' => 'submission.read', 'guard_name' => 'web']);

    $admin = User::factory()->create();
    $admin->givePermissionTo(['submission.create', 'submission.read']);

    $applicant = verifiedWhatsappApplicant();

    Storage::fake('public');
    Storage::fake('local');

    Livewire::actingAs($admin)
        ->test(LandlordSubmissionCreate::class)
        ->set('form_id', whatsappSubmissionForm()->id)
        ->set('user_uuid', $applicant->uuid)
        ->set('uploads', [UploadedFile::fake()->create('berkas.pdf', 10, 'application/pdf')])
        ->call('save')
        ->assertHasNoErrors();

    expect(RakacaSubmission::firstOrFail()->user_uuid)->toBe($applicant->uuid);
});

it('admin tetap terblokir bila pemohon belum terverifikasi', function () {
    requireWhatsappVerification();

    Permission::firstOrCreate(['name' => 'submission.create', 'guard_name' => 'web']);
    Permission::firstOrCreate(['name' => 'submission.read', 'guard_name' => 'web']);

    $admin = User::factory()->create();
    $admin->givePermissionTo(['submission.create', 'submission.read']);

    Storage::fake('public');
    Storage::fake('local');

    Livewire::actingAs($admin)
        ->test(LandlordSubmissionCreate::class)
        ->set('form_id', whatsappSubmissionForm()->id)
        ->set('user_uuid', User::factory()->create()->uuid)
        ->set('uploads', [UploadedFile::fake()->create('berkas.pdf', 10, 'application/pdf')])
        ->call('save')
        ->assertHasErrors(['wa_phone']);

    expect(RakacaSubmission::count())->toBe(0);
});

it('cek nomor menyimpan hasil dan menandai pengajuan lolos', function () {
    requireWhatsappVerification();

    $user = User::factory()->create();

    $service = Mockery::mock(ApplicantWhatsAppService::class)->makePartial();
    $service->shouldReceive('waraReady')->andReturn(true);
    $service->shouldReceive('checkAndStore')->once()->with(Mockery::type(User::class), '08129876')->andReturn(true);
    $service->shouldReceive('phone')->andReturn('6281234567890');

    app()->instance(ApplicantWhatsAppService::class, $service);

    Livewire::actingAs($user)
        ->test(GuestSubmissionCreate::class)
        ->set('wa_phone', '0812abc9876')
        ->call('cekWa')
        ->assertHasNoErrors();
});

it('cek nomor memberi pesan saat nomor tidak terdaftar', function () {
    requireWhatsappVerification();

    $service = Mockery::mock(ApplicantWhatsAppService::class)->makePartial();
    $service->shouldReceive('waraReady')->andReturn(true);
    $service->shouldReceive('checkAndStore')->once()->andReturn(false);

    app()->instance(ApplicantWhatsAppService::class, $service);

    Livewire::actingAs(User::factory()->create())
        ->test(GuestSubmissionCreate::class)
        ->set('wa_phone', '081234567890')
        ->call('cekWa')
        ->assertHasErrors(['wa_phone']);
});

it('cek nomor memberi pesan saat gateway belum siap atau gagal', function () {
    requireWhatsappVerification();

    $notReady = Mockery::mock(ApplicantWhatsAppService::class)->makePartial();
    $notReady->shouldReceive('waraReady')->andReturn(false);
    $notReady->shouldNotReceive('checkAndStore');

    app()->instance(ApplicantWhatsAppService::class, $notReady);

    Livewire::actingAs(User::factory()->create())
        ->test(GuestSubmissionCreate::class)
        ->set('wa_phone', '081234567890')
        ->call('cekWa')
        ->assertHasErrors(['wa_phone']);

    $failing = Mockery::mock(ApplicantWhatsAppService::class)->makePartial();
    $failing->shouldReceive('waraReady')->andReturn(true);
    $failing->shouldReceive('checkAndStore')->andThrow(new \RuntimeException('gateway down'));

    app()->instance(ApplicantWhatsAppService::class, $failing);

    Livewire::actingAs(User::factory()->create())
        ->test(GuestSubmissionCreate::class)
        ->set('wa_phone', '081234567890')
        ->call('cekWa')
        ->assertHasErrors(['wa_phone']);
});
