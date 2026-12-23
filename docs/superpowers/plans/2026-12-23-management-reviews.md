# Management reviews Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Prepare management-review inputs, record actual meetings and management decisions, approve exact records through a named management chair, and track resulting actions through existing compliance tasks.

**Architecture:** Add programme-scoped ManagementReview records with draft data, frozen input snapshots, version/hash-bound submission and immutable approval history. A named chair must already hold client approval rights and explicitly confirm the recorded management mandate. Approved action rows create ordinary owned ComplianceTask records transactionally, linked back to the immutable decision; the existing task workflow/reminder command handles subsequent operation.

**Tech Stack:** Laravel12/PHP8.2+, Blade, Eloquent, SQLite/MariaDB, current portal CSS; no new dependencies or external processing.

**Spec:** ../specs/2026-12-12-iso27001-platform-design.md sections7,8,12–16. Implements the user's continuation of the recommended next management-review slice.

## Global Constraints

- Preserve the website and all existing portal/compliance workflows.
- All records, inputs, users, links, decisions and exports remain tenant/programme scoped; fresh module/actor/client locks on writes.
- Management reviews require actual records. Preparation does not fabricate measured performance, attendance, management authority or decisions.
- Production commissioning remains deferred; no email, external AI, remote push or deployment.

## Design and boundaries

Plan a title, review period, planned date, explicit timezone, named chair, chair's business responsibility and mandate basis. Require an eligible active client approver as chair; an account-owner role alone is not proof of a management mandate. Independent name/#ID searches find chair and action owners. Replanning is explicit and version checked, within a draft. A cancelled draft must contain no actual minutes; approved reviews remain immutable, with later reviews preserving their history.

Preparation captures the approved company/scope revision IDs, current record counts and bounded references to audits/findings, risks/treatments, evidence and prior approved-review actions. Snapshot labels explicitly distinguish the review period from current-position capture time; no retrospective reconstruction, certification/readiness percentage or automatic freshness assertion. Counts include totals; reference lists expose limits/truncation. References to unimplemented measurement/feedback/resource workflows require manual input. Refresh is an explicit draft action; live source changes never silently rewrite saved or approved packs. Company/scope source changes block submission/approval until refreshed and reviewed; operational changes are disclosed by the capture timestamp and are not grounds for rewriting historic meetings.

Editors maintain narrative inputs (prior actions, context/needs changes, feedback, performance/objectives, audits/findings, risk/treatment status, improvement/resource needs), actual date, attendees/roles, discussion and decisions/conclusions. Drafts may be incomplete. Submission validates complete manual responses (explicit gaps accepted as gaps), actual dates no later than today in the chosen timezone and no earlier than review-period end, recorded chair attendance, a conclusion, and a reason when no actions are proposed. Up to25 explicit actions include title, instructions/decision basis, owner, due date, resource decision and reminder lead0–90days; no empty hidden rows count as actions. Only submitted records can be approved/returned; only the named eligible chair can approve with explicit authority/actual-meeting confirmation. Programme approvers can return for correction; replacements retain earlier submissions in events.

Approval creates one ComplianceTask per accepted action, with same-programme owner/date snapshots and unique review/action position. Exact replay fails without duplication. Current task reassignment/rescheduling/cancellation/reopening remains explicit and leaves the management decision intact. These tasks do not implement controls, approve evidence, accept risk or close corrective actions automatically. Reviews with no actions have an explicit saved justification. Follow-up task status remains separate from the historic approved decision.

## Review Focus

- A generic client approver cannot impersonate the named chair or claim management authority silently; revoked chair permissions must block approval.
- Cross-tenant guessed IDs/owners, suspended/blocked grants, archived clients and base viewers cannot bypass normal access.
- Stale/replayed saves/submissions/approvals and source changes must preserve exact decisions and avoid duplicate tasks.
- Incomplete/future meeting records, actions without real owners/due dates, and zero-action decisions without reasons must not publish.
- Large programmes need bounded input queries, visible truncation and reachable people; current records must not be described as a past-period reconstruction.

### Task1: Review preparation and exact meeting decisions

**Files:** database/migrations/2026_12_23_000012_create_management_reviews.php; app/Models/ManagementReview.php; app/Services/Compliance/Reviews/ReviewInputs.php; ReviewWorkflow.php; tests/Feature/ManagementReviewsTest.php.

**Interfaces:** `ReviewInputs::capture(ClientModule): array`; `ReviewWorkflow::create(ClientModule,ClientUser,array): ManagementReview`; `ReviewWorkflow::action(ClientModule,ClientUser,ManagementReview,string,array): void` for save/refresh/submit/approve/return/cancel. Frozen input data and meeting decision hashes live on the review; events preserve all before/after snapshots.

- [x] Write failing HTTP tests for planning, incomplete-draft save, complete meeting submission, named-chair approval/return, exact tokens, permissions, source refresh and cancellation.
- [x] Observe failures with `php vendor/phpunit/phpunit/phpunit --filter=ManagementReviewsTest` before implementing.
- [x] Implement additive schema, bounded inputs and transaction/validation rules; rerun focused tests, expected PASS.

### Task2: Follow-up tasks and private records

**Files:** review workflow/controller; app/Models/ComplianceTask.php; resources/views/portal/tasks/show.blade.php; task integration tests in ManagementReviewsTest.

**Interfaces:** nullable management_review_id/review_action_number on compliance_tasks; unique pair prevents duplication. TaskCalendar::cutoff resolves explicit date/timezone; TaskWorkflow and TaskRunner retain existing submission/reminder interfaces.

- [x] Cover transaction rollback, exact replay, approver-only chair, cross-tenant/inactive action owners, required resources/dates, no-action justification, task reminders/completion and original-decision preservation.
- [x] Issue task records and history only inside named-chair approval; private snapshot includes frozen review and scoped current follow-ups/history with export timestamp.
- [x] Rerun focused integration tests; expected PASS.

### Task3: Portal, review, migration and handoff

**Files:** app/Http/Controllers/Portal/ManagementReviewController.php; routes/web.php; resources/views/portal/reviews/*.blade.php; resources/views/portal/modules/show.blade.php; README.md; PROJECT_CONTEXT.md; DEVELOPMENT_STATUS.md.

- [x] Build scoped list/detail/edit/review screens using existing portal styles; include accessible add/remove action rows, retained old values, user search/exact IDs, captured-input coverage, links and paginated history/tasks.
- [x] Verify a complete synthetic meeting/approval/action cycle, return/resubmit, private export, validation recovery and390px pages in browser.
- [x] Run full SQLite and isolated MariaDB suites sequentially, Pint, Blade/compiled PHP/JS syntax, routes and whitespace checks; expected zero failures.
- [x] Complete one fresh independent read-only review; reproduce/fix material issues RED→GREEN; final dual-database verification includes fixes.
- [x] Back up the local application database, apply additive012, confirm existing counts unchanged; stop fixture server, retain main runtime, update docs and save a local feature checkpoint.

## Execution ledger

Base15724f53; tree initially clean. User approved continuation with management reviews after the outstanding-work discussion. Work remains in a dedicated local feature branch; reviewed shell escalation is required because sandbox startup fails CreateProcessWithLogonW3. Plan and implementation proceed inline under existing continuation authorization. No production or remote effects.

Task1/2 complete: initial19HTTPscenarios failed on missing routes, then passed215assertions. Additional malformed-input/timezone/stale-token checks exposed malformed action children/form recovery; explicit child-array validation and safe old-input rendering fixed the regression, focused22/239 passed. Invalid drafts cannot produce tasks.

Independent final review: one fresh read-only reviewer found1Important no-JavaScript saved-action expansion gap; no Critical/Minor/declined judgments. Regression observed1existingrow instead of4, then fixed by server-appended blanks up to25. Focused23tests/248assertions passed. Browser with JavaScript disabled reopened1savedaction, added a second and saved2without issuing tasks. No independent re-review was requested.

Browser/static checks: manager prepared/submitted actualminutes; chair returned; no-JavaScript draft gained2actions; namedchair approved and issued tasks5/6. Two local reminder runs produced exactly1notice/action. Manager submitted actualtask5result; chair approved; reviewhash remained unchanged while current task states becamecompleted/open. Captured summaries and private/no-store snapshot visible; future/incomplete submission preserves saveddiscussion. Mobile draft overflow traced to nowrapbuttons/grid intrinsic width; new page-scoped stylesheet fixes it, with 390px draft/approved/list/task/workspace checks. No consoleerrors. Pint, compiledBlade/PHP, JSsyntax, route and whitespace checks passed. Main DBbackup+012 preserved0clients/1staff/21pages/0grants and all other checkedrecordcounts0. SQLitefull292/3117passed; finalMariaDBsuite follows sequentially. Fixture server will be stopped before checkpoint.

FINAL: Complete SQLite292tests/3117assertions and isolatedMariaDB292tests/3117assertions passed sequentially after all workflow/review fixes. One fresh reviewer; sole Important finding fixed RED→GREEN, no deferred findings or declined judgments. Additional no-JavaScript mobile check375pxclient/375pxscroll and3blankrows passed. Anonymous private-export access redirected to login; main public/health/staff/clientlogin200. Verified fixturePHP20868/21232 stopped;8002closed and main8000retained. Source/tests/docs saved on the local feature branch; no merge, remote push or deployment. Objectives/measurements and remaining operating workflows remain next slices.
