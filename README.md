# Achieve GRC Consultants

Laravel 12, PHP 8.2+, Blade and MySQL/MariaDB application combining the public website, staff operations portal and client delivery portal. CSS and vanilla JavaScript are served directly from public/assets; no frontend build is required.

## Product and content

The public site has five main pages: Home, Frameworks, Services, About Us and Contact, plus service/framework detail pages. Case Studies and Insights are intentionally unavailable.

Administrators edit landing copy, trust statements, gateway introductions, PDCA descriptions, calls to action, services, standards, header/footer settings and general page content. Blade owns the approved layout. The catalogue in services, frameworks and framework_service supplies detail/overview pages and public, staff and client intake forms. The homepage stays introductory. Unpublishing a catalogue entry removes it from new choices while historical requests and engagements retain their recorded labels.

Staff manage enquiries, clients, contacts, engagements, milestones, deliverables, private document versions, conversations, reporting, team access, audit logs and email delivery records. Client accounts use a separate authentication guard and can access only their organisation.

## Compliance foundation

Administrators authorise ISO 27001 access from `/admin/compliance` and each client's module screen. This catalogue is separate from public standards, services and engagement labels. Administrators explicitly assign consultants to clients; existing consultant names do not automatically grant access. Consultants can still triage unlinked enquiries and are assigned clients they create.

Clients maintain shared business information at `/portal/company`. Active members can prepare drafts; an account owner approves a revision containing the legal name, services, sites and named management roles. Approved revisions remain preserved when later drafts are edited.

At `/portal/modules`, clients can request access and open authorised modules. Account owners assign programme managers, contributors, approvers or viewers to existing users in their organisation. Managers/contributors prepare the ISO 27001 context and scope, submit the saved draft against the company revision they reviewed, and an owner or named approver approves or returns it for changes. Base read-only users cannot gain write access through programme roles. Suspended and archived modules retain readable baselines; blocked access is hidden from clients. Access changes and approvals are audited, and stale forms are rejected.

Activation records a declared setup baseline. Local document imports, controlled document generation and operating registers/SoA build on that baseline as described below. Evidence connectors and broader readiness automation remain later phases.

## Local setup on Windows

### Recurring tasks and local review reminders

Open **ISO 27001 → Compliance tasks → Recurring schedules**. Set an activity, instructions, active client owner, first due date, timezone, cadence (once/days/weeks/calendar months/years), interval and reminder lead. Calendar recurrence stays anchored: a January31 monthly schedule issues February28 and March31 rather than drifting. Dates are due at the end of the displayed local day; UTC cutoffs handle DST. Missed periods remain outstanding. Issuance looks ahead at least30days (or the longer configured reminder lead), always issues the first period and processes at most100 periods per schedule per run without skipping the remainder.

Schedule edits affect future issuance only. Cadence/anchor/timezone are fixed per series: pause the old series and create another to change them. Pause stops new periods; existing tasks still need completion or explicit cancellation. Version-checked reassignment/rescheduling, cancellation and approver reopening retain before/after history. Owners submit actual results, performed dates and operating evidence references; programme approvers approve or return the exact completion. An optional uploaded evidence reference must remain its current approved, available release. Completing an activity does not approve evidence/documents, implement controls, lower risk or accept exposure.

Current approved evidence releases receive a separate source-bound review task using their named owner and review due date. These reminders use the evidence application's date timezone (UTC in this installation), with a seven-day lead. Follow the evidence library's revision/review/approval flow to change the baseline; task actions cannot renew it. Replaced or withdrawn releases supersede prior review tasks without marking them completed. Source changes are reflected immediately in task counts/views and recorded by reconciliation.

The hourly `php artisan compliance:run-tasks` command issues/reconciles tasks and creates targeted in-app notifications only. It never invokes email or external delivery, including when a user's email preference is enabled. Owners receive daily deduplicated upcoming/due/overdue notices; submitted work directs review reminders to current programme approvers. Portal notification opt-outs are respected. Inactive/viewer owners are flagged without being notified, while their obligations remain visible. Suspended/blocked/archived programmes and archived clients produce no new issuance or reminders. Module-revoked notices are hidden from inbox, counts and dashboard; legacy engagement notices remain available.

Only the named owner can submit an issued task; an approver can explicitly reassign it before taking ownership. Pending completion reviews notify approvers on the next scheduled run even when the due-date reminder window has not started. Owner and supporting-release searches accept exact IDs (`#ID`) as well as names/titles, including records beyond the first 100 matches.

New task anchors/rescheduled dates and evidence review dates must fall within the supported calendar (through 9998-12-31). Generated periods on skipped civil dates roll forward to the next existing local date, retaining each original period and an audited adjustment. A broken legacy series records a generation warning with its cursor preserved while unrelated work continues; the command returns failure for operator attention. Unsupported legacy evidence deadlines create a blocked review task requiring correction through source evidence approval. Inactive owners require explicit reassignment; evidence task owners change through the source evidence workflow.

The portal dashboard shows outstanding/overdue operating work separately from engagement progress. The task list supports overdue, review, completed, assigned-to-me and history views. Processing remains local and requires the existing local scheduler; production commissioning remains deferred.

### Local evidence uploads and client review

Open **ISO 27001 → Evidence library**, or follow the evidence section on a control, risk or treatment plan. An administrator first selects documented evidence retention under **Client → Compliance → Evidence file retention**. Upload one private PDF, DOCX, XLSX, CSV, text, PNG or JPEG artifact per revision (up to the configured document limit, currently 10 MB). ZIP intake remains in the existing document-import workflow. Evidence files are stored locally without document-text extraction, external AI or cloud storage. Office package metadata is checked locally with bounded reads and no filesystem unpacking; empty, unsafe or oversized metadata is rejected before ingestion.

Provide an accountable owner, activity, scope/system, source, operating period, observed date, collection frequency, review due date and assessment notes. Link one or more current control decisions or exact approved risk/treatment releases. Managers/contributors prepare and submit; account owners and delegated programme approvers review the exact saved file and metadata, approve or return it. Approval confirms the client's suitability review; it does not automatically implement a control, record plan execution, lower risk or accept exposure.

Each amendment creates an immutable numbered revision with named decisions and an access/change log. A replacement preserves earlier files and approvals; metadata-only revisions reuse the exact artifact and original disposal date. Clients can withdraw an approved release with a reason. Linked screens distinguish current approved evidence from draft/historical associations. Changed sources/links, inactive owners, expired review dates, unavailable or disposed artifacts require reassessment.

Detected file type must match the permitted extension. Local malware scanning reuses `DOCUMENT_SCANNER_PATH`; failed/error scans remain quarantined. When scanning is optional in local/testing only, scanner-unavailable files are explicitly labelled and can be reviewed. This does not mean they passed an antivirus scan. Required scanning (`DOCUMENT_REQUIRE_MALWARE_SCAN=true`) blocks unscanned files, including earlier uploads. Downloads are authenticated, attachment-only, private/no-store and checked against the recorded SHA-256.

Run `php artisan compliance:expire-evidence` through the hourly scheduler to dispose expired artifacts while retaining revision/decision metadata. Staff administrators can hold/release item disposal with a reason. Forms reject changed new-file retention terms and stale requests to release a newer hold. Retention changes affect future files only. Cleanup retries failed deletes and removes only unreferenced private artifacts older than 24 hours within the current database's storage namespace; referenced files and item holds are preserved. Namespaces derive from the database locator, so moving/cloning a database requires controlled storage ownership reconciliation. Legacy/unclassified files are preserved rather than adopted or deleted automatically. Backup retention/provider disposal and real-client retention selection remain production commissioning work.

### Assets, risks, treatments and Statement of Applicability

Open **ISO 27001 → Asset and risk registers** or **Statement of Applicability**. Assets, risks, treatment plans and post-treatment observations are separate records with accountable client owners, immutable revisions, exact source/dependency links, named approvals and change history. A new draft preserves the earlier approved release. Managers/contributors prepare and submit; programme approvers/account owners review assets, risks and observations. The named risk owner separately authorises treatment plans.

First approve the current risk methodology document, then explicitly confirm its operational 5x5 scoring bands, review period and named acceptance authority. Free-text document generation settings are provenance; the platform does not silently treat them as executable criteria. Ratings must be 1–5; the server calculates likelihood × maximum confidentiality/integrity/availability impact under the pinned criteria. New approved criteria, scope or linked assets require reassessment before dependent approvals.

Risks distinguish inherent/current assessments. Treatment plans contain target estimates, actions, necessary controls, resources, ownership and due dates. Approval does not mark work implemented or reduce observed scores. Record actual treatment execution with dated evidence references; only then prepare a separate post-treatment observation for client approval. Evidence references are client-declared locators and assessment notes; automated evidence collection and attachment workflows are later work.

Risk acceptance requires an explicit named risk-owner request with rationale, chosen assessment and expiry, followed by a separate decision by the confirmed acceptance authority. Requests alone are not effective acceptance. Revoked, expired or source-stale decisions are visibly ineffective, and individual risk acceptance is separate from methodology, treatment and SoA approval.

Initialise the SoA to create 93 undecided Annex A reference IDs and original Achieve review prompts, with support for extra necessary controls. Both inclusion and exclusion require justification, business/obligation basis and scope; included controls require ownership and implementation/evidence arrangements. Declared implementation is independent of applicability and requires dated evidence when marked implemented. Approved treatment necessities cannot be silently excluded. Each saved control decision is individually confirmed by an authorised client against its exact hash and scope sources. All reference/custom controls must be confirmed before submitting and approving a complete immutable SoA snapshot. These decisions cannot exclude management-system responsibilities in clauses 4–10.

Private CSV exports distinguish latest drafts, approved record releases and exact SoA snapshots; spreadsheet formulas are escaped. Legacy engagement document URLs remain intact. The catalogue contains original review questions, not reproduced normative ISO text; practitioner mapping/real-client validation and operating-effectiveness assessment remain necessary release work.

Forms pin the exact approved dependency releases shown to the client and reject unseen replacements or stale operational-criteria submissions. Approved parent-risk bindings cannot be reassigned through a new draft. Frozen SoA views and exports flag changed scope/dependencies or expired evidence while preserving historical decisions. CSV snapshots include implementation arrangements, evidence requirements, review dates and named approval dates. Reference and owner searches bound large choice lists; per-control confirmation status and named authority decisions are visible in the workspace.

### Controlled ISO 27001 documents

Open **ISO 27001 → Controlled document library**. Generate a selected pack of eight original Achieve preparation templates: scope, information security/access/supplier policies, document control, incident response, backup/recovery and risk assessment/treatment methodology. Generation stays local and reads the current approved company and matching activation snapshots. Draft profiles, context edits and import suggestions are excluded. This is a preparation pack for client/practitioner review, not a complete implemented ISMS or a certification result.

The form requires a document owner and review interval. Topic documents require client-declared access/supplier review periods, incident contact, backup schedule/retention and recovery objectives. The risk method uses a five-level likelihood × highest confidentiality/integrity/availability impact score; clients explicitly select band boundaries, review timing and acceptance authority. Method approval does not execute individual risk acceptance, reduce observed residual risk or create operating evidence. No operational durations or recovery targets are invented.

Managers/contributors and account owners generate/edit/submit. Account owners or delegated programme approvers approve exact saved revisions or return them for changes. Approval requires confirmation of authority; risk methodology adds an explicit criteria confirmation. Saved content revisions and named approvals are immutable. A new edit preserves the prior approved release; regeneration requires version checks and replacement consent and retains customised history. Unchanged output creates no content revision. Approved source/template changes mark documents for reassessment and block approval/review without change until refreshed from current baselines.

Version history shows exact text and source/template/settings provenance. Each revision has an authoritative review interval, shown in its editor, approval and export; its standard review-interval line must match. Change logs record reasons, named actors, additions/removals (including repeated lines), mixed reordering, submissions, returns, approvals and real reviews without change. Every approval/review records its resulting due date, preserving earlier scheduling decisions. A no-change review updates its due date without fabricating another revision. Windows line endings are normalised before hashing. The same 200,000-character cap applies to generation and editing. Consumed unknown source fields and labelled draft placeholders block publication.

HTML is escaped; private text/printable-HTML downloads identify exact revision, approval and reassessment state. Suspended/archived access is read-only and security-blocked modules are hidden. Writes reload and lock the actor before checking permissions. Controlled-document route names use a separate prefix so legacy engagement download URLs remain unchanged. The controlled-document store does not replace legacy engagement file versions.

### Local existing-document assistance

From an authorised ISO 27001 workspace, choose **Import existing documents**. An administrator first selects documented original-source and extracted-material retention periods on the client's Compliance screen. Upload consent is required. Periods apply prospectively; each batch shows its actual disposal dates. Administrators can place/release disposal holds with an audited reason.

Uploads use a separate private intake store and the **database / imports** queue, even when the legacy application's queue default is synchronous. Its database connection must match the application's connection so uploads and queue insertion commit together. Upload forms carry a replay key; deliberately importing another pack requires a fresh form. Start a worker alongside the web server:

~~~powershell
.\scripts\start-import-worker.ps1
~~~

Enable PHP's `zip`, `dom` and `fileinfo` extensions. Set `IMPORT_PDFTOTEXT_PATH` to a local Poppler `pdftotext` executable (the Windows default is the Git installation's copy). Optional `IMPORT_TESSERACT_PATH` enables English image OCR. No external AI or document service is called. PDF scans require a text/OCR export; unavailable tools and unreadable files appear in the report. DOCX/XLSX XML, CSV and UTF-8 TXT are parsed locally; macro/legacy formats, embedded Office content, encrypted files and nested ZIPs need conversion. Extraction recognises explicit labels, adjacent headings and tables; it does not interpret arbitrary prose or infer reporting hierarchies. It proposes named management only when a name is explicitly supplied.

Inspect the file report, source excerpts and current drafts. Account owners accept/edit/reject every suggestion, choosing one value per conflicting field. Confirmation updates only selected draft fields and records the named reviewer and decision hashes. Accepting both management name and title also adds that named role to the company draft, as disclosed in the form. Blank accepted values are rejected. Company baseline approval and ISO activation approval remain separate explicit steps. Managers/contributors can upload; viewers cannot write. Cancel removes unaccepted intake material unless held; failed or stalled work can be retried while originals are retained. A stalled worker exposes retry after three minutes; a cancelled or replaced attempt cannot publish. Replayed jobs do not duplicate suggestions. Retry checks cleanup before requeuing and is blocked by disposal holds. Expiry reconciles the entire batch directory, including interrupted attempt files. A blocked archive member quarantines the parent archive download while safe document proposals remain available; unsupported members cannot be downloaded individually.

Schedule `php artisan schedule:run` every minute to execute hourly `compliance:expire-imports`, or run that command directly in development. Disposal removes original uploads/archive members and extracted working text/candidates on their respective due dates; approved company/activation records remain separate. Holds pause disposal. This does not implement provider deletion, backup expiry or the platform-wide client-exit workflow; those remain production retention work. Configure real-client contractual periods, scanner enforcement and operational scheduling before pilot ingestion. Development does not silently provision a retention policy for real clients.

Intake limits are in `config/imports.php`: 10 uploads / 20 MB combined, 100 archive members, 10 MB per member, 50 MB expanded, 100:1 expansion, 100 PDF pages, 1 MB per-source text/Office XML part, 2 MB total extracted text, 10,000 units and 400 suggestions. The review limit fits PHP's standard 1,000-input limit; a 400-suggestion browser submission was verified. Parser time/output and the overall job budget are bounded. Configure the web server/PHP upload and request limits to match the intended intake limit (`upload_max_filesize=20M`, `post_max_size=21M`); smaller server limits still apply. Existing engagement upload rules are unchanged.

The current workstation uses C:/xampp85, MariaDB on port 3306 and this checkout on E:. The scripts locate PHP on PATH, then try C:/xampp85/php/php.exe and C:/xampp/php/php.exe. They resolve project paths from their own location.

Enable PHP's intl, pdo_mysql, pdo_sqlite and fileinfo extensions. Composer's check-platform-reqs command checks the remaining package requirements.

1. Install Composer dependencies with composer install.
2. Copy .env.example to .env if needed. Set DB_PASSWORD, ADMIN_EMAIL and ADMIN_PASSWORD to your own local values. Keep APP_ENV=local, MAIL_MAILER=log and APP_URL=http://127.0.0.1:8000.
3. Start the site from the repository directory:

~~~powershell
.\scripts\start-local.ps1 -Setup
~~~

The setup starts the installed XAMPP MariaDB server if port 3306 is unavailable, creates this application's databases/account, generates a missing app key, migrates and safely seeds, then serves the site. It does not stop other database instances. If the local MySQL root account has a password, supply it through LOCAL_MYSQL_ROOT_PASSWORD for provisioning.

Once initialized, start without setup:

~~~powershell
.\scripts\start-local.ps1
~~~

Open:
- Website: http://127.0.0.1:8000
- Staff login: http://127.0.0.1:8000/admin/login
- Client login: http://127.0.0.1:8000/portal/login

The staff account is initialized from .env. Existing accounts and passwords are never reset by reseeding; use the application's account-management workflow for changes. Client access is provisioned from a client profile.

## Seeder safety and demo data

Normal seeding creates missing default pages and the initial administrator. It preserves edited content, custom pages, archived records, existing credentials, clients and request history. Newly created pages receive the current public design content even when migrations ran before seeding.

Demo clients/requests are disabled by default. To explicitly initialize sample operations records, set SEED_DEMO_DATA=true locally and run php artisan db:seed. The separate ClientPortalDemoSeeder and WebsiteDemoContentSeeder are optional local/testing utilities. Repeated demo seeding preserves edited accounts and content, and the explicit demo seeders refuse non-development environments.

Do not use migrate:fresh on the application database. It deletes existing data. PHPUnit's MariaDB configuration uses only archive_laravel_testing, with a test bootstrap guard rejecting the application database.

## Internal audits and corrective actions

Open **Client portal → Modules → ISO 27001 → Internal audits** or **Findings and corrective actions**.

1. Plan scope, criteria, date and competent/objective auditor. The auditor and audited process owner must be different active people. Use independent name/#ID searches to find each person.
2. The named auditor or programme editor records observed findings before report submission. The auditor submits actual date, samples, results, limitations and evidence references. A client approver accepts or returns the exact report. Planned/returned observations can be corrected with history; accepted reports remain immutable.
3. Named finding owners submit corrections, cause analysis, actual corrective actions, completion dates and operating references. A **different authorised client approver** records the effectiveness method and actual result. Effective closes; ineffective returns to open. Reopening, reassignment and rescheduling preserve history. Audit acceptance alone never closes findings.
4. Download a private JSON snapshot from an audit to retain its report, current findings and decision history at the export timestamp. The export reports approval/action states separately and is not a certification pack. Uploaded supporting files remain in the existing Evidence library; these workflows record their references.

Standalone findings support other explicit sources. Source audit reports must be accepted before their corrective-action completion can be submitted. Planned audits can be revised; only unperformed audits without reports/findings can be cancelled. Suspended programmes remain read-only, blocked grants deny access, and archived clients cannot write. Production setup remains pending.

## Management reviews

Open **Client portal → Modules → ISO 27001 → Management reviews**.

1. Plan the review period, meeting date/timezone and named chair. Record the chair's actual business responsibility and management mandate. Chair candidates need client approval rights, which can be delegated through programme roles.
2. Inspect the captured current-position summary and source links. Counts and up to100references per area reflect capture time, with explicit truncation; they do not reconstruct the past review period or establish effectiveness. Add the client analysis for prior actions, context/needs, feedback, performance/objectives, audits/findings, risks/treatments, improvement/resource needs and actual meeting decisions. Missing measurements must be recorded explicitly.
3. Save partial drafts as needed, then submit the exact saved record. Approval requires actual meeting details, chair attendance and complete proposed actions or an explicit no-action reason. Only the named eligible chair can approve with confirmation of the recorded mandate and actual meeting. Approvers can return for corrections. Source company/scope changes require an explicit draft refresh and review.
4. Approval issues owned follow-ups into **Compliance tasks**, including original resource decisions, due dates/timezone and reminder leads. Existing local reminders and owner/client completion review apply. Later task changes leave the approved meeting record intact. Private JSON exports include the saved review and current follow-up/history separately.

Up to25actions are supported. Save before using people search. Without JavaScript, up to three blank rows are appended after each draft save until the limit; clear unused rows to remove them. Approved reviews remain immutable; only unperformed draft plans can be cancelled. The additional operating workflows and combined auditor packs are described below.

## Objectives and performance measurements

Open **Client portal → Modules → ISO 27001 → Objectives and measurements**.

1. Define an accountable owner, scope/purpose, measurement method/data source, unit, target and collection deadline cadence/timezone. Supported criteria are inclusive **at least**, **at most** and **between**, with plain signed decimals up to9whole/6fractional digits. Approve the exact saved method/target before measurement obligations are issued.
2. The existing hourly `compliance:run-tasks` command creates anchored measurement obligations and uses the existing local in-app reminders. Missed runs retain outstanding work; catch-up is bounded100periods/series/run. Cadence sets submission deadlines, while each actual observation separately records coverage dates and limitations. Pause stops future issuance; retirement preserves issued obligations/history. Published methods/targets stay immutable: approve a new objective for changed criteria and explicitly pause/retire the prior series.
3. Only the assigned period owner submits actual value, coverage, observation date, interpretation and supporting reference. An optional uploaded evidence release ID must still be currently approved/available at result approval. Client approvers review exact numbered submissions, return for correction or withdraw a reviewed result. Missing/unreviewed/withdrawn values are not zero or achieved. Open source obligations can be explicitly reassigned to active owners without changing the frozen target or due date.
4. A missed target requires a named follow-up owner, due date and action. Result approval completes the measurement obligation and issues the ordinary follow-up atomically; execution of that follow-up does not rewrite the measured outcome. Withdrawal reopens measurement work and preserves earlier follow-ups for explicit review. Ordinary task completion cannot substitute for source measurement review. Only unperformed obligations can be cancelled without a result.
5. New/refreshed management-review packs capture currently reviewed actual values, criteria, outcomes and coverage references. Older packs remain unchanged. Objective exports identify coverage limits (latest100periods/results, up to200related tasks and500history events); use the live paginated views for records outside that export. These results do not imply company-wide compliance, certification or verified control effectiveness.

## Suppliers and actual reviews

Open **Client portal → Modules → ISO 27001 → Suppliers and reviews**.

1. Prepare the supplier/service scope, owner, information access, dependencies, criticality and basis, contract references, agreed requirements and review method. Select the first due date, cadence, timezone and reminder lead with a frequency rationale. Submit and approve the exact numbered profile. This approves recorded facts and the review plan; an actual assessment is still outstanding.
2. The existing hourly `compliance:run-tasks` command issues anchored obligations (up to100 per profile/run) and local in-app reminders. Only the named reviewer submits actual reviewed date, scope, requirements/performance/changes/assurance assessments, evidence references, limitations and recommendation. Optional uploaded evidence must remain current, approved and available at client approval. An approver records an explicit handling decision and its basis.
3. Recommendations of needs action, unacceptable or insufficient information require an owner, due date and action. Approval completes only the source assessment obligation and issues the follow-up atomically. Complete follow-ups through the existing task workflow; their execution preserves the original assessment and decision. Ordinary task completion cannot replace supplier assessment. Returns, withdrawal and reassignment retain history; only unperformed obligations can be cancelled.
4. Draft profile changes preserve operative approved facts. Approving a revised profile starts its explicitly dated series and supersedes prior pending obligations without calling them completed. Earlier approved assessments remain historical and do not satisfy the new profile. Pause/retirement stops future issuance, retaining existing work. Recorded decisions do not suspend external services, implement controls or accept risk.
5. New/refreshed management-review packs capture bounded current approved profiles and actual approved source-matching assessments. Older packs stay unchanged. Private JSON downloads include the operative approved profile separately from the latest100 revisions,100 periods,100 assessments,200 related tasks and500 selected-source events, with totals and limits. Use paginated live screens for further history.

## Access reviews and assignment decisions

Open **Client portal → Modules → ISO 27001 → Access reviews**.

1. Define a resource/system scope, included access types, authoritative assignment source, review method, accountable reviewer and risk-based review dates/frequency. Select an active client approver as the named business authority and record their actual responsibility/delegation. Scope approval prepares review obligations; it does not establish that access is appropriate.
2. The existing hourly `compliance:run-tasks` command issues anchored obligations and local reminders. Only the named reviewer prepares drafts or submits actual observations. Save partial work and use **Add assignment row and save draft** without JavaScript. Record identifiers and source references without passwords, tokens or secret keys. Up to50account-entitlement rows and256KiB of encoded review content are supported; narrow larger complete scopes or record a sample/incomplete review with an owned coverage action.
3. Record actual review/population dates, known total (blank if unknown), complete/sample/incomplete coverage, evidence, limitations and conclusion. Counts concern account-entitlement assignments, rather than distinct people. Complete coverage requires a known total matching all reviewed rows. A zero population requires an explicit empty-list basis. Unknown populations must be incomplete. Duplicate assignments are rejected. Each actual row records identity/account/type/entitlement, business need, retain/remove/change/investigate decision and rationale.
4. Remove/change/investigate decisions require owned, dated actions. Sampled/incomplete coverage also requires an owned action to finish the unreviewed population. The named authority reviews the exact saved submission and confirms their mandate; other approvers may return it for correction. Approval completes the review obligation and issues unique assignment/coverage tasks atomically. Technical changes and verification are performed outside this review workflow and reported through ordinary task completion; no live accounts or portal memberships are changed automatically.
5. Returns, withdrawal, reassignment and revised scopes retain actual submitted history. Draft scope edits preserve the operative approval; revised approval supersedes pending old-scope obligations without completion. Pause/retirement stops new issuance and preserves issued work. Withdrawal never silently cancels earlier follow-ups. Private exports include the operative approved scope separately from bounded100revisions/periods/submissions,200tasks and500events, with totals/limits.
6. Management-review packs capture frozen access summaries with coverage/counts, decision counts, authority decisions and exact source IDs/hashes. The shared access-summary budget is64KiB, up to100references per area, with omitted counts and shortened narrative fields disclosed. Full assignments remain in immutable source submissions and their exports; older management packs remain unchanged. Access audit events reference submitted hashes and draft hashes/counts rather than duplicating full bodies; earlier unsent draft bodies are not a revision archive.

## Competence and awareness

Open **Client portal → Modules → ISO 27001 → Competence and awareness**.

1. Record one person's role, responsibilities, competence needs, assessment criteria, planned learning, awareness topics and assessor competence basis. Name an active assessor and client approval authority with an explicit business mandate. Set risk-based assessment dates, cadence and timezone. Approving a requirement plans work; it does not demonstrate competence.
2. Choose no policy acknowledgement with a reason, the named participant's own portal acknowledgement, or externally recorded dated evidence. Portal/external modes pin a current approved information security, access or supplier policy release. Only the named participant can acknowledge in the portal. External evidence cannot predate that release's local approval day; older acknowledgements and other document types can be contextual evidence but cannot satisfy the newer policy acknowledgement.
3. The hourly `compliance:run-tasks` command issues bounded, anchored assessment obligations and local reminders. The named assessor saves partial drafts or records actual activity/assessment dates, participation and its basis, observed competence and awareness separately, evidence and limitations. Attendance or acknowledgement alone never establishes competence. Gaps, unassessed outcomes and partial/non-attendance require an owned, dated follow-up.
4. The named authority reviews the exact saved result, confirms their mandate and records the decision basis. Approval closes the source obligation and issues one gap follow-up when needed. Returns, corrections, withdrawal and assessor reassignment preserve history. A replacement assessor needs a recorded competence basis, which is pinned to their submission. Completing a follow-up preserves the original result; a later demonstrated outcome requires actual reassessment.
5. New requirement or policy approvals supersede pending old-source work immediately. Old acknowledgements remain attached to their exact policy release and do not transfer. Pause/retirement stops future issuance. Each requirement/assessment is bounded to64KiB; histories are paginated. Private JSON exports include the operative approved requirement separately from bounded history. Frozen management inputs retain separate participation, competence, awareness and acknowledgement summaries, with exact source IDs/hashes, omitted counts and a shared64KiB budget/up to100references per area.

## Incidents, operational changes and exceptions

Open the relevant register from **Client portal → Modules → ISO 27001 → Incidents, changes and exceptions**.

1. Save known facts and partial drafts, then submit the exact numbered request. Name an operating owner and eligible business authority with an explicit mandate; exceptions name the risk authority. Source company/scope and optional exact approved risk references are pinned. Save a revised request explicitly when sources change; reassignment cannot silently refresh them.
2. For incidents, record occurrence/discovery times in the selected timezone, actual impact and severity basis, affected assets, triage, response taken, communication decisions and evidence. Explain unknown occurrence time. Triage approval reviews those facts; emergency response can proceed without waiting for portal approval, and triage approval does not close the incident. Actual closure needs response/recovery results, cause analysis and a closure basis.
3. For changes, record scope/impact/risk, test and implementation plans, rollback triggers and the planned date. Prospective approval does not demonstrate implementation. Already performed emergency work uses explicit retrospective review with an actual nonfuture change date and emergency basis; this never establishes prior authorisation. Record actual test/implementation/rollback results separately. Failed/partial outcomes require owned, dated follow-ups.
4. For exceptions, record the exact control/rule, rationale, compensating measures, residual-risk judgement, monitoring and finite start/expiry dates. Permission is ineffective immediately on expiry, changed approved sources, withdrawal or changed authority ID/role/mandate. Owner-only reassignment is possible. A changed risk mandate or renewed period needs a new reviewed exception; reassignment/reopening never renews permission, accepts risk or changes SoA applicability automatically.
5. The named owner saves actual results, dates, evidence, limitations and an owned follow-up or explicit no-action basis. Save before submitting. Only the named authority approves exact actual content with mandate confirmation and decision basis. Approval closes the source obligation and issues unique follow-ups. Completing those tasks preserves the original operating outcome. Returns, reassignment, withdrawal and reopening preserve submitted bodies, decisions and prior tasks; reopening needs a new actual revision.
6. The existing hourly task command sends local reminders; source obligations can only be completed through their operating workflow. Bodies are limited to64KiB with8000characters per narrative. Optional Evidence library revisions are revalidated before approval. Private no-store JSON pins operative request/closure bodies and their approving decisions separately from bounded histories. Frozen management summaries disclose shortened narratives, omitted references and a shared64KiB/up to100references limit. These are current-position summaries, not historical reconstruction, live technical verification or a certification score.

The platform records communication decisions and evidence references; it does not deliver external incident notifications, operate systems or invent legal notification deadlines.

## Combined auditor packs

Open **Client portal → Modules → ISO 27001 → Combined auditor packs**.

1. Choose the audience, confidentiality, activity period, sections and optional exact source IDs. Name an eligible client release authority and record their actual mandate. Capture freezes approved company/scope, the available approved SoA, selected approved risk/treatment and document releases, period evidence and actual review records, and current open actions. Referenced older approved policies/methods are included separately. No consultant-only notes, conversations or unrelated tenant records are included.
2. Read the complete frozen capture and disclosed omissions before submitting. Company/scope/SoA/current policies and open actions describe capture time; actual activity uses each source's recorded local dates. Evidence and management-review intervals overlap the selected period. Historical assessment definitions are labelled as the releases used for those results, with separate operative/source-current flags. Register approval, owner-reported treatment execution, approved residual assessments and risk acceptance/expiry/revocation are distinct. Future periods can include reviewed planned changes and finite exceptions; their approval does not establish execution.
3. Source changes before submission/approval require an explicit new numbered capture. Only the named current authority can approve the exact release with mandate and limitations confirmations and a decision basis. A deliberately limited pack, including one without an approved SoA, can be released only with its gaps disclosed and explicitly confirmed. It is not a completeness, certification or control-effectiveness assertion. New drafts preserve prior approved releases.
4. Staff provision active **Auditor — shared packs only** client accounts through existing client access management. The named release authority grants a specific approved revision to a same-client auditor account with an explicit UTC expiry, at most366days ahead. No invitation or email is sent by the pack screen. Auditors sign in to their shared inbox and can read/download/print only granted releases, their exact authorised attachments, and their own password-security page. They receive no ordinary workspace notifications or module rights. Other client roles retain their normal access.
5. Every request rechecks the exact grant, release, recipient, programme, authority, expiry and withdrawal. Shares never transfer to a newer revision. Revoke one share or withdraw one selected release to stop subsequent portal access immediately. Reader JSON includes the grant scope/UTC expiry and public release decision; private preparation, return and sharing reasons remain internal. Already downloaded copies cannot be recalled and remain subject to the stated confidentiality requirements.
6. Files stay in private retention-controlled storage. Frozen evidence metadata does not guarantee later file availability: expiry, disposal, withdrawal, required scanning and integrity are checked at download. Packs do not create permanent file copies that bypass retention. A section contains at most100items, with eligible/omitted counts; a capture is capped at16MiB and rejects larger content instead of silently shortening it. Risk decision histories and document dependencies also disclose their100item limits. Private preparation exports pin the operative body and its approval separately from bounded100revision/200decision/200share/500event histories; revision histories contain metadata rather than repeated full bodies.

Migration018 cannot be rolled back while auditor-role accounts exist, because older code does not understand their restricted role. An operator must explicitly migrate those accounts before removing pack support. This does not prevent ordinary additive upgrades.

Practitioner review, real-client pilot acceptance, deeper automation and production commissioning remain next-stage work. These local workflows do not establish the completion gates in the original product roadmap. The [pilot acceptance guide](docs/pilot/ACCEPTANCE_GUIDE.md) and [local readiness assessment](docs/pilot/READINESS_ASSESSMENT.md) record the evidence still needed.

## Read-only configuration preflight

Run from the project directory after installing dependencies and configuring the application:

```text
php artisan app:preflight
php artisan app:preflight --profile=production
php artisan app:preflight --profile=production --json
```

If PHP is not on PATH in this XAMPP installation, replace `php` with `C:/xampp85/php/php.exe`. The default `local` profile checks the application key, database connectivity/migration state, resolved private roots and transactional imports queue. The `production` profile additionally checks production/debug mode, HTTPS URL syntax, persistent sessions/cookie flags, effective outbound mail configuration and required scanner-file configuration. It evaluates the current environment; selecting a profile never changes it.

Checks use the bootstrapped configuration, including Laravel's configuration cache, rather than reparsing `.env`. Rebuild cached configuration through the authorised deployment procedure when commissioning changes; the diagnostic never clears it. For cache-backed sessions, inspect `SESSION_STORE`/`SESSION_CONNECTION` and the selected cache-store definition. Mail URL and per-mailer sender settings can override their global counterparts.

Exit `0` means automatic configuration checks passed; `1` means at least one failed; `2` means an invalid profile and no probes. **A zero exit is not production approval.** Eight manual evidence gates always remain `not_verified`: hosting/storage, worker/scheduler operation, real mail delivery, scanner operation, backup/restore, retention/client exit, practitioner mapping and measured pilot outcomes. No readiness score, certification or automatic release permission is produced.

`--json` emits only a version 1 report with `scope=configuration_only`, the selected profile, verdict, stable check IDs/status/messages/next actions, pending-migration count and separate pass/fail/manual totals. It includes no configuration values, credentials, hostnames, addresses, private paths, tenant bodies or driver exception details. An invalid-profile JSON response contains only `format_version` and `error=invalid_profile`. Treat operator evidence according to the organisation's record-handling requirements.

The command makes read-only application database/schema queries and local filesystem metadata checks. It does not migrate/seed, dispatch work, create files/cache entries, send mail, invoke scanners, start services or probe other providers. It does not instantiate remote storage or cache adapters. Session checks inspect the effective cache-store override and Redis compatibility; mail checks follow effective URL/legacy/composite and root-sender precedence. Stream/UNC locators and unknown session/mail adapters fail closed and need an explicitly reviewed extension. Path/readability checks do not establish actual upload permissions, web-server aliases, TLS, scanner suitability or operational supervision. Follow the [operations guide](PRODUCTION_OPERATIONS_GUIDE.md) and [pilot acceptance guide](docs/pilot/ACCEPTANCE_GUIDE.md) for the actual evidence.

## Verification

~~~powershell
.\scripts\test-local.ps1
.\scripts\test-local.ps1 -MySql
~~~

Or, with PHP on PATH:

~~~text
php artisan test
php vendor/phpunit/phpunit/phpunit --configuration phpunit.mysql.xml
php artisan view:cache
php vendor/laravel/pint/builds/pint --test
~~~

The first suite uses in-memory SQLite. The second tests actual MariaDB migrations and workflows against the isolated integration database, including a separate-process row-lock regression that SQLite explicitly skips. Both use synthetic records, isolated test storage/namespaces and captured mail. Run them sequentially because their fake-storage folders are shared. The GitHub Actions workflow runs both suites on PHP 8.2 and 8.5 after push; local verification does not imply CI has run remotely.

## Optional XAMPP Apache mapping

The included apache-xampp.conf maps http://localhost/archive-laravel to this checkout's public directory. If using Apache instead of artisan serve, include it from your installed XAMPP Apache conf/httpd.conf:

~~~apache
Include "E:/Archive GRC Consultants/Archive-laravel/apache-xampp.conf"
~~~

Adjust the two project paths in the mapping if relocating the checkout, set APP_URL=http://localhost/archive-laravel, and validate/restart Apache. Keep .env, database files, storage and backups outside the public web root.

start-tunnel.ps1 is an optional development sharing helper. It uses the current checkout and manages only the tunnel process it starts. It is not needed for ordinary local development.

## Mail, documents and production

Local email uses MAIL_MAILER=log. Enquiries and invitations are recorded rather than delivered to external inboxes. ADMIN_NOTIFICATION_EMAIL falls back to ADMIN_EMAIL.

Documents remain on the private disk behind authenticated, scoped preview/download routes. File types, sizes, checksums, versions, visibility and access logs are checked. Local development allows uploads without an external malware scanner; the known antivirus test signature is still quarantined.

Production deployment is intentionally pending. Before release, configure HTTPS hosting, real email transport, DOCUMENT_REQUIRE_MALWARE_SCAN=true and a valid DOCUMENT_SCANNER_PATH, backups, restore verification and operational monitoring. Follow PRODUCTION_OPERATIONS_GUIDE.md.

See PROJECT_CONTEXT.md and DEVELOPMENT_STATUS.md for the project handover and current verification.
