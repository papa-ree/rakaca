<?php

namespace Paparee\Rakaca\Tests\Feature\Livewire\Guest;

use App\Models\User;
use Bale\Nawasara\Models\NawasaraConnection;
use Bale\Nawasara\Models\NawasaraEndpoint;
use Bale\Nawasara\Services\NawasaraClient;
use Illuminate\Http\Client\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Livewire\Livewire;
use Paparee\Rakaca\Livewire\Pages\Guest\Submission\Create;
use Paparee\Rakaca\Models\Form;
use Paparee\Rakaca\Models\RakacaService;
use Paparee\Rakaca\Models\RakacaSubmission;
use Symfony\Component\HttpKernel\Exception\HttpException;

beforeEach(function () {
    if (Schema::hasTable('nawasara_connections')) {
        return;
    }

    Schema::create('nawasara_connections', function ($table) {
        $table->uuid('id')->primary();
        $table->string('name');
        $table->string('base_url');
        $table->text('token');
        $table->timestamps();
    });

    Schema::create('nawasara_endpoints', function ($table) {
        $table->uuid('id')->primary();
        $table->uuid('nawasara_connection_id');
        $table->string('name');
        $table->string('path');
        $table->string('method', 10)->default('GET');
        $table->json('payload')->nullable();
        $table->string('available_path')->default('data.available');
        $table->string('reason_path')->nullable();
        $table->boolean('invert')->default(false);
        $table->unsignedTinyInteger('timeout')->default(5);
        $table->timestamps();
    });
});

function pfConnection(): NawasaraConnection
{
    return NawasaraConnection::create([
        'name' => 'Nawasara Test',
        'base_url' => 'https://nawasara.test',
        'token' => 'nws_test',
    ]);
}

function pfEndpoint(NawasaraConnection $connection, array $overrides = []): NawasaraEndpoint
{
    return NawasaraEndpoint::create([
        'nawasara_connection_id' => $connection->id,
        'name' => 'Cek Subdomain',
        'path' => '/api/v1/dns/availability',
        'method' => 'GET',
        'payload' => ['zone' => 'ponorogo.go.id', 'name' => '{value}'],
        'available_path' => 'data.available',
        'reason_path' => 'data.reason',
        'invert' => false,
        'timeout' => 5,
        ...$overrides,
    ]);
}

function pfForm(NawasaraEndpoint $endpoint): Form
{
    $service = RakacaService::create([
        'id' => (string) Str::uuid(),
        'name' => 'Layanan Preflight',
        'slug' => 'layanan-preflight-'.Str::random(6),
        'actived' => true,
    ]);

    return Form::create([
        'id' => (string) Str::uuid(),
        'rakaca_service_id' => $service->id,
        'name' => 'Form Preflight',
        'slug' => 'form-preflight-'.Str::random(6),
        'meta' => ['fields' => [
            [
                'key' => 'subdomain',
                'label' => 'Subdomain',
                'type' => 'string',
                'required' => true,
                'preflight_endpoint_id' => $endpoint->id,
            ],
        ]],
        'response_form_schema' => [],
        'actived' => true,
    ]);
}

it('mengirim payload sebagai query string dengan bearer token', function () {
    Http::fake(['nawasara.test/*' => Http::response(['data' => ['available' => true, 'reason' => null]])]);

    $endpoint = pfEndpoint(pfConnection());

    $result = app(NawasaraClient::class)->check($endpoint, 'dinas');

    expect($result->passed())->toBeTrue();

    Http::assertSent(function (Request $request) {
        return $request->url() === 'https://nawasara.test/api/v1/dns/availability?zone=ponorogo.go.id&name=dinas'
            && $request->hasHeader('Authorization', 'Bearer nws_test');
    });
});

it('membalik nilai saat invert aktif dan membaca alasan', function () {
    Http::fake(['nawasara.test/*' => Http::response(['data' => ['available' => true, 'reason' => 'dns_record_exists']])]);

    $endpoint = pfEndpoint(pfConnection(), ['invert' => true]);

    $result = app(NawasaraClient::class)->check($endpoint, 'dinas');

    expect($result->available)->toBeFalse()
        ->and($result->reason)->toBe('dns_record_exists')
        ->and($result->passed())->toBeFalse();
});

it('menganggap respons non-2xx sebagai gagal tertutup', function () {
    Http::fake(['nawasara.test/*' => Http::response(['message' => 'down'], 503)]);

    $result = app(NawasaraClient::class)->check(pfEndpoint(pfConnection()), 'dinas');

    expect($result->error)->not->toBeNull()
        ->and($result->status)->toBe(503)
        ->and($result->passed())->toBeFalse();
});

it('memblokir pengajuan bila pemeriksaan belum lolos', function () {
    Storage::fake('public');
    Http::fake(['nawasara.test/*' => Http::response(['data' => ['available' => false, 'reason' => 'dns_record_exists']])]);

    $form = pfForm(pfEndpoint(pfConnection()));

    Livewire::actingAs(User::factory()->create())
        ->test(Create::class)
        ->set('form_id', $form->id)
        ->set('items.subdomain', 'dinas')
        ->set('uploads', [UploadedFile::fake()->create('berkas.pdf', 10, 'application/pdf')])
        ->call('save')
        ->assertHasErrors('preflight')
        ->assertSet('preflight.subdomain.available', false);

    expect(RakacaSubmission::count())->toBe(0);
});

it('menyimpan hasil pemeriksaan sebagai jejak audit saat lolos', function () {
    Storage::fake('public');
    Http::fake(['nawasara.test/*' => Http::response(['data' => ['available' => true, 'reason' => null]])]);

    $form = pfForm(pfEndpoint(pfConnection()));

    Livewire::actingAs(User::factory()->create())
        ->test(Create::class)
        ->set('form_id', $form->id)
        ->set('items.subdomain', 'dinas')
        ->set('uploads', [UploadedFile::fake()->create('berkas.pdf', 10, 'application/pdf')])
        ->call('checkPreflight')
        ->assertHasNoErrors()
        ->assertSet('preflight.subdomain.available', true)
        ->call('save')
        ->assertHasNoErrors();

    $submission = RakacaSubmission::firstOrFail();

    expect($submission->items['_preflight']['subdomain']['value'])->toBe('dinas')
        ->and($submission->items['_preflight']['subdomain']['available'])->toBeTrue();
});

it('membatalkan hasil pemeriksaan saat nilai diubah', function () {
    Storage::fake('public');
    Http::fake(['nawasara.test/*' => Http::response(['data' => ['available' => true, 'reason' => null]])]);

    $form = pfForm(pfEndpoint(pfConnection()));

    Livewire::actingAs(User::factory()->create())
        ->test(Create::class)
        ->set('form_id', $form->id)
        ->set('items.subdomain', 'dinas')
        ->call('checkPreflight')
        ->assertSet('preflight.subdomain.available', true)
        ->set('items.subdomain', 'dinas2')
        ->assertSet('preflight', []);
});

it('membiarkan isian lain tetap terbuka setelah lolos walau nilai diubah', function () {
    Http::fake(['nawasara.test/*' => Http::response(['data' => ['available' => true, 'reason' => null]])]);

    $form = pfForm(pfEndpoint(pfConnection()));

    Livewire::actingAs(User::factory()->create())
        ->test(Create::class)
        ->set('form_id', $form->id)
        ->assertSee('Pemeriksaan Awal')
        ->set('items.subdomain', 'dinas')
        ->call('checkPreflight')
        ->assertSet('preflightUnlocked', true)
        ->set('items.subdomain', 'dinas2')
        ->assertSet('preflight', [])
        ->assertSet('preflightUnlocked', true);
});

it('menolak hapus endpoint yang masih dipakai form', function () {
    $endpoint = pfEndpoint(pfConnection());
    pfForm($endpoint);

    expect(fn () => $endpoint->delete())
        ->toThrow(HttpException::class);

    expect(NawasaraEndpoint::find($endpoint->id))->not->toBeNull();
});
