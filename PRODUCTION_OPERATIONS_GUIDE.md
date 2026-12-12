# Achieve GRC Consultants Production Operations Guide

Status: production deployment is deliberately deferred while development continues. This is the future release checklist; it does not claim that hosting, SMTP, scanning, backups or recovery drills have been deployed. Local setup and testing are documented in README.md.

## Roles and daily administration

- **Administrators** manage website content, global settings, client portal credentials, internal team access, audit records and delivery monitoring.
- **Consultants** manage enquiries, clients, services, milestones, deliverables, documents, conversations and portfolio reports.
- **Client users** are limited to their own organisation. Account owners and members can submit requests and messages; viewers retain read-only access.
- Review **Portfolio reports** each business day for overdue milestones, low progress, unresolved conversations and document scan failures.
- Review **Email delivery** after issuing portal invitations and investigate every failed delivery before sharing credentials through another approved channel.
- Never place passwords, confidential record contents or access tokens in notes, activity descriptions or audit-log metadata.

## Production deployment checklist

1. Provision PHP 8.2+, the required PHP extensions, MySQL, HTTPS, a private document volume and a supported malware scanner.
2. Set `APP_ENV=production`, `APP_DEBUG=false`, the canonical HTTPS `APP_URL`, a unique `APP_KEY`, database credentials, SMTP credentials, `DOCUMENT_DISK`, `DOCUMENT_SCANNER_PATH` and `DOCUMENT_REQUIRE_MALWARE_SCAN=true`.
3. Keep `.env`, private document storage, database files, logs and backups outside the public web root. Deny direct web access to them.
4. Run `composer install --no-dev --optimize-autoloader`, `php artisan migrate --force` and `php artisan optimize`.
5. Configure the web server document root to `public/`, force HTTPS, preserve the application security headers and cap request bodies consistently with `DOCUMENT_MAX_UPLOAD_KB`.
6. Configure a persistent queue worker if `QUEUE_CONNECTION` is changed from `sync`, and restart workers after every deployment.
7. Smoke-test admin and client authentication, role restrictions, enquiry submission, portal invitation email, document upload/scan/preview/download, and the `/up` health endpoint.
8. Verify backup success and perform a restore check before the first live client is provisioned.

## Backup, retention and recovery

Back up the database and the complete private document disk as one recovery set. Encrypt backups in transit and at rest, store at least one copy in a separate provider or region, and restrict decryption access to authorised administrators.

- Create daily recovery sets after business hours.
- Retain 14 daily, 8 weekly and 12 monthly sets unless contractual or regulatory requirements demand longer.
- Retain audit and document-access records for at least the same period as their associated client record. Legal holds override automated deletion.
- Monitor every backup job and alert on missed, incomplete or unexpectedly small sets.
- Run a documented restore drill at least quarterly. Target a 24-hour recovery point and 8-hour recovery time unless a client agreement specifies tighter objectives.

Recovery sequence:

1. Isolate the failed or compromised environment and preserve relevant logs.
2. Provision a clean application host at the last approved release.
3. Restore the database and matching private document set into a non-public validation environment.
4. Validate row counts, recent clients, engagement state, audit history, document hashes and representative document downloads.
5. Rotate application, database, SMTP and storage credentials if compromise is suspected.
6. Run migrations only after confirming the restored schema version, then clear and rebuild application caches.
7. Re-run the deployment smoke tests before switching traffic. Record the incident, recovery set, approver and validation outcome.

## Security and accessibility review cadence

- Monthly: inactive users, privileged roles, failed emails, document scan failures, application updates and overdue milestones.
- Quarterly: restore drill, access review, keyboard-only navigation, visible focus, mobile layouts, heading hierarchy and colour contrast.
- Before each release: full automated test suite, cached-view compilation, route review, dependency vulnerability review, production configuration diff and rollback rehearsal.
- After material changes: verify that consultants cannot access website, credential, staff, audit or email-governance routes and that client users cannot access another organisation's records.

## Rollback and incident notes

Keep the previous deployable release available until smoke tests pass. Application rollback must be paired with a database compatibility assessment; never reverse a migration that would discard live data. Use maintenance mode for controlled recovery, communicate the affected functions and expected restoration time, and record all emergency administrative changes in the incident record.
