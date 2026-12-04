<?php

namespace Paparee\Rakaca\Tests\Feature\Livewire\Landlord;

use App\Models\User;
use Illuminate\Support\Str;
use Livewire\Livewire;
use Paparee\Rakaca\Livewire\Pages\Guest\Dashboard\Section\ServiceList;
use Paparee\Rakaca\Livewire\Pages\Landlord\Service\Form as ServiceForm;
use Paparee\Rakaca\Livewire\Pages\Landlord\Service\Index as ServiceIndex;
use Paparee\Rakaca\Models\Form;
use Paparee\Rakaca\Models\RakacaService;
use Paparee\Rakaca\Models\RakacaServiceGroup;
use Spatie\Permission\Models\Permission;

beforeEach(function () {
    // Seed permissions needed for service CRUD
    foreach (['service.read', 'service.create', 'service.update', 'service.delete'] as $perm) {
        Permission::firstOrCreate(['name' => $perm, 'guard_name' => 'web']);
    }
});

function serviceUser(array $perms = ['service.read']): User
{
    $user = User::factory()->create();
    $user->givePermissionTo($perms);

    return $user;
}

it('menolak akses index tanpa permission service.read', function () {
    $user = User::factory()->create();

    Livewire::actingAs($user)
        ->test(ServiceIndex::class)
        ->assertForbidden();
});

it('menampilkan index service ketika memiliki permission', function () {
    $user = serviceUser(['service.read']);

    Livewire::actingAs($user)
        ->test(ServiceIndex::class)
        ->assertOk()
        ->assertSee('Service Management');
});

it('validasi form create service wajib name', function () {
    $user = serviceUser(['service.create', 'service.read']);

    Livewire::actingAs($user)
        ->test(ServiceForm::class)
        ->set('name', '')
        ->set('slug', '')
        ->call('save')
        ->assertHasErrors(['name']);
});

it('berhasil membuat service baru', function () {
    $user = serviceUser(['service.create', 'service.read']);

    Livewire::actingAs($user)
        ->test(ServiceForm::class)
        ->set('name', 'Bale CMS')
        ->set('slug', 'bale-cms')
        ->set('icon', 'layers')
        ->set('description', 'Layanan CMS Bale')
        ->set('actived', true)
        ->call('save')
        ->assertHasNoErrors();

    expect(RakacaService::where('slug', 'bale-cms')->exists())->toBeTrue();

    $service = RakacaService::where('slug', 'bale-cms')->first();
    expect($service->name)->toBe('Bale CMS')
        ->and($service->actived)->toBeTrue();
});

it('menyimpan warna layanan yang dipilih', function () {
    $user = serviceUser(['service.create', 'service.read']);

    Livewire::actingAs($user)
        ->test(ServiceForm::class)
        ->set('name', 'Layanan Teal')
        ->set('slug', 'layanan-teal')
        ->set('color', 'teal')
        ->call('save')
        ->assertHasNoErrors();

    expect(RakacaService::where('slug', 'layanan-teal')->value('color'))->toBe('teal');
});

it('menolak token warna di luar palet', function () {
    $user = serviceUser(['service.create', 'service.read']);

    Livewire::actingAs($user)
        ->test(ServiceForm::class)
        ->set('name', 'Warna Salah')
        ->set('slug', 'warna-salah')
        ->set('color', 'merah-jambu')
        ->call('save')
        ->assertHasErrors(['color']);
});

it('menolak duplikat slug saat create', function () {
    RakacaService::create([
        'id' => (string) Str::uuid(),
        'name' => 'Existing',
        'slug' => 'duplicate-slug',
        'actived' => true,
    ]);

    $user = serviceUser(['service.create', 'service.read']);

    Livewire::actingAs($user)
        ->test(ServiceForm::class)
        ->set('name', 'Another')
        ->set('slug', 'duplicate-slug')
        ->call('save')
        ->assertHasErrors(['slug']);
});

it('berhasil mengupdate service', function () {
    $service = RakacaService::create([
        'id' => (string) Str::uuid(),
        'name' => 'Old Name',
        'slug' => 'old-name',
        'actived' => true,
    ]);

    $user = serviceUser(['service.update', 'service.read']);

    Livewire::actingAs($user)
        ->test(ServiceForm::class, ['service' => $service])
        ->set('name', 'New Name')
        ->set('slug', 'new-name')
        ->set('description', 'Updated desc')
        ->call('save')
        ->assertHasNoErrors();

    expect($service->fresh()->name)->toBe('New Name')
        ->and($service->fresh()->slug)->toBe('new-name');
});

it('mewarnai card layanan guest sesuai token warna', function () {
    $service = RakacaService::create([
        'id' => (string) Str::uuid(),
        'name' => 'Layanan Teal',
        'slug' => 'layanan-teal-card',
        'icon' => 'layers',
        'color' => 'teal',
        'actived' => true,
    ]);

    Form::create([
        'id' => (string) Str::uuid(),
        'rakaca_service_id' => $service->id,
        'name' => 'Form Teal',
        'slug' => 'form-teal-card',
        'meta' => ['fields' => []],
        'actived' => true,
    ]);

    Livewire::test(ServiceList::class)
        ->assertSee('from-teal-500')
        ->assertSee('group-hover:text-teal-600');
});

it('berhasil menghapus service via deleteItem', function () {
    $service = RakacaService::create([
        'id' => (string) Str::uuid(),
        'name' => 'To Delete',
        'slug' => 'to-delete',
        'actived' => true,
    ]);

    $user = serviceUser(['service.read', 'service.delete']);

    Livewire::actingAs($user)
        ->test(ServiceIndex::class)
        ->call('deleteService', $service->id)
        ->assertDispatched('toast');

    expect(RakacaService::where('id', $service->id)->exists())->toBeFalse();
});

it('menolak hapus tanpa permission delete', function () {
    $service = RakacaService::create([
        'id' => (string) Str::uuid(),
        'name' => 'Protected',
        'slug' => 'protected',
        'actived' => true,
    ]);

    $user = serviceUser(['service.read']);

    Livewire::actingAs($user)
        ->test(ServiceIndex::class)
        ->call('deleteService', $service->id)
        ->assertForbidden();

    expect(RakacaService::where('id', $service->id)->exists())->toBeTrue();
});

it('menyimpan SLA hari kerja pada service', function () {
    $user = serviceUser(['service.create', 'service.read']);

    Livewire::actingAs($user)
        ->test(ServiceForm::class)
        ->set('name', 'Layanan SLA')
        ->set('slug', 'layanan-sla')
        ->set('sla_days', '5')
        ->call('save')
        ->assertHasNoErrors();

    expect(RakacaService::where('slug', 'layanan-sla')->first()->sla_days)->toBe(5);
});

it('menolak SLA di luar rentang 1 sampai 365 hari', function (string $value) {
    $user = serviceUser(['service.create', 'service.read']);

    Livewire::actingAs($user)
        ->test(ServiceForm::class)
        ->set('name', 'Layanan SLA')
        ->set('slug', 'layanan-sla')
        ->set('sla_days', $value)
        ->call('save')
        ->assertHasErrors(['sla_days']);
})->with(['0', '366', '1.5']);

it('membuat dan memperbarui group layanan dari halaman service', function () {
    $user = serviceUser(['service.read', 'service.create', 'service.update']);

    Livewire::actingAs($user)
        ->test(ServiceIndex::class)
        ->call('createGroup')
        ->set('groupName', 'Infrastruktur')
        ->set('groupSlug', 'infrastruktur')
        ->set('groupDescription', 'Layanan dasar')
        ->call('saveGroup')
        ->assertHasNoErrors();

    $group = RakacaServiceGroup::where('slug', 'infrastruktur')->first();
    expect($group)->not->toBeNull()
        ->and($group->name)->toBe('Infrastruktur');

    Livewire::actingAs($user)
        ->test(ServiceIndex::class)
        ->call('editGroup', $group->id)
        ->set('groupName', 'Infrastruktur Jaringan')
        ->call('saveGroup')
        ->assertHasNoErrors();

    expect($group->fresh()->name)->toBe('Infrastruktur Jaringan');
});

it('menyimpan group pada service', function () {
    $group = RakacaServiceGroup::create([
        'id' => (string) Str::uuid(),
        'name' => 'Aplikasi',
        'slug' => 'aplikasi',
        'actived' => true,
    ]);

    $user = serviceUser(['service.create', 'service.read']);

    Livewire::actingAs($user)
        ->test(ServiceForm::class)
        ->set('name', 'Layanan Aplikasi')
        ->set('slug', 'layanan-aplikasi')
        ->set('rakaca_service_group_id', $group->id)
        ->call('save')
        ->assertHasNoErrors();

    expect(RakacaService::where('slug', 'layanan-aplikasi')->value('rakaca_service_group_id'))->toBe($group->id);
});

it('menolak hapus group yang masih memiliki layanan', function () {
    $group = RakacaServiceGroup::create([
        'id' => (string) Str::uuid(),
        'name' => 'Masih Dipakai',
        'slug' => 'masih-dipakai',
        'actived' => true,
    ]);

    RakacaService::create([
        'id' => (string) Str::uuid(),
        'name' => 'Layanan Terkait',
        'slug' => 'layanan-terkait',
        'rakaca_service_group_id' => $group->id,
        'actived' => true,
    ]);

    $user = serviceUser(['service.read', 'service.delete']);

    Livewire::actingAs($user)
        ->test(ServiceIndex::class)
        ->call('deleteGroup', $group->id)
        ->assertDispatched('toast');

    expect(RakacaServiceGroup::whereKey($group->id)->exists())->toBeTrue();
});

it('menghapus group yang tidak memiliki layanan', function () {
    $group = RakacaServiceGroup::create([
        'id' => (string) Str::uuid(),
        'name' => 'Kosong',
        'slug' => 'kosong',
        'actived' => true,
    ]);

    $user = serviceUser(['service.read', 'service.delete']);

    Livewire::actingAs($user)
        ->test(ServiceIndex::class)
        ->call('deleteGroup', $group->id)
        ->assertDispatched('toast');

    expect(RakacaServiceGroup::whereKey($group->id)->exists())->toBeFalse();
});

it('menampilkan indikator sudah dan belum punya form pada tabel service', function () {
    $withForm = RakacaService::create([
        'id' => (string) Str::uuid(),
        'name' => 'Punya Form',
        'slug' => 'punya-form',
        'actived' => true,
    ]);

    RakacaService::create([
        'id' => (string) Str::uuid(),
        'name' => 'Tanpa Form',
        'slug' => 'tanpa-form',
        'actived' => true,
    ]);

    Form::create([
        'id' => (string) Str::uuid(),
        'rakaca_service_id' => $withForm->id,
        'name' => 'Form Layanan',
        'slug' => 'form-layanan',
        'meta' => ['fields' => []],
        'response_form_schema' => [],
        'actived' => true,
    ]);

    $user = serviceUser(['service.read']);

    Livewire::actingAs($user)
        ->test(ServiceIndex::class)
        ->assertSee('Sudah ada form')
        ->assertSee('Belum ada form');

    expect($withForm->fresh()->forms_count)->toBe(1);
});
