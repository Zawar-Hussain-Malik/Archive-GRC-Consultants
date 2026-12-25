# Pilot Readiness Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Add a read-only configuration preflight command and an evidence-based pilot/commissioning handover without asserting production or practitioner approval.

**Architecture:** A focused report service reads cached configuration, resolved local filesystem metadata and database/schema state. A thin Artisan command renders text or JSON and translates configuration failures into exit status. The acceptance guide preserves human evidence gates.

**Tech Stack:** Existing Laravel 12, PHP 8.2+, Artisan, PHPUnit, SQLite and isolated MariaDB. No new package, schema, UI or external service.

**Spec:** `docs/superpowers/specs/2026-12-25-pilot-readiness-design.md`; original platform design sections 15–17.

## Global Constraints

- "External AI remains disabled; production release and deeper automation require their own concrete plans." — PROJECT_CONTEXT.md.
- "Production deployment is deliberately deferred while development continues." — PRODUCTION_OPERATIONS_GUIDE.md.
- No production or real-client writes, mail, scanning, service control, migration/seed/rollback, remote integration or deployment in this slice.
- Preserve inline implementation on the local feature branch and one independent final review; no per-task delegation or additional reviewers.
- All command contract values, check IDs, statuses, redaction rules, manual gates and bounds are defined in the spec.

## Review Focus

- A zero exit code must never imply manual evidence or production readiness was verified; test both fully passing profiles and unresolved manual gates.
- A failure can carry credentials in driver exceptions or configuration; test secret/path/address sentinels are absent from text, JSON and error output.
- A plausible root can resolve into public storage through a prefix collision or symlink; test directory boundaries, equality and resolved links.
- Composite mailers can fall back to logging or cycle indefinitely; test nested valid members, capture fallback, cycles, missing/unknown members and the 10-level bound.
- A diagnostic can accidentally migrate, enqueue, write storage or stop at the first broken dependency; test unavailable database/migration repository plus independent rows and unchanged state.

## Task 1: Read-only report and Artisan contract

**Files:** Create `app/Services/Operations/PreflightReport.php`, `app/Console/Commands/ApplicationPreflight.php`, `tests/Feature/ApplicationPreflightTest.php`.

**Interfaces:** `PreflightReport::build(string $profile): array` accepts only local/production and returns the version 1 report from the spec. `ApplicationPreflight` signature is `app:preflight {--profile=local} {--json}`. Invalid profile is rejected before report building with exit 2; valid reports use exit 1 for failed automatic checks, otherwise 0. No output includes actual configuration values.

- [x] Write `test_local_report_is_read_only_and_always_retains_manual_gates`, `test_valid_production_configuration_is_not_release_approval`, `test_production_profile_reports_current_local_blockers`, `test_invalid_profile_returns_two_without_probes`, `test_text_and_json_describe_identical_exit_scope`; assert exact version/profile/verdict/manual IDs/status/exit values from the spec.
- [x] Write `test_unavailable_database_and_missing_repository_are_redacted_without_hiding_other_checks`, `test_pending_migrations_are_counted_without_execution`, `test_key_cipher_and_malformed_configuration_fail_safely`; assert no secret/connection/path/address sentinel or exception detail in either format.
- [x] Write `test_private_disk_paths_obey_resolved_directory_boundaries`, `test_nested_mailers_reject_capture_fallback_cycles_unknown_members_and_depth_over_ten`, `test_scan_and_session_flags_are_profile_specific`; public equality/descendants/links fail, outside `public-backup` sibling passes, missing roots fail, and case normalization applies only on Windows. Use isolated test filesystem paths, never configure production services.
- [x] Observe missing-command RED using `php vendor/phpunit/phpunit/phpunit --filter ApplicationPreflightTest` and record the actual result.
- [x] Implement the two focused files using Laravel's existing key validation, migration-file discovery/repository APIs, local path metadata and read-only schema queries. Static messages only; no raw values or exceptions; collect all independent rows after a failed check.
- [x] Run focused tests on SQLite and then `--configuration phpunit.mysql.xml --filter ApplicationPreflightTest`. Assert existing table counts/files are unchanged, and that Mail/Queue/Bus receive no work. Test guards must reject the application database for destructive fixtures.

## Task 2: Pilot/operations handover and final verification

**Files:** Update `docs/pilot/ACCEPTANCE_GUIDE.md`, `docs/pilot/READINESS_ASSESSMENT.md`, `PRODUCTION_OPERATIONS_GUIDE.md`, `README.md`, `PROJECT_CONTEXT.md`, `DEVELOPMENT_STATUS.md`, this ledger.

**Interfaces:** Consume the exact command/report from Task 1. Keep real mail/scanner/worker/scheduler/backup/restore/practitioner/pilot/exit evidence as not verified until it actually exists. Record current local findings separately from production requirements.

- [x] Update terminal instructions, exit meanings and JSON privacy boundary. Correct worker/scheduler/role/rollback documentation and replace invented operational durations with explicit commissioning decisions.
- [x] Verify source references and every pilot step against current controllers/tests; leave practitioner mapping and real-client outcomes unapproved/unmeasured.
- [x] Run one final independent read-only whole-branch review. Regrade findings; fix material issues in one observed RED→GREEN pass. No re-review. Record any remaining limitations and their tradeoffs.
- [x] Run full SQLite then isolated MariaDB sequentially, repository Pint, changed PHP lint, `artisan list` discovery, `git diff --check`. No browser needed for a CLI/docs change unless review reveals affected portal behavior.
- [x] Run the actual command in local and production profiles against unchanged development configuration, capturing only redacted output. Compare main table counts and initial service state before/after; production profile is expected to fail local-only configuration. No main backup/migration is needed because no schema/data writes are permitted.
- [x] Update handover evidence, commit locally on `feature/pilot-readiness`, and leave the branch in place with no push/merge/deployment.

## Execution ledger

Base `d7563258`, clean `feature/iso27001-auditor-packs`; created local `feature/pilot-readiness`. No AGENTS.md found. Existing inline/local-checkpoint preference retained. Design/implementation approval is pending; no application command or service has been added.

Read-only inventory on 25 December 2026: PHP 8.5.12 and installed non-dev Composer platform requirements pass. MariaDB connected; 49 migrations recorded, none pending. All 99 table counts unchanged. Private root exists, is readable and resolves outside public; the import queue uses the application's database connection. ZIP reader/PDF extractor present. Environment is local, debug true, canonical URL HTTP, secure-cookie flag false, log mail, optional scanning and no configured scanner. Zero programmes/import/evidence retention policies. These are expected local settings, not settings changed for production.

Three hourly scheduler definitions exist; actual worker/scheduler execution is not established. No mail/scanner/provider/restore/practitioner/pilot proof was generated. Ports 8000/8002 remain off; MariaDB3306/PID21244 remains on. Ignored inventory helper/JSON contain no secrets or tenant bodies. No main configuration, schema, records or production services changed.

Preparatory documentation: the operations guide now correctly describes the dedicated imports worker even under a legacy sync queue, its existing restart/timeout contract, the three hourly jobs, restricted auditor accounts and018rollback prerequisite. Unapproved fixed backup/retention/recovery targets were replaced with explicit commissioning decisions. Application-key recovery guidance now requires a compatibility plan rather than blind replacement. These are documentation corrections, not commissioned controls or application implementation. Local document links/whitespace are checked; command tests/full suites belong to the approved implementation tasks, not this documentation-only preparation.

Ruling: Configuration-only success returns exit 0 while manual gates remain explicitly not_verified — useful repeatable configuration checks cannot establish human or operational evidence — an operator must not use this exit status alone as a deployment/release gate; the report and guide make that scope explicit.

Ruling: Keep current local scanning/mail/HTTP behavior unchanged — a preflight diagnoses the environment selected by its operator rather than commissioning it — production checks will intentionally fail until an authorised commissioning step supplies verified infrastructure.

Planning checkpoint: self-review clarified exact JSON keys/invalid-profile output and that an outside public-backup sibling must pass directory-boundary checks. All new local document links and staged whitespace pass. A second read-only reconciliation against the preserved pre018SQL backup confirms all94pre-existing non-migration counts unchanged and all4pack tables empty. No application executable code changed, so full suites were not rerun for this Markdown-only preparation; prior verified application results remain in DEVELOPMENT_STATUS.md. User design-review approval is pending under writing-plans; do not start Task 1 until it arrives. Prepared documents are saved on the local branch without push/merge/deployment.

User subsequently explicitly approved the plan and continued. Implementation base4b4e6264 on the existing feature branch; main8000/fixture8002off and original3306/PID21244on preserved. Plan-owned ignored workspace/brief/ledger initialized via the execution helpers. Task1/2 interface scan found no conflict: report IDs/redaction/exit scope feed the operator guide. TDD read before implementation; no implementer delegation.

Task1 RED observed19tests/20assertions,19missing-command failures. Changed the missing-command assertion to a bounded boolean rather than exporting Artisan's full command objects. After implementation, focusedSQLite19tests/527assertions PASS (5.509s), covering exact report/exit/manual contracts, read-only SQL and unchanged records/files, no mail/job/cache work, redacted failures, migration repository/pending-file behavior, resolved links/Windows case boundaries, malformed config and 10-level mail graphs. Final formatting/MariaDB/review gates remain pending.

Ruling: Unknown persistent-session adapters fail until explicitly supported, and stream/UNC filesystem locators are rejected before metadata access — the diagnostic cannot validate unknown adapter persistence or silently contact a remote locator — unusual valid custom adapters/network paths need an explicit reviewed extension; local standard profiles remain supported.

Task1 isolatedMariaDB focused19tests/724assertions PASS (25.546s), including the strengthened no-build invalid-profile spy. Additional assertions reflect engine-specific schema query counts in the read-only SQL gate. No schema or application workflow was changed.

Task1 committeddb70e0b0; task-done helper freshSQLite19/528 PASS (4.871s), task2 brief loaded. Actual CLI localJSON/text exits0 with6passes; productionJSON exit1 with8passes/6failures and8manual gates; invalid profileJSON exits2. Failed production IDs match unchanged local/debug/HTTP/log-mail/optional-scan settings. Before/after SQL-backup reconciliation preserves all94pre-existing non-migration counts and four empty pack tables. Artisan discovery succeeds. No services changed.

Task2 source-contract check found MailManager URL/query and legacy-driver overrides can replace the apparent transport. Two regressions observed RED (2tests/4assertions) when capture-only overrides falsely passed. Resolution now matches the installed pure ConfigurationUrlParser/MailManager rules without constructing any transport. New focused/full-suite results, one final reviewer and final checkpoint are pending. Operator usage, exit semantics, privacy boundaries and remaining manual/product gaps are documented.

The sole independent final reviewer preflight_final_review (fresh-context gpt-6.3-astra) reviewed d7563258..61426293 read-only. Important findings: effective cache-store overrides could make a named persistent session driver volatile; selected-mailer/URL sender overrides could hide an invalid sender. Regraded the valid legacy-composite false-failure from Minor to Important because it rejects supported configuration. Real subprocess stdout/stderr coverage is material verification of the explicit privacy boundary and is now paired with the sender regression. The stale assessment-table usage sentence is required Task2 closing-status work and was corrected from actual command evidence; a redundant unit test for that Markdown sentence is not appropriate. No review minors are deferred and no second reviewer/re-review was used.

One fix pass observed four regression tests RED (4tests/8assertions): sessions and effective sender falsely pass, valid legacy composite falsely fails, and the actual CLI sender case wrongly exits0 instead of1. After fixes,25/664SQLite passed. An additional empty-string Redis connection-default regression observed RED1/37 before matching RedisManager's default fallback; final focusedSQLite25tests/666assertions PASS (8.554s). Tests now inspect configured cache stores without resolving clients, reject volatile/missing/unsupported or Redis-incompatible stores, validate effective root sender precedence/name shape, retain valid legacy composite members and capture distinct process stdout/stderr. Test subprocess fixture setup is strictly isolated SQLite memory, not application migration or data mutation. The full SQLite suite is running on this final code; full MariaDB follows sequentially.

Final: Ruling: Actual provider delivery, scanner results/signature maintenance, worker/scheduler supervision, live hosting aliases/permissions, paired backup/restore effectiveness, practitioner approval and measured pilot outcomes remain not_verified — configuration metadata and synthetic tests cannot establish these actual commissioning/human outcomes, and no such evidence was produced — exit0 must not be used to claim receipt, scanning suitability, job execution, safe hosting, recoverability, normative coverage or measured savings; each requires its own actual evidence.

Final: Ruling: Full-client disposal remains explicitly unfinished product work — manual approval cannot implement dependency/provider/backup/restore-time deletion support — the gate cannot be signed away as completed.

Final: Ruling: Existing workflow correctness beyond the preflight contracts and pending execution results remain parent-owned gates — both complete engines, actual command invocations and unchanged main/runtime evidence are required while business effectiveness stays outside software tests — static review cannot substitute for those checks or practitioner validation.

Test-harness hardening: the standalone stderr fixture also checks its effective post-bootstrap connection is SQLite memory before creating fixture metadata, so cached configuration cannot redirect setup to an application database. Only harness isolation changed; feature behavior and assertions are unchanged. The final MariaDB/full and task-completion focused runs exercise this guard. No extra reviewer was used.

FullSQLite524tests/6,738assertions PASS with1intentional MariaDB-only skip (8m36.962s). A final targeted compatibility follow-up then reproduced PHP's zero-string default behavior RED1/39: SessionManager/RedisManager treat string0 as a default selector, not a named store/connection. The report now follows that fallback and tests both persistent and volatile default stores, preventing false-negative and false-positive outcomes. Final focusedSQLite and the complete MariaDB gate exercise this final compatibility change; unrelated workflow code is unchanged.

Final focusedSQLite25tests/672assertions PASS (8.554s), then complete isolatedMariaDB524tests/6,956assertions PASS (12m21.264s), sequentially after fullSQLite. Task-done helper recorded Task2 complete for db70e0b..e784122 using the actual fullMariaDB command/log. Final runtime code is e7841220; remaining changes are handover documentation. All review findings addressed; no deferred minors, additional reviewer or re-review. Pint, PHP syntax, Artisan discovery, link and whitespace gates pass. Actual final local/production/invalid command exits0/1/2 preserve eight unverified manual gates and unchanged main data/configuration/services. No browser was needed for CLI/docs-only changes. Verification artifacts remain ignored under the stricter never-committed-file preservation rule; the local branch/workspace is kept in place per the existing workflow. No remote integration or deployment. Practitioner/pilot and commissioning evidence, plus complete client-exit/disposal implementation, remain subsequent work.
