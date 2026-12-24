# Objectives and performance measurement Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Define and approve measurable security objectives, schedule measurement obligations, review actual evidence-backed results against frozen targets, issue missed-target follow-ups and include reviewed results in management reviews.

**Architecture:** Programme-owned PerformanceObjective definitions become immutable on approval; changing a published target/method uses a separately approved replacement objective, with explicit pause/retirement of the old series. ObjectivePeriod records retain each scheduled obligation. Immutable ObjectiveMeasurement submissions retain the exact approved definition/hash; approval/return/withdrawal metadata and events preserve all cycles. A source-bound ComplianceTask tracks each period; ordinary task completion cannot substitute for a reviewed measurement. Missed results issue ordinary follow-up tasks transactionally.

**Tech Stack:** Existing Laravel12/PHP8.2+, Blade/vanilla CSS, SQLite/MariaDB, RegisterGuard/ComplianceAccess, TaskCalendar/TaskRunner; no added dependencies or external processing.

**Spec:** ../specs/2026-12-12-iso27001-platform-design.md sections7/8/12–16 and the user's approved next-step discussion: objective → approved method/target → actual measurement → reviewed result → follow-up → management review.

## Global constraints

- Preserve all website, portal and compliance workflows; fresh programme/actor/client locks, scoped nested records/search/exports.
- Missing/unreviewed/withdrawn values are not zero or achieved. A met target describes that reviewed observation only; it never implies certification/control effectiveness.
- Thresholds and values use exact signed fixed-point decimals: up to9integer and6fractional digits, no exponent/NaN/infinity. Comparators: at_least, at_most, between (inclusive).
- Actual measurement dates use the approved objective timezone. Record coverage start/end separately from submission due dates; methods explain whether coverage is interval-based, rolling or point-in-time. Actual coverage/observation must not be future-dated.
- Production remains deferred; no remote push, external AI, email or infrastructure changes.

## Workflow decisions

Objective fields: title, purpose/scope, accountable owner, measurement method/data source, unit, comparator/threshold(s), first due date, cadence/interval, timezone and reminder lead. Editors draft/revise/submit; client approvers approve or return the exact version/hash. Company/scope baselines are checked before approval; new drafts capture approved sources explicitly. Published definitions stay immutable so later results cannot retroactively change their success criterion. Explicit pause/resume/retirement stops future generation but retains issued obligations and history.

The existing hourly compliance:run-tasks command materialises anchored periods (at least30days/longer reminder horizon, always first; max100per-series/run) and sends existing in-app reminders. Calendar failure diagnostics preserve the cursor and do not block unrelated work. Every period has a unique source task. Only the named owner submits actual coverage, observation date, decimal value, interpretation/limitations and supporting reference; optional uploaded proof must be a current approved available programme release. Submissions are immutable; returns allow a new numbered submission. Programme approvers review exact submissions. A missed target requires named follow-up owner, due date and action before approval. Approval completes the measurement obligation, records met/missed and issues the follow-up; it does not complete the follow-up itself. Ordinary task actions cannot bypass source review. Unperformed periods can be explicitly cancelled by approvers; approved results can be withdrawn, reopening the source obligation without deleting the old result or silently cancelling its follow-up.

Objective/measurement lists show definitions, pending/overdue periods and reviewed outcomes separately. No compliance percentage. Private timestamped exports show frozen definitions/results and current tasks/history. Management-review packs gain bounded actual-result references including value/unit/target/outcome/date and truncation; older frozen review snapshots remain renderable and unchanged. Manual interpretation remains explicit.

## Review focus

- Tenant/module/source/owner and fresh role changes; evidence replacement/withdrawal and stale/hash/replay requests cannot publish or duplicate tasks.
- Decimal signs/zero/6-digit precision/range and inclusive between boundaries; missing records cannot accidentally become met.
- Paused/retired definitions retain issued work; anchored recurrence/calendar errors do not skip obligations or poison other schedules.
- Missing/future actual data, unsupported dates/owners, missed-target action requirements and atomic rollback on approval failures.
- Invalid form-shape recovery, exact person IDs beyond bounded choices, mobile sizing, historic management-review compatibility and bounded queries.

### Task1: Approved definitions and exact measurements

**Files:** migration013; app/Models/PerformanceObjective.php, ObjectivePeriod.php, ObjectiveMeasurement.php; app/Services/Compliance/Metrics/{MetricValue,ObjectiveWorkflow,MeasurementWorkflow}.php; tests/Feature/ObjectivesMetricsTest.php.

**Interfaces:** create(module,actor,input); definitionAction(module,actor,objective,action,input); MeasurementWorkflow::action(module,actor,objective,period,action,input); MetricValue::compare(value,definition): bool. Exact version/hash/submission-ID validation; append-only content and before/after events.

- [x] Write/observe failing HTTP tests for definition/target approval, exact results, decimal boundaries, dates, roles, tenant isolation, stale/replay/withdrawal and proof.
- [x] Implement additive data model, deterministic decimal comparator, workflow guards and immutable decisions; focused tests pass.

### Task2: Scheduled obligations, follow-ups and management-review inputs

**Files:** Metrics/ObjectiveRunner.php, MetricSnapshot.php; TaskRunner.php, TaskWorkflow.php, task detail; ReviewInputs.php and review input partial.

**Interfaces:** ObjectiveRunner::runModule(ClientModule): bool under programme lock; source task objective_period_id unique, follow-up objective_measurement_id unique. MetricSnapshot::capture returns bounded objectives/current-approved measurements and explicit counts/truncation.

- [x] Write failures for recurrence/pause/missed periods, no task-completion bypass, follow-up rollback/deduplication, reminders and immutable management snapshot integration.
- [x] Integrate the existing command/reminders and source-task links, keeping failures isolated and withdrawn outcomes out of current approved results.

### Task3: Portal, verification and handoff

**Files:** ObjectivesController; routes; portal/objectives views/scoped CSS; module navigation; README/PROJECT_CONTEXT/DEVELOPMENT_STATUS.

- [x] Build paginated lists/details/forms/history/private exports with scalar-safe old input, explicit missing/overdue states and independently searchable bounded people choices.
- [x] One fresh independent read-only review; reproduce/fix material issues RED→GREEN.
- [x] Full SQLite and isolated MariaDB suites sequentially; Pint, view/compiled PHP syntax, routes/whitespace checks; zero failures. No new JavaScript was introduced.
- [x] Synthetic browser checks for complete definition/result/follow-up/review cycle, validation recovery, private export and390px layout. Backup main DB before additive migration; preserve counts; stop fixture server and preserve the initial main-server state.
- [x] Update docs and save local feature checkpoint; no push/merge/deploy.

## Execution ledger

Base947ff9e0; initial tree clean. The user authorised continuation of the stated objectives/KPI slice. Reuse the current checkout on a dedicated local branch, inline execution. Reviewed shell escalation is required by the sandbox CreateProcessWithLogonW3 startup failure. Existing approval/source/manual-processing/production-deferral decisions persist.

Execution continued24December2026. Initial test-helper name result collided with a PHPUnit final method; renamed measurementInput. The subsequent endpoint run observed21missing-route failures; implementation then passed21/22, with the remaining failure traced to stale fixture original tracking (refresh needed before forcing a zero cursor). Explicit unavailable-owner reassignment regression observed404, then source workflow/owner-task update added without target changes. Final focused23scenarios/297assertions passed.

Independent review: one fresh read-only reviewer, no Critical/Important/Minor findings and no declined judgments. No re-review requested. Source task guards, decimals, calendar isolation, owner reassignment, exact result decisions, atomic follow-ups, bounded exports and legacy review compatibility were examined.

Browser checks so far: manager created/submitted objective, client owner approved target95and monthlyobligations. Manager's96proposal remained unreviewed; client returned it, manager corrected90/missed with namedfollowup, client approved. Source obligation task7completed and exactly one followup8open; both immutable submissions retained. Review3captured90percent/missed against95, legacyReview1returned200. Six390px pages fit withoutoverflow. Two fixture commandruns produced exactly1targeted followupnotice. Private JSON is attachment/private/no-store. Backup+013 mainmigration preserved1client/1staff/21pages/0grants and othercheckedbusinessrecordcounts0. Main8000was notlistening initially; preserve manualservercontrol and stop only the synthetic8002processes at completion. Full database suites/static/browser final checks continue.

Final browser/static checks: task8owner submitted actual remediation, client approvedcompletion; sourceoutcome remainedmissed. Explicit resultwithdrawal reopened task7/period and didnotchangeReview3's frozen snapshot. Future observation and exponent numericinput bothrejected, interpretation/invalidvalue retained, measurementcount unchanged2. No consoleerrors or mobileoverflow. Anonymous objectiveexport redirected to login; fixturehealth/public/staff/clientlogin200. Verified fixturelistener12756 stopped and8002closed; initialmain8000offstate preserved. Formatting/compiledBladePHP/routes/whitespace passed. SQLitefull315tests/3414assertionspassed; MariaDBsuite running sequentially. No material review findings; no further functional code changes after the reviewed focused suite.

FINAL: Complete SQLite315tests/3414assertions and isolatedMariaDB315tests/3414assertions passed sequentially. Existing site, legacy portals, imports, controlled documents, registers, evidence, tasks, audits and management reviews remain green. One fresh independent reviewer; no material/deferred findings. Local checkpoint contains reviewed source/tests/docs only; runtime fixture data/logs/backups stay ignored. Initial manual main-server state retained. No merge, remote push or production deployment. Remaining operating slices include supplier/access reviews, competence/awareness and incidents/changes/exceptions.
