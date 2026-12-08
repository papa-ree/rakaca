<?php

use App\Models\User;
use Illuminate\Support\Str;
use Livewire\Livewire;
use Paparee\Rakaca\Enums\SubmissionStatus;
use Paparee\Rakaca\Livewire\Pages\Landlord\Submission\Index;
use Paparee\Rakaca\Models\Form;
use Paparee\Rakaca\Models\RakacaFormResponse;
use Paparee\Rakaca\Models\RakacaService;
use Paparee\Rakaca\Models\RakacaSubmission;
use Spatie\Permission\Models\Permission;

it('menampilkan pengajuan terbaru lebih dulu', function () {
    Permission::firstOrCreate(['name' => 'submission.read', 'guard_name' => 'web']);

    $user = User::factory()->create();
    $user->givePermissionTo('submission.read');
    $this->actingAs($user);

    $service = RakacaService::create([
        'id' => (string) Str::uuid(),
        'name' => 'Layanan Urutan',
        'slug' => 'layanan-urutan',
        'sla_days' => 2,
        'actived' => true,
    ]);

    $form = Form::create([
        'id' => (string) Str::uuid(),
        'rakaca_service_id' => $service->id,
        'name' => 'Form Urutan',
        'slug' => 'form-urutan',
        'meta' => ['fields' => []],
        'response_form_schema' => [],
        'actived' => true,
    ]);

    foreach ([
        ['OLD-CODE', now()->subDay(), SubmissionStatus::SiapDireview],
        ['NEW-CODE', now(), SubmissionStatus::SiapDireview],
        ['REVISI-CODE', now(), SubmissionStatus::MenungguRevisi],
        ['BATAL-CODE', now(), SubmissionStatus::Dibatalkan],
    ] as [$code, $createdAt, $status]) {
        $submission = RakacaSubmission::create([
            'user_uuid' => $user->uuid,
            'rakaca_form_id' => $form->id,
            'code' => $code,
            'status' => $status,
            'items' => [],
        ]);

        $submission->created_at = $createdAt;
        $submission->save();
    }

    Livewire::test(Index::class)
        ->assertSeeTextInOrder(['NEW-CODE', 'OLD-CODE'])
        ->assertSeeHtml('dark:bg-amber-900/20')
        ->assertSeeHtml('dark:bg-gray-700');
});

it('mencari pengajuan berdasarkan kode, status, dan nama pemohon', function () {
    Permission::firstOrCreate(['name' => 'submission.read', 'guard_name' => 'web']);

    $service = RakacaService::create([
        'id' => (string) Str::uuid(),
        'name' => 'Layanan Cari',
        'slug' => 'layanan-cari',
        'actived' => true,
    ]);

    $form = Form::create([
        'id' => (string) Str::uuid(),
        'rakaca_service_id' => $service->id,
        'name' => 'Form Cari',
        'slug' => 'form-cari',
        'meta' => ['fields' => []],
        'response_form_schema' => [],
        'actived' => true,
    ]);

    $siti = User::factory()->create(['name' => 'Siti Aminah']);
    $budi = User::factory()->create(['name' => 'Budi Santoso']);

    foreach ([[$siti, 'CARI-NAMA'], [$budi, 'CARI-LAIN']] as [$user, $code]) {
        RakacaSubmission::create([
            'user_uuid' => $user->uuid,
            'rakaca_form_id' => $form->id,
            'code' => $code,
            'status' => SubmissionStatus::SiapDireview,
            'items' => [],
        ]);
    }

    $builder = RakacaSubmission::query();
    RakacaSubmission::searchFor($builder, 'Aminah');
    expect($builder->pluck('code')->all())->toBe(['CARI-NAMA']);

    $builder = RakacaSubmission::query();
    RakacaSubmission::searchFor($builder, 'CARI-LAIN');
    expect($builder->pluck('code')->all())->toBe(['CARI-LAIN']);
});

it('memfilter pengajuan berdasarkan layanan, status, dan status SLA', function () {
    $serviceA = RakacaService::create([
        'id' => (string) Str::uuid(),
        'name' => 'Layanan A',
        'slug' => 'layanan-a-'.Str::random(6),
        'actived' => true,
    ]);

    $serviceB = RakacaService::create([
        'id' => (string) Str::uuid(),
        'name' => 'Layanan B',
        'slug' => 'layanan-b-'.Str::random(6),
        'actived' => true,
    ]);

    $formA = Form::create([
        'id' => (string) Str::uuid(),
        'rakaca_service_id' => $serviceA->id,
        'name' => 'Form A',
        'slug' => 'form-a-'.Str::random(6),
        'meta' => ['fields' => []],
        'response_form_schema' => [],
        'actived' => true,
    ]);

    $formB = Form::create([
        'id' => (string) Str::uuid(),
        'rakaca_service_id' => $serviceB->id,
        'name' => 'Form B',
        'slug' => 'form-b-'.Str::random(6),
        'meta' => ['fields' => []],
        'response_form_schema' => [],
        'actived' => true,
    ]);

    $user = User::factory()->create();

    $make = fn (string $code, Form $form, array $attributes) => RakacaSubmission::create(array_merge([
        'user_uuid' => $user->uuid,
        'rakaca_form_id' => $form->id,
        'code' => $code,
        'items' => [],
    ], $attributes));

    $make('RUN', $formA, ['status' => SubmissionStatus::Diproses, 'sla_due_at' => now()->addDay()]);

    $late = $make('LATE', $formA, ['status' => SubmissionStatus::Selesai, 'sla_due_at' => now()->subDay()]);
    RakacaFormResponse::create(['rakaca_submission_id' => $late->id, 'resolved_at' => now()]);

    $onTime = $make('ONTIME', $formB, ['status' => SubmissionStatus::Selesai, 'sla_due_at' => now()->addDay()]);
    RakacaFormResponse::create(['rakaca_submission_id' => $onTime->id, 'resolved_at' => now()]);

    $make('PAUSED', $formB, ['status' => SubmissionStatus::Diproses, 'sla_due_at' => now()->subDay(), 'sla_paused_at' => now()]);
    $make('REJECT', $formB, ['status' => SubmissionStatus::Ditolak, 'sla_due_at' => now()->addDay()]);

    $codes = function (array $filters): array {
        $builder = RakacaSubmission::query();
        RakacaSubmission::applyTableFilters($builder, $filters);

        return $builder->pluck('code')->sort()->values()->all();
    };

    expect($codes(['service_id' => $serviceA->id]))->toBe(['LATE', 'RUN'])
        ->and($codes(['status' => SubmissionStatus::Selesai->value]))->toBe(['LATE', 'ONTIME'])
        ->and($codes(['sla' => 'berjalan']))->toBe(['RUN'])
        ->and($codes(['sla' => 'tepat-waktu']))->toBe(['ONTIME'])
        ->and($codes(['sla' => 'terlambat']))->toBe(['LATE'])
        ->and($codes(['sla' => 'jeda']))->toBe(['PAUSED'])
        ->and($codes(['service_id' => $serviceB->id, 'sla' => 'terlambat']))->toBe([]);
});

it('menampilkan filter layanan, status, dan SLA di halaman submission', function () {
    Permission::firstOrCreate(['name' => 'submission.read', 'guard_name' => 'web']);

    $user = User::factory()->create();
    $user->givePermissionTo('submission.read');
    $this->actingAs($user);

    RakacaService::create([
        'id' => (string) Str::uuid(),
        'name' => 'Layanan Filter',
        'slug' => 'layanan-filter',
        'actived' => true,
    ]);

    Livewire::test(Index::class)
        ->assertSee('Layanan Filter')
        ->assertSee('Berjalan')
        ->assertSee('Tepat waktu')
        ->assertSee('Terlambat');
});

it('membaca nama dan NIP pemohon dari user atau isian formulir', function () {
    $user = User::factory()->create(['name' => 'Pemohon Akun', 'nip' => '199103312020121002']);

    $fromUser = new RakacaSubmission(['user_uuid' => $user->uuid, 'items' => ['data' => []]]);
    $fromUser->setRelation('user', $user);

    expect($fromUser->applicant_name)->toBe('Pemohon Akun')
        ->and($fromUser->applicant_nip)->toBe('199103312020121002');

    $fromItems = new RakacaSubmission(['items' => ['data' => [
        'nama_lengkap' => 'Pemohon Formulir',
        'nip' => '1987654321',
    ]]]);
    $fromItems->setRelation('user', null);

    expect($fromItems->applicant_name)->toBe('Pemohon Formulir')
        ->and($fromItems->applicant_nip)->toBe('1987654321');

    $withoutUser = new RakacaSubmission(['items' => ['data' => []]]);
    $withoutUser->setRelation('user', null);

    expect($withoutUser->applicant_nip)->toBe('-');
});
