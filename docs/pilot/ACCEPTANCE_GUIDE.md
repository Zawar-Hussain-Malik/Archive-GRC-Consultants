# Pilot acceptance and commissioning evidence

Status: engineering review draft. This guide supplies a repeatable evidence structure. It contains no practitioner sign-off, normative standard text, approved retention durations or measured pilot outcome. Use with the [local readiness assessment](READINESS_ASSESSMENT.md) and original [product design](../superpowers/specs/2026-12-12-iso27001-platform-design.md).

## Establish the permitted pilot

Record an actual pilot owner, client authority, qualified practitioner, operations owner, source-material permission basis, selected standard edition/content rights, scope and environment before real-client use. Keep credentials and identifiable source documents in their authorised private stores; reference them by approved locators rather than embedding them in this repository.

Choose the population and sampling basis, expected outcomes and comparison baseline before measuring results. Start in an isolated synthetic/copied database for engineering rehearsal. Do not seed, wipe or repurpose the development application database or the integration test database as a shared pilot environment. Provision a separate authorised pilot environment when the owners and operational controls are ready.

The current workflow is manual/local; external AI remains disabled. Scanned-PDF OCR, broad semantic extraction, connectors and production commissioning are not established capabilities. Preserve an explicit manual path for missing/ambiguous/unreadable information.

## Practitioner workflow inventory

This is a product inventory for the reviewer to map against the permitted standard. Clause/control references, sufficiency, omissions and review decisions must be supplied or confirmed by the practitioner. Existing tests demonstrate software behavior, not normative coverage or operating effectiveness.

| Product area | Implemented workflow and evidence to inspect | Review work still required |
| --- | --- | --- |
| Company/context/scope | Approved company revision and module activation; explicit context and scope | Completeness, scope boundaries, obligations and relevant organisational context |
| Leadership and authority | Named client owners/approvers and recorded release, risk and review mandates | Actual authority/delegation and leadership evidence beyond a portal approval |
| Planning and risk | Approved method, assets/risks/treatments, separate observed residual assessments and finite acceptance | Method suitability, input quality, business decisions, necessary controls and risk criteria |
| Applicability and policies | Original controlled templates, exact policy versions, SoA decisions and approvals | Permitted mapping/content, organisation-specific adequacy and justification of inclusions/exclusions |
| Support and awareness | Controlled reviews, competence criteria, actual assessments and exact policy acknowledgements | Competence evidence, awareness coverage, participant population and assessor qualifications |
| Operating evidence | Private approved evidence, period metadata, owner tasks, supplier/access reviews, incidents/changes/exceptions | Sampling, actual execution, coverage, effectiveness and relevant missing processes |
| Evaluation and review | Actual metrics, independent audit reports/findings and management meeting records | Independence, actual meeting/performance evidence, required inputs and decision sufficiency |
| Improvement | Corrections/cause/actions, owned follow-ups and separate effectiveness decisions | Adequate cause analysis and actual sustained effectiveness before closure |
| Auditor release | Immutable selected pack, historical definitions, omissions, exact grants and retention-controlled attachments | Appropriate scope/period/audience, completeness needed by this audit and acceptance of disclosed gaps |
| Retention and client exit | Separate import/evidence policies and disposal holds | Contractual selections, remaining full-client exit/disposal work, shared dependencies, providers and restored-data deletion behavior |

For each review item record: product/source reference, applicable permitted requirement reference, evidence examined, sample/population, reviewer identity and competence basis, date, conclusion, unresolved gap, action owner and target date. An unchecked item means not assessed. A missing feature remains a gap; documentation or approval cannot implement it.

## Execute one linked operating and review cycle

Use genuine participant actions in a permissioned pilot. Engineering rehearsal may use labelled synthetic accounts, bodies and dates; retain that label in every result. Capture source IDs/hashes and authoritative decisions rather than screenshots alone.

| Step | Action and expected distinction | Evidence to retain |
| --- | --- | --- |
| 1. Access and onboarding | Authorise the module; approve company and scope through the client workflow | Grant/client/programme IDs, baseline revisions/approvals; second-tenant and readonly access checks |
| 2. Approved preparation | Generate/review the needed original documents; confirm risk-method parameters; review SoA inclusion/exclusion reasons | Exact approved document/method/SoA releases, named decisions and unresolved content gaps |
| 3. Risk and treatment | Review actual assets/risks and planned treatment; record actual execution separately; approve observed residual evidence and explicit finite acceptance if required | Linked risk/treatment/observation/acceptance IDs, method, evidence and authority decisions; do not infer execution from plan approval |
| 4. Evidence and recurring work | Select actual approved retention; upload authorised period evidence; run owned tasks through their source workflow | Policy selection, exact evidence revision/artifact hashes, period/scan/availability states, task IDs and actual decisions |
| 5. Supplier/access/learning review | Plan obligations, record actual observations/coverage/participation and named decisions | Profile/scope/requirement release, period and submission IDs, assignment/population basis, separate competence/awareness outcomes and follow-up IDs |
| 6. Operational records | Exercise applicable incident/change/finite-exception requests and actual results | Request/result/decision IDs, real dates, named mandate, execution outcome and follow-up; record inapplicable scenarios without fabricating an incident |
| 7. Objectives | Define the method/target, submit an actual observation and review the exact result | Definition/measurement/decision IDs, value, coverage, evidence and target-miss action where applicable |
| 8. Audit and improvement | Use an authorised independent auditor; accept actual sampled report/findings; complete owned corrections and separate effectiveness review | Audit/report/finding/action IDs, sampling basis, evidence, independent effectiveness decision and unresolved findings |
| 9. Management review | Capture inputs, record actual meeting analysis/decisions and obtain named-chair approval | Plan/input-package/actual approval IDs, attendees/mandates, analysis, outcomes and owned follow-up tasks |
| 10. Auditor pack | Select the audit period/sections, inspect exact historical/current sources and omissions, submit/correct/release under the named authority | Pack/revision/hash/release-decision IDs, public JSON/print, exact source references, approved audience and limitations |
| 11. Restricted sharing | Provision a dedicated auditor-only account and explicitly grant a selected revision with UTC expiry | Exact grant/revision/expiry; reject ordinary workspace/foreign recipient access; prove expiry/revoke/selected withdrawal and newer-version independence |
| 12. Retention and source change | In the authorised isolated rehearsal, make one selected attachment unavailable and change a live source | Prior frozen body/hash unchanged; later attachment blocked; fresh approval requires recapture; old metadata and omissions remain explicit |

Use direct source workflows to finish source-owned tasks. Completing a follow-up must not rewrite the original failed/partial outcome. Outstanding gaps remain visible in review and release evidence. A limited pack can be explicitly approved with missing/omitted material, including a missing approved SoA, but this does not establish the completeness required by a particular audit.

## Collect meaningful pilot measurements

For each comparable workflow record:

| Measure | How to record it |
| --- | --- |
| Population and sample | Counts, inclusion/exclusion reasons, document/record volume and complexity |
| Manual baseline | Actual combined client-plus-consultant minutes at comparable quality, plus who performed/reviewed it |
| Assisted effort | Actual preparation, review, questions, corrections and follow-up minutes, including practitioner rework |
| First-pass acceptance | Accepted without correction / submitted, with both counts and correction reasons |
| Source support | Proposed facts with traceable supporting origin / proposed facts; reference-checked incorrect or unsupported facts separately |
| Extraction quality | Correct source-supported critical facts / reviewed proposals and expected reference facts; unreadable/conflicting material and manual handling separately |
| Cycle outcome | Time to approved initial pack, actual operating/review completion, outstanding/overdue work and remaining gaps |
| Cost | Actual infrastructure/storage/processing effort and excluded work; do not invent model/OCR savings for disabled capabilities |

The product design's proposed quality gates are targets for an agreed corpus, not current achieved results. Record numerator/denominator and exclusions. No automation percentage, time saved, certification or effectiveness claim follows from passing automated tests.

## Commission operational controls before real release

The operations owner must provide actual evidence of the hosting root/TLS/proxy trust boundary, private storage permissions, imports worker, all three hourly commands, approved external delivery, scanner pass/quarantine/unavailable cases, and failure/restart monitoring. Command registration and configuration flags alone are insufficient.

Retain a redacted `php artisan app:preflight --profile=production --json` report alongside that evidence. Its zero exit means configuration checks passed, not that any manual gate was verified. Fix reported configuration problems through the authorised commissioning process and rerun; the diagnostic itself does not repair configuration or supply missing implementation/evidence. Record the code revision and actual assessment date with the report. Use the local profile for development prerequisites, not as a substitute production profile.

Record explicitly approved backup cadence/retention, recovery point/time objectives, holds, access ownership, provider/backup disposal and restore drill cadence. These values come from authorised business/contractual decisions; the earlier guide's example durations are not automatically approved requirements.

Restore a paired database and private-file recovery set in an isolated environment. Validate schema/release compatibility, representative row counts and exact hashes/downloads, tenant isolation and restricted auditor grants. Confirm expired/revoked grants and applicable disposal decisions cannot silently reactivate. Full client-exit and restore-time deletion support remains a product gap to implement and validate before claiming it works.

Do not reverse migration018 while auditor-role accounts remain. Older code can misinterpret that restricted role; an authorised operator must explicitly migrate the affected accounts before a compatible rollback. Revocation stops later portal access; downloaded copies remain subject to the chosen confidentiality/handling arrangements.

## Review record

| Decision | Current status |
| --- | --- |
| Practitioner mapping accepted | Not reviewed; reviewer and evidence not yet supplied |
| Pilot sources permitted and expected answers agreed | Not supplied |
| Complete pilot operating cycle accepted | Not performed on a permissioned real-client pilot |
| Measured pilot outcomes accepted | Not measured |
| Production controls commissioned | Not verified |
| Remaining product/release gaps resolved | Open; record actual owners/actions rather than marking the guide complete |
| Release authorised by accountable owner | Not requested or granted |

Keep signed/approved evidence in the organisation's authorised record store and link its controlled locator. Do not add real signatures or confidential source bodies to this repository.
