# Local document imports

User authorised implementation of existing-document assistance ahead of controlled document generation. All processing stays local, as explicitly requested. Extend the approved platform design's import boundary without changing legacy delivery document URLs or approved baselines.

## Delivery

1. Private import batches and sources, administrator-selected intake retention, dedicated database queue, tenant/programme authorisation and audited lifecycle. No synchronous document parsing in requests. Queue insertion and batch creation commit atomically on the same application database.
2. Bounded archive inspection (paths, symlinks, encryption, count/size/ratio), malware scan before parsing, PDF/DOCX/XLSX/CSV/TXT extraction with source locations. Unsupported or unreadable material is explicitly reported. Local PDF tools and optional OCR have bounded time/output; no remote API.
3. Deterministic labelled-field extraction proposes company/context values and named people with excerpts. Conflicts remain separate choices, absent facts remain missing. No document instructions execute. Reviewers select, edit or reject values; named owner confirmation applies only chosen values to existing drafts. Existing draft versions and batch versions prevent stale promotion. Existing company and activation approval remains a separate explicit step.
4. Client upload/review/history, original source downloads, cancel/retry, retention/disposal command and local queue instructions. Regression tests on SQLite/MariaDB and isolated browser checks. Fresh independent review and fixes before local commit.

## Review focus

- Cross-tenant and nested IDs, revoked access and role changes during queued work; no publication by jobs.
- ZIP traversal, symlinks, nested/encrypted archives, expansion limits; MIME spoofing, unsafe XML and executable/macro payloads; private files never rendered as active content.
- Idempotent replay/retry, cancellation races, stale reviewed drafts, conflicting values, and transaction/file cleanup on failures.
- Source-supported values, absent names, ambiguous/unreadable sources; document prompt injection cannot alter application behaviour.
- Explicit retention configuration blocks ingestion; expiry removes originals and extracted working material without altering approved company/activation history.

## Verification gates

- [x] Failing feature tests for the lifecycle, review and hostile inputs.
- [x] Focused tests green; real PDF/Office/archive fixtures exercised.
- [x] Full SQLite and MariaDB suites green; formatting, Blade compilation, JS and whitespace checks.
- [x] Isolated browser upload → queue → review → drafts → explicit baseline approval; responsive layout.
- [x] Independent whole-change review and regression fixes.
- [x] Documentation, additive local migration, clean local feature-branch commit.

Local extraction recognises explicit labels and tables rather than making unsupported semantic guesses. Optional OCR requires a configured local engine; unavailable engines and unlabeled prose produce visible manual follow-up. No accuracy percentage is claimed without a practitioner-reviewed corpus.

## Independent review and fixes

The fresh reviewer identified nine Important gaps. Added regression coverage for archive quarantine and unsafe downloads; incremental unit/byte and batch bounds; orphan directory reconciliation, failed cleanup and holds; transactional queue mode and dispatch failure; cancellation/current access under short final promotion locks with attempt tokens; plausible named-person checks; empty accepted values; form-size limits; and upload replay keys. Late worker failure callbacks cannot alter a replacement attempt. Reviewed minors were addressed with the same fixes: scan once, exclude duplicate Word table paragraphs, use controlled parser messages, and disclose named-management changes to the company draft.

Intentional scope exclusions remain external AI, broad semantic/diagram understanding, scanned-PDF OCR, legacy conversion, document generation/library mapping, production scanner provisioning, contractual policy selection, backup/provider deletion and client-exit workflows, and unmeasured pilot accuracy. Local source-backed assistance and manual continuation remain usable within those limits.

Final evidence: focused import suite 28 tests / 243 assertions; complete SQLite and MariaDB suites 135 tests / 1,039 assertions each. Actual database queue and TXT/ZIP browser intake passed; named review, separate baseline approvals and 400-suggestion HTTP submission passed; responsive review/list/report checked at 390px. Pint, Blade compilation, JS/PowerShell syntax, Composer validation, migrations and whitespace checks passed. Local site/worker/scheduler run; isolated fixture server stopped. No production deployment, merge or remote push.
