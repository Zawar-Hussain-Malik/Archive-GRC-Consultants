# Development status — 23 December 2026

The agreed business name is **Achieve GRC Consultants**. Production deployment remains intentionally pending while development continues.

## Completed in this development pass

### Management reviews and owned follow-up actions

- Added scoped review plans with explicit review period, planned meeting date/timezone, named management chair, business responsibility and documented mandate. Chair candidates must hold active client approval rights; a portal role alone is not asserted as evidence of management authority.
- Preparation captures approved company/scope IDs and bounded current references/counts for audits, findings, risks/treatments, evidence, operating tasks and prior management reviews/actions. Capture time, current-position semantics and 100-reference truncation are explicit. These packs do not reconstruct a past reporting period or claim evidence freshness/effectiveness. Performance/objectives, stakeholder feedback and resource/context analysis require explicit client input.
- Drafts can be incomplete. Submission validates narrative review inputs, actual date/attendance/discussion/decisions/conclusion, chair attendance and either complete owned follow-up actions or a no-action justification. Future actual dates follow the selected timezone. Explicit snapshot refresh and replanning preserve history; changed company/scope sources block submission/approval until reviewed. Actual meeting records cannot be cancelled as unperformed plans.
- Only the named eligible management chair approves the exact package with explicit mandate/actual-meeting confirmation. Client approvers can return it for corrections. Approved records remain immutable. Approval transactionally creates up to25 unique ComplianceTask follow-ups with original decision/resource/owner/due snapshots. Later task execution, reassignment, rescheduling and cancellation retain the approved meeting decision.
- Follow-ups use existing owner submission/client review, local reminders and daily deduplication. No email or external processing is invoked. Private JSON exports separate the frozen review package/history from current follow-up state/history. Dedicated list/detail/input/edit/decision screens include independent chair/owner searches, safe invalid-form recovery, accessible action rows and no-JavaScript incremental editing.
- One fresh independent review found the no-JavaScript saved-draft action expansion gap; it was reproduced RED and fixed with a regression. Browser checks cover manager preparation, chair return/resubmission/approval, exactly two issued actions, one deduplicated reminder per action across two runs, follow-up completion, unchanged approved review hash and private exports. Future/incomplete submission preserves the draft. Page-scoped sizing fixes the reproduced mobile overflow; draft/approved/list/task/workspace pages fit390px and the browser reported no console errors.
- Backed up the main development database to ignored `storage/local-reviews-before.sql`, then applied only migration012. Existing counts remained0clients/1staff/21pages/0grants and0notifications/evidence/register/document/task records. Browser work uses a separate copied SQLite fixture; real client data was not provisioned.

Implementation is on `feature/iso27001-management-reviews`; plan: `docs/superpowers/plans/2026-12-23-management-reviews.md`. Objectives/measurements and the remaining supplier/access/awareness/incident/change workflows are subsequent operating slices. The current-position summaries and individual review exports do not complete the full operating ISMS or combined auditor pack. Production remains deferred.

### Internal audits, findings and corrective actions

- Added planned internal audits with scope, criteria, date, named auditor/process owner and documented competence/objectivity. Auditor and process owner must differ. Planned audits can be revised with history; cancellation is restricted to unperformed audits without reports or findings.
- Only the named auditor submits actual dates, sampling, results, limitations and supporting references. Client approvers accept or return the exact saved report and its captured finding set. Accepted reports are immutable; acceptance does not close findings or assert control effectiveness.
- Findings can be recorded by programme editors or the named auditor while the audit is planned/returned. Standalone findings support incident/complaint/other source references. Observed findings can be corrected before action submission and before audit acceptance, retaining prior content and invalidating stale audit forms.
- Named action owners submit actual correction, cause, corrective action, completion date and operating evidence references. A different authorised client approver records an actual effectiveness check before closure. Ineffective decisions return work to open; reopening and explicit reassignment/rescheduling preserve all prior cycles. Single-person programmes need another authorised approver to close these actions.
- Added scoped, paginated lists/details/history, overdue filters, independent auditor/process-owner searches by name or exact #ID, and private timestamped JSON audit snapshots. Audit finding observations at report submission remain distinct from the current action state in exports. Snapshots include the selected audit and its findings/history only; they are not a complete certification/auditor pack.
- One independent review identified returned-finding correction and two-person selection beyond the first 100 choices; both were reproduced by failing tests and fixed. Browser checks cover the complete three-person cycle and returned finding correction; five checked mobile pages have no horizontal overflow and the browser reported no console errors.
- Backed up the development database to ignored `storage/local-audits-before.sql`, then applied only migration011. Existing counts stayed 0 clients/1 staff/21 pages/0 grants and 0 notifications/evidence/register/document records. Synthetic browser records are confined to a copied SQLite fixture on temporary port8002. The main local MariaDB/website were restarted without seeding.

Implementation is on `feature/iso27001-audits-actions`; plan: `docs/superpowers/plans/2026-12-23-audits-corrective-actions.md`. Full final database verification is recorded below. Management reviews were delivered in the subsequent slice described above. Metrics/objectives, suppliers/access/awareness and incident/change workflows remain subsequent operating slices. No external delivery, production deployment or remote push is included.

### Recurring compliance tasks, evidence reminders and overdue tracking

- Added versioned, owned schedules with explicit cadence, calendar anchor, timezone and reminder lead. Issued periods retain their own owner/due/instructions snapshots. Anchored months/years avoid short-month/leap-year drift; end-of-day UTC cutoffs respect task timezones/DST. Bounded catch-up retains missed obligations rather than skipping them.
- Owners submit actual activity results, performed dates and references; programme approvers review exact completion submissions. Explicit reassignment/rescheduling, returns, cancellation and reopening preserve history. Future schedule changes and pause/resume do not rewrite issued work. Completion does not modify ISO evidence/control/risk approvals.
- Current approved evidence releases generate owner/due review tasks through the local command. Drafts do not. Source replacements/withdrawals supersede older review tasks; automatic source tasks cannot be separately completed or deferred to bypass evidence approval. Views/counts reflect source changes before the next reconciliation.
- Added daily deduplicated, targeted in-app reminders for active owners and pending-work approvers, respecting portal opt-outs and fresh module access. No email/external delivery is invoked. Blocked notices are hidden across inbox/read/count/dashboard while legacy notices remain available. Inactive/viewer owners are flagged; suspended/archived work receives no new generation/reminders.
- Added module task/schedule screens, filters, history and a separate portal operating-work summary. The hourly command is `compliance:run-tasks`. Evidence review dates use the existing application date timezone; schedules have explicit per-series timezones.
- Only the named owner can submit completion. Early submissions notify approvers before the due reminder window. Exact owner/release ID searches reach records beyond bounded name results; inactive owner reassignment is explicit. Generated skipped civil dates roll forward with an audited original date, legacy invalid evidence dates appear as blocked tasks, and broken series retain their cursor and diagnostic without blocking unrelated reminders.
- Additive migrations009/010 were applied after `storage/local-tasks-before.sql` and `storage/local-tasks-review-before.sql`; main counts remained0clients/1staff/21pages/0grants and0notifications/evidence/register/document records. Browser work uses a separate synthetic SQLite fixture.

Implementation is on `feature/iso27001-recurring-tasks`; plan: `docs/superpowers/plans/2026-12-13-recurring-tasks.md`. Production remains deferred.

### Local evidence uploads linked to ISO 27001 records

- Added a private evidence library, immutable file/metadata revisions and explicit links to exact control decisions and approved risk/treatment releases. One artifact can support multiple targets when the client approves its scope/period suitability.
- Captures accountable owner, activity, source, operating period, observation/review dates, frequency and actual results. Named client submit/approve/return/withdraw decisions and access/change history are preserved; prior approved releases remain during new drafts.
- Reuses the local scanner, validates actual byte-detected file types, quarantines failed/error scans, enforces required scanning and verifies file integrity on private attachment-only downloads. Development scanner-unavailable status is explicit; no external AI, archive extraction or cloud storage is involved.
- Staff select retention before uploads, with snapshotted disposal dates and per-item holds. Metadata amendments do not renew file retention. Hourly disposal preserves history and retries failures; orphan cleanup has a 24-hour grace period.
- Control, risk and treatment pages show linked revision status. Changed sources/dependencies, expired evidence or unavailable files cannot remain current. Approving evidence does not automatically lower scores, implement controls, execute plans or accept risk.
- Independent review findings were reproduced and fixed: database-specific storage/cleanup isolation, preserved filename suffixes, bounded Office package validation, transitive control dependencies, exact retention consent and versioned disposal holds. Return/withdraw confirmations describe the actual action even for inaccessible artifacts. Working control decisions remain linkable before full SoA approval; evidence approval does not approve applicability.
- Additive migrations 007 and 008 were applied after `storage/local-evidence-before.sql` and `storage/local-evidence-review-before.sql` backups; existing main counts remained 0 clients, 1 staff account, 21 pages and 0 grants. Browser data remains in a distinct synthetic SQLite fixture.

Implementation is on `feature/iso27001-evidence`; plan: `docs/superpowers/plans/2026-12-13-evidence.md`. Production commissioning remains deferred.

### ISO 27001 operating registers and applicability

- Added assets, risk assessments, treatment plans and evidenced residual assessments as individually owned records, with immutable revisions, named client decisions, change logs and private CSV exports. Earlier approved releases survive new drafts.
- Risk calculations use explicitly confirmed operational 5×5 criteria pinned to the exact approved risk-methodology document. Inherent/current assessments, estimated treatment targets and evidenced observed residual assessments remain distinct.
- Named risk owners approve treatment plans. Actual implementation is recorded separately with dated evidence references. Risk-owner acceptance requests require a separate named authority decision, rationale and expiry; revoked, expired or stale acceptances are ineffective.
- Added 93 initially undecided Annex A references with original Achieve prompts and additional custom controls. Inclusion/exclusion needs justification, basis, scope and individual client confirmation. Complete SoA snapshots receive separate exact-version approval; applicability does not exclude clauses 4–10 or assert control effectiveness.
- Approval paths check current company/context, operational criteria and exact reviewed dependency revisions. Parent risk bindings cannot change through a later draft. Frozen SoA views/exports flag changed dependencies or expired evidence. Choices are bounded/searchable and history is paginated.
- One independent final review was completed; material findings were corrected with regressions, including actual MariaDB case-insensitive control-key handling. Browser checks additionally found and fixed treatment-detail rendering and linked-risk SoA validation gaps.
- The additive local migration was applied after a database backup; existing counts remained 0 clients, 1 staff account, 21 pages and 0 module grants. Synthetic browser records were confined to a separate SQLite fixture.

Implementation is on `feature/iso27001-operating-registers`; see `docs/superpowers/plans/2026-12-12-operating-registers.md`. Processing remains local. Evidence references record client declarations; evidence uploads/connectors and automated operating-effectiveness checks remain later work.

### Controlled ISO 27001 preparation documents

- Added a local generation library with eight original Achieve templates: scope, information security/access/supplier policies, document control, incident response, backup/recovery and risk assessment/treatment methodology. This is a focused preparation pack requiring client/practitioner review, not a complete operating ISMS or certification assertion.
- Generation uses only current approved company and matching ISO activation snapshots, with exact source/template/settings provenance, replay keys and per-document version checks. Unapproved imports/profile/context drafts are excluded. Regeneration requires replacement consent, preserves earlier revisions/approved releases and creates no revision for unchanged output.
- Clients explicitly declare document ownership/review timing and topic-specific operating parameters. Risk methodology records client-selected five-level scoring bands, review period and acceptance authority. Method approval is separate from risk-owner acceptance and from proof of implemented controls.
- Managers/contributors prepare/submit; account owners and delegated programme approvers approve exact saved revisions or return them. Actors are locked/reloaded before write authorisation. Content revisions and named approvals remain immutable. Changed approved sources/templates require reassessment before further approval or review without change.
- Added per-revision authoritative review intervals, matching document text checks, approval/export visibility, due dates and immutable decision history. Real review-without-change events update scheduling without generating content releases. Change logs preserve named reasons, additions/removals, repeated lines and mixed reordering; Windows newlines are normalised.
- Added client library/editor/history, safe private text/printable-HTML exports and paginated change/version history. Aligned generation/editor limits at 200,000 characters. Dedicated route names preserve existing engagement download routes.
- Completed one independent review and regression fix pass covering fresh permissions, interval drift, unresolved consumed inputs, large documents and related history/recovery findings. A full-suite legacy route-name failure was corrected and covered by a route regression.
- Backed up the development database and applied additive migration 005. Existing counts stayed at 0 clients, 1 staff account, 21 pages and 0 grants. All document fixtures, generations and approvals were isolated in SQLite on temporary port 8002; that server is stopped. Main runtime/worker/scheduler remain available.

Implementation is on `feature/iso27001-controlled-documents`; see `docs/superpowers/plans/2026-12-12-controlled-documents.md`. No external model or protected ISO text is used. Source-backed deterministic rendering is bounded and runs locally within the generation transaction.

### Local document and ZIP assistance

- Added dedicated private company/ISO intake for authorised modules, independent of legacy engagement document uploads. Administrators select documented source/working retention periods before uploads are enabled; no real-client policy or demo records were provisioned.
- Added atomic same-database queue insertion, upload replay keys, checksums, consent, per-file reports, bounded ZIP inspection, scan/quarantine handling and local extraction from text PDFs, DOCX tables/paragraphs, XLSX cells, CSV and UTF-8 TXT. Optional local Tesseract supports English image OCR. No documents are sent to an external AI provider.
- Added source-backed suggestions from explicit labels, adjacent headings and tables; conflicting values remain separate choices. Unknown or ambiguous names and unreadable/unsupported sources require manual follow-up. Broad prose interpretation, reporting-hierarchy inference and scanned-PDF OCR are outside this local parser's coverage.
- Added named owner review with accept/edit/reject decisions, source/value hashes, current-draft comparison and stale-version checks. Only selected draft fields change. Company baseline and activation approval remain separate explicit actions; imported signatures do not execute new approvals.
- Added cancellation, recoverable retries, attempt tokens and short final-promotion locks. Revoked/cancelled/replaced work cannot publish proposals. Cleanup checks and batch-directory reconciliation cover interrupted members; holds block disposal and destructive retry. Expiry removes raw/working material while preserving approved company history.
- Completed independent review and fixed all nine Important findings with regression coverage. Also addressed the four related minor observations. A late worker-failure callback cannot fail its replacement attempt.
- Applied both additive import migrations after the development backup. Preserved application counts: 0 clients, 1 staff account, 21 pages and 0 grants. Browser uploads and approvals used the separate SQLite fixture database only.
- Enabled the installed PHP zip extension, backed up the previous configuration, and set local upload/request limits to 20/21 MB. Main site, database/imports worker and retention scheduler are running locally; the fixture server is stopped. These local processes do not install production supervision or startup services.

Implementation is on `feature/iso27001-document-imports`. The user requested import assistance ahead of the roadmap's controlled-document-generation phase. Local parsing was selected explicitly; no broad extraction accuracy percentage is claimed. See `docs/superpowers/plans/2026-12-12-local-document-imports.md` and README for usage, limits and worker/scheduler commands.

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

- Management-review focused suite: **23 scenarios, 248 assertions**, passed, including initial19RED→GREEN, malformed action/form recovery, timezone boundaries, stale saves and the independent review's no-JavaScript regression. Complete final SQLite and isolated MariaDB suites: **292 tests, 3,117 assertions each**, passed sequentially after the workflow/review fixes. All existing website, portal and compliance coverage remains green.
- Isolated browser workflow passed preparation, source summary, manager submission, chair return, no-JavaScript addition to a saved action list, resubmission and named-chair approval. Exactly two follow-ups were issued; two reminder command runs produced one notice each. A follow-up owner submitted actual results and a client approver accepted them, while the management-review hash stayed unchanged. Private/no-store export, anonymous export redirect, draft validation recovery, desktop/mobile layouts with and without JavaScript, and zero console errors were checked. Formatting, compiled Blade/PHP syntax, new JavaScript syntax, routes and whitespace checks passed. Identity-checked temporary server processes20868/21232 were stopped; main8000 public/health/staff/client login returned200. Private fixture data/logs/backups remain ignored; no push or deployment was performed.

- Audit/improvement final complete SQLite and isolated MariaDB suites: **269 tests, 2,869 assertions each**, passed sequentially after both review fixes. The audit feature adds 23 scenarios/221 assertions covering the report/action cycle, independent decisions, stale forms/replays, tenant/role/archived boundaries, cancellation/replanning, returned-observation correction, >100-person lookup reachability, dates, private exports, filtering, escaped rendering and navigation. Existing application suites remain green.
- Isolated browser checks completed the actual three-person audit/action lifecycle, report return/correction/resubmission, reopening and future-date validation recovery. Five checked 390px pages fit without horizontal overflow; no console errors. Snapshot downloads returned200 with private/no-store headers, while anonymous export access redirected to login. The temporary8002 listener is stopped and main8000 public/health/staff/client login pages returned200. Formatting, compiled Blade/PHP syntax, routes and whitespace checks passed. Database backup/migration retained existing records. Production remains pending.

- Recurring-task final complete SQLite and isolated MariaDB suites: **246 tests, 2,648 assertions each**, passed sequentially. The new task suite has **31 tests, 519 assertions**, including owner-only submission, exact approval/replay/access boundaries, recurrence/DST/leap dates, catch-up, evidence supersession, early review/deduplication/opt-outs, calendar failure isolation, legacy deadline recovery and bounded reconciliation queries. Existing website, portal, import, controlled-document, register and evidence tests remain green.
- One fresh independent review completed; material findings were fixed in one pass with observed failing-then-passing regressions. Generated skipped dates retain each period and an audited adjustment, invalid legacy evidence deadlines appear as blocked source-review work, and a bad series cannot roll back unrelated reminders. Owner/proof choice reachability, unavailable-owner handling and invalid zero evidence references were covered as workflow integrity fixes.
- Isolated browser checks passed schedule creation/pause/future edits/resume, explicit reassignment/rescheduling, owner submission, separate client approval/return, cancellation/reopening, form recovery and source-only evidence review. An early submission due June 2027 generated exactly one approver reminder across two command runs. Non-owner approvers had no submission control. Exact owner/release searches and eight 390px task/schedule/dashboard/notification screens passed without horizontal overflow.
- Backed-up additive migrations preserved local record counts. Formatting, Blade compilation/compiled PHP syntax, route registration, Composer validation and all public JavaScript syntax passed. The hourly task command ran locally without external delivery. The synthetic port8002 server was stopped; main public/health/staff/client login pages returned200, and anonymous task access redirected to client login. Production remains pending; no remote push or deployment was performed.

Earlier evidence-phase verification:

- Final evidence-phase complete SQLite and isolated MariaDB suites: **215 tests, 2,129 assertions each**, passed sequentially, including all existing website, portal, foundation, imports, controlled-document and register coverage. The evidence feature has 27 behavioral scenarios covering exact approvals, roles/tenant boundaries, immutability, stale sources/consent/hold forms, malformed uploads, private downloads, expiry and disposal.
- Isolated browser checks passed retention selection, uploads linked to controls/risks/plans, submission/approval/return/withdrawal, metadata-only reuse, replacement artifacts, old-release downloads, quarantine, staff disposal holds and stale consent/hold rejection. Private downloads returned the exact bytes with attachment/no-store headers; anonymous access redirected to login. Long filenames retained permitted suffixes and wrapped at 390px; five checked client screens and the staff retention screen had no horizontal overflow.
- One fresh independent review's material findings were fixed with failing-then-passing regressions. Additional tests cover empty/unsafe/oversized Office XML without ingestion, two revisions sharing one disposed artifact, and preservation of other database namespaces/unclassified files.
- The temporary evidence fixture server on port 8002 was stopped. Main website, health and staff/client login pages returned HTTP 200 on port 8000; the evidence-expiry command ran successfully against the main empty evidence store. Formatting, compiled Blade/PHP syntax, routes, Composer and JavaScript checks passed. Private logs, backups and synthetic fixtures remain ignored.

Earlier register-phase verification:

- Operating-register final full SQLite and isolated MariaDB suites: **188 tests, 1,737 assertions each**, passed sequentially, including the existing website, portal, imports and controlled-document coverage. New register coverage includes 26 tests, permission/source/concurrency failures, risk-owner/authority separation, evidenced residual assessments, full 93-control snapshots and private exports.
- Isolated browser checks passed asset/risk/plan review and approval, implementation recording, separate observed assessment approval, explicit risk acceptance request and authority decision, linked-risk control confirmation, incomplete SoA rejection and a complete synthetic 93-control SoA submission/approval. Private CSV exports included implementation/evidence details and decision/approval dates; anonymous export access redirected to login. All six checked register/SoA screens fit 390px without horizontal overflow.
- The temporary port 8002 fixture server was stopped; the main website, health check and staff/client login pages returned HTTP 200 on port 8000. Real client data was not added.
- PHP formatting, Blade compilation and compiled PHP syntax, module route listing, JavaScript syntax, Composer validation and whitespace checks passed. Private logs, fixture databases and backups remain ignored.

Earlier phase verification retained below:

- Controlled-document focused suite: **27 tests, 204 assertions**, passed, including exact approvals, immutable history, stale/cross-tenant/access failures, no-change reviews, replay/replacement, placeholders, full-length edits, interval/due-date history, recovery and legacy route preservation.
- Final complete SQLite and MariaDB runs: **162 tests, 1,243 assertions each**, passed sequentially, including existing website, portal, engagement-download, foundation and import coverage.
- Isolated browser checks passed eight-document generation, scope edits, named approval, review without change, risk-criteria approval, three-month interval changes, invalid-return recovery and private text/HTML exports. Library/document layouts had no horizontal overflow at 390px.

- Full SQLite regression suite through `php artisan test --compact`: **162 tests, 1,243 assertions**, passed.
- Full MariaDB integration suite through the repeatable script: **162 tests, 1,243 assertions**, passed against the isolated test database. Suites ran sequentially because their fake-storage directory is shared.
- Focused final import suite: **28 tests, 243 assertions**, passed. Failure cases cover hostile paths/links, encryption/expansion, scan quarantine, unsupported formats, unsafe XML, cancelled/revoked work, stale review, empty values, conflicts, replay, retention/holds/orphans and cleanup/dispatch failure.
- Isolated browser checks passed actual database-queued TXT and ZIP upload, source review, draft updates and separate company/activation approvals. A real HTTP submission with 400 suggestions succeeded within PHP's form limit. Import list/report/review had no horizontal overflow at 390px.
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

Broad semantic AI extraction, scanned-PDF OCR, legacy conversion, a larger practitioner-validated template library, evidence connectors and ongoing control automation remain later compliance-platform work. Local document/ZIP assistance, controlled preparation documents, operating registers/SoA and evidence uploads are implemented; authoritative baselines and releases require explicit client approval. Real-client corpus/template/control mapping validation, contractual retention choices, production scanner provisioning, backup/provider disposal and the complete client-exit workflow remain pilot/release work.

Production hosting/domain/HTTPS, external mail delivery, malware scanner deployment, operational backups and restore drills, production monitoring and real-client acceptance testing remain future release work. No production deployment or remote Git push was performed.
