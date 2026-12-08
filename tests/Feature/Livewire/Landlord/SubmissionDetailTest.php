<?php

namespace Paparee\Rakaca\Tests\Feature\Livewire\Landlord;

use App\Models\User;
use Bale\Core\Models\UserProfile;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;
use Livewire\Livewire;
use Mockery;
use Paparee\Rakaca\Enums\SubmissionStatus;
use Paparee\Rakaca\Livewire\Pages\Landlord\Submission\Detail;
use Paparee\Rakaca\Models\ApplicantVerification;
use Paparee\Rakaca\Models\Form;
use Paparee\Rakaca\Models\RakacaService;
use Paparee\Rakaca\Models\RakacaSubmission;
use Paparee\Rakaca\Services\ApplicantWhatsAppService;
use Spatie\Permission\Models\Permission;

function landlordDetailFixture(): RakacaSubmission
{
    $service = RakacaService::create([
        'id' => (string) Str::uuid(),
        'name' => 'Service Detail',
        'slug' => 'service-detail-'.Str::random(6),
        'actived' => true,
    ]);

    $form = Form::create([
        'id' => (string) Str::uuid(),
        'rakaca_service_id' => $service->id,
        'name' => 'Form Detail',
        'slug' => 'form-detail-'.Str::random(6),
        'meta' => ['fields' => []],
        'response_form_schema' => [],
        'actived' => true,
    ]);

    $user = User::factory()->create();

    return RakacaSubmission::create([
        'user_uuid' => $user->uuid,
        'rakaca_form_id' => $form->id,
        'code' => 'TKT-'.Str::upper(Str::random(8)),
        'status' => SubmissionStatus::SiapDireview,
        'items' => [],
    ]);
}

it('menampilkan badge verifikasi WhatsApp sesuai state', function () {
    Permission::firstOrCreate(['name' => 'submission.read', 'guard_name' => 'web']);

    $admin = User::factory()->create();
    $admin->givePermissionTo('submission.read');
    $this->actingAs($admin);

    $submission = landlordDetailFixture();

    UserProfile::create([
        'user_uuid' => $submission->user_uuid,
        'phone' => '081234567890',
    ]);

    Livewire::test(Detail::class, ['submission' => $submission->fresh()])
        ->assertSee('Belum dicek');

    ApplicantVerification::create([
        'user_uuid' => $submission->user_uuid,
        'phone' => '6281234567890',
        'is_on_whatsapp' => true,
        'checked_at' => now(),
    ]);

    Livewire::test(Detail::class, ['submission' => $submission->fresh()])
        ->assertSee('WhatsApp terverifikasi');

    ApplicantVerification::query()->update(['is_on_whatsapp' => false]);

    Livewire::test(Detail::class, ['submission' => $submission->fresh()])
        ->assertSee('Belum terverifikasi');
});

it('menampilkan tombol chat pemohon saat samvada tersedia', function () {
    Route::get('/samvada/inbox', fn () => '')->name('samvada.inbox');

    foreach (['submission.read', 'samvada.read'] as $perm) {
        Permission::firstOrCreate(['name' => $perm, 'guard_name' => 'web']);
    }

    $admin = User::factory()->create();
    $admin->givePermissionTo(['submission.read', 'samvada.read']);
    $this->actingAs($admin);

    $submission = landlordDetailFixture();

    UserProfile::create([
        'user_uuid' => $submission->user_uuid,
        'phone' => '081234567890',
    ]);

    Livewire::test(Detail::class, ['submission' => $submission->fresh()])
        ->assertSee('Chat');
});

it('reject mengharuskan rejection_reason minimal 10 karakter', function () {
    foreach (['submission.read', 'submission.update'] as $perm) {
        Permission::firstOrCreate(['name' => $perm, 'guard_name' => 'web']);
    }

    $admin = User::factory()->create();
    $admin->givePermissionTo(['submission.read', 'submission.update']);
    $this->actingAs($admin);

    $submission = landlordDetailFixture();

    Livewire::test(Detail::class, ['submission' => $submission])
        ->set('selectedAction', 'reject')
        ->set('reason', 'pendek')
        ->call('executeAction')
        ->assertHasErrors(['reason']);

    expect($submission->fresh()->status)->toBe(SubmissionStatus::SiapDireview);
});

it('reject berhasil dengan alasan valid', function () {
    foreach (['submission.read', 'submission.update'] as $perm) {
        Permission::firstOrCreate(['name' => $perm, 'guard_name' => 'web']);
    }

    $admin = User::factory()->create();
    $admin->givePermissionTo(['submission.read', 'submission.update']);
    $this->actingAs($admin);

    $submission = landlordDetailFixture();

    Livewire::test(Detail::class, ['submission' => $submission])
        ->set('selectedAction', 'reject')
        ->set('reason', 'Berkas yang dilampirkan tidak sesuai ketentuan.')
        ->call('executeAction')
        ->assertHasNoErrors(['reason'])
        ->assertRedirect();

    expect($submission->fresh()->status)->toBe(SubmissionStatus::Ditolak);

    $response = $submission->fresh()->response;
    expect($response)->not->toBeNull()
        ->and($response->rejection_reason)->toBe('Berkas yang dilampirkan tidak sesuai ketentuan.');
});

it('tombol cek WhatsApp memverifikasi nomor saat diklik', function () {
    Permission::firstOrCreate(['name' => 'submission.read', 'guard_name' => 'web']);

    $admin = User::factory()->create();
    $admin->givePermissionTo('submission.read');
    $this->actingAs($admin);

    $submission = landlordDetailFixture();

    UserProfile::create([
        'user_uuid' => $submission->user_uuid,
        'phone' => '081234567890',
    ]);

    Queue::fake();

    $service = Mockery::mock(ApplicantWhatsAppService::class)->makePartial();
    $service->shouldReceive('waraReady')->andReturn(true);
    $service->shouldReceive('verify')->once()->andReturnUsing(function () use ($submission) {
        ApplicantVerification::create([
            'user_uuid' => $submission->user_uuid,
            'phone' => '6281234567890',
            'is_on_whatsapp' => true,
            'checked_at' => now(),
        ]);
    });
    app()->instance(ApplicantWhatsAppService::class, $service);

    Livewire::test(Detail::class, ['submission' => $submission->fresh()])
        ->assertSee('Belum dicek')
        ->call('checkWhatsAppVerification')
        ->assertSee('WhatsApp terverifikasi');
});

it('menampilkan riwayat status beserta petugas yang mengubahnya', function () {
    foreach (['submission.read', 'submission.update'] as $perm) {
        Permission::firstOrCreate(['name' => $perm, 'guard_name' => 'web']);
    }

    $admin = User::factory()->create(['name' => 'Petugas Timeline']);
    $admin->givePermissionTo(['submission.read', 'submission.update']);
    $this->actingAs($admin);

    $submission = landlordDetailFixture();
    $submission->update(['status' => SubmissionStatus::Diproses]);

    $history = $submission->fresh()->statusHistory();

    expect($history)->toHaveCount(2)
        ->and($history->last()['status'])->toBe(SubmissionStatus::Diproses)
        ->and($history->last()['actor'])->toBe('Petugas Timeline');

    Livewire::test(Detail::class, ['submission' => $submission->fresh()])
        ->assertSee('Riwayat Status')
        ->assertSee('Diproses')
        ->assertSee('Petugas Timeline');
});

it('menegakkan max_length resolusi termasuk field opsional', function () {
    foreach (['submission.read', 'submission.update'] as $perm) {
        Permission::firstOrCreate(['name' => $perm, 'guard_name' => 'web']);
    }

    $admin = User::factory()->create();
    $admin->givePermissionTo(['submission.read', 'submission.update']);
    $this->actingAs($admin);

    $submission = landlordDetailFixture();
    $submission->form->update([
        'response_form_schema' => [
            ['key' => 'hasil', 'label' => 'Hasil', 'type' => 'string', 'required' => true, 'placeholder' => '', 'options' => [], 'max_length' => 3],
            ['key' => 'catatan', 'label' => 'Catatan', 'type' => 'string', 'required' => false, 'placeholder' => '', 'options' => [], 'max_length' => 2],
            ['key' => 'jumlah', 'label' => 'Jumlah', 'type' => 'number', 'required' => false, 'placeholder' => '', 'options' => [], 'max_length' => 2],
        ],
    ]);
    $submission->update(['status' => SubmissionStatus::Diproses]);

    Livewire::test(Detail::class, ['submission' => $submission->fresh()])
        ->set('selectedAction', 'complete')
        ->set('resolution.hasil', 'abcd')
        ->set('resolution.catatan', 'xyz')
        ->set('resolution.jumlah', '123')
        ->call('executeAction')
        ->assertHasErrors(['resolution.hasil', 'resolution.catatan', 'resolution.jumlah']);

    expect($submission->fresh()->status)->toBe(SubmissionStatus::Diproses);
});

it('menegakkan aturan validasi jawaban pada resolusi dengan pesan kustom', function () {
    foreach (['submission.read', 'submission.update'] as $perm) {
        Permission::firstOrCreate(['name' => $perm, 'guard_name' => 'web']);
    }

    $admin = User::factory()->create();
    $admin->givePermissionTo(['submission.read', 'submission.update']);
    $this->actingAs($admin);

    $submission = landlordDetailFixture();
    $submission->form->update([
        'response_form_schema' => [
            ['key' => 'hasil', 'label' => 'Hasil', 'type' => 'string', 'required' => true, 'placeholder' => '', 'options' => [],
                'validation' => ['rule' => 'length', 'min' => 3, 'max' => null, 'value' => null, 'value2' => null, 'message' => 'Hasil minimal tiga karakter.']],
        ],
    ]);
    $submission->update(['status' => SubmissionStatus::Diproses]);

    $test = Livewire::test(Detail::class, ['submission' => $submission->fresh()])
        ->set('selectedAction', 'complete')
        ->set('resolution.hasil', 'ab')
        ->call('executeAction')
        ->assertHasErrors(['resolution.hasil']);

    expect($test->errors()->first('resolution.hasil'))->toBe('Hasil minimal tiga karakter.')
        ->and($submission->fresh()->status)->toBe(SubmissionStatus::Diproses);
});

it('memvalidasi field resolusi radio, checkboxes, dan time', function () {
    foreach (['submission.read', 'submission.update'] as $perm) {
        Permission::firstOrCreate(['name' => $perm, 'guard_name' => 'web']);
    }

    $admin = User::factory()->create();
    $admin->givePermissionTo(['submission.read', 'submission.update']);
    $this->actingAs($admin);

    $submission = landlordDetailFixture();
    $submission->form->update([
        'response_form_schema' => [
            ['key' => 'pilihan', 'label' => 'Pilihan', 'type' => 'radio', 'required' => true, 'placeholder' => '', 'options' => ['A', 'B']],
            ['key' => 'centang', 'label' => 'Centang', 'type' => 'checkboxes', 'required' => true, 'placeholder' => '', 'options' => ['X', 'Y']],
            ['key' => 'waktu', 'label' => 'Waktu', 'type' => 'time', 'required' => false, 'placeholder' => '', 'options' => []],
        ],
    ]);
    $submission->update(['status' => SubmissionStatus::Diproses]);

    Livewire::test(Detail::class, ['submission' => $submission->fresh()])
        ->set('selectedAction', 'complete')
        ->set('resolution.pilihan', 'Z')
        ->set('resolution.centang', ['W'])
        ->set('resolution.waktu', '99:99')
        ->call('executeAction')
        ->assertHasErrors(['resolution.pilihan', 'resolution.centang.0', 'resolution.waktu']);

    expect($submission->fresh()->status)->toBe(SubmissionStatus::Diproses);
});

it('menampilkan hasil layanan sebagai kartu read-only dari response schema', function () {
    Permission::firstOrCreate(['name' => 'submission.read', 'guard_name' => 'web']);

    $admin = User::factory()->create(['name' => 'Petugas Hasil']);
    $admin->givePermissionTo('submission.read');
    $this->actingAs($admin);

    $submission = landlordDetailFixture();
    $submission->form->update([
        'response_form_schema' => [
            ['key' => 'nomor_surat', 'label' => 'Nomor Surat', 'type' => 'string'],
            ['key' => 'setuju', 'label' => 'Disetujui', 'type' => 'checkbox'],
            ['key' => 'centang', 'label' => 'Berkas Terverifikasi', 'type' => 'checkboxes'],
        ],
    ]);
    $submission->update(['status' => SubmissionStatus::Selesai]);
    $submission->response()->create([
        'resolution_data' => [
            'nomor_surat' => 'B-900',
            'setuju' => false,
            'centang' => ['KTP', 'NPWP'],
        ],
        'resolved_at' => now(),
        'resolved_by' => $admin->uuid,
    ]);

    Livewire::test(Detail::class, ['submission' => $submission->fresh()])
        ->assertSee('Hasil Layanan')
        ->assertSee('Nomor Surat')
        ->assertSee('B-900')
        ->assertSee('Disetujui')
        ->assertSee('Tidak')
        ->assertSee('Berkas Terverifikasi')
        ->assertSee('KTP')
        ->assertSee('NPWP')
        ->assertDontSee('Riwayat Respon');
});
