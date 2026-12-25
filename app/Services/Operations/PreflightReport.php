<?php

namespace App\Services\Operations;

use Illuminate\Encryption\Encrypter;
use Illuminate\Support\ConfigurationUrlParser;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use Throwable;

class PreflightReport
{
    private const COPY = [
        'application_key' => ['The configured key and cipher are compatible.', 'The configured key and cipher cannot be validated.', 'Use the approved key-management process; do not replace a live key blindly.'],
        'database_connection' => ['The application database answered a read-only probe.', 'The application database could not be read.', 'Have an authorised operator check the application connection privately.'],
        'database_migrations' => ['All discovered migrations are recorded.', 'Migration history is incomplete or could not be read.', 'Review migration status separately; this command never applies migrations.'],
        'legacy_private_storage' => ['The document root resolves outside public and is readable.', 'The document root could not be validated outside public.', 'Configure an existing readable local document root outside public.'],
        'evidence_private_storage' => ['The evidence root resolves outside public and is readable.', 'The evidence root could not be validated outside public.', 'Configure the local evidence disk with an existing readable root outside public.'],
        'import_queue_connection' => ['The database import queue matches the application connection and has a table.', 'The database import queue connection or table could not be validated.', 'Check the database queue driver, matching application connection and queue table.'],
        'production_environment' => ['The application is in production mode with debug disabled.', 'Production mode with debug disabled could not be confirmed.', 'Select the intended production environment and disable debug during authorised commissioning.'],
        'https_url' => ['The canonical URL has HTTPS syntax without embedded credentials.', 'The canonical URL could not be validated as credential-free HTTPS.', 'Configure the approved canonical HTTPS URL; verify actual TLS separately.'],
        'persistent_sessions' => ['The effective session configuration selects a supported persistent backend.', 'A supported persistent session backend could not be confirmed.', 'Check the session driver and effective cache-store override, then commission the backend.'],
        'session_cookies' => ['Secure, HTTP-only and explicit SameSite cookie settings are enabled.', 'The production cookie settings could not be confirmed.', 'Enable secure and HTTP-only cookies with the approved lax or strict SameSite setting.'],
        'mail_transport' => ['The mail transport graph contains only recognised outbound transports.', 'The mail transport graph is missing, unsupported, cyclic or includes capture-only delivery.', 'Configure supported outbound transports without log or array fallback; verify delivery separately.'],
        'mail_sender' => ['The effective root-mailer sender has valid configuration and email syntax.', 'The effective root-mailer sender could not be validated.', 'Configure the approved sender object; verify domain ownership and receipt separately.'],
        'required_scanning' => ['Required malware scanning is enabled.', 'Required malware scanning is not enabled.', 'Enable required scanning during authorised commissioning.'],
        'scanner_file' => ['A configured executable scanner file exists.', 'A configured executable scanner file could not be found.', 'Provision the approved scanner and separately verify its operation and update lifecycle.'],
    ];

    private const MANUAL = [
        'edge_and_storage' => ['Hosting and private-volume isolation have not been verified.', 'Validate the web root, TLS, proxy trust, request limits and real storage access permissions.'],
        'runtime_supervision' => ['Worker and scheduler operation have not been verified.', 'Record imports-worker and hourly-scheduler execution, restart recovery and failure monitoring.'],
        'mail_delivery' => ['Real outbound delivery has not been verified.', 'Use an approved existing outbound workflow and retain delivery and receipt evidence.'],
        'scanner_operation' => ['Scanner suitability, results and maintenance have not been verified.', 'Record approved pass, quarantine and unavailable tests plus signature-update ownership.'],
        'backup_and_restore' => ['Paired backups and isolated recovery have not been verified.', 'Approve recovery objectives and retention, then validate a paired database and private-file restore.'],
        'retention_and_exit' => ['Retention choices and complete client-exit support have not been verified.', 'Record approved retention and holds; implement and validate remaining disposal and restore-time deletion gaps.'],
        'practitioner_mapping' => ['Practitioner mapping and content permission have not been verified.', 'Obtain qualified review of permitted content, workflow mappings and remaining product gaps.'],
        'pilot_outcomes' => ['Permissioned pilot acceptance and measured outcomes have not been verified.', 'Complete a linked operating and review cycle with a measured baseline, rework and acceptance evidence.'],
    ];

    public function build(string $profile): array
    {
        if (! in_array($profile, ['local', 'production'], true)) {
            throw new InvalidArgumentException('Profile must be local or production.');
        }

        $checks = [];
        $checks[] = $this->check('application_key', function (): bool {
            $key = config('app.key');
            $cipher = config('app.cipher');
            if (! is_string($key) || ! is_string($cipher)) {
                return false;
            }
            if (str_starts_with($key, 'base64:')) {
                $key = base64_decode(substr($key, 7), true);
            }

            return is_string($key) && Encrypter::supported($key, $cipher);
        });
        $connection = null;
        $database = $this->check('database_connection', function () use (&$connection): bool {
            $connection = DB::connection();

            return (int) $connection->selectOne('select 1 as ok', [], false)->ok === 1;
        });
        $checks[] = $database;
        $readable = $database['status'] === 'pass';
        $pending = null;
        $migration = $this->check('database_migrations', function () use ($readable, &$pending): bool {
            if (! $readable) {
                return false;
            }
            $migrator = app('migrator');
            $repository = $migrator->getRepository();
            if (! $repository->repositoryExists()) {
                return false;
            }
            $files = $migrator->getMigrationFiles([...$migrator->paths(), database_path('migrations')]);
            $pending = count(array_diff(array_keys($files), $repository->getRan()));

            return $pending === 0;
        });
        $migration['pending_count'] = $pending;
        $checks[] = $migration;
        $checks[] = $this->check('legacy_private_storage', fn () => $this->privateDisk(config('documents.disk')));
        $checks[] = $this->check('evidence_private_storage', fn () => $this->privateDisk('local'));
        $checks[] = $this->check('import_queue_connection', function () use ($readable, $connection): bool {
            if (! $readable) {
                return false;
            }
            $queue = config('queue.connections.database');
            if (! is_array($queue) || ($queue['driver'] ?? null) !== 'database') {
                return false;
            }
            $name = $queue['connection'] ?? null;
            if ($name === null || $name === '') {
                $name = DB::getDefaultConnection();
            }
            $table = $queue['table'] ?? null;

            return is_string($name) && $name === DB::getDefaultConnection() && is_string($table) && $table !== '' && $connection->getSchemaBuilder()->hasTable($table);
        });

        if ($profile === 'production') {
            $checks[] = $this->check('production_environment', fn () => app()->environment('production') && config('app.debug') === false);
            $checks[] = $this->check('https_url', function (): bool {
                $url = config('app.url');
                if (! is_string($url) || ! filter_var($url, FILTER_VALIDATE_URL)) {
                    return false;
                }
                $parts = parse_url($url);

                return is_array($parts) && strtolower($parts['scheme'] ?? '') === 'https' && ! empty($parts['host']) && ! array_key_exists('user', $parts) && ! array_key_exists('pass', $parts);
            });
            $checks[] = $this->check('persistent_sessions', fn () => $this->persistentSessions());
            $checks[] = $this->check('session_cookies', fn () => config('session.secure') === true && config('session.http_only') === true && in_array(config('session.same_site'), ['lax', 'strict'], true));
            $checks[] = $this->check('mail_transport', fn () => $this->outboundMailer(config('mail.driver') ?? config('mail.default')));
            $checks[] = $this->check('mail_sender', fn () => $this->validSender());
            $checks[] = $this->check('required_scanning', fn () => config('documents.require_malware_scan') === true);
            $checks[] = $this->check('scanner_file', function (): bool {
                $path = config('documents.scanner_path');

                return $this->localPath($path) && is_file($path) && is_executable($path);
            });
        }

        $manual = [];
        foreach (self::MANUAL as $id => [$message, $action]) {
            $manual[] = ['id' => $id, 'status' => 'not_verified', 'message' => $message, 'next_action' => $action];
        }
        $failed = count(array_filter($checks, fn ($row) => $row['status'] === 'fail'));

        return ['format_version' => 1, 'profile' => $profile, 'scope' => 'configuration_only', 'verdict' => $failed ? 'configuration_failed' : 'manual_validation_required', 'checks' => $checks, 'manual_gates' => $manual, 'totals' => ['passed' => count($checks) - $failed, 'failed' => $failed, 'manual' => count($manual)]];
    }

    private function check(string $id, callable $probe): array
    {
        try {
            $passed = $probe() === true;
        } catch (Throwable) {
            // Driver/path errors can contain credentials or confidential locators.
            $passed = false;
        }
        [$success, $failure, $action] = self::COPY[$id];

        return ['id' => $id, 'status' => $passed ? 'pass' : 'fail', 'message' => $passed ? $success : $failure, 'next_action' => $action];
    }

    private function privateDisk(mixed $name): bool
    {
        if (! is_string($name) || $name === '') {
            return false;
        }
        $disk = config('filesystems.disks.'.$name);
        if (! is_array($disk) || ($disk['driver'] ?? null) !== 'local' || ! $this->localPath($disk['root'] ?? null) || ! $this->localPath(public_path())) {
            return false;
        }
        $root = realpath($disk['root']);
        $public = realpath(public_path());
        if ($root === false || $public === false || ! is_dir($root) || ! is_dir($public) || ! is_readable($root)) {
            return false;
        }
        $normal = function (string $path): string {
            $path = rtrim(str_replace('\\', '/', $path), '/').'/';

            return PHP_OS_FAMILY === 'Windows' ? strtolower($path) : $path;
        };

        return ! str_starts_with($normal($root), $normal($public));
    }

    private function localPath(mixed $path): bool
    {
        return is_string($path) && $path !== '' && ! str_contains($path, "\0") && ! str_contains($path, '://') && ! str_starts_with(str_replace('\\', '/', $path), '//');
    }

    private function persistentSessions(): bool
    {
        $driver = config('session.driver');
        if (in_array($driver, ['file', 'native', 'cookie', 'database'], true)) {
            return true;
        }
        if (! in_array($driver, ['apc', 'redis', 'memcached', 'dynamodb'], true)) {
            return false;
        }
        $store = config('session.store');
        if ($store === null || $store === '' || $store === '0') {
            $store = $driver;
        }
        if (! is_string($store)) {
            return false;
        }
        $configuration = config('cache.stores.'.$store);
        if (! is_array($configuration) || ! in_array($configuration['driver'] ?? null, ['file', 'database', 'redis', 'memcached', 'dynamodb'], true)) {
            return false;
        }
        if ($driver === 'redis') {
            // SessionManager calls RedisStore::setConnection on this backend.
            if ($configuration['driver'] !== 'redis') {
                return false;
            }
            $connection = config('session.connection');
            if ($connection === null || $connection === '' || $connection === '0') {
                $connection = 'default';
            }

            return is_string($connection) && $connection !== '' && (is_array(config('database.redis.'.$connection)) || is_array(config('database.redis.clusters.'.$connection)));
        }

        return true;
    }

    private function mailerConfiguration(mixed $name): ?array
    {
        if (! is_string($name) || $name === '') {
            return null;
        }
        $mailer = config('mail.driver') ? config('mail') : config('mail.mailers.'.$name);
        if (! is_array($mailer)) {
            return null;
        }
        // Match MailManager's pure configuration resolution, including URL
        // query overrides, without constructing a transport or contacting it.
        if (isset($mailer['url'])) {
            $mailer = array_merge($mailer, (new ConfigurationUrlParser)->parseConfiguration($mailer));
            $mailer['transport'] = $mailer['driver'] ?? null;
        }

        return $mailer;
    }

    private function validSender(): bool
    {
        $mailer = $this->mailerConfiguration(config('mail.driver') ?? config('mail.default'));
        if ($mailer === null) {
            return false;
        }
        // Arr::get used by MailManager falls back only when the key is absent.
        $sender = array_key_exists('from', $mailer) ? $mailer['from'] : config('mail.from');

        return is_array($sender) && is_string($sender['address'] ?? null) && filter_var($sender['address'], FILTER_VALIDATE_EMAIL) !== false && array_key_exists('name', $sender) && ($sender['name'] === null || is_string($sender['name']));
    }

    private function outboundMailer(mixed $name, array $seen = [], int $depth = 1, bool $legacyMember = false): bool
    {
        if (! is_string($name) || $name === '' || $depth > 10 || isset($seen[$name])) {
            return false;
        }
        $mailer = $this->mailerConfiguration($name);
        if ($mailer === null) {
            return false;
        }
        $transport = $legacyMember ? $name : ($mailer['transport'] ?? config('mail.driver'));
        if (! is_string($transport)) {
            return false;
        }
        if (in_array($transport, ['smtp', 'sendmail', 'mailgun', 'ses', 'ses-v2', 'postmark', 'resend'], true)) {
            return true;
        }
        $members = $mailer['mailers'] ?? null;
        if (! in_array($transport, ['failover', 'roundrobin'], true) || ! is_array($members) || ! array_is_list($members) || $members === []) {
            return false;
        }
        $seen[$name] = true;
        foreach ($members as $member) {
            if (! $this->outboundMailer($member, $seen, $depth + 1, (bool) config('mail.driver'))) {
                return false;
            }
        }

        return true;
    }
}
