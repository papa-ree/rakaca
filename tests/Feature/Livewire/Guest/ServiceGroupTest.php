<?php

namespace Paparee\Rakaca\Tests\Feature\Livewire\Guest;

use Illuminate\Support\Str;
use Livewire\Livewire;
use Paparee\Rakaca\Livewire\Pages\Guest\Dashboard\Section\ServiceList;
use Paparee\Rakaca\Livewire\Pages\Guest\Submission\Create;
use Paparee\Rakaca\Models\Form;
use Paparee\Rakaca\Models\RakacaService;
use Paparee\Rakaca\Models\RakacaServiceGroup;

/** Group dengan `$count` layanan berform. */
function groupFixture(int $count = 1): array
{
    $group = RakacaServiceGroup::create([
        'id' => (string) Str::uuid(),
        'name' => 'Group Jaringan',
        'slug' => 'group-jaringan',
        'description' => 'Layanan jaringan',
        'actived' => true,
    ]);

    $services = collect(range(1, $count))->map(function (int $i) use ($group): array {
        $service = RakacaService::create([
            'id' => (string) Str::uuid(),
            'name' => 'Layanan Group '.$i,
            'slug' => 'layanan-group-'.$i,
            'rakaca_service_group_id' => $group->id,
            'actived' => true,
        ]);

        $form = Form::create([
            'id' => (string) Str::uuid(),
            'rakaca_service_id' => $service->id,
            'name' => 'Form Group '.$i,
            'slug' => 'form-group-'.$i,
            'meta' => ['fields' => []],
            'response_form_schema' => [],
            'actived' => true,
        ]);

        return [$service, $form];
    });

    return [$group, $services];
}

function ungroupedServiceFixture(string $name = 'Layanan Lepas'): RakacaService
{
    $service = RakacaService::create([
        'id' => (string) Str::uuid(),
        'name' => $name,
        'slug' => Str::slug($name),
        'actived' => true,
    ]);

    Form::create([
        'id' => (string) Str::uuid(),
        'rakaca_service_id' => $service->id,
        'name' => 'Form '.$name,
        'slug' => 'form-'.Str::slug($name),
        'meta' => ['fields' => []],
        'response_form_schema' => [],
        'actived' => true,
    ]);

    return $service;
}

it('menampilkan group sebagai satu baris dashboard dengan jumlah layanan', function () {
    [$group, $services] = groupFixture(1);
    $other = ungroupedServiceFixture();

    Livewire::test(ServiceList::class)
        ->assertSee($group->name)
        ->assertSee($other->name)
        ->assertDontSee($services->first()[0]->name)
        ->assertSee('1 layanan')
        ->assertSee('service_id='.$services->first()[0]->id);
});

it('menautkan ke card group saat group punya 2 layanan', function () {
    [$group, $services] = groupFixture(2);

    Livewire::test(ServiceList::class)
        ->assertSee($group->name)
        ->assertSee('2 layanan')
        ->assertSee('group_id='.$group->id);
});

it('menyembunyikan group yang layanannya belum punya form', function () {
    $group = RakacaServiceGroup::create([
        'id' => (string) Str::uuid(),
        'name' => 'Group Kosong',
        'slug' => 'group-kosong',
        'actived' => true,
    ]);

    RakacaService::create([
        'id' => (string) Str::uuid(),
        'name' => 'Tanpa Form',
        'slug' => 'tanpa-form',
        'rakaca_service_group_id' => $group->id,
        'actived' => true,
    ]);

    Livewire::test(ServiceList::class)
        ->assertDontSee($group->name)
        ->assertSee('Belum ada layanan tersedia.');
});

it('menampilkan kartu layanan group pada halaman pengajuan', function () {
    [$group, $services] = groupFixture(2);

    Livewire::withQueryParams(['group_id' => $group->id])
        ->test(Create::class)
        ->assertSee($group->name)
        ->assertSee($services->first()[0]->name)
        ->assertSee($services->last()[0]->name)
        ->call('selectService', $services->last()[0]->id)
        ->assertSet('form_id', $services->last()[1]->id);
});

it('langsung membuka form saat group hanya punya satu layanan', function () {
    [$group, $services] = groupFixture(1);

    Livewire::withQueryParams(['group_id' => $group->id])
        ->test(Create::class)
        ->assertSet('form_id', $services->first()[1]->id)
        ->assertSet('service_id', $services->first()[0]->id)
        ->assertSet('picker', 'group:'.$group->id);
});

it('dropdown memakai nama group dan layanan tanpa group', function () {
    [$group, $services] = groupFixture(1);
    $other = ungroupedServiceFixture();

    Livewire::test(Create::class)
        ->assertSee('Pilih Layanan')
        ->assertSee($other->name)
        ->assertDontSee($services->first()[0]->name)
        ->assertSet('picker', '')
        ->assertSeeHtml('disabled="disabled"')
        ->set('picker', 'service:'.$other->id)
        ->assertDontSeeHtml('disabled="disabled"')
        ->assertSet('form_id', Form::where('rakaca_service_id', $other->id)->value('id'));
});

it('memilih group dari dropdown membuka form bila hanya satu layanan', function () {
    [$group, $services] = groupFixture(1);

    Livewire::test(Create::class)
        ->set('picker', 'group:'.$group->id)
        ->assertSet('form_id', $services->first()[1]->id)
        ->assertSet('group_id', '');
});
