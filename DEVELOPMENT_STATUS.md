# Development status — 12 December 2026

The agreed business name is **Achieve GRC Consultants**. Production deployment remains intentionally pending while development continues.

## Completed in this development pass

- Started the installed XAMPP MariaDB 10.11 server and provisioned a dedicated application account scoped to `archive_laravel` and `archive_laravel_testing`.
- Created and migrated a fresh local development database. The former application's MySQL database was absent from this XAMPP installation. Existing SQLite snapshots were preserved; they were not imported or treated as recovered live data.
- Initialized the current five-page public site and existing administrator credentials from `.env`, without adding demo client records by default.
- Corrected branding in active templates, defaults, initial content and a forward data migration.
- Made ordinary and explicit demo seeding preserve existing passwords, edited/custom pages, archived records, client changes and request histories. Demo business data is opt-in; explicit demo utilities are limited to local/testing.
- Fixed initial content creation so fresh installs receive the current design, even when migrations precede page seeding.
- Restored all published services and frameworks to the public enquiry form, including framework-only enquiries and records beyond the former four-service limit.
- Corrected enquiry step validation, error visibility and no-JavaScript submission access.
- Connected the editable secondary hero action and gateway headings to their saved content; removed landing-editor controls for blocks retired by the approved redesign.
- Preserved the general page editor's standard-template rendering and legacy structured-content storage.
- Reconciled older public-site tests with the approved introductory homepage, PDCA cycle and retired Case Studies/Insights routes, preserving portal and security coverage.
- Added a MariaDB test configuration and an application-database safety guard. Verified that the guard rejects the actual application database before destructive test migrations.
- Added path-aware local startup/setup and test scripts, corrected the Apache mapping, and replaced the tunnel helper's obsolete path and global process termination behavior.
- Added GitHub Actions checks for SQLite/MariaDB on PHP 8.2 and 8.5. Remote CI execution is pending a future push.
- Enabled the installed PHP intl extension (original php.ini backed up locally) and refreshed Composer lock metadata without upgrading package versions.

## Verification

- Full SQLite regression suite: **83 tests, 572 assertions**, passed.
- The project's standard `php artisan test --compact` command also passed: **83 tests, 572 assertions**.
- Full MariaDB integration suite through the repeatable test script: **83 tests, 572 assertions**, passed.
- Public browser checks: all five public pages and both login pages return 200; service tabs, PDCA, framework filtering/expansion, About panels, all six service choices, all nine framework choices, framework-only enquiry progression and mobile navigation work. No browser console errors observed; no horizontal overflow on checked 390px home/contact layouts.
- Repeated setup/start on temporary port 8001 completed without overwriting existing data, and `/up` returned 200. The temporary instance was stopped; the main site remains on port 8000.
- Apache configuration syntax, route listing, Blade compilation, PHP formatting, JavaScript syntax, PowerShell parsing and Composer platform requirements passed on local PHP 8.5.12.
- Generated test reports, private runtime files, database snapshots and credentials are excluded from the source checkpoint.

## Local access and commands

- Website: `http://127.0.0.1:8000`
- Staff: `http://127.0.0.1:8000/admin/login`
- Clients: `http://127.0.0.1:8000/portal/login`
- Start: `.\scripts\start-local.ps1`
- Initialize a workstation: `.\scripts\start-local.ps1 -Setup`
- SQLite tests: `.\scripts\test-local.ps1`
- MariaDB tests: `.\scripts\test-local.ps1 -MySql`

Staff credentials remain in the untracked `.env`; seeding does not rotate them. Client users must be provisioned from the client directory. Local email is intentionally captured in logs. External email and an external malware scanner were not commissioned.

## Deferred

Production hosting/domain/HTTPS, external mail delivery, malware scanner deployment, operational backups and restore drills, production monitoring and real-client acceptance testing remain future release work. No production deployment or remote Git push was performed.
