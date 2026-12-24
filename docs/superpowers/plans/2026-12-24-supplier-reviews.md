# Supplier records and reviews Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Maintain approved supplier/service facts, plan risk-based reviews, record actual assessments and named client decisions, and follow up gaps through existing local compliance tasks.

**Architecture:** SupplierRecord holds a version-checked latest draft and current approved SupplierRevision; content revisions remain immutable. SupplierReviewPeriod obligations bind an exact approved profile/schedule revision. Immutable SupplierReviewSubmission rows capture actual assessments; client approval metadata records decisions. Source-bound tasks cannot be completed independently; non-acceptable assessments issue ordinary owned follow-ups atomically. Existing TaskRunner/TaskCalendar/reminders and management-review captures are extended without changing legacy record ownership.

**Tech Stack:** Existing Laravel12/PHP8.2+, Blade and scoped CSS, SQLite/MariaDB; no new packages or external processing.

**Spec:** ../specs/2026-12-12-iso27001-platform-design.md sections7/8/12–16: suppliers/services, ownership, access/dependency/criticality, reviewed requirements/contracts, assessments, actions and review dates. User authorised continuation with supplier reviews after objectives/metrics.

## Global constraints

- Existing website, client/staff portals, approvals, risks/evidence/tasks/audits/objectives/management reviews remain available.
- Tenant/programme-scoped records, users, source releases, queries, jobs and exports; fresh programme/actor/client locks on writes.
- Approval of supplier facts does not perform due diligence, approve evidence, implement controls, accept risk or change external supplier infrastructure.
- Review frequency/criticality are explicit client decisions with a rationale, not an assumed universal annual rule.
- No external AI/email, new dependency, remote push/merge or production deployment. Preserve initial main-server state; synthetic fixtures only for browser writes.

## Product/workflow decisions

Profile fields: supplier name, service/scope, accountable owner, information/system access, dependencies/hosting, declared criticality and basis, contract/reference and reviewed security/service requirements, review method, first review due, cadence/interval, timezone, reminder lead and frequency rationale. Incomplete/unknown source information must be recorded explicitly rather than invented. Profile drafts/approvals use exact immutable numbered revisions and current company/scope provenance. Editing a published supplier creates a new proposal while the existing approved release remains operative. Approving a changed profile starts a new explicitly dated series and supersedes prior unperformed/pending-source reviews without calling them completed; approved past assessments stay historical and readable. New profile approval itself is never an actual supplier review.

The local hourly task command materialises anchored periods through30days or reminder lead (always first), max100per-series/run, with unique revision/sequence and task source keys. Pause/retire stops new issuance, retaining issued obligations. Old-source pending periods are excluded immediately from outstanding reminders/queues, even before bounded reconciliation. Calendar failure retains cursor/diagnostic, returns failure for operator attention and allows unrelated reminders to commit.

Only the period's named owner submits an actual review: performed date, scope checked, requirements/contract assessment, service performance, changes/incidents, assurance/evidence assessment, recommendation and limitations. Outcomes: acceptable, needs_action, unacceptable, insufficient_info. Anything other than acceptable requires a named follow-up owner, date and action. References are required; an optional uploaded proof release must remain current/approved/available at approval. Client approvers record a decision (continue, conditional_continue, request_information, plan_suspension, plan_exit) and explicit rationale; no actual supplier suspension/contract change is executed. Approval closes only the review obligation and creates any required follow-up atomically. Decision records do not accept risk or approve supplier controls by implication.

Returns create room for a new numbered submission without modifying earlier content. Withdrawal preserves the historical result/decision and reopens the source obligation only if its profile remains current; it never silently cancels a follow-up. Explicit owner reassignment is available for current open periods; original due/profile remain unchanged. Only unperformed periods can be cancelled. A newer supplier profile makes a stale submission ineligible for current approval. Approved-profile/supplier lifecycle and actual assessment outcomes are displayed separately.

Lists, histories and related task views are paginated; owner searches support exact IDs beyond100name matches, with scalar-safe invalid-form recovery. Exports disclose limits/totals (100periods/100assessments/200tasks/500events). New/refreshed management-review snapshots include current approved supplier profiles and actual approved assessments bound to those profiles, including decision/outcome/date/reference and explicit truncation; old packs remain renderable and unchanged.

## Review focus

- Profile approval vs actual assessment, draft vs approved facts, and superseded vs completed source work must remain distinct.
- Fresh permissions, nested foreign IDs, owner availability, evidence replacement/withdrawal and stale/replayed approvals cannot bypass source/tenant boundaries.
- Old-source obligations must disappear from reminders immediately; new-source issuance cannot fabricate completed reviews or reset history.
- Missing/future actual dates and non-acceptable results without owned actions must fail before any partial task/approval mutation.
- Revision history, calendar failure isolation, query/export limits, malformed form shapes, exact owner reachability, mobile and legacy management-review snapshots.

### Task1: Supplier facts and actual reviews

**Files:** migration014; models SupplierRecord/SupplierRevision/SupplierReviewPeriod/SupplierReviewSubmission; services Compliance/Suppliers/{SupplierWorkflow,SupplierReviewWorkflow}; tests/Feature/SupplierReviewsTest.php.

**Interfaces:** SupplierWorkflow::create(module,actor,input), action(module,actor,supplier,action,input); SupplierReviewWorkflow::action(module,actor,supplier,period,action,input). All approval tokens include exact version/revision or submission/hash; append-only content and before/after events.

- [x] Write and observe failing HTTP behavior tests for profile revisions, approvals, actual results/decisions, exact/replay guards, roles/tenants, evidence, dates and atomic follow-ups.
- [x] Implement relational sources, immutable content, scoped validation/decisions and source owner reassignment; focused tests pass.

### Task2: Review periods, reminders and management inputs

**Files:** Suppliers/SupplierRunner.php and SupplierSnapshot.php; TaskRunner/TaskWorkflow/ComplianceTask and task view; ReviewInputs and supplier snapshot partial.

**Interfaces:** SupplierRunner::runModule(ClientModule): bool under programme lock; supplier_review_period_id task source unique, supplier_review_submission_id follow-up unique. SupplierSnapshot::capture returns bounded current-profile facts and approved source-matching actual review references.

- [x] Test anchored/bounded issuance, pause/retire, source supersession (including immediate visibility), task bypass prevention, local deduplication/failure isolation, follow-up state and frozen review integration.
- [x] Integrate existing command/reminders, source links and snapshots; preserve earlier record types and snapshots.

### Task3: Portal, verification and handoff

**Files:** SupplierReviewsController; routes; portal/suppliers views and scopedCSS; module navigation; README/PROJECT_CONTEXT/DEVELOPMENT_STATUS.

- [x] Build scoped paginated profile/revision/period/review/decision/history screens and private snapshots; safe old values, explicit gaps/statuses and exact owner search.
- [x] One fresh independent read-only review; reproduce/fix material findings RED→GREEN.
- [x] Full SQLite and isolated MariaDB suites sequentially, Pint, Blade/compiled PHP, route/whitespace checks; zero failures.
- [x] Synthetic browser cycle: profile draft/revision/client approval, owner review/return/approval/follow-up, source replacement, management capture, invalid recovery, anonymous export and390px layouts.
- [x] Back up main DB, apply additive014, preserve existing counts; stop only fixture server and preserve main runtime state. Update docs and save local feature checkpoint; no push/merge/deploy.

## Execution ledger

Basec867d27c; initial tree clean. User approved supplier-review continuation. Inline work on a dedicated local feature branch; reviewed shell escalation is required by sandbox CreateProcessWithLogonW3 startup failure. Existing manual-processing, explicit-approval, local-checkpoint and production-deferral decisions persist.

Pre-flight: Tasks1→2 share approved revision/hash and unique period/submission source IDs; Task2→3 shares current-source semantics, bounded snapshot keys and source task guards. No interface conflicts found. PowerShell-native verification and this committed ledger retain the execution evidence.

Tasks1/2: Initial22HTTP scenarios failed RED on missing supplier routes (22failures/52assertions; ignored storage/test-suppliers-red.txt). Implementation passed22/303 after fixing stale in-memory model assertions with refresh(), without relaxing persisted workflow expectations. Task3 portal/forms and legacy guarded snapshot rendering included in that coverage.

Final review: One independent read-only reviewer found one material export gap and no other material findings or declined judgments. Fixed operative approved profile omission beyond100drafts — test_export_keeps_operative_approved_profile_beyond_bounded_draft_history RED (null approved_profile.id)→GREEN with a separate approved_profile object. Final focused suite23tests/315assertions, exit0 (storage/test-suppliers-focused.txt). No deferred minors.

Browser: synthetic local-suppliers-browser.sqlite copied from the earlier metrics fixture; manager/client actual workflow, return/correction, future-date rejection, client request-information decision, exactly one follow-up and deduplicated notice, follow-up completion preserving outcome, draft vs approved facts, revised-profile supersession and frozen management capture passed. Eight390px pages including legacy review returned200 without overflow. Current console errors0. Authenticated private/no-store export200; anonymous302to client login. Public, /up, staff/client login200. Fixture writes never touched the main database.

Database: backup local-suppliers-before.sql saved privately before additive014. Main counts preserved1client/0client-users/1staff/21pages/0grants and0operating records. Main8000 initiallyoff, preserved. Formatting-only fixes to pre-existing AnnexReferenceCatalogue indentation and three ComplianceTasksTest argument spaces allow full Pint to pass; no behavior change.

Final verification: focused23/315; full SQLite338/3729 (5m27.741s), then isolated MariaDB338/3729 (6m53.036s), each exit0. Logs storage/test-suppliers-{focused,all-sqlite,all-mysql}.txt remain ignored. Full Pint, view:cache, changed PHP and compiled Blade lint, seven supplier routes and staged diff --check passed. Verified fixturePHP9816/30212 stopped;8002closed, main8000stilloff, MariaDB3306retained. README/PROJECT_CONTEXT/DEVELOPMENT_STATUS updated. Keep the local feature branch and workspace; no remote push, merge or deployment. Next operating slice: access reviews.
