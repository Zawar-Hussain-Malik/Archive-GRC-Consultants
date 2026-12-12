# Controlled ISO 27001 documents

User authorised local generation from approved company information, client review/approval, version history and change logs. Extend the approved platform design's controlled-document slice. Existing imports, manual forms, delivery files and baselines remain intact.

## Deliverables

1. Separate programme documents with immutable numbered revisions, exact source/template/settings snapshots, named approvals and append-only change/review events. Optimistic versions and nested tenant checks on every mutation/export.
2. Eight original Achieve templates: ISMS scope, information security policy, access control policy, supplier security policy, document control procedure, incident response procedure, backup/recovery procedure and risk assessment/treatment methodology. Local deterministic generation only; no ISO text redistribution or remote processing.
3. Use only current approved company and matching approved activation snapshots, never drafts/import candidates. Require explicit document ownership/review periods and topic-specific operational inputs. Risk method uses declared 5x5 criteria and client-entered bands/acceptance authority; method approval is distinct from actual risk acceptance.
4. Managers/contributors prepare or revise; owner/delegated approver submits approval decisions. Saved revisions are submitted, returned or approved without changing their bodies. Approval checks exact current revision/hash and source baselines. Later changes keep the old approved release and mark source/template changes for reassessment.
5. Review without change records an actual named review, updates the due date and creates no content revision. Private text/HTML exports identify draft/approved/superseded state and exact revision; revisions/change logs remain readable during suspension/archive.
6. Test first; full SQLite/MariaDB suites sequentially; isolated browser and mobile verification; fresh independent whole-change review and one regression fix pass; additive development migration after backup; local feature-branch checkpoint.

## Review focus

- Cross-tenant/nested document/revision/export IDs, role changes, inactive users and module access states.
- Unapproved or stale company/context inputs, mismatched activation/company baselines, placeholders and missing declared operational parameters.
- Stale/replayed forms, generation retries, draft replacement consent, concurrent edits/approval, validation recovery and exact hash binding.
- Immutable prior revisions/approvals, real change logs and review-without-change; no fabricated implementation evidence/certification/risk acceptance.
- Safe rendering/export and private content; source/template provenance survives regenerated drafts.

## Verification

- [x] Failing lifecycle/authorization/source and history feature tests.
- [x] Template content, configuration, generation, editing/review/export screens and services implemented.
- [x] Focused and full SQLite/MariaDB suites pass; browser/mobile and syntax/format checks pass.
- [x] Independent review findings fixed with regressions.
- [x] Backed-up additive local migration, current documentation and local commit.

Original templates are preparation guidance for client/practitioner review, not a validated full ISO management system or evidence of implemented controls. Operating registers, SoA and risk calculations remain later slices. Source reference: [ISO's public edition overview](https://www.iso.org/standard/27001); no normative text is embedded.

## Review corrections

One fresh independent review identified four Important gaps: cached actor permissions after lock waits, text/metadata review-interval drift, unresolved consumed source values and an undersized editor cap. Six regression cases reproduced those and related history/recovery gaps. Fixes lock/reload the actor; persist the authoritative interval on each revision and every decision's due date; validate consumed inputs and labelled placeholders; align generation/editor limits at 200,000 characters; normalise Windows newlines and count mixed reordering; and recover decision forms separately from unsaved edits. The complete regression suite also caught a legacy download route-name collision, fixed with a dedicated controlled-documents prefix and a route regression. No unresolved review items remain.

The reviewer did not assess practitioner suitability, legal/licensed ISO conformance, operational effectiveness, certification, individual risk acceptance, production commissioning or later registers/automation. Those remain explicit preparation/pilot/release boundaries; runtime/database/browser evidence is supplied by the implementation checks.

Final evidence: focused controlled-document suite 27 tests / 204 assertions; full SQLite and MariaDB suites 162 tests / 1,243 assertions each. Browser eight-document generation, edits, exact approval, no-change review, risk criteria, three-month interval and private text/HTML exports passed. Invalid-return recovery and 390px layouts passed. Formatting, Blade compilation, JavaScript syntax, Composer validation, additive migration status and whitespace passed. The development database was backed up with existing counts preserved. Main local runtime remains available; isolated fixture server stopped. Local feature-branch checkpoint only; no merge, push or deployment.
