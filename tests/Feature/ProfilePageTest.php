<?php

namespace Paparee\Rakaca\Tests\Feature;

use App\Models\User;
use Bale\Core\Models\UserProfile;
use Livewire\Livewire;
use Mockery;
use Paparee\Rakaca\Livewire\Pages\Profile\Index;
use Paparee\Rakaca\Services\ApplicantWhatsAppService;

it('menampilkan halaman profil beserta data akun dan tautannya', function () {
    $user = User::factory()->create(['name' => 'Budi Santoso']);

    UserProfile::create([
        'user_uuid' => $user->uuid,
        'phone' => '081234567890',
        'asal_instansi' => 'Dinas Kominfo',
    ]);

    $this->actingAs($user)
        ->get(route('rakaca.profile.index'))
        ->assertOk()
        ->assertSee('Budi Santoso')
        ->assertSee('Dinas Kominfo')
        ->assertSee(route('rakaca.profile.index'));
});

it('mengisi nomor WhatsApp dari profil saat halaman dibuka', function () {
    $user = User::factory()->create();
    UserProfile::create(['user_uuid' => $user->uuid, 'phone' => '081234567890']);

    Livewire::actingAs($user)
        ->test(Index::class)
        ->assertSet('wa_phone', '6281234567890');
});

it('menyimpan nomor baru setelah verifikasi berhasil', function () {
    $user = User::factory()->create();
    UserProfile::create(['user_uuid' => $user->uuid, 'phone' => '081200000000']);

    $service = Mockery::mock(ApplicantWhatsAppService::class)->makePartial();
    $service->shouldReceive('waraReady')->andReturn(true);
    $service->shouldReceive('checkAndStore')->once()->andReturnUsing(function (User $target, string $phone): bool {
        UserProfile::query()->updateOrCreate(
            ['user_uuid' => $target->uuid],
            ['phone' => UserProfile::normalize($phone)],
        );

        return true;
    });

    app()->instance(ApplicantWhatsAppService::class, $service);

    Livewire::actingAs($user)
        ->test(Index::class)
        ->assertSet('wa_phone', '6281200000000')
        ->set('wa_phone', '081298765432')
        ->call('updateWhatsapp')
        ->assertHasNoErrors()
        ->assertSet('wa_phone', '6281298765432')
        ->assertDispatched('toast');

    expect(UserProfile::query()->where('user_uuid', $user->uuid)->value('phone'))->toBe('6281298765432');
});

it('menolak nomor yang tidak terdaftar tanpa mengubah nomor profil', function () {
    $user = User::factory()->create();
    UserProfile::create(['user_uuid' => $user->uuid, 'phone' => '081200000000']);

    $service = Mockery::mock(ApplicantWhatsAppService::class)->makePartial();
    $service->shouldReceive('waraReady')->andReturn(true);
    $service->shouldReceive('checkAndStore')->once()->andReturn(false);

    app()->instance(ApplicantWhatsAppService::class, $service);

    Livewire::actingAs($user)
        ->test(Index::class)
        ->set('wa_phone', '081298765432')
        ->call('updateWhatsapp')
        ->assertHasErrors(['wa_phone']);

    expect(UserProfile::query()->where('user_uuid', $user->uuid)->value('phone'))->toBe('6281200000000');
});

it('memberi pesan dan tidak memanggil gateway bila belum siap', function () {
    $user = User::factory()->create();

    $service = Mockery::mock(ApplicantWhatsAppService::class)->makePartial();
    $service->shouldReceive('waraReady')->andReturn(false);
    $service->shouldNotReceive('checkAndStore');

    app()->instance(ApplicantWhatsAppService::class, $service);

    Livewire::actingAs($user)
        ->test(Index::class)
        ->set('wa_phone', '0812abc9876')
        ->call('updateWhatsapp')
        ->assertHasErrors(['wa_phone'])
        ->assertSet('wa_phone', '08129876');
});

it('memberi pesan saat pemeriksaan gateway gagal', function () {
    $user = User::factory()->create();

    $service = Mockery::mock(ApplicantWhatsAppService::class)->makePartial();
    $service->shouldReceive('waraReady')->andReturn(true);
    $service->shouldReceive('checkAndStore')->andThrow(new \RuntimeException('gateway down'));

    app()->instance(ApplicantWhatsAppService::class, $service);

    Livewire::actingAs($user)
        ->test(Index::class)
        ->set('wa_phone', '081298765432')
        ->call('updateWhatsapp')
        ->assertHasErrors(['wa_phone']);
});

it('mengalihkan tamu yang belum login', function () {
    $this->get(route('rakaca.profile.index'))->assertRedirect();
});
