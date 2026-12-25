# Pilot readiness: configuration preflight and acceptance evidence

Status: explicitly approved by the user, implemented and locally verified. See the implementation plan and DEVELOPMENT_STATUS.md for fresh test evidence. Configuration success does not establish practitioner or production approval; all manual gates remain unverified.

## Purpose

The original ISO platform design requires practitioner-reviewed mappings, a traceable full operating cycle, permissioned pilot material and commissioned operational controls before release claims. Auditor packs now finish the implemented operating workflow. The next useful step is a repeatable configuration diagnosis and a concrete way to collect the remaining evidence.

Implement a read-only Artisan command, `php artisan app:preflight`, alongside the pilot acceptance guide. This extends the existing Laravel terminal workflow. It adds no portal screen or database tables. Production deployment, real-client ingestion, real mail delivery and external AI remain outside this slice.

## Command contract

- Options: `--profile=local` by default; `--profile=production` adds production configuration checks; `--json` emits only the JSON result.
- Invalid profile: exit 2, no database probes, with a fixed validation error. JSON mode returns exactly `{"format_version":1,"error":"invalid_profile"}` without reflecting the invalid value.
- Valid profiles: exit 1 when an automated configuration check fails; exit 0 when those checks pass. Manual evidence does not change the configuration-check exit status.
- A successful exit is not production approval. The report always states this distinction and includes unresolved manual gates. It never emits a production-ready or certification verdict.
- Version 1 JSON contains `format_version` (1), `profile`, `scope` (`configuration_only`), `verdict`, `checks`, `manual_gates` and `totals` (`passed`, `failed`, `manual` integers). Check rows contain stable `id`, `status` (`pass` or `fail`), `message` and `next_action` with fixed copy. The migration row additionally contains nullable integer `pending_count`. Manual rows use the same text keys and stable IDs with status `not_verified`.
- Verdicts: `configuration_failed` or `manual_validation_required`. Totals distinguish passed, failed and manual checks. Text mode presents the same information and the exit-status meaning.
- Never emit configuration values, keys, credentials, connection strings, hostnames, recipient addresses, storage paths, tenant data or exception messages. Fixed labels and aggregate pending-migration counts are sufficient.

## Automated checks

Local profile checks:

| ID | Condition and limit of the evidence |
| --- | --- |
| `application_key` | Configured key/cipher are accepted by Laravel's existing Encrypter validation. No encryption/decryption or key output. |
| `database_connection` | The configured application connection can execute a read-only `SELECT 1`. Failure is redacted. |
| `database_migrations` | Migration repository exists and all discovered migration names are recorded. Only the pending count is reported; migration classes are not executed. |
| `legacy_private_storage` | Selected document disk is a configured local disk with an existing readable root outside the resolved public root. |
| `evidence_private_storage` | The `local` disk used by evidence/import storage has the same private-root checks. |
| `import_queue_connection` | The database queue driver and application connection match the existing ImportWorkflow contract; the configured queue table exists. |

Resolved filesystem paths must be compared with directory boundaries, including equality, Windows-only case normalization and symlink resolution. A root equal to public, inside `public/uploads`, or linked into public fails; an outside sibling such as `public-backup` is not inside public. Missing/unresolvable roots fail; no directories or files are created. Readability flags do not establish upload permissions or deployment isolation. Those need a real smoke test.

Production profile also checks:

| ID | Condition |
| --- | --- |
| `production_environment` | Actual application environment is production and debug is false. |
| `https_url` | Canonical application URL is syntactically HTTPS with a host and no embedded user credentials. No network request or certificate claim. |
| `persistent_sessions` | The selected session driver/effective cache store is a supported persistent backend. Reject missing/volatile/unsupported stores; Redis session overrides must select a Redis store and configured connection. Inspect metadata without resolving cache clients. |
| `session_cookies` | Secure and HTTP-only flags are true, with explicit `lax` or `strict` SameSite for the current portal. |
| `mail_transport` | Configured transport graph has only known outbound transports. `log`, `array`, unknown transports, cycles or missing members fail. Resolve failover/roundrobin members, with at most 10 levels; do not send mail or test provider connectivity. |
| `mail_sender` | Effective root-mailer sender object (selected-mailer/URL override, otherwise global fallback) has valid email syntax and a nullable/string name. Domain ownership/delivery remain manual. An explicitly null/malformed override does not fall back. |
| `required_scanning` | Required malware scanning is enabled. |
| `scanner_file` | Configured scanner is an existing executable file. Do not execute it; its suitability, signatures and operation remain manual. |

Known outbound transports for this installed application: smtp, sendmail, mailgun, ses, ses-v2, postmark and resend. Resolve effective mail URL/query and legacy-driver overrides using the installed framework's pure configuration parser, without constructing a transport. Legacy composite members use their names as transport overrides, matching MailManager. Root sender overrides follow MailManager's exact presence/fallback rules. Malformed configuration must become a redacted failed row, not a crash or accidental pass. A database failure must not prevent the report's unrelated checks from completing. Dependent checks fail with a fixed explanation when their prerequisite cannot be examined.

## Manual gates that remain visible in every report

1. `edge_and_storage`: web root, TLS, trusted proxies, request limits and private-volume access/permissions in the actual hosting topology.
2. `runtime_supervision`: imports worker and hourly scheduler execute, recover after restart, and expose failures. Definitions alone do not prove operation.
3. `mail_delivery`: an approved real portal invitation or another existing outbound workflow reaches the intended mailbox and records the correct outcome.
4. `scanner_operation`: approved test files exercise the installed scanner's pass/quarantine/unavailable behavior and signature maintenance.
5. `backup_and_restore`: paired database/private-file recovery set, agreed recovery objectives, access controls and an isolated restore drill with checksums and representative downloads.
6. `retention_and_exit`: client-approved retention/holds and the remaining exit/disposal/restore-time deletion workflow, including backups/providers where relevant.
7. `practitioner_mapping`: permitted edition/content, workflow/control mapping and identified product gaps reviewed by a qualified practitioner.
8. `pilot_outcomes`: permissioned representative material, completed operating/review/auditor cycle and measured manual baseline, rework and acceptance results.

No invented approvers, durations, performance figures or sign-offs. The pilot guide is an engineering inventory for practitioner review, not a verified clause-coverage matrix.

## Side effects and implementation boundaries

Only configuration, filesystem metadata and application database/schema SELECTs are allowed. Do not migrate, seed, update records, acquire application workflow locks, dispatch jobs, start/stop services, create cache entries, invoke scanners/extractors, send mail or contact providers. Do not resolve remote storage adapters. This is not a vulnerability scanner or deployment command.

Use a focused `App\Services\Operations\PreflightReport::build(string $profile): array` and thin `App\Console\Commands\ApplicationPreflight` command. Existing Artisan discovery registers it. Do not change authentication, routes, tenant permissions, queue dispatch or document workflows.

## Acceptance

Behavior tests cover local/production profile differences, JSON/text/exit contracts, missing database/repository, pending migrations, malformed configuration, secret-bearing exceptions, private paths/symlinks, composite mailers/cycles, missing scanner and absence of application/file/mail/queue side effects. Both engine suites remain sequential. Current local installation should pass its local checks and report production configuration failures without changing it.

The operations guide must accurately include the database/imports worker even when legacy queue work is synchronous, all three hourly scheduled commands, restricted auditor accounts and the migration018 rollback prerequisite. Replace its unapproved fixed backup/retention/recovery targets with explicitly recorded commissioning decisions.
