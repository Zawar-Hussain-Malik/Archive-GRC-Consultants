# Access reviews Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Plan recurring access reviews, record actual identity/account-entitlement decisions with explicit population coverage, obtain named business-authority approval and track requested changes through owned tasks.

**Architecture:** AccessReviewScope points to immutable latest/approved AccessScopeRevision definitions. Anchored AccessReviewPeriod obligations hold owner/due snapshots and an incomplete working draft. Immutable numbered AccessReviewSubmission content records actual observations and row decisions. A separate client approval binds the exact submission; unique source tasks and numbered follow-ups use existing task/reminder infrastructure. No account provisioning or permission mutation occurs.

**Tech Stack:** Existing Laravel12/PHP8.2+, Blade/scopedCSS, SQLite/MariaDB; no dependencies, external processing or new frontend stack.

**Spec:** ../specs/2026-12-12-iso27001-platform-design.md sections4/8/12–16; established supplier/objective approval, task and snapshot conventions. User authorised the next access-review slice after supplier reviews.

## Global constraints and design calls

- Preserve website, portals and all existing data. Fresh tenant/programme/actor permissions on writes, private scoped reads/exports, explicit immutable source/decision hashes and event history.
- Scope approval plans work; actual review and actual execution are distinct. Decisions do not change live accounts, grant access, implement controls, accept risk or assert certification. Do not collect passwords, tokens or secret keys.
- Manual source references and account identifiers support human, service, shared, privileged and emergency access. Broader identity connectors and automatic provisioning remain deferred.
- Reuse the versioned supplier approach rather than a generic CRUD register or provider connector: it already distinguishes approved scope from actual work and handles changed sources. Existing approval remains operative while a draft is edited; new approval explicitly restarts its dated series and supersedes pending old-source work, preserving reviewed history.
- Scope fields: resource_name, review_scope, access_types, population_source, review_method, review_basis, owner_user_id; named authority_user_id, authority_role and authority_basis; first_review_due/cadence/interval/timezone/remind_days_before. Authority must be an active client approver. Portal rights alone do not prove business mandate; explicit role/basis are recorded. Only that named authority approves actual results, with confirm_authority and decision_basis. Any eligible approver can return/withdraw history. Changing unavailable authority needs a newly approved scope.
- Scheduling uses existing TaskCalendar/TaskRunner under programme lock: anchored horizon max30/reminder lead, always first, max100periods/revision/run, unique revision+sequence/source task. Pause/retire stops future issuance, retaining obligations. Bounded reconciliation100/run plus immediate SQL/effective-status exclusion prevents obsolete work/reminders. Calendar failure preserves cursor/diagnostic while unrelated work commits.
- Named period owner saves partial drafts and submits actual reviews. Drafts may be incomplete, bounded and shape-validated. Server-side Add assignment row preserves entered work without JavaScript, up to50rows. Empty rows are ignored only when entirely blank; started rows must validate before submission. Return/resubmission appends content; withdrawal reopens current-source work only and never cancels existing follow-ups. Reassign open current periods explicitly. Cancel only work without drafts or actual submissions.
- Actual fields: reviewed_on, population_as_of (both<=today in approved timezone, as_of<=reviewed_on), population_total nullable0–1000000 (assignment count), coverage complete/sample/incomplete, zero_population_basis, scope_reviewed, evidence_reference, limitations and conclusion; optional exact approved available evidence_revision_id. Counts are server-derived. Complete requires a known total equal to reviewed account-entitlement assignments. Zero complete requires an explicit empty-population basis and source reference. Partial/sample or unknown population requires a named dated coverage action; no missing account is silently retained.
- Rows max50 and encoded draft/submission content max256KiB: identity, account_reference, account_type(human/service/shared/privileged/emergency), entitlement, business_need, decision(retain/remove/change/investigate), rationale. Non-retain requires followup_owner_user_id, followup_due_date>=reviewed_on and followup_action. Duplicate normalized account+entitlement pairs fail. Population counts assignments, not distinct people/accounts. Larger complete reviews require narrower scopes; sampled/incomplete results explicitly retain the coverage gap.
- Approval atomically closes only the review obligation and issues one ordinary follow-up per non-retain row, plus coverage action0when partial. Unique(submission_id,access_action_number) and source/version guards prevent duplicate issuance. Each task preserves source row/decision/hash; execution does not rewrite review decisions or imply technical verification.
- Paginated views/history/owner searches, exact #ID reachability beyond100matches (owners and eligible authorities), scalar-safe nested old values. Exports always include the operative approved scope separately from bounded100revisions/periods/submissions,200tasks/500events with totals/limits. New/refreshed management reviews capture at most100current approved scope summaries and100actual approved matching review summaries within a shared64KiB budget, including coverage/counts/decisions, source hashes and omitted counts. Full assignment lists remain in immutable source records; old packs are unchanged and guarded.
- Keep main runtime state (8000off at start, MariaDB3306on), browser writes only in copied local-access-browser.sqlite on temporary8002. Back up main DB before additive015; preserve counts. No seed, push, merge, deployment, external AI/email or real account changes.

## Review focus

- Partial/zero/unknown populations, duplicate assignments and row limits must not fabricate complete review or retained access.
- Named authority, active owner/evidence, malformed nested values, replay and cross-tenant sources must fail without partial decisions/tasks.
- Source replacement must stop obsolete reminders immediately while preserving earlier actual reviews and follow-ups.
- Draft expansion must work without JavaScript and preserve unfinished rows; unsaved forms cannot approve different saved content.
- Long histories and bounded exports/snapshots must retain the operative source, disclose limits and render legacy management packs.

### Task1: Approved scopes and actual access decisions

**Files:** migration015; AccessReviewScope/AccessScopeRevision/AccessReviewPeriod/AccessReviewSubmission; Compliance/AccessReviews/{AccessScopeWorkflow,AccessAssessment,AccessReviewWorkflow}; tests/Feature/AccessReviewsTest.php.

**Interfaces:** AccessScopeWorkflow::create(module,actor,input), action(module,actor,scope,action,input); AccessReviewWorkflow::action(module,actor,scope,period,action,input); AccessAssessment::draft(input), complete(module,profile,input), proof(module,id). All writes use fresh RegisterGuard locks, exact version/source/submission tokens and events.

- [x] Write failing behavior tests and observe missing route failures for scope approval, real population/row decisions, authority, evidence/roles/tenants, malformed input, drafts and atomic follow-ups.
- [x] Implement immutable source/content, partial drafts and validated submission/approval/return/withdraw/reassign/cancel; focused tests pass.

### Task2: Recurrence, follow-ups and captured inputs

**Files:** AccessReviewRunner/AccessReviewSnapshot; ComplianceTask/TaskRunner/TaskWorkflow and task view; ReviewInputs and guarded access input partial.

**Interfaces:** AccessReviewRunner::runModule(module):bool under programme lock; unique source period task and submission+action-number follow-ups. Snapshot keys access_scopes/access_reviews include bounded actual approved source-matching values.

- [x] Exercise bounded/anchored issuance, pause/retire, failure isolation, immediate supersession, reminder deduplication, ordinary task bypass prevention and frozen/legacy snapshots.
- [x] Integrate existing scheduler, task source links and management capture; preserve all earlier types.

### Task3: Portal, final verification and handoff

**Files:** AccessReviewsController; routes; portal/access-reviews views/scopedCSS; module navigation; README/PROJECT_CONTEXT/DEVELOPMENT_STATUS.

- [x] Build paginated scoped screens, exact searches, working draft row expansion without JavaScript, actual coverage/row decisions, named approval and private exports.
- [x] One final independent read-only review required by executing-plans; material fixes reproduced RED→GREEN.
- [x] Full SQLite then isolated MariaDB suites sequentially; Pint, PHP/Blade, routes and whitespace checks pass.
- [x] Synthetic browser cycle: scope approval, partial draft/add rows, actual remove/investigate with coverage gap, return/correction, named authority approval, tasks/reminders/completion, source replacement, management capture, invalid recovery, private/anonymous export and390px layouts.
- [x] Back up main database, apply only015 and preserve counts; stop only verified fixture server. Update handoff, commit local branch and preserve manual runtime state.

## Execution ledger

Base b370a0a9; initial tree clean; feature/iso27001-access-reviews. Existing inline implementation/local checkpoint preference persists. PowerShell-native verification and this committed ledger record execution because sandbox shell startup requires the known runtime and reviewed escalation. No new permission question is needed for the already authorised roadmap continuation.

Pre-flight: Task1's exact scope revision/hash and submission/action-number IDs feed Task2 source filters/tasks and Task3 tokens. Task2 snapshot keys are optional for older packs. Max50rows keeps form input below PHP's default1000variables, including row follow-up fields. No shared-interface conflicts.

Tasks1/2:24HTTP tests failed RED on missing endpoints (24failures/55assertions; storage/test-access-red.txt) before product code. Initial implementation passed24tests/354assertions. Scope revisions, exact owner/authority guards, actual rows and coverage, draft expansion, evidence, source task bypass, recurrence/failure isolation and frozen/legacy inputs were exercised.

Final independent review: one read-only reviewer found three material issues, no optional minors or declined judgments. History pagination could hide the latest content while exposing its decision tokens; inactive/demoted reviewers were not rechecked at approval; full review bodies were duplicated in events/management packs and could exceed the configured1MiB database packet. Five regressions were observed RED: history visibility, active reviewer, event584644bytes>65536, management inputs3091789bytes>65536, and missing oversized-input validation. Test-only DB import was corrected before observing event-size RED. A retain-row scale fixture was reduced to remain valid under the newly introduced input budget while still exceeding1MiB across11reviews before summarisation.

Final fixes: current submission is pinned independently of history pages; approval revalidates the named reviewer; events retain compact source/submission references and draft hashes/counts; review input is capped256KiB before writes; management access summaries have a shared64KiB budget,512-display-width narrative excerpts, exact source hashes and omitted counts. Full immutable submissions remain available. Five fix regressions pass5tests/59assertions (storage/test-access-review-green.txt). No re-review or per-task delegation was used.

Ruling: Use bounded management summaries and compact event references rather than duplicating full access bodies — valid repeated50-row content exceeded the local database packet limit — full submitted details require source records/exports, and unsent older draft bodies are represented by hashes/counts rather than a restorable revision archive.

Browser: copied synthetic local-access-browser.sqlite only; no-JavaScript expansion preserved two entered assignments while adding a blank row. Future-date rejection preserved values. Return/correction and named-authority approval from a history page showed the pinned latest content. A2/10sample retained1assignment and requested1removal, issuing exactly one assignment and one coverage task. Two scheduler runs produced one notice per action. Removal-task completion preserved the sample. Draft-vs-approved scopes, changed-source supersession and the unchanged captured management pack passed. Ten390px screens (including editable draft, legacy pack, source and action pages) returned200 without overflow; current console errors0. Export200private/no-store retained full2rows and operative revision3; anonymous302to client login. Public, /up and staff/client login200.

An automatic approval-credit check interrupted the fix pass; no rejected action was executed or bypassed. After the user resumed, the normal reviewed tools worked and the saved state was inspected before continuing. The local database/fixture services had stopped during the interruption; they were restarted for verification. Main8000remains under manual control.

Additional database verification: the complete SQLite367/4142 suite passed before a final index inspection exposed rollback order. A new roundtrip regression observed MariaDB1553 (cannot drop supporting unique index while its source foreign key exists), followed by SQLite's explicit unique-index removal requirement. Migration015now removes source foreign keys, then both source indexes, then their columns, in separate schema steps. Roundtrip verification passesSQLite1test/3assertions andMariaDB1test/4assertions. Only the isolated test database was rolled back; the main development database received additive up() only. Final whole suites are rerun after this change.

Main database: local-access-before.sql was saved privately before additive015. Counts remained1client/0client-users/1staff/21pages/0grants and0notifications/evidence/register/document/task/management-review/objective/supplier records. Browser fixturePHP21160/6428 were identity-checked and stopped;8002closed,8000stilloff, MariaDB3306retained.

Final suites passed sequentially after the rollback fix: SQLite368tests/4145assertions in5m39.787s, then isolatedMariaDB368tests/4146assertions in9m20.346s, each exit0. The extra MariaDB assertion guards its dedicated integration-database name. Logs remain ignored at storage/test-access-all-{sqlite,mysql}.txt. Full Pint, changed PHP/compiled Blade lint, view:cache, seven new routes and staged diff --check passed. No deferred review findings remain. README/PROJECT_CONTEXT/DEVELOPMENT_STATUS include operating instructions, source/body limits, verified runtime/data preservation and the next competence/awareness slice. Keep the local feature branch/workspace; no push, merge or deployment. The local checkpoint includes this plan and all implementation/verification evidence.
