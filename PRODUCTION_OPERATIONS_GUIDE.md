# Achieve GRC Consultants Production Operations Guide

Status: production deployment is deliberately deferred while development continues. This is the future release checklist; it does not claim that hosting, SMTP, scanning, backups or recovery drills have been deployed. Local setup and testing are documented in README.md.

## Roles and daily administration

- **Administrators** manage website content, global settings, client portal credentials, internal team access, audit records and delivery monitoring.
- **Consultants** manage enquiries, clients, services, milestones, deliverables, documents, conversations and portfolio reports.
- **Client users** are limited to their own organisation. Account owners and assigned programme roles prepare/review material under their actual mandates; viewers retain read-only access.
- **Auditor — shared packs only** accounts receive exact approved releases through explicit expiring grants. They have no ordinary company, module, conversation, notification or source-file access. Staff provision these accounts; the named eligible release authority grants each exact revision. Expiry/revocation prevents subsequent portal requests and cannot recall downloaded copies.
- Review **Portfolio reports** each business day for overdue milestones, low progress, unresolved conversations and document scan failures.
- Review **Email delivery** after issuing portal invitations and investigate every failed delivery before sharing credentials through another approved channel.
- Never place passwords, confidential record contents or access tokens in notes, activity descriptions or audit-log metadata.

## Production deployment checklist

1. Provision PHP 8.2+, the required PHP extensions, MySQL, HTTPS, a private document volume and a supported malware scanner.
2. Set `APP_ENV=production`, `APP_DEBUG=false`, the canonical HTTPS `APP_URL`, a unique `APP_KEY`, database credentials, the approved outbound mail transport, `DOCUMENT_DISK`, `DOCUMENT_SCANNER_PATH` and `DOCUMENT_REQUIRE_MALWARE_SCAN=true`. Configure secure/HTTP-only session cookies and the approved SameSite setting. Validate actual delivery and scanner operation separately from their configuration.
3. Keep `.env`, private document storage, database files, logs and backups outside the public web root. Deny direct web access to them.
4. Run `composer install --no-dev --optimize-autoloader`, `php artisan migrate --force` and `php artisan optimize`.
5. Configure the web server document root to `public/`, force HTTPS, preserve the application security headers and cap request bodies consistently with the document and import upload limits. Review the trusted-proxy/header boundary for the actual hosting topology; the current broad trust setting must not be treated as proof of a safe public edge.
6. Supervise the dedicated `database` / `imports` worker even when the legacy application's `QUEUE_CONNECTION` is `sync`. The database queue connection must match the application connection. Run the hourly schedules through the host scheduler, restart workers after deployment, and verify success/failure/restart behavior. See the commands below.
7. Smoke-test admin and client authentication, role restrictions, enquiry submission, portal invitation email, document upload/scan/preview/download, and the `/up` health endpoint.
8. Verify backup success and perform a restore check before the first live client is provisioned.

Use the [pilot acceptance guide](docs/pilot/ACCEPTANCE_GUIDE.md) to collect practitioner, operating-cycle and commissioning evidence. The [local assessment](docs/pilot/READINESS_ASSESSMENT.md) describes the development installation; it is not a production sign-off.

Run `php artisan app:preflight --profile=production` on the intended installation, or add `--json` for a redacted version 1 report. Default `--profile=local` checks the development prerequisites. These profiles inspect current configuration; neither configures the host. Exit0 means automated configuration checks passed, exit1 means at least one failed, and exit2 rejects an invalid profile without probes. The verdict remains `manual_validation_required` even when every configuration row passes. Do not use a zero exit alone to authorise deployment or release.

Reports expose stable check IDs, fixed explanations/actions and aggregate counts rather than secret values or driver exceptions. They never send mail, execute scanners, mutate records, enqueue jobs or start services. Mail URL/query, failover and legacy overrides are resolved without creating a transport. All eight practitioner/operational evidence gates remain explicitly not verified. File metadata cannot establish scanner suitability, provider connectivity, storage aliases, actual write permissions or successful execution. Unknown adapters and network/stream filesystem locators require an explicitly reviewed extension rather than a guessed pass.

## Imports worker and hourly schedules

The existing Windows development helper is `scripts/start-import-worker.ps1`. Its current command is:

```text
php artisan queue:work database --queue=imports --tries=1 --timeout=75 --sleep=2 --max-time=3600
```

On the commissioned host, run this under the approved service manager with the correct application directory, PHP binary, environment and private-volume permissions. Restart after its normal max-time exit as well as after failures. A running default-queue worker does not consume the separate `imports` queue. Do not change the transactional import connection merely to match a different worker.

Configure the host scheduler to invoke `php artisan schedule:run` every minute from the application directory. The application currently defines these three hourly jobs with overlap protection:

- `compliance:expire-imports`
- `compliance:expire-evidence`
- `compliance:run-tasks`

`php artisan schedule:list` verifies definitions only. Before enabling real processing, confirm approved retention selections/holds, supervise execution and record controlled failure/retry and monitoring evidence. These commands can change records and dispose eligible private files; the read-only readiness inspection does not run them. Their registration does not establish a backup schedule.

## Backup, retention and recovery

Back up the database and the complete private document disk as one recovery set. Encrypt backups in transit and at rest, store at least one copy in a separate provider or region, and restrict decryption access to authorised administrators.

- Record the approved backup cadence, retention periods, recovery point/time objectives, restore-drill cadence and accountable owners before real-client use. Select them from actual business, contractual and applicable retention requirements; no fixed durations or recovery targets in this guide are preapproved defaults.
- Select and document retention separately for approved records/evidence, import originals/working material, events, export packages and backups. Retain the required dependency/decision evidence while applicable, and enforce authorised holds and disposal decisions.
- Monitor every backup job and alert on missed, incomplete or unexpectedly small sets.
- Perform the agreed isolated restore drills against a paired database/private-file set and record actual achieved recovery times and data loss, rather than inferring recoverability from the presence of a SQL file.

Import/evidence retention and holds are implemented. The whole-client exit workflow, complete dependency disposal, provider/backup handling and restore-time deletion enforcement remain product/release work. Do not claim complete client disposal or restored-data erasure until those capabilities and their evidence exist. A manual sign-off cannot substitute for missing implementation.

Recovery sequence:

1. Isolate the failed or compromised environment and preserve relevant logs.
2. Provision a clean application host at the last approved release.
3. Restore the database and matching private document set into a non-public validation environment.
4. Validate row counts, recent clients, engagement state, audit history, document hashes and representative document downloads.
5. Rotate compromised database, mail and storage credentials through the approved recovery process. Application-key rotation requires an explicit framework-compatible plan for retained encrypted data and sessions; do not blindly replace the key and assume old encrypted content remains usable.
6. Run migrations only after confirming the restored schema version, then clear and rebuild application caches.
7. Re-run the deployment smoke tests before switching traffic. Record the incident, recovery set, approver and validation outcome.

## Security and accessibility review cadence

- At the recorded operational review cadence: inactive users, privileged roles, failed emails, document scan failures, application updates and overdue milestones.
- At the recorded review cadence: restore drill, access review, keyboard-only navigation, visible focus, mobile layouts, heading hierarchy and colour contrast. Treat the cadence as an approved operational decision, not evidence that a review occurred.
- Before each release: full automated test suite, cached-view compilation, route review, dependency vulnerability review, production configuration diff and rollback rehearsal.
- After material changes: verify that consultants cannot access website, credential, staff, audit or email-governance routes and that client users cannot access another organisation's records.

## Rollback and incident notes

Keep the previous deployable release available until smoke tests pass. Application rollback must be paired with a database compatibility assessment; never reverse a migration that would discard live data. Use maintenance mode for controlled recovery, communicate the affected functions and expected restoration time, and record all emergency administrative changes in the incident record.

Migration018 refuses rollback while any auditor-role accounts exist because older code can misinterpret their restricted role. An authorised operator must explicitly migrate those accounts before removing pack support. Do not drop the guard or convert roles automatically during deployment. Preserve the selected release's record/file compatibility and actual access restrictions through recovery.
