<?php

namespace Paparee\Rakaca\Tests;

use Bale\Api\ApiServiceProvider;
use Bale\Cms\CmsServiceProvider;
use Bale\Cms\Services\TenantManager;
use Bale\Core\CoreServiceProvider;
use Bale\Niran\NiranServiceProvider;
use Illuminate\Support\Facades\Schema;
use Livewire\LivewireServiceProvider;
use Orchestra\Testbench\TestCase as Orchestra;
use Paparee\Rakaca\RakacaServiceProvider;
use Spatie\Permission\PermissionServiceProvider;

class TestCase extends Orchestra
{
    protected function getPackageProviders($app): array
    {
        return [
            LivewireServiceProvider::class,
            PermissionServiceProvider::class,
            CoreServiceProvider::class,
            CmsServiceProvider::class,
            RakacaServiceProvider::class,
            ApiServiceProvider::class,
            NiranServiceProvider::class,
        ];
    }

    protected function defineEnvironment($app): void
    {
        $app['config']->set('database.default', 'testing');
        $app['config']->set('database.connections.testing', [
            'driver' => 'sqlite',
            'database' => ':memory:',
            'prefix' => '',
        ]);

        $app['config']->set('app.key', 'base64:'.base64_encode(random_bytes(32)));
        $app['config']->set('core.index_key', 'rakaca-test-index-key');
        $app['config']->set('activitylog.enabled', true);
        $app['config']->set('activitylog.default_auth_driver', 'web');
        $app['config']->set('auth.defaults.guard', 'web');
    }

    protected function tearDown(): void
    {
        // State statis tenant bocor antar tes dalam satu proses dan bisa
        // mengarahkan koneksi default ke MySQL development.
        TenantManager::clear();

        parent::tearDown();
    }

    protected function setUp(): void
    {
        parent::setUp();

        $this->createUsersTable();
        $this->createPermissionTables();
        $this->createActivityLogTable();
        $this->createBaleTables();
        $this->createUserProfilesTable();
        $this->createWaraClientsTable();
        $this->createNotificationDestinationTable();
        $this->createRakacaSettingsTable();
        $this->createRakacaTables();
        $this->createNawasaraTables();
        $this->createApiTokensTable();
        $this->createNiranTables();
        $this->createGupaTables();
    }

    protected function createUsersTable(): void
    {
        Schema::create('users', function ($table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->string('name');
            $table->string('username')->unique();
            $table->string('email')->unique();
            $table->string('password');
            $table->rememberToken();
            $table->timestamp('email_verified_at')->nullable();
            $table->softDeletes();
            $table->timestamps();
        });
    }

    protected function createPermissionTables(): void
    {
        Schema::create('roles', function ($table) {
            $table->bigIncrements('id');
            $table->string('name');
            $table->string('guard_name');
            $table->timestamps();
            $table->unique(['name', 'guard_name']);
        });

        Schema::create('permissions', function ($table) {
            $table->bigIncrements('id');
            $table->string('name');
            $table->string('guard_name');
            $table->timestamps();
            $table->unique(['name', 'guard_name']);
        });

        Schema::create('model_has_permissions', function ($table) {
            $table->unsignedBigInteger('permission_id');
            $table->string('model_type');
            $table->uuid('model_uuid')->nullable();
            $table->unsignedBigInteger('model_id')->nullable();
            $table->index(['model_id', 'model_type']);
            $table->foreign('permission_id')->references('id')->on('permissions')->cascadeOnDelete();
        });

        // Spatie uses model_has_roles with morph
        Schema::create('model_has_roles', function ($table) {
            $table->unsignedBigInteger('role_id');
            $table->string('model_type');
            $table->uuid('model_uuid')->nullable();
            $table->unsignedBigInteger('model_id')->nullable();
            $table->index(['model_id', 'model_type']);
            $table->foreign('role_id')->references('id')->on('roles')->cascadeOnDelete();
        });

        Schema::create('role_has_permissions', function ($table) {
            $table->unsignedBigInteger('permission_id');
            $table->unsignedBigInteger('role_id');
            $table->foreign('permission_id')->references('id')->on('permissions')->cascadeOnDelete();
            $table->foreign('role_id')->references('id')->on('roles')->cascadeOnDelete();
            $table->primary(['permission_id', 'role_id']);
        });
    }

    protected function createActivityLogTable(): void
    {
        Schema::create('activity_log', function ($table) {
            $table->bigIncrements('id');
            $table->string('log_name')->nullable();
            $table->text('description');
            $table->nullableMorphs('subject');
            $table->nullableMorphs('causer');
            $table->json('properties')->nullable();
            $table->json('attribute_changes')->nullable();
            $table->string('event')->nullable();
            $table->timestamps();
            $table->index('log_name');
        });
    }

    protected function createBaleTables(): void
    {
        Schema::create('bale_organizations', function ($table) {
            $table->uuid('id')->primary();
            $table->string('name');
            $table->string('slug')->unique();
            $table->uuid('created_by')->nullable();
            $table->timestamps();
        });

        Schema::create('bale_lists', function ($table) {
            $table->uuid('id')->primary();
            $table->uuid('organization_id');
            $table->string('name');
            $table->string('slug')->unique();
            $table->string('database_host');
            $table->string('database_name')->unique();
            $table->text('database_username');
            $table->string('database_password');
            $table->string('storage_prefix')->nullable();
            $table->boolean('is_active');
            $table->timestamps();
            $table->foreign('organization_id')->references('id')->on('bale_organizations')->cascadeOnDelete();
        });

        Schema::create('bale_users', function ($table) {
            $table->uuid('id')->primary();
            $table->uuid('bale_id');
            $table->uuid('user_uuid');
            $table->string('role');
            $table->timestamps();
            $table->foreign('bale_id')->references('id')->on('bale_lists')->cascadeOnDelete();
        });

        Schema::create('tenant_analytics', function ($table) {
            $table->uuid('id')->primary();
            $table->uuid('bale_id');
            $table->string('provider');
            $table->string('website_id');
            $table->string('domain')->nullable();
            $table->boolean('enabled')->default(true);
            $table->timestamps();
            $table->foreign('bale_id')->references('id')->on('bale_lists')->cascadeOnDelete();
        });
    }

    protected function createUserProfilesTable(): void
    {
        Schema::create('user_profiles', function ($table) {
            $table->uuid('id')->primary();
            $table->uuid('user_uuid')->unique();
            $table->text('phone')->nullable();
            $table->string('phone_index', 64)->nullable()->index();
            $table->string('asal_instansi')->nullable();
            $table->timestamps();
            $table->foreign('user_uuid')->references('uuid')->on('users')->cascadeOnDelete();
        });
    }

    protected function createWaraClientsTable(): void
    {
        Schema::create('wara_clients', function ($table) {
            $table->uuid('id')->primary();
            $table->uuid('bale_id')->nullable();
            $table->string('type', 32)->default('service');
            $table->uuid('api_token_id')->nullable();
            $table->string('name');
            $table->boolean('is_active')->default(true);
            $table->boolean('header_enabled')->default(false);
            $table->text('header_text')->nullable();
            $table->boolean('footer_enabled')->default(false);
            $table->text('footer_text')->nullable();
            $table->timestamps();
        });
    }

    protected function createNotificationDestinationTable(): void
    {
        Schema::create('rakaca_notification_destinations', function ($table) {
            $table->uuid('id')->primary();
            $table->string('type');
            $table->string('value');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->unique(['type', 'value']);
        });
    }

    protected function createRakacaSettingsTable(): void
    {
        Schema::create('rakaca_settings', function ($table) {
            $table->uuid('id')->primary();
            $table->string('key')->unique();
            $table->text('value')->nullable();
            $table->timestamps();
        });
    }

    protected function createRakacaTables(): void
    {
        Schema::create('rakaca_service_groups', function ($table) {
            $table->uuid('id')->primary();
            $table->string('name');
            $table->string('slug')->unique();
            $table->string('icon')->nullable();
            $table->string('color', 20)->nullable();
            $table->text('description')->nullable();
            $table->boolean('actived')->default(true);
            $table->timestamps();
        });

        Schema::create('rakaca_services', function ($table) {
            $table->uuid('id')->primary();
            $table->string('name');
            $table->string('slug')->unique();
            $table->string('icon')->nullable();
            $table->string('color', 20)->nullable();
            $table->text('description')->nullable();
            $table->uuid('rakaca_service_group_id')->nullable()->index();
            $table->unsignedSmallInteger('sla_days')->nullable();
            $table->boolean('actived')->default(true);
            $table->timestamps();
        });

        Schema::create('rakaca_forms', function ($table) {
            $table->uuid('id')->primary();
            $table->uuid('rakaca_service_id')->unique();
            $table->string('name');
            $table->string('slug')->unique();
            $table->json('meta')->nullable();
            $table->json('response_form_schema')->nullable();
            $table->boolean('actived')->default(true);
            $table->timestamps();
            $table->softDeletes();
            $table->foreign('rakaca_service_id')->references('id')->on('rakaca_services')->cascadeOnDelete();
        });

        Schema::create('rakaca_submissions', function ($table) {
            $table->uuid('id')->primary();
            $table->uuid('user_uuid');
            $table->uuid('rakaca_form_id');
            $table->string('code')->unique();
            $table->string('status')->default('menunggu-berkas');
            $table->json('items')->nullable();
            $table->timestamp('status_changed_at')->nullable();
            $table->timestamp('files_finalized_at')->nullable();
            $table->unsignedSmallInteger('sla_target_days')->nullable();
            $table->timestamp('sla_started_at')->nullable();
            $table->timestamp('sla_due_at')->nullable();
            $table->timestamp('sla_paused_at')->nullable();
            $table->timestamp('sla_reminded_at')->nullable();
            $table->timestamps();
            $table->softDeletes();
            $table->foreign('rakaca_form_id')->references('id')->on('rakaca_forms')->cascadeOnDelete();
        });

        Schema::create('rakaca_submission_uploads', function ($table) {
            $table->uuid('id')->primary();
            $table->uuid('rakaca_submission_id');
            $table->uuid('user_uuid');
            $table->string('file_path');
            $table->string('original_name');
            $table->string('mime_type');
            $table->unsignedBigInteger('size');
            $table->timestamps();
            $table->foreign('rakaca_submission_id')->references('id')->on('rakaca_submissions')->cascadeOnDelete();
            $table->foreign('user_uuid')->references('uuid')->on('users')->cascadeOnDelete();
        });

        Schema::create('rakaca_form_responses', function ($table) {
            $table->uuid('id')->primary();
            $table->uuid('rakaca_submission_id')->unique();
            $table->timestamp('processed_at')->nullable();
            $table->uuid('processed_by')->nullable();
            $table->text('rejection_reason')->nullable();
            $table->timestamp('rejected_at')->nullable();
            $table->text('revise_note')->nullable();
            $table->timestamp('requested_revision_at')->nullable();
            $table->json('resolution_data')->nullable();
            $table->timestamp('resolved_at')->nullable();
            $table->uuid('resolved_by')->nullable();
            $table->string('cancelled_reason')->nullable();
            $table->timestamps();
            $table->softDeletes();
            $table->foreign('rakaca_submission_id')->references('id')->on('rakaca_submissions')->cascadeOnDelete();
            $table->foreign('processed_by')->references('uuid')->on('users')->nullOnDelete();
            $table->foreign('resolved_by')->references('uuid')->on('users')->nullOnDelete();
        });

        Schema::create('rakaca_applicant_verifications', function ($table) {
            $table->uuid('id')->primary();
            $table->uuid('user_uuid')->unique();
            $table->text('phone');
            $table->boolean('is_on_whatsapp')->nullable();
            $table->timestamp('checked_at')->nullable();
            $table->timestamps();
        });

        Schema::create('person_has_services', function ($table) {
            $table->uuid('id')->primary();
            $table->uuid('user_uuid');
            $table->uuid('rakaca_service_id');
            $table->boolean('actived')->default(true);
            $table->timestamps();
            $table->foreign('user_uuid')->references('uuid')->on('users')->cascadeOnDelete();
            $table->foreign('rakaca_service_id')->references('id')->on('rakaca_services')->cascadeOnDelete();
        });
    }

    protected function createNawasaraTables(): void
    {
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
            $table->foreign('nawasara_connection_id')->references('id')->on('nawasara_connections')->cascadeOnDelete();
        });
    }

    protected function createNiranTables(): void
    {
        Schema::create('niran_monitors', function ($table) {
            $table->uuid('id')->primary();
            $table->uuid('bale_id')->unique();
            $table->string('monitor_id');
            $table->timestamps();
        });
    }

    protected function createGupaTables(): void
    {
        Schema::create('gupa_panel_request_logs', function ($table) {
            $table->uuid('id')->primary();
            $table->uuid('tenant_id');
            $table->uuid('tenant_log_id');
            $table->string('ip', 45);
            $table->json('metadata')->nullable();
            $table->timestamps();
        });

        Schema::create('gupa_panel_blocked_ips', function ($table) {
            $table->uuid('id')->primary();
            $table->string('ip', 45);
            $table->string('reason')->default('manual block');
            $table->boolean('is_permanent')->default(false);
            $table->timestamp('expires_at')->nullable();
            $table->timestamps();
        });
    }

    protected function createApiTokensTable(): void
    {
        Schema::create('api_tokens', function ($table) {
            $table->uuid('id')->primary();
            $table->string('name');
            $table->string('token', 64)->unique();
            $table->json('abilities')->nullable();
            $table->json('allowed_ips')->nullable();
            $table->json('allowed_hosts')->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->timestamp('last_used_at')->nullable();
            $table->timestamp('revoked_at')->nullable();
            $table->timestamps();
        });
    }
}
