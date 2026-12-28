<?php

use Bale\Api\Services\TokenManager;
use Bale\Wara\Models\WaraClient;
use Illuminate\Support\Facades\Notification as NotificationFacade;
use Illuminate\Support\Str;
use Paparee\Rakaca\Models\Form;
use Paparee\Rakaca\Models\NotificationDestination;
use Paparee\Rakaca\Models\RakacaService;
use Paparee\Rakaca\Models\RakacaSubmission;
use Paparee\Rakaca\Notifications\SubmissionStatusChanged;

beforeEach(function () {
    $this->tokens = app(TokenManager::class);
});

function createRakacaForm(string $name = 'IT Helpdesk', bool $actived = true): Form
{
    $service = RakacaService::create([
        'name' => 'IT Service',
        'slug' => 'it-service-'.strtolower(str_replace(' ', '-', $name)),
        'actived' => true,
    ]);

    return Form::create([
        'rakaca_service_id' => $service->id,
        'name' => $name,
        'slug' => strtolower(str_replace(' ', '-', $name)),
        'meta' => ['fields' => []],
        'response_form_schema' => [
            ['key' => 'summary', 'label' => 'Summary', 'type' => 'string'],
        ],
        'actived' => $actived,
    ]);
}

test('valid token with form.read ability can list active forms', function () {
    createRakacaForm('Form A');
    createRakacaForm('Form B');
    createRakacaForm('Form C', false);

    $issued = $this->tokens->issue('Client', ['rakaca.form.read']);

    $this->getJson('/api/v1/rakaca/forms', ['Authorization' => 'Bearer '.$issued['plain']])
        ->assertOk()
        ->assertJsonStructure(['data', 'meta'])
        ->assertJsonCount(2, 'data');
});

test('form listing returns paginated metadata', function () {
    createRakacaForm('Paginated Form');

    $issued = $this->tokens->issue('Client', ['rakaca.form.read']);

    $this->getJson('/api/v1/rakaca/forms', ['Authorization' => 'Bearer '.$issued['plain']])
        ->assertOk()
        ->assertJsonPath('meta.total', 1)
        ->assertJsonPath('meta.per_page', 20)
        ->assertJsonPath('meta.current_page', 1);
});

test('show returns single form with response form schema', function () {
    $form = createRakacaForm('Detailed Form');

    $issued = $this->tokens->issue('Client', ['rakaca.form.read']);

    $this->getJson('/api/v1/rakaca/forms/'.$form->id, ['Authorization' => 'Bearer '.$issued['plain']])
        ->assertOk()
        ->assertJsonPath('data.id', $form->id)
        ->assertJsonCount(1, 'data.response_form_schema');
});

test('inactive form is not found', function () {
    $form = createRakacaForm('Inactive Form', false);

    $issued = $this->tokens->issue('Client', ['rakaca.form.read']);

    $this->getJson('/api/v1/rakaca/forms/'.$form->id, ['Authorization' => 'Bearer '.$issued['plain']])
        ->assertNotFound();
});

test('token without form.read ability is forbidden', function () {
    $issued = $this->tokens->issue('Client', ['rakaca.submission.read']);

    $this->getJson('/api/v1/rakaca/forms', ['Authorization' => 'Bearer '.$issued['plain']])
        ->assertForbidden();
});

test('missing token is unauthorized', function () {
    $this->getJson('/api/v1/rakaca/forms')->assertUnauthorized();
});

test('can create submission with submission.write ability', function () {
    $form = createRakacaForm('Submit Form');

    $issued = $this->tokens->issue('Client', ['rakaca.submission.write']);

    $this->postJson('/api/v1/rakaca/submissions', [
        'rakaca_form_id' => $form->id,
        'items' => [
            'summary' => 'Laptop rusak',
            'note' => 'Tolong diperbaiki',
        ],
    ], ['Authorization' => 'Bearer '.$issued['plain']])
        ->assertCreated()
        ->assertJsonPath('data.rakaca_form_id', $form->id)
        ->assertJsonPath('data.items.data.summary', 'Laptop rusak')
        ->assertJsonStructure(['data' => ['id', 'code', 'status', 'items']]);

    $this->assertDatabaseHas('rakaca_submissions', [
        'rakaca_form_id' => $form->id,
    ]);
});

test('creating submission notifies active whatsapp destinations', function () {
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

    $form = createRakacaForm('Notify Form');
    $issued = $this->tokens->issue('Client', ['rakaca.submission.write']);

    $this->postJson('/api/v1/rakaca/submissions', [
        'rakaca_form_id' => $form->id,
        'items' => ['summary' => 'Laptop rusak'],
    ], ['Authorization' => 'Bearer '.$issued['plain']])
        ->assertCreated();

    NotificationFacade::assertSentOnDemand(
        SubmissionStatusChanged::class,
        fn ($notification, $channels, $notifiable) => $notifiable->routes['wara'] === '120363025982934543@g.us'
    );
});

test('cannot create submission without submission.write ability', function () {
    $form = createRakacaForm('Another Form');

    $issued = $this->tokens->issue('Client', ['rakaca.form.read']);

    $this->postJson('/api/v1/rakaca/submissions', [
        'rakaca_form_id' => $form->id,
        'items' => ['summary' => 'x'],
    ], ['Authorization' => 'Bearer '.$issued['plain']])
        ->assertForbidden();
});

test('submission list requires submission.read ability', function () {
    $issued = $this->tokens->issue('Client', ['rakaca.submission.read']);

    $this->getJson('/api/v1/rakaca/submissions', ['Authorization' => 'Bearer '.$issued['plain']])
        ->assertOk()
        ->assertJsonStructure(['data', 'meta']);
});

test('list submissions returns existing submissions', function () {
    $form = createRakacaForm('List Form');

    $submission = RakacaSubmission::create([
        'user_uuid' => (string) Str::uuid(),
        'rakaca_form_id' => $form->id,
        'code' => 'SUB-TEST-001',
        'status' => 'menunggu-berkas',
        'items' => ['data' => ['summary' => 'test']],
    ]);

    $issued = $this->tokens->issue('Client', ['rakaca.submission.read']);

    $this->getJson('/api/v1/rakaca/submissions', ['Authorization' => 'Bearer '.$issued['plain']])
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.code', 'SUB-TEST-001');
});

test('token immediately blocks requests after revocation', function () {
    $issued = $this->tokens->issue('Client', ['rakaca.form.read']);

    $this->getJson('/api/v1/rakaca/forms', ['Authorization' => 'Bearer '.$issued['plain']])
        ->assertOk();

    $this->tokens->revoke($issued['model']);

    $this->getJson('/api/v1/rakaca/forms', ['Authorization' => 'Bearer '.$issued['plain']])
        ->assertUnauthorized();
});

test('submission listing caps per_page', function (int $asked, int $given) {
    $issued = $this->tokens->issue('Client', ['rakaca.submission.read']);

    $this->getJson('/api/v1/rakaca/submissions?per_page='.$asked, ['Authorization' => 'Bearer '.$issued['plain']])
        ->assertOk()
        ->assertJsonPath('meta.per_page', $given);
})->with([[100000, 100], [0, 1], [30, 30]]);
