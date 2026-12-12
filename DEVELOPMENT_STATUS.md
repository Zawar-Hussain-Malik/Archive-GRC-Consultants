# Development status — 12 December 2026

The agreed business name is **Achieve GRC Consultants**. Production deployment remains intentionally pending while development continues.

## Completed in this development pass

### ISO 27001 platform foundation

- Added an independent compliance-module catalogue, starting with ISO 27001:2022 and Amendment 1:2024. Administrator authorisation is separate from public framework publication, engagement status and standards labels.
- Added module requests, grants, access suspension/blocking/archive and audited access changes. Administrators explicitly assign consultants to clients; assignment controls existing client records, workspaces, reports, exports and private documents. Unlinked enquiry triage and automatic assignment for consultant-created clients remain available.
- Added shared company drafts and immutable, named owner-approved company revisions. Active client members and assigned consultants can prepare drafts; staff cannot approve on the client's behalf. Approved identity fields synchronise to the existing client record without changing ownership or operational status.
- Added programme manager, contributor, approver and viewer roles. Programme assignments cannot elevate a base read-only account or reference another organisation's users.
- Added manual ISO activation: scope/context draft, exact reviewed company revision, submission, return for changes and named client approval. Prior approved activation snapshots remain visible while a new draft is prepared. Activation records declared setup, rather than verified compliance or certification.
- Added optimistic version checks, immutable approvals, transactional audit events and regression protection for stale forms, validation recovery, cross-client enquiry linking and nonexistent removals.
- Added administrator Compliance and client Company/Modules screens with responsive manual forms and history. Corrected generic person-repeater indexing so deleting a middle row cannot overwrite another person.
- Backed up the development database before the additive migration and verified it was applied. Existing counts were preserved: 0 clients, 1 staff account and 21 pages; 0 real module grants were provisioned. Browser test users and approvals were isolated in an ignored SQLite database on temporary port 8002.

The approved roadmap and completed Phase 1 checklist are under `docs/superpowers/specs/2026-12-12-iso27001-platform-design.md` and `docs/superpowers/plans/2026-12-12-iso27001-foundation.md`. Local source is checkpointed on `feature/iso27001-foundation`; no merge, remote push or production deployment is included.

### Earlier local runtime and website work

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

- Full SQLite regression suite through `php artisan test --compact`: **107 tests, 796 assertions**, passed, including all previous public/portal regressions and 24 compliance tests.
- Full MariaDB integration suite through the repeatable test script: **107 tests, 796 assertions**, passed against the isolated test database.
- Independent Phase 1 review completed; four material findings were fixed with six added HTTP regressions. Focused suite: **24 tests, 224 assertions**, passed.
- Isolated browser checks passed administrator grant, owner company approval, manager draft/submission and owner activation approval, plus a second baseline retaining the first. Managers had no approval control. Person-row removal/addition retained all submitted people. Company/module screens had no horizontal overflow at 390px; no console errors observed.
- Public browser checks: all five public pages and both login pages return 200; service tabs, PDCA, framework filtering/expansion, About panels, all six service choices, all nine framework choices, framework-only enquiry progression and mobile navigation work. No browser console errors observed; no horizontal overflow on checked 390px home/contact layouts.
- Repeated setup/start on temporary port 8001 completed without overwriting existing data, and `/up` returned 200. The temporary instance was stopped; the main site remains on port 8000.
- Apache configuration syntax, route listing, Blade compilation, PHP formatting, JavaScript syntax, PowerShell parsing and Composer platform requirements passed on local PHP 8.5.12.
- Generated test reports, private runtime files, database snapshots and credentials are excluded from the source checkpoint.

## Local access and commands

- Website: `http://127.0.0.1:8000`
- Staff: `http://127.0.0.1:8000/admin/login`
- Clients: `http://127.0.0.1:8000/portal/login`
- Staff module authorisation: `http://127.0.0.1:8000/admin/compliance`
- Client company profile and modules: `/portal/company` and `/portal/modules` after login.
- Start: `.\scripts\start-local.ps1`
- Initialize a workstation: `.\scripts\start-local.ps1 -Setup`
- SQLite tests: `.\scripts\test-local.ps1`
- MariaDB tests: `.\scripts\test-local.ps1 -MySql`

Staff credentials remain in the untracked `.env`; seeding does not rotate them. Client users must be provisioned from the client directory. Local email is intentionally captured in logs. External email and an external malware scanner were not commissioned.

## Deferred

AI document/ZIP extraction, generated policies/procedures, Statement of Applicability, risks, assets, evidence and ongoing control automation remain later compliance-platform phases. Phase 1 activation uses manual input and explicit client approval.

Production hosting/domain/HTTPS, external mail delivery, malware scanner deployment, operational backups and restore drills, production monitoring and real-client acceptance testing remain future release work. No production deployment or remote Git push was performed.
