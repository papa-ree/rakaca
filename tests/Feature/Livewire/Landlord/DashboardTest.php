<?php

namespace Paparee\Rakaca\Tests\Feature\Livewire\Landlord;

use App\Models\User;
use Bale\Niran\Models\NiranMonitor;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Livewire\Livewire;
use Paparee\Rakaca\Livewire\Pages\Landlord\Dashboard\Index as DashboardIndex;
use Paparee\Rakaca\Livewire\Pages\Landlord\Dashboard\Section\Activity;
use Paparee\Rakaca\Livewire\Pages\Landlord\Dashboard\Section\Gupa;
use Spatie\Permission\Models\Permission;

function dashboardAdmin(): User
{
    Permission::firstOrCreate(['name' => 'dashboard', 'guard_name' => 'web']);

    $user = User::factory()->create();
    $user->givePermissionTo('dashboard');

    return $user;
}

it('menampilkan command center untuk pemegang permission dashboard', function () {
    config()->set('niran.api_key', null);

    Livewire::withoutLazyLoading()->actingAs(dashboardAdmin())
        ->test(DashboardIndex::class)
        ->assertOk()
        ->assertSee(__('Kesehatan layanan'))
        ->assertSee(__('Uptime tenant'));
});

it('memuat setiap kartu lewat placeholder skeleton saat lazy', function () {
    config()->set('niran.api_key', null);

    Livewire::actingAs(dashboardAdmin())
        ->test(DashboardIndex::class)
        ->assertOk()
        ->assertSeeHtml('animate-pulse')
        ->assertDontSee(__('Gupa Panel 7 hari'))
        ->assertDontSee(__('Uptime tenant 24 jam'));
});

it('menempelkan atribut lazy pada root skeleton, bukan elemen di dalamnya', function () {
    config()->set('niran.api_key', null);

    $html = Livewire::actingAs(dashboardAdmin())->test(DashboardIndex::class)->html();

    $sections = [
        'platform', 'summary', 'uptime', 'gupa', 'edge',
        'health', 'attention', 'activity', 'submissions',
    ];

    foreach ($sections as $section) {
        $name = 'rakaca.pages.landlord.dashboard.section.'.$section;

        expect($html)->toMatch('/<section[^>]*wire:name="'.preg_quote($name, '/').'"[^>]*>/');
    }
});

it('menolak komponen dashboard tanpa permission dashboard', function () {
    Livewire::actingAs(User::factory()->create())
        ->test(DashboardIndex::class)
        ->assertForbidden();
});

it('menggambar strip uptime 24 jam untuk tenant yang dipetakan', function () {
    config()->set('niran.api_key', 'kunci-uji');
    config()->set('niran.api_url', 'https://api.test/v3');

    $organization = (string) Str::uuid();
    $tenant = (string) Str::uuid();

    DB::table('bale_organizations')->insert([
        'id' => $organization,
        'name' => 'Pemprov',
        'slug' => 'pemprov',
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    DB::table('bale_lists')->insert([
        'id' => $tenant,
        'organization_id' => $organization,
        'name' => 'Bale Satu',
        'slug' => 'bale-satu',
        'database_host' => '127.0.0.1',
        'database_name' => 'bale_satu',
        'database_username' => 'root',
        'database_password' => 'secret',
        'is_active' => true,
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    NiranMonitor::create(['bale_id' => $tenant, 'monitor_id' => '7']);

    Http::fake([
        'api.test/v3/monitors/uptime-stats*' => Http::response([
            'overallUptime' => 0.9998,
            'totalIncidents' => 1,
            'totalTimeWithoutIncidents' => 86328,
            'affectedMonitors' => 1,
            'mtbf' => 86400,
        ]),
        'api.test/v3/monitors*' => Http::response([
            'data' => [['id' => 7, 'friendlyName' => 'Monitor Satu', 'status' => 'UP', 'url' => 'https://satu.test']],
            'nextLink' => null,
        ]),
        'api.test/v3/incidents*' => Http::response([
            'data' => [[
                'id' => 'ins-1',
                'monitor' => ['id' => 7, 'friendlyName' => 'Monitor Satu'],
                'startedAt' => now()->subHour()->toIso8601String(),
                'resolvedAt' => now()->subHour()->addMinutes(12)->toIso8601String(),
                'reason' => 'Timeout',
            ]],
            'nextLink' => null,
        ]),
    ]);

    Livewire::withoutLazyLoading()->actingAs(dashboardAdmin())
        ->test(DashboardIndex::class)
        ->assertOk()
        ->assertSee('Bale Satu')
        ->assertSee('99.98%')
        ->assertSee('99.17%')
        ->assertSee(__('Gupa Panel 7 hari'));
});

it('merangkum layanan yang perlu perhatian di kalimat pembuka', function () {
    config()->set('niran.api_key', null);

    $category = (string) Str::uuid();

    DB::table('frasasti_aduan_categories')->insert([
        'id' => $category,
        'name' => 'Infrastruktur',
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    DB::table('frasasti_aduans')->insert([
        'id' => (string) Str::uuid(),
        'ref_code' => 'AD-1',
        'nama_lengkap' => 'Warga',
        'nip' => '123',
        'wa_number' => '0812',
        'aduan_category_id' => $category,
        'deskripsi' => 'Lampu mati',
        'status' => 'pending',
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    Livewire::withoutLazyLoading()->actingAs(dashboardAdmin())
        ->test(DashboardIndex::class)
        ->assertOk()
        ->assertSee('Aduan Warga — 1 menunggu');
});

it('menampilkan empty state saat data lintas paket belum tersedia', function () {
    config()->set('niran.api_key', null);

    Livewire::withoutLazyLoading()->actingAs(dashboardAdmin())
        ->test(DashboardIndex::class)
        ->assertOk()
        ->assertSee(__('UptimeRobot belum dikonfigurasi'))
        ->assertSee(__('Belum ada pengajuan. Pengajuan dari instansi akan muncul di sini setelah dikirim.'))
        ->assertSee(__('Belum ada aktivitas dari layanan mana pun.'));
});

it('tidak merender aksi inbox saat user tidak berpermission samvada', function () {
    config()->set('niran.api_key', null);
    Route::get('/samvada/inbox', fn () => '')->name('samvada.inbox');

    Livewire::withoutLazyLoading()->actingAs(dashboardAdmin())
        ->test(DashboardIndex::class)
        ->assertOk()
        ->assertDontSee(__('Inbox chat'))
        ->assertDontSee('href="'.route('samvada.inbox').'"', false);
});

it('menautkan sel inbox saat user berpermission samvada', function () {
    config()->set('niran.api_key', null);
    Route::get('/samvada/inbox', fn () => '')->name('samvada.inbox');

    $user = dashboardAdmin();
    Permission::firstOrCreate(['name' => 'samvada.read', 'guard_name' => 'web']);
    $user->givePermissionTo('samvada.read');

    Livewire::withoutLazyLoading()->actingAs($user)
        ->test(DashboardIndex::class)
        ->assertOk()
        ->assertSee('href="'.route('samvada.inbox').'"', false);
});

it('menghitung agregat Gupa dua seri per hari dan mengisi hari kosong', function () {
    config()->set('niran.api_key', null);
    Cache::flush();

    $today = now()->startOfDay();
    $twoDaysAgo = now()->startOfDay()->subDays(2);

    foreach ([$today, $today, $twoDaysAgo] as $at) {
        DB::table('gupa_panel_request_logs')->insert([
            'id' => (string) Str::uuid(),
            'tenant_id' => (string) Str::uuid(),
            'tenant_log_id' => (string) Str::uuid(),
            'ip' => '10.0.0.1',
            'created_at' => $at->copy()->addHour(),
            'updated_at' => $at->copy()->addHour(),
        ]);
    }

    DB::table('gupa_panel_blocked_ips')->insert([
        'id' => (string) Str::uuid(),
        'ip' => '10.0.0.2',
        'created_at' => $today->copy()->addHour(),
        'updated_at' => $today->copy()->addHour(),
    ]);

    $gupa = Livewire::withoutLazyLoading()->actingAs(dashboardAdmin())
        ->test(Gupa::class)
        ->instance()
        ->gupaDaily();

    $byDate = collect($gupa['days'])->keyBy(fn (array $day): string => $day['at']);

    expect($gupa['available'])->toBeTrue()
        ->and($gupa['days'])->toHaveCount(7)
        ->and($byDate[$today->toDateString()]['requests'])->toBe(2)
        ->and($byDate[$today->toDateString()]['blocked'])->toBe(1)
        ->and($byDate[$twoDaysAgo->toDateString()]['requests'])->toBe(1)
        ->and($byDate[$twoDaysAgo->toDateString()]['blocked'])->toBe(0);
});

it('membaca ulang agregat Gupa dari cache tanpa objek', function () {
    config()->set('niran.api_key', null);
    // Store ini menserialisasi nilai dan memakai `cache.serializable_classes`
    // (false), sama seperti store database di produksi.
    config()->set('cache.stores.serialized', ['driver' => 'array', 'serialize' => true]);
    config()->set('cache.default', 'serialized');
    Cache::flush();

    Livewire::withoutLazyLoading()->actingAs(dashboardAdmin())
        ->test(Gupa::class)
        ->assertOk();

    // Render kedua membaca hasil dari cache; objek Carbon akan jadi
    // __PHP_Incomplete_Class dan halaman gagal.
    $gupa = Livewire::withoutLazyLoading()->actingAs(dashboardAdmin())
        ->test(Gupa::class)
        ->assertOk()
        ->instance()
        ->gupaDaily();

    expect($gupa['days'])->toHaveCount(7)
        ->and($gupa['days'][0]['at'])->toBeString();
});

it('mengambil aktivitas terbaru hanya dari paket layanan', function () {
    config()->set('niran.api_key', null);

    DB::table('activity_log')->insert([
        [
            'log_name' => 'default',
            'description' => 'created',
            'subject_type' => 'Bale\\Rakaca\\Models\\RakacaSubmission',
            'subject_id' => null,
            'event' => 'created',
            'created_at' => now()->subMinutes(5),
            'updated_at' => now()->subMinutes(5),
        ],
        [
            'log_name' => 'default',
            'description' => 'created',
            'subject_type' => 'Bale\\Cms\\Models\\Post',
            'subject_id' => null,
            'event' => 'created',
            'created_at' => now(),
            'updated_at' => now(),
        ],
    ]);

    $activity = Livewire::withoutLazyLoading()->actingAs(dashboardAdmin())
        ->test(Activity::class)
        ->instance()
        ->recentActivity();

    expect($activity)->toHaveCount(1)
        ->and($activity[0]['title'])->toContain('RakacaSubmission');

    Livewire::withoutLazyLoading()->actingAs(dashboardAdmin())
        ->test(Activity::class)
        ->assertSee('RakacaSubmission dibuat')
        ->assertDontSee('Post dibuat');
});

it('menampilkan empty state Gupa saat tabel tidak tersedia', function () {
    config()->set('niran.api_key', null);

    Schema::dropIfExists('gupa_panel_request_logs');
    Schema::dropIfExists('gupa_panel_blocked_ips');

    Livewire::withoutLazyLoading()->actingAs(dashboardAdmin())
        ->test(Gupa::class)
        ->assertSee(__('Data Gupa tidak tersedia.'));
});
