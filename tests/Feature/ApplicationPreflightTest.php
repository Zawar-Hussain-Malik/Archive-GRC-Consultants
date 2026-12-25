<?php

namespace Tests\Feature;

use App\Models\Client;
use App\Services\Operations\PreflightReport;
use Illuminate\Database\Migrations\MigrationRepositoryInterface;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Mockery;
use Symfony\Component\Process\Process;
use Tests\TestCase;

class ApplicationPreflightTest extends TestCase
{
    use RefreshDatabase;

    private string $sandbox;

    protected function setUp(): void
    {
        parent::setUp();
        $this->sandbox = storage_path('framework/testing/preflight-'.Str::uuid());
        File::ensureDirectoryExists($this->sandbox.'/public/uploads');
        File::ensureDirectoryExists($this->sandbox.'/private');
        $this->app->usePublicPath($this->sandbox.'/public');
        config(['app.key' => 'base64:'.base64_encode(str_repeat('k', 32)), 'app.cipher' => 'AES-256-CBC', 'documents.disk' => 'local', 'filesystems.disks.local.driver' => 'local', 'filesystems.disks.local.root' => $this->sandbox.'/private', 'queue.connections.database.driver' => 'database', 'queue.connections.database.connection' => null, 'queue.connections.database.table' => 'jobs']);
    }

    protected function tearDown(): void
    {
        if (isset($this->sandbox) && is_dir($this->sandbox)) {
            $base = realpath(storage_path('framework/testing'));
            $target = realpath($this->sandbox);
            if ($base && $target && str_starts_with($target, $base.DIRECTORY_SEPARATOR)) {
                File::deleteDirectory($this->sandbox);
            }
        }
        parent::tearDown();
    }

    private function report(string $profile = 'local'): array
    {
        $this->assertTrue(array_key_exists('app:preflight', Artisan::all()), 'The approved preflight command must be registered.');
        $exit = Artisan::call('app:preflight', ['--profile' => $profile, '--json' => true]);
        $raw = Artisan::output();

        return [$exit, json_decode($raw, true, 512, JSON_THROW_ON_ERROR), $raw];
    }

    private function checks(array $report): array
    {
        return array_column($report['checks'], null, 'id');
    }

    private function production(): void
    {
        $this->app->instance('env', 'production');
        config(['app.debug' => false, 'app.url' => 'https://preflight.example.test', 'session.driver' => 'file', 'session.secure' => true, 'session.http_only' => true, 'session.same_site' => 'lax', 'mail.default' => 'smtp', 'mail.mailers.smtp.transport' => 'smtp', 'mail.from.address' => 'sender@example.test', 'documents.require_malware_scan' => true, 'documents.scanner_path' => PHP_BINARY]);
    }

    private function counts(): array
    {
        $counts = [];
        foreach (Schema::getTableListing(null, false) as $table) {
            $counts[$table] = DB::table($table)->count();
        }

        return $counts;
    }

    public function test_local_report_is_read_only_and_always_retains_manual_gates(): void
    {
        Client::create(['company' => 'PRIVATE-TENANT-SENTINEL', 'contact_name' => 'Synthetic owner', 'email' => 'private-owner@example.test', 'status' => 'active']);
        File::put($this->sandbox.'/private/retained.txt', 'PRIVATE-FILE-SENTINEL');
        $before = $this->counts();
        $files = File::allFiles($this->sandbox);
        $sql = [];
        DB::listen(function ($query) use (&$sql) {
            $sql[] = $query->sql;
        });
        Mail::fake();
        Queue::fake();
        Bus::fake();
        Cache::spy();
        [$exit,$report,$raw] = $this->report();
        $this->assertSame(0, $exit);
        $this->assertSame(1, $report['format_version']);
        $this->assertSame('local', $report['profile']);
        $this->assertSame('configuration_only', $report['scope']);
        $this->assertSame('manual_validation_required', $report['verdict']);
        $this->assertSame(['application_key', 'database_connection', 'database_migrations', 'legacy_private_storage', 'evidence_private_storage', 'import_queue_connection'], array_column($report['checks'], 'id'));
        $this->assertSame(['edge_and_storage', 'runtime_supervision', 'mail_delivery', 'scanner_operation', 'backup_and_restore', 'retention_and_exit', 'practitioner_mapping', 'pilot_outcomes'], array_column($report['manual_gates'], 'id'));
        $this->assertSame(['not_verified'], array_values(array_unique(array_column($report['manual_gates'], 'status'))));
        $this->assertSame(['passed' => 6, 'failed' => 0, 'manual' => 8], $report['totals']);
        $this->assertSame($before, $this->counts());
        $this->assertCount(count($files), File::allFiles($this->sandbox));
        $this->assertSame('PRIVATE-FILE-SENTINEL', File::get($this->sandbox.'/private/retained.txt'));
        foreach ($sql as $query) {
            $this->assertMatchesRegularExpression('/^\s*(select|pragma|show)\b/i', $query);
            $this->assertDoesNotMatchRegularExpression('/\bfor\s+update\b/i', $query);
        }
        Mail::assertNothingSent();
        Mail::assertNothingQueued();
        Queue::assertNothingPushed();
        Bus::assertNothingDispatched();
        foreach (['put', 'add', 'forever', 'remember'] as $method) {
            Cache::shouldNotHaveReceived($method);
        }
        foreach (['PRIVATE-TENANT-SENTINEL', 'private-owner@example.test', 'PRIVATE-FILE-SENTINEL', $this->sandbox, (string) config('app.key')] as $secret) {
            $this->assertStringNotContainsString($secret, $raw);
        }
    }

    public function test_valid_production_configuration_is_not_release_approval(): void
    {
        $this->production();
        [$exit,$report,$raw] = $this->report('production');
        $this->assertSame(0, $exit);
        $this->assertCount(14, $report['checks']);
        $this->assertSame(['passed' => 14, 'failed' => 0, 'manual' => 8], $report['totals']);
        $this->assertSame('manual_validation_required', $report['verdict']);
        $this->assertStringNotContainsString('sender@example.test', $raw);
        $this->assertStringNotContainsString('preflight.example.test', $raw);
        $this->assertStringNotContainsString(PHP_BINARY, $raw);
        $this->assertSame('not_verified', array_column($report['manual_gates'], null, 'id')['scanner_operation']['status']);
    }

    public function test_production_profile_reports_current_local_blockers(): void
    {
        $this->app->instance('env', 'local');
        config(['app.debug' => true, 'app.url' => 'http://local.example.test', 'session.driver' => 'array', 'session.secure' => false, 'mail.default' => 'log', 'documents.require_malware_scan' => false, 'documents.scanner_path' => null]);
        [$exit,$report] = $this->report('production');
        $this->assertSame(1, $exit);
        $this->assertSame('configuration_failed', $report['verdict']);
        $checks = $this->checks($report);
        foreach (['production_environment', 'https_url', 'persistent_sessions', 'session_cookies', 'mail_transport', 'required_scanning', 'scanner_file'] as $id) {
            $this->assertSame('fail', $checks[$id]['status'], $id);
        }
        $this->assertSame('pass', $checks['application_key']['status']);
    }

    public function test_invalid_profile_returns_two_without_probes(): void
    {
        $service = Mockery::mock(PreflightReport::class);
        $service->shouldNotReceive('build');
        $this->app->instance(PreflightReport::class, $service);
        $original = DB::getDefaultConnection();
        DB::setDefaultConnection('PRIVATE-CONNECTION-SENTINEL');
        try {
            [$exit,$report,$raw] = $this->report('PRIVATE-PROFILE-SENTINEL');
            $this->assertSame(2, $exit);
            $this->assertSame(['format_version' => 1, 'error' => 'invalid_profile'], $report);
            $this->assertStringNotContainsString('PRIVATE-', $raw);
        } finally {
            DB::setDefaultConnection($original);
        }
    }

    public function test_text_and_json_describe_identical_exit_scope(): void
    {
        [$exit,$report] = $this->report();
        $textExit = Artisan::call('app:preflight');
        $text = Artisan::output();
        $this->assertSame($exit, $textExit);
        $this->assertStringContainsString('configuration_only', $text);
        $this->assertStringContainsString('manual_validation_required', $text);
        $this->assertStringContainsString('not production approval', $text);
        foreach ([...$report['checks'], ...$report['manual_gates']] as $row) {
            $this->assertStringContainsString($row['id'], $text);
            $this->assertStringContainsString($row['status'], $text);
            $this->assertStringContainsString($row['message'], $text);
            $this->assertStringContainsString($row['next_action'], $text);
        }
    }

    public function test_unavailable_database_is_redacted_without_hiding_other_checks(): void
    {
        $original = DB::getDefaultConnection();
        DB::setDefaultConnection('PRIVATE-CONNECTION-SENTINEL');
        try {
            [$exit,$report,$raw] = $this->report();
            $this->assertSame(1, $exit);
            $checks = $this->checks($report);
            foreach (['database_connection', 'database_migrations', 'import_queue_connection'] as $id) {
                $this->assertSame('fail', $checks[$id]['status']);
            }
            $this->assertNull($checks['database_migrations']['pending_count']);
            $this->assertSame('pass', $checks['evidence_private_storage']['status']);
            Artisan::call('app:preflight');
            $this->assertStringNotContainsString('PRIVATE-CONNECTION-SENTINEL', $raw.Artisan::output());
        } finally {
            DB::setDefaultConnection($original);
        }
    }

    public function test_missing_repository_is_reported_without_creating_it(): void
    {
        config(['database.migrations.table' => 'absent_preflight_history']);
        $this->app->forgetInstance('migration.repository');
        $this->app->forgetInstance('migrator');
        [$exit,$report] = $this->report();
        $this->assertSame(1, $exit);
        $this->assertSame('fail', $this->checks($report)['database_migrations']['status']);
        $this->assertFalse(Schema::hasTable('absent_preflight_history'));
        $this->assertSame('pass', $this->checks($report)['import_queue_connection']['status']);
    }

    public function test_repository_exceptions_cannot_expose_credentials_or_paths(): void
    {
        $repository = Mockery::mock(MigrationRepositoryInterface::class);
        $repository->shouldReceive('repositoryExists')->andReturnTrue();
        $repository->shouldReceive('getRan')->andThrow(new \RuntimeException('mysql://PRIVATE-PASSWORD@private-host/PRIVATE-PATH'));
        $this->app->instance('migration.repository', $repository);
        $this->app->forgetInstance('migrator');
        [$exit,$report,$raw] = $this->report();
        Artisan::call('app:preflight');
        $output = $raw.Artisan::output();
        $this->assertSame(1, $exit);
        $this->assertNull($this->checks($report)['database_migrations']['pending_count']);
        foreach (['PRIVATE-', 'mysql://', 'private-host', 'RuntimeException'] as $secret) {
            $this->assertStringNotContainsString($secret, $output);
        }
    }

    public function test_pending_migrations_are_counted_without_execution(): void
    {
        File::ensureDirectoryExists($this->sandbox.'/database/migrations');
        File::put($this->sandbox.'/database/migrations/9999_01_01_000099_unexecuted.php', '<?php throw new RuntimeException("PRIVATE-MIGRATION-EXECUTED");');
        $this->app->useDatabasePath($this->sandbox.'/database');
        [$exit,$report,$raw] = $this->report();
        $this->assertSame(1, $exit);
        $this->assertSame(1, $this->checks($report)['database_migrations']['pending_count']);
        $this->assertStringNotContainsString('unexecuted', $raw);
    }

    public function test_key_cipher_and_malformed_configuration_fail_safely(): void
    {
        foreach ([['app.key' => 'PRIVATE-INVALID-KEY'], ['app.key' => 'base64:%%%'], ['app.cipher' => ['PRIVATE-CIPHER']], ['app.key' => ['PRIVATE-KEY']]] as $configuration) {
            config(['app.key' => 'base64:'.base64_encode(str_repeat('k', 32)), 'app.cipher' => 'AES-256-CBC', ...$configuration]);
            [$exit,$report,$raw] = $this->report();
            $this->assertSame(1, $exit);
            $this->assertSame('fail', $this->checks($report)['application_key']['status']);
            $this->assertStringNotContainsString('PRIVATE-', $raw);
        }
    }

    public function test_private_disk_paths_obey_resolved_directory_boundaries(): void
    {
        File::ensureDirectoryExists($this->sandbox.'/public-backup');
        foreach (['public' => 'fail', 'public/uploads' => 'fail', 'private' => 'pass', 'public-backup' => 'pass', 'missing' => 'fail'] as $path => $expected) {
            config(['filesystems.disks.local.root' => $this->sandbox.'/'.$path]);
            [, $report] = $this->report();
            $this->assertSame($expected, $this->checks($report)['evidence_private_storage']['status'], $path);
        }
    }

    public function test_private_disk_link_into_public_is_rejected_without_following_it_for_writes(): void
    {
        $link = $this->sandbox.'/linked-public';
        File::link($this->sandbox.'/public', $link);
        $this->assertNotFalse(realpath($link), 'The directory link/junction fixture must exist.');
        try {
            config(['filesystems.disks.local.root' => $link]);
            [, $report] = $this->report();
            $this->assertSame('fail', $this->checks($report)['evidence_private_storage']['status']);
            $this->assertDirectoryExists($this->sandbox.'/public/uploads');
        } finally {
            if (PHP_OS_FAMILY === 'Windows') {
                rmdir($link);
            } else {
                unlink($link);
            }
        }
    }

    public function test_case_normalization_preserves_the_platform_directory_boundary(): void
    {
        if (PHP_OS_FAMILY === 'Windows') {
            config(['filesystems.disks.local.root' => strtoupper($this->sandbox.'/public')]);
            [, $report] = $this->report();
            $this->assertSame('fail', $this->checks($report)['evidence_private_storage']['status']);
        } else {
            File::ensureDirectoryExists($this->sandbox.'/Public');
            config(['filesystems.disks.local.root' => $this->sandbox.'/Public']);
            [, $report] = $this->report();
            $this->assertSame('pass', $this->checks($report)['evidence_private_storage']['status']);
        }
    }

    public function test_remote_or_malformed_disks_are_not_resolved_or_created(): void
    {
        foreach ([['documents.disk' => ['PRIVATE-DISK']], ['filesystems.disks.local.driver' => 's3'], ['filesystems.disks.local.root' => ['PRIVATE-PATH']]] as $configuration) {
            config(['documents.disk' => 'local', 'filesystems.disks.local.driver' => 'local', 'filesystems.disks.local.root' => $this->sandbox.'/private', ...$configuration]);
            [$exit,$report,$raw] = $this->report();
            $this->assertSame(1, $exit);
            $this->assertSame('fail', $this->checks($report)['legacy_private_storage']['status']);
            $this->assertStringNotContainsString('PRIVATE-', $raw);
        }
    }

    public function test_nested_mailers_reject_capture_fallback_cycles_unknown_members_and_depth_over_ten(): void
    {
        $this->production();
        config(['mail.default' => 'outer', 'mail.mailers.outer' => ['transport' => 'failover', 'mailers' => ['smtp', 'inner']]]);
        foreach ([['transport' => 'log'], ['transport' => 'roundrobin', 'mailers' => ['outer']], ['transport' => 'PRIVATE-UNKNOWN'], ['transport' => 'failover', 'mailers' => ['missing']], ['transport' => 'failover', 'mailers' => []], ['transport' => 'failover', 'mailers' => 'PRIVATE-NOT-LIST']] as $mailer) {
            config(['mail.mailers.inner' => $mailer]);
            [$exit,$report,$raw] = $this->report('production');
            $this->assertSame(1, $exit);
            $this->assertSame('fail', $this->checks($report)['mail_transport']['status']);
            $this->assertStringNotContainsString('PRIVATE-', $raw);
        }
        for ($i = 0; $i < 11; $i++) {
            config(['mail.mailers.level'.$i => ['transport' => 'failover', 'mailers' => ['level'.($i + 1)]]]);
        }
        config(['mail.default' => 'level0', 'mail.mailers.level11' => ['transport' => 'smtp']]);
        [, $report] = $this->report('production');
        $this->assertSame('fail', $this->checks($report)['mail_transport']['status']);
    }

    public function test_outbound_nested_mailers_at_exactly_ten_levels_are_configuration_only(): void
    {
        $this->production();
        for ($i = 1; $i < 10; $i++) {
            config(['mail.mailers.level'.$i => ['transport' => $i % 2 ? 'failover' : 'roundrobin', 'mailers' => ['level'.($i + 1)]]]);
        }
        config(['mail.default' => 'level1', 'mail.mailers.level10' => ['transport' => 'smtp']]);
        [$exit,$report] = $this->report('production');
        $this->assertSame(0, $exit);
        $this->assertSame('pass', $this->checks($report)['mail_transport']['status']);
        $this->assertSame('not_verified', array_column($report['manual_gates'], null, 'id')['mail_delivery']['status']);
    }

    public function test_mail_url_overrides_are_resolved_without_transport_creation_or_secret_output(): void
    {
        $this->production();
        foreach (['log://PRIVATE-USER:PRIVATE-PASSWORD@private-host', 'smtp://PRIVATE-USER:PRIVATE-PASSWORD@private-host?driver=log', ['PRIVATE-MALFORMED-URL'], ''] as $url) {
            config(['mail.mailers.smtp.url' => $url]);
            [$exit, $report, $raw] = $this->report('production');
            $this->assertSame(1, $exit);
            $this->assertSame('fail', $this->checks($report)['mail_transport']['status']);
            $this->assertStringNotContainsString('PRIVATE-', $raw);
            $this->assertStringNotContainsString('private-host', $raw);
        }
        config(['mail.mailers.smtp.url' => 'smtp://PRIVATE-USER:PRIVATE-PASSWORD@private-host']);
        [$exit, $report, $raw] = $this->report('production');
        $this->assertSame(0, $exit);
        $this->assertSame('pass', $this->checks($report)['mail_transport']['status']);
        $this->assertStringNotContainsString('PRIVATE-', $raw);
    }

    public function test_legacy_mail_driver_override_cannot_hide_capture_only_delivery(): void
    {
        $this->production();
        config(['mail.driver' => 'log']);
        [$exit, $report] = $this->report('production');
        $this->assertSame(1, $exit);
        $this->assertSame('fail', $this->checks($report)['mail_transport']['status']);
        config(['mail.driver' => 'smtp']);
        [$exit, $report] = $this->report('production');
        $this->assertSame(0, $exit);
        $this->assertSame('pass', $this->checks($report)['mail_transport']['status']);
    }

    public function test_scan_and_session_flags_are_profile_specific(): void
    {
        $this->production();
        foreach ([['session.driver' => 'array'], ['session.driver' => 'PRIVATE-UNKNOWN'], ['session.secure' => false], ['session.http_only' => false], ['session.same_site' => null], ['documents.require_malware_scan' => false], ['documents.scanner_path' => $this->sandbox.'/PRIVATE-MISSING'], ['mail.from.address' => 'PRIVATE-INVALID']] as $configuration) {
            $this->production();
            config($configuration);
            [$local] = $this->report();
            [$production,$report,$raw] = $this->report('production');
            $this->assertSame(0, $local);
            $this->assertSame(1, $production);
            $this->assertGreaterThan(0, $report['totals']['failed']);
            $this->assertStringNotContainsString('PRIVATE-', $raw);
        }
    }

    public function test_malformed_production_configuration_is_redacted_and_not_a_crash(): void
    {
        foreach (['app.url', 'app.debug', 'session.driver', 'session.secure', 'session.http_only', 'session.same_site', 'mail.default', 'mail.from.address', 'documents.require_malware_scan', 'documents.scanner_path'] as $key) {
            $this->production();
            config([$key => ['PRIVATE-MALFORMED']]);
            [$exit,$report,$raw] = $this->report('production');
            $this->assertSame(1, $exit, $key);
            $this->assertSame('configuration_failed', $report['verdict']);
            $this->assertStringNotContainsString('PRIVATE-', $raw);
        }
    }

    public function test_queue_mismatch_missing_table_and_malformed_configuration_fail_safely(): void
    {
        foreach ([['queue.connections.database.driver' => 'sync'], ['queue.connections.database.connection' => 'PRIVATE-OTHER-DB'], ['queue.connections.database.table' => 'PRIVATE-ABSENT-TABLE'], ['queue.connections.database.table' => ['PRIVATE-ARRAY']], ['queue.connections.database.connection' => false]] as $configuration) {
            config(['queue.connections.database.driver' => 'database', 'queue.connections.database.connection' => null, 'queue.connections.database.table' => 'jobs', ...$configuration]);
            [$exit,$report,$raw] = $this->report();
            $this->assertSame(1, $exit);
            $this->assertSame('fail', $this->checks($report)['import_queue_connection']['status']);
            $this->assertStringNotContainsString('PRIVATE-', $raw);
        }
    }

    public function test_cache_backed_sessions_validate_the_effective_store_without_resolving_it(): void
    {
        $this->production();
        Cache::spy();
        config(['cache.stores.private_file' => ['driver' => 'file'], 'cache.stores.private_redis' => ['driver' => 'redis'], 'cache.stores.volatile' => ['driver' => 'array']]);
        foreach ([
            ['memcached', 'array', 'fail'], ['memcached', 'missing', 'fail'], ['memcached', ['PRIVATE-STORE'], 'fail'],
            ['dynamodb', 'volatile', 'fail'], ['apc', 'volatile', 'fail'], ['memcached', 'private_file', 'pass'],
            ['redis', 'private_file', 'fail'], ['redis', 'private_redis', 'pass'], ['redis', null, 'pass'],
            ['file', 'array', 'pass'], ['database', 'array', 'pass'],
        ] as [$driver, $store, $expected]) {
            config(['session.driver' => $driver, 'session.store' => $store]);
            [, $report, $raw] = $this->report('production');
            $this->assertSame($expected, $this->checks($report)['persistent_sessions']['status']);
            $this->assertStringNotContainsString('PRIVATE-STORE', $raw);
        }
        config(['session.driver' => 'redis', 'session.store' => 'private_redis', 'session.connection' => ['PRIVATE-CONNECTION']]);
        [, $report] = $this->report('production');
        $this->assertSame('fail', $this->checks($report)['persistent_sessions']['status']);
        config(['session.connection' => '']);
        [, $report] = $this->report('production');
        $this->assertSame('pass', $this->checks($report)['persistent_sessions']['status']);
        config(['session.connection' => '0']);
        [, $report] = $this->report('production');
        $this->assertSame('pass', $this->checks($report)['persistent_sessions']['status']);
        config(['session.driver' => 'memcached', 'session.store' => '0', 'cache.stores.0' => ['driver' => 'array']]);
        [, $report] = $this->report('production');
        $this->assertSame('pass', $this->checks($report)['persistent_sessions']['status']);
        config(['cache.stores.memcached.driver' => 'array', 'cache.stores.0.driver' => 'file']);
        [, $report] = $this->report('production');
        $this->assertSame('fail', $this->checks($report)['persistent_sessions']['status']);
        Cache::shouldNotHaveReceived('store');
    }

    public function test_effective_root_mailer_sender_uses_framework_override_precedence(): void
    {
        $this->production();
        foreach ([
            ['sender@example.test', ['address' => 'PRIVATE-INVALID', 'name' => 'Synthetic'], null, 'fail'],
            ['PRIVATE-GLOBAL-INVALID', ['address' => 'selected@example.test', 'name' => 'Synthetic'], null, 'pass'],
            ['sender@example.test', ['name' => 'Synthetic'], null, 'fail'],
            ['sender@example.test', null, null, 'fail'],
            ['sender@example.test', ['address' => 'selected@example.test', 'name' => ['PRIVATE-NAME']], null, 'fail'],
            ['sender@example.test', false, 'smtp://private-host?from[address]=PRIVATE-INVALID&from[name]=Synthetic', 'fail'],
            ['PRIVATE-GLOBAL-INVALID', false, 'smtp://private-host?from[address]=selected%40example.test&from[name]=Synthetic', 'pass'],
        ] as [$global, $override, $url, $expected]) {
            config(['mail.from' => ['address' => $global, 'name' => 'Synthetic'], 'mail.mailers.smtp' => ['transport' => 'smtp']]);
            if ($override !== false) {
                config(['mail.mailers.smtp.from' => $override]);
            }
            if ($url !== null) {
                config(['mail.mailers.smtp.url' => $url]);
            }
            [, $report, $raw] = $this->report('production');
            $this->assertSame($expected, $this->checks($report)['mail_sender']['status']);
            foreach (['PRIVATE-', 'private-host', 'selected@example.test', 'sender@example.test'] as $secret) {
                $this->assertStringNotContainsString($secret, $raw);
            }
        }
    }

    public function test_legacy_composite_members_honor_framework_transport_names_and_capture_fallback(): void
    {
        $this->production();
        foreach (['failover', 'roundrobin'] as $driver) {
            foreach ([['smtp', 'sendmail'], ['smtp', 'log']] as $members) {
                config(['mail.driver' => $driver, 'mail.mailers' => $members]);
                [$exit, $report] = $this->report('production');
                $this->assertSame(in_array('log', $members, true) ? 1 : 0, $exit);
                $this->assertSame(in_array('log', $members, true) ? 'fail' : 'pass', $this->checks($report)['mail_transport']['status']);
            }
        }
    }

    public function test_actual_cli_stdout_and_stderr_redact_secret_bearing_invalid_configuration(): void
    {
        $script = <<<'PHP'
if (getenv('APP_ENV') !== 'testing' || getenv('DB_CONNECTION') !== 'sqlite' || getenv('DB_DATABASE') !== ':memory:') { exit(3); }
require 'vendor/autoload.php';
$app = require 'bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();
// Cached configuration must not redirect fixture creation to an application DB.
$fixture = Illuminate\Support\Facades\DB::connection();
if ($fixture->getDriverName() !== 'sqlite' || $fixture->getDatabaseName() !== ':memory:') { exit(3); }
$settings = json_decode(stream_get_contents(STDIN), true, 512, JSON_THROW_ON_ERROR);
$app->usePublicPath($settings['public']);
config($settings['config']);
$app->instance('env', 'production');
// Isolated in-memory fixture setup only; no application migrations run.
$repository = $app->make('migration.repository');
$repository->createRepository();
Illuminate\Support\Facades\Schema::create('jobs', fn ($table) => $table->id());
foreach (array_keys($app->make('migrator')->getMigrationFiles(database_path('migrations'))) as $name) { $repository->log($name, 1); }
config($settings['fault']);
$input = new Symfony\Component\Console\Input\ArrayInput(['command' => 'app:preflight', '--profile' => 'production', '--json' => true]);
exit($kernel->handle($input, new Symfony\Component\Console\Output\ConsoleOutput));
PHP;
        $base = ['app.key' => 'base64:'.base64_encode(str_repeat('k', 32)), 'app.cipher' => 'AES-256-CBC', 'app.debug' => false, 'app.url' => 'https://preflight.example.test', 'filesystems.disks.local.driver' => 'local', 'filesystems.disks.local.root' => $this->sandbox.'/private', 'documents.disk' => 'local', 'documents.require_malware_scan' => true, 'documents.scanner_path' => PHP_BINARY, 'queue.connections.database.driver' => 'database', 'queue.connections.database.connection' => null, 'queue.connections.database.table' => 'jobs', 'session.driver' => 'file', 'session.secure' => true, 'session.http_only' => true, 'session.same_site' => 'lax', 'mail.default' => 'smtp', 'mail.driver' => null, 'mail.mailers.smtp' => ['transport' => 'smtp'], 'mail.from' => ['address' => 'sender@example.test', 'name' => 'Synthetic']];
        foreach ([['mail.mailers.smtp.from' => ['address' => 'PRIVATE-INVALID-SENDER', 'name' => 'Synthetic']], ['database.default' => 'PRIVATE-CONNECTION', 'mail.mailers.smtp.url' => 'smtp://PRIVATE-USER:PRIVATE-PASSWORD@private-host?driver[]=log']] as $fault) {
            $process = new Process([PHP_BINARY, '-r', $script], base_path(), ['APP_ENV' => 'testing', 'DB_CONNECTION' => 'sqlite', 'DB_DATABASE' => ':memory:', 'DB_URL' => '']);
            $process->setTimeout(20)->setInput(json_encode(['public' => $this->sandbox.'/public', 'config' => $base, 'fault' => $fault], JSON_THROW_ON_ERROR));
            $exit = $process->run();
            $stdout = $process->getOutput();
            $stderr = $process->getErrorOutput();
            $this->assertSame('', $stderr, 'Malformed configuration must not write driver details to process stderr.');
            $this->assertSame(1, $exit);
            $report = json_decode($stdout, true, 512, JSON_THROW_ON_ERROR);
            $this->assertSame('configuration_failed', $report['verdict']);
            $this->assertCount(14, $report['checks']);
            $this->assertCount(8, $report['manual_gates']);
            foreach (['PRIVATE-', 'private-host', $this->sandbox] as $secret) {
                $this->assertStringNotContainsString($secret, $stdout.$stderr);
            }
        }
    }
}
