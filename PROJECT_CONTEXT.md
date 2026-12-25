# Project context and status

Initially reviewed 12 December 2026. The initial findings below are retained as history. Follow-up implementation and verification are recorded in DEVELOPMENT_STATUS.md and supersede the initial pending list.

## Latest agreed state

The confirmed name is **Achieve GRC Consultants**. The local runtime, seeder safety, setup paths, test reconciliation and brand corrections have been addressed. The MariaDB development database is available and the website can be started manually on port8000; existing SQLite snapshots were preserved. The current five-page design and all portal modules remain. Production commissioning is deliberately deferred, and remote CI has not yet run. See DEVELOPMENT_STATUS.md for verification evidence and README.md for repeatable commands.

## Purpose and business workflow

The first compliance-platform phase adds a separate standards-module catalogue, administrator grants, explicit consultant assignments, programme roles, shared company drafts with approved revisions, and client-approved ISO 27001 activation. The approved roadmap is in `docs/superpowers/specs/2026-12-12-iso27001-platform-design.md`; the Phase 1 implementation and checks are recorded in `docs/superpowers/plans/2026-12-12-iso27001-foundation.md`. Existing marketing and delivery workflows remain available. Subsequent implemented phases are described below.

Local existing-document/ZIP assistance was delivered ahead of controlled document generation. It adds private queued intake, safe archive checks, local PDF/Office/text extraction, source-backed suggestions, named owner review into existing drafts, and configurable retention/holds. External AI is disabled by design per the user's instruction. Broad semantic interpretation and scanned-PDF OCR remain future work; missing/unreadable information has a manual path. See `docs/superpowers/plans/2026-12-12-local-document-imports.md` and the latest verification in DEVELOPMENT_STATUS.md.

Controlled preparation documents are now implemented: eight original local templates tailored from approved company/activation snapshots, explicit client parameters, immutable revisions, named client approvals, real reviews without change, due-date history and change logs. These records are separate from legacy engagement file versions. See `docs/superpowers/plans/2026-12-12-controlled-documents.md`.

The operating-register phase adds asset inventory, inherent/current risk assessments, risk-owner-approved treatment plans, implementation evidence references, separately approved observed residual assessments and explicit time-limited risk acceptance by a named authority. Its 5×5 operational criteria require explicit confirmation against the exact approved methodology document. SoA starts with 93 undecided Annex A reference IDs and original review prompts; individual inclusion/exclusion confirmations precede a complete immutable snapshot and separate client approval. Source/dependency changes and expired evidence trigger reassessment. See `docs/superpowers/plans/2026-12-12-operating-registers.md`.

The evidence phase adds private local file uploads with operating-period/scope/owner metadata, exact links to controls and approved risk/treatment releases, immutable revisions, named client submission/approval/return/withdrawal and private integrity-checked downloads. Evidence approval never automatically alters control implementation, risk ratings, execution or acceptance. Staff select retention before ingestion and manage disposal holds; hourly disposal retains decision history. Files are not extracted or sent to an external AI provider. Optional local scanner-unavailable status is explicit; required scanning fails closed. See `docs/superpowers/plans/2026-12-13-evidence.md`.

The recurring-task phase adds anchored, timezone-aware schedules and independently owned/due task periods, owner-only completion submission/client review, explicit reassignment/rescheduling/cancellation/reopening and history. Approved evidence releases generate source-bound review obligations that can only follow evidence approval; replacements/withdrawals supersede earlier tasks without claiming completion. The hourly local task command creates daily deduplicated in-app owner/approver reminders without email or external delivery, including early pending reviews. Overdue tracking is live; revoked module notifications are hidden while legacy notices remain. Generated skipped civil dates retain an audited roll-forward; invalid legacy schedules expose diagnostics without blocking unrelated work, and unsupported legacy evidence deadlines appear as blocked source-review tasks. Exact ID searches supplement bounded name choices. See `docs/superpowers/plans/2026-12-13-recurring-tasks.md`. Connectors, wider operating workflows and real-client practitioner validation remain future work. Preparation/approval does not assert certification or implemented control effectiveness.

The audit/improvement phase adds internal audit plans, named independent auditors, actual sample-based reports, exact client acceptance/return and saved finding sets. Findings have named owners/due dates and require actual correction/cause/action results plus an effectiveness check by a different authorised client approver before closure. Ineffective checks, returns, corrections, reassignment and reopening retain history. Audits can be replanned; cancellation cannot abandon reports or findings. Private timestamped JSON snapshots capture an audit and its current related actions/history. See `docs/superpowers/plans/2026-12-23-audits-corrective-actions.md`.

The management-review phase adds period/date/timezone plans, named chairs with recorded business mandates, dated current-position input packs, manual analysis and actual meeting records. Explicit client review/submission and named-chair approval bind exact packages; approved follow-up decisions create owned tasks using existing reminders/completion. Original decisions remain immutable while task execution changes. Partial drafts, returns, explicit source refresh, no-action justifications, safe cancellation and private review/current-action exports are supported. See `docs/superpowers/plans/2026-12-23-management-reviews.md`.

The objectives/metrics phase adds approved immutable measurement definitions, exact numeric criteria, anchored owned obligations and actual evidence-backed observations. Named owners submit coverage/date/value/limitations; client reviewers approve or return exact numbered results. Missed targets issue owned follow-ups transactionally, while missing/unreviewed/withdrawn results never imply achievement. Ordinary task actions cannot bypass measurement review. Pausing/retiring future issuance, explicit source-period owner changes, cancellation of unperformed periods and result withdrawal retain history. Management-review captures now include actual currently reviewed values/criteria/outcomes without rewriting older packs. See `docs/superpowers/plans/2026-12-23-objectives-metrics.md`.

The supplier phase separates approved versioned service facts and risk-based review plans from actual assessments and named client handling decisions. Draft edits preserve the operative profile; revised approval supersedes prior pending source work without completion. Named reviewers record requirements/performance/changes/assurance, evidence, limitations and recommendations. Non-acceptable recommendations require owned, dated follow-ups issued atomically at approval. Source obligations cannot use ordinary task completion; follow-up execution preserves original decisions. Anchored issuance/reminders, pause/retirement, explicit reassignment, returns/withdrawal, bounded private exports and frozen management-review inputs retain history. The operative approved profile is always included even beyond bounded draft history. See `docs/superpowers/plans/2026-12-24-supplier-reviews.md`.

The access-review phase adds approved recurring resource scopes and named business authorities, partial drafts with server-side row expansion, actual account-entitlement observations and retain/remove/change/investigate decisions. Explicit complete/sample/incomplete coverage, population dates/counts, empty-list justification, evidence and limitations prevent missing assignments from silently becoming retained access. Named-authority approval issues unique owned assignment and coverage actions; ordinary task execution preserves source decisions and does not change or automatically verify live accounts. Exact-version/source guards, source supersession, active reviewer checks and immutable submissions retain history. Forms support50rows/256KiB, and management packs use explicit byte-bounded summaries with hashes/omitted counts rather than full row duplication. Full bodies remain in source records; draft events retain hashes/counts. See `docs/superpowers/plans/2026-12-24-access-reviews.md`.

The competence/awareness phase adds approved person/role requirements, planned learning and anchored assessment obligations. Named assessors record actual activity, participation, observed competence and awareness separately; gaps and unassessed/partial participation require owned follow-ups. Only the named client authority approves exact submitted results. Portal policy acknowledgement belongs to the named participant and exact approved security/access/supplier policy release; external dated evidence is explicit and cannot predate that release. Source changes immediately supersede pending work without rewriting earlier results or acknowledgements. Reassigned assessors need a new competence basis pinned to their submissions. Requirements/results are bounded to64KiB; compact events, paginated history, private exports and frozen byte-bounded management summaries retain source IDs/hashes and limitations. See `docs/superpowers/plans/2026-12-25-competence-awareness.md`.

The incidents/changes/exceptions phase adds separate domain contracts over immutable numbered request/result bodies and decisions. Incident triage approval is distinct from actual closure and never delays emergency response. Change approval is prospective; retrospective emergency reviews explicitly record past actual dates without claiming prior authorisation. Actual tests, implementation, rollback and outcomes remain separate. Exceptions require a named risk mandate, compensating measures and finite dates, becoming ineffective immediately on expiry, changed sources/mandates or withdrawal. Owner reassignment is allowed; changed risk mandates or renewal require a new reviewed exception. Actual named-owner submissions and named-authority decisions close source obligations and issue unique follow-ups without rewriting original outcomes. Source/evidence/people are revalidated; histories are paginated, bodies64KiB, private exports pin operative approvals and frozen management summaries disclose byte/reference limits. See `docs/superpowers/plans/2026-12-26-incidents-changes-exceptions.md`. Current-position summaries are not a past-period reconstruction or certification/control-effectiveness score. No live technical execution, external incident delivery or automatic legal-deadline calculation is included.

The combined auditor-pack phase adds immutable numbered captures of approved company/scope/SoA, selected approved risk/treatment/policies, period evidence and actual operating records, plus current open actions. Exact historical policy/method dependencies and assessment definitions retain provenance; risk acceptance, execution and approved residual observations remain separate. Named-authority release requires explicit review of audience, mandate and disclosed gaps. Missing approved SoA or omitted sections can be explicitly released as a limited pack, never as a certification/completeness claim. Capture/approval reject changed sources; approved bodies remain frozen. Exact grants to active same-client auditor-only accounts require UTC expiry and never transfer between versions. A dedicated reader portal excludes ordinary workspace routes, notifications and people-picker eligibility. Revocation, withdrawal, authority/programme eligibility and retention-controlled attachment checks fail closed on each request. Files are not permanently copied, so old metadata can outlive availability. Migration018 rollback requires explicit migration of auditor-role accounts before older application code can be used. See `docs/superpowers/plans/2026-12-27-auditor-packs.md` and README.md.

Next roadmap work is practitioner/real-client pilot validation and production readiness, followed by appropriately scoped dependency automation and pilot connectors. The product blueprint's content, retention, full operating-cycle and pilot gates are not established merely by local automated tests. External AI remains disabled; production release and deeper automation require their own concrete plans.

Pilot-readiness work is recorded in `docs/pilot/READINESS_ASSESSMENT.md` and `docs/pilot/ACCEPTANCE_GUIDE.md`: read-only inventory, a practitioner review inventory, one linked operating/review/auditor cycle, measurement definitions and unresolved operational/product gates. Following explicit plan approval, `app:preflight` adds local/production configuration profiles, redacted text/JSON, stable check IDs and configuration-only exit status. Its six local/fourteen production checks leave eight manual gates unverified even on success. Database/schema reads and filesystem metadata do not mutate records/configuration, send mail, run scanners or commission services. Effective mail URL/legacy/composite overrides, missing dependencies and resolved path boundaries fail safely. Actual development invocation passes local checks and reports six production configuration failures, preserving all existing record counts and initial services. See `docs/superpowers/plans/2026-12-25-pilot-readiness.md` for verification. No production or practitioner sign-off is inferred; whole-client exit/disposal and restored-data deletion remain product work.

Achieve GRC is a consultancy platform combining a public marketing website, internal operations system, and organisation-scoped client delivery portal. The folder's old name, Archive GRC Consultants, is not the intended business name.

The business workflow is:

Website enquiry or client service request → qualification → client conversion → engagement → milestones and deliverables → private document versions → client communication → completion and ongoing support.

Frameworks describe the standard or obligation being addressed. Services describe the consulting help being provided. An engagement records delivery of that help for one client. These are distinct concepts.

## Current agreed product direction

The latest relevant design conversation is from August 2026 and supersedes older public-page briefs:

- Main public navigation: Home, Frameworks, Services, About Us, Contact.
- Case Studies and Insights are removed from navigation and public access for now. Some legacy code, seed records and tests remain.
- Keep the homepage introductory, company-focused and spacious. Detail belongs on the dedicated pages.
- Hero imagery should blend into the composition. Use the supplied AG logo and the approved navy/gold visual direction.
- Use Plan, Do, Check, Act (PDCA) for the improvement cycle.
- Use useful interactions: framework filters and expansion, service and PDCA tabs, About panels, a guided two-step enquiry form, and mobile navigation.
- Keep layout and interaction logic in code. Administrators manage selected business content through focused editors, rather than rebuilding page layouts.
- Maintain one authoritative services/frameworks catalogue so the website, navigation and intake forms do not contradict each other.
- Keep public-site assets separate from portal assets. An earlier shared-style change unintentionally changed the public UI; the user explicitly required preserving portal functionality while restoring the public design. A later redesign was subsequently approved.

## Architecture

- Laravel 12, PHP 8.2+ requirement, Blade and Eloquent.
- MySQL/MariaDB for normal operation; PHPUnit uses in-memory SQLite.
- Server-rendered monolith; plain CSS and vanilla JavaScript; no required frontend build step.
- Staff session authentication and a separate client guard.
- `routes/web.php` defines the public, admin and client routes. `bootstrap/app.php` registers middleware and the health endpoint.
- `pages` stores page metadata, SEO and structured JSON sections. The active public templates have fixed compositions that consume selected section data.
- `services`, `frameworks`, and `framework_service` hold the canonical catalogue and its many-to-many relationships.
- `site_settings` holds shared branding, navigation, footer and contact details.
- `AppServiceProvider` provides published catalogue records and settings to views.
- The focused admin content navigation is Landing Page, Services, Standards, Header & Footer. General page editor routes remain for compatibility.
- Historic requests and engagements retain recorded service/framework labels even after catalogue records are unpublished.

## Implemented areas

### Public site and content

Five main pages, service/framework detail routes, catalogue-driven choices, editable landing copy and shared settings, enquiry validation and persistence, and administrator notification handling are implemented. The August redesign adds new public assets, imagery, interaction code, content migration and focused tests. `design-qa.md` records previous browser and visual verification with comparison images under `storage/app`.

### Staff operations

Dashboard; request filtering, activities, CSV export and conversion; client records, contacts, status, standards, tags, notes and activity; engagement workspaces; milestones; deliverables; consultant ownership; calculated progress; client-facing summaries and next actions; completion locking and reopening; conversations; portfolio reporting; team roles; audit and email delivery screens.

### Client portal

Administrator-provisioned organisation accounts; one-time temporary credentials; password rotation and activation controls; access history; scoped dashboards and engagement history; visible milestones, deliverables and documents; service requests; conversations; notifications; profile preferences and password management.

### Documents and governance

Private deliverable-linked uploads; immutable file versions; current-version tracking; extension/MIME and size controls; SHA-256 hashes; malware scanning and quarantine support; internal/client visibility; controlled previews and downloads; access logging; role restrictions; throttling and security headers.

The seven-phase roadmap marks all phases implemented. This is a code-delivery status, not proof that production infrastructure, backups, mail delivery or malware scanning have been deployed and tested.

## History and evidence

- June: migrated the earlier IsoPro/MERN concept to Laravel and established the content/request architecture.
- July: XAMPP configuration, premium interactive website work, brand correction, and seven portal phases; later dynamic-content and shared-catalogue work.
- August: focused content administration, catalogue propagation and local database repairs, then the approved five-page public redesign.
- An August chat reported 74 tests and 530 assertions passing before the final public redesign. The final redesign report recorded six selected tests and 63 assertions passing, plus browser/visual QA. These are historical reports, not a fresh full-suite result.
- An earlier chat reported a Phase 6 migration-history mismatch. Later chats reported catalogue migrations applied and local operation restored. The Phase 6 migration now contains schema guards. Do not assume the old mismatch still exists; verify against the actual database.
- The current Git HEAD is `8e784491` from 18 July 2026. Before this handover was added, Git reported 187 status entries: 76 tracked modifications and 127 individual untracked files (directory-collapsed status counts differ). Much of the advanced implementation is outside committed history.

## Initial findings (superseded by development status)

1. **Restore and verify the local runtime.** On this review, `artisan migrate:status` failed because MySQL at `127.0.0.1:3306` refused the connection. No database migrations or repairs were performed. Prior chats identify Delta School on port 3308 as a separate project; preserve that separation.
2. **Correct stale setup paths.** `apache-xampp.conf`, `start-tunnel.ps1` and README setup instructions still reference D:, while this checkout is on E:. The available PHP executable is currently `C:/xampp85/php/php.exe` (PHP 8.5.12), rather than the documented `C:/xampp` setup. The old database and PHP compatibility must be checked before treating this as a working installation.
3. **Reconcile tests with the latest design.** The older feature suite still expects public Case Studies/Insights and earlier homepage content, while `PublicSiteRedesignTest` expects those pages to return 404. A fresh `artisan test --compact` run reported multiple failures, including old homepage copy and service-page headings such as “How the services connect.” The run did not provide a complete final summary during this review, so no exact pass/fail total is claimed. Review all failures rather than assuming they are exclusively stale assertions. There are 73 older feature tests, four redesign tests, and one basic unit test.
4. **Checkpoint the implementation in Git.** Review and capture the accumulated source, migrations, assets and tests. Separate runtime/generated material from source before committing. No commits were made during this review.
5. **Make seeding safe for edited content.** `DatabaseSeeder::seedPages()` deletes pages outside its predefined list and updates existing seeded page content. It also resets the seeded administrator password from environment values and seeds demo portal data. Avoid treating it as an ordinary production update command.
6. **Verify CMS propagation after the redesign.** The canonical catalogue is wired in code, but not every visible phrase is necessarily exposed in the focused admin UI. Recheck the current editing contract across all five pages rather than assuming an earlier 'fully dynamic' claim still applies unchanged.
7. **Resolve brand wording.** Earlier requirements and README say Achieve GRC Consultants; the latest migration, public templates and default settings use Achieve GRC Consulting. Both differ from the obsolete Archive folder name.
8. **Complete production setup.** Local mail uses `MAIL_MAILER=log`; this records messages rather than delivering them. Real mail transport, HTTPS/domain hosting, production configuration, malware scanner, backup jobs, restore drills and release validation still need deployment evidence. The operations guide describes procedures, but `routes/console.php` contains no backup schedule and there is no active CI workflow in the project.

## Useful entry points

- `README.md`: setup and high-level modules.
- `PORTAL_IMPLEMENTATION_ROADMAP.md`: seven implemented portal phases.
- `PRODUCTION_OPERATIONS_GUIDE.md`: deployment, roles, backup, recovery and release procedures.
- `design-qa.md`: historical final redesign QA.
- `PUBLIC_WEBSITE_PAGE_FLOW.md`: older design brief; its Case Studies/Insights scope is superseded.
- `app/Services/DocumentStorageService.php`: document persistence and scanning.
- `app/Services/EmailDeliveryService.php`: logged/sent/failed transport outcomes.
- `tests/Feature/ExampleTest.php`: broad legacy and portal regression coverage.
- `tests/Feature/PublicSiteRedesignTest.php`: latest public-site expectations.

## Review boundaries

This review reads project history, documentation, source, repository state and local runtime status. It does not establish production deployment or real client acceptance. It does not start MySQL, change credentials, run seeders, repair database metadata or publish the application.
