# Internal audits and corrective actions Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Complete the next operating-workflow slice: planned audits, actual audit reports/findings, and corrective actions requiring an effectiveness decision before closure.

**Architecture:** Add tenant/programme-owned audit and finding records. Use the existing RegisterGuard locks, ComplianceAccess roles and append-only isms_events for exact, version-checked transitions. Preserve submitted reports and action results in history; no automatic control, evidence, risk or certification decisions.

**Tech Stack:** Laravel 12, Blade, Eloquent, PHP 8.2+, SQLite and MariaDB; existing portal CSS.

**Spec:** ../specs/2026-12-12-iso27001-platform-design.md, sections 7, 12–16. This executes the ongoing platform continuation request; the existing local-processing and deferred-production decisions persist.

## Global Constraints

- Build within the existing Laravel application and client guard; isolate every nested ID and export by tenant and programme.
- Existing website, engagement delivery, portal access, notifications and document-security regression suites continue to pass on SQLite and MariaDB.
- Audits require actual records; corrective actions require an effectiveness decision before closure.
- Production commissioning remains deferred. No external processing or delivery.

## Design decisions

An audit stores title, scope, criteria, planned date, named auditor, competence/objectivity explanation and auditee/process owner. The auditor and auditee must differ. Only the named auditor submits actual dates, sampling, results and limitations. A client approver accepts or returns the exact report. Accepted reports are immutable; returning a report retains the previous submission in history. Findings are captured only while the audit is planned so acceptance binds the complete finding set. Standalone findings support incidents or other sources with an explicit reference.

A finding stores requirement/reference, observed condition, objective evidence, severity, owner and due date. The named owner submits correction, cause, corrective action, completion date and verification reference. A different, named client approver records an effective/ineffective decision with checked date, verification method and actual result. Effective closes; ineffective returns to open. Reopening a closed finding requires an approver and reason; all cycles remain in history. Audit acceptance does not close findings. Findings from an unaccepted audit cannot be submitted or closed. No status can be posted directly.

## Review Focus

- Cross-tenant nested IDs, blocked grants, archived clients and changed permissions must fail without mutation.
- Stale/replayed submissions and report acceptance after findings change must fail; accepted reports remain immutable.
- Auditors cannot audit their own named process; action owners cannot verify their own effectiveness, including account owners.
- Future actual/completion/verification dates and unsupported owners must fail with useful validation feedback.
- Long text, pagination, search by exact user ID and filtered overdue views must remain usable on mobile.

### Task 1: Audit planning, reporting and exact acceptance

**Files:** migration 2026_12_23_000011_create_compliance_audits.php; app/Models/ComplianceAuditRun.php; app/Services/Compliance/Audits/AuditWorkflow.php; app/Http/Controllers/Portal/ComplianceAuditController.php; routes/web.php; tests/Feature/ComplianceAuditsTest.php.

**Interfaces:** `AuditWorkflow::create(ClientModule, ClientUser, array): ComplianceAuditRun`; `action(ClientModule, ClientUser, ComplianceAuditRun, string, array): void` consumes exact version/hash, confirmation and reason. Actions: report, accept, return, revise, cancel. All writes lock the programme, actor and record. Events contain before/after snapshots.

- [x] Write failing HTTP lifecycle/roles/tenant/stale/idempotency tests; run `php artisan test --compact --filter=ComplianceAuditsTest` and observe missing routes.
- [x] Implement additive audit/finding tables, guarded workflow and scoped controller/routes.
- [x] Rerun focused tests; expected PASS.

### Task 2: Findings and effectiveness-gated corrective actions

**Files:** app/Models/ComplianceFinding.php; app/Services/Compliance/Audits/FindingWorkflow.php; controller/routes and ComplianceAuditsTest.php.

**Interfaces:** `FindingWorkflow::create(ClientModule, ClientUser, array): ComplianceFinding` accepts optional audit_id in validated input; `action(ClientModule, ClientUser, ComplianceFinding, string, array): void`. Uses shared audit lock before adding/correcting findings. Actions: submit, effective, ineffective, reopen, reassign, correct.

- [x] Write failing tests for owner-only results, independent verification, evidence/causes required, future dates, ineffective/reopen history, pending audit gates and reassignment.
- [x] Implement version/hash-bound transitions with immutable event snapshots and explicit reassignment.
- [x] Rerun focused tests; expected PASS.

### Task 3: Portal screens, regression verification and handoff

**Files:** resources/views/portal/audits/*.blade.php; resources/views/portal/modules/show.blade.php; README.md; PROJECT_CONTEXT.md; DEVELOPMENT_STATUS.md.

**Interfaces:** Scoped paginated audit/finding lists and details; forms expose only eligible actions. Link from ISO workspace; private JSON snapshot download contains the selected audit report, finding state and history at export time with timestamp, without claiming an immutable certification pack.

- [x] Cover page rendering, filters, private export, escaped text, validation recovery and navigation in HTTP tests.
- [x] Implement screens using existing portal components, retained old input, exact versions/hashes and searchable user choices (name or #ID).
- [x] Run complete SQLite and isolated MariaDB suites sequentially. Expected zero failures. Run Pint, view compilation, route and whitespace checks.
- [x] Review entire change with a fresh reviewer; fix material findings with RED→GREEN tests.
- [x] Verify isolated browser workflow/mobile layout; back up local DB before additive migration, preserve counts; update docs and save a local feature checkpoint.

## Execution ledger

Base ac4bfb77. Existing working tree clean. Continue inline in the current checkout on a dedicated feature branch; existing local runtime paths and fixtures remain untracked. Sandbox process startup is unavailable; shell calls use the working bundled runtime with reviewed escalation. No approval rejection occurred.

Task1/2: initial16 scenarios failed on absent routes, then passed150 assertions. Added5 usability/validation scenarios;3 initially failed (missing auditor-only finding access, replan and cancellation), then21/195 passed. Plans now support explicit version-checked revision and cancellation only without reports/findings.

Final review: one fresh read-only reviewer;2 Important findings, no Critical/Minor or declined judgments. Returned-finding corrections and two-person choice reachability (>100 people) both observed RED, then GREEN at2tests/26assertions. Corrections preserve before/after, bump audit version and are blocked once source accepted/action submitted. Independent auditor/auditee search parameters retain both needed people. The final full MariaDB run starts after all behavioral fixes; final SQLite runs after it to avoid shared fake-storage overlap.

Browser: copied synthetic SQLite fixture, actual auditor recording/reporting, owner returning, auditor correcting/resubmitting, owner accepting, named manager submitting actual action, different owner verifying effectiveness. Non-owner and self-verification controls absent. Five390px pages fit with no overflow; no console errors. Private snapshot200/no-store with accepted audit, closed finding and9history entries. Main database backup+011 migration preserved existing counts. Full database/static verification and checkpoint follow.

Final MariaDB verification:269tests/2869assertions passed after all reviewed fixes. Blade cache/compiled PHP syntax, Pint and whitespace checks passed. Further browser check reopened the action, rejected a future completion date and preserved submitted correction text without mobile overflow. Anonymous snapshot access redirected to portal login. Main public/health/staff/client login returned200. Identity-checked fixture listener6864 was stopped;8002 is closed and main8000 remains listening. Final SQLite run follows the MariaDB suite sequentially.

FINAL: Complete final SQLite269/2869 passed after MariaDB269/2869; all reviewed fixes included. Existing website, legacy portal, imports, controlled documents, registers, evidence and recurring-task coverage remains green. One independent reviewer; both Important findings fixed RED→GREEN; no deferred findings. Local feature checkpoint includes source/tests/docs only; fixture data, runtime logs and the pre-migration backup remain ignored. Keep the feature branch locally; no merge, remote push or deployment.
