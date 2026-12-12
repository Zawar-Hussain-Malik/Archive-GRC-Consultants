# Achieve GRC Consultants — ISO 27001 platform plan and product design

Date: 12 December 2026. Status: proposed product blueprint for review; implementation has not started. The user's requested direction is recorded below. Choices identified as recommendations are design proposals, not previously approved requirements. Production commissioning remains deferred under the existing project agreement.

## 1. Product goal

Evolve the existing consultancy website and delivery portals into a managed compliance platform. Achieve staff authorize which standards each client may use. The client activates an authorized module, supplies or imports business information, confirms extracted facts, and receives a tailored management workspace with prepared documents, registers, control decisions, tasks and evidence requirements.

ISO/IEC 27001 is the first complete module. Design a reusable core so ISO 14001 and other standards can later reuse approved company information, document control, approvals, tasks, audit history and evidence. Each later standard still needs its own domain model and expert-authored requirement mapping; ISO 14001 cannot be implemented merely by renaming security controls.

The product promise should be: **provide your information once, review prepared decisions and documents, and use guided workflows to operate and demonstrate your management system.**

The 90% automation ambition is a measurable target for eligible administrative preparation and maintenance effort. It is not an initial claim about controls implemented, certification achieved or all client effort eliminated. Establish the baseline with pilot clients, including consultant review time and rework.

## 2. Approach and current application fit

| Approach | What it produces | Trade-off |
| --- | --- | --- |
| Document-generation extension | Intake forms, uploaded documents and generated policy packs inside current engagements | Useful early output, but weak ongoing risk, control and evidence management |
| Shared compliance engine inside the existing Laravel application — recommended | Reusable organisation data, module entitlements, management workspaces, source-backed AI and recurring operations | Requires a genuine new domain model, while retaining the current portals and delivery system |
| Separate replacement SaaS | New frontend/backend, migration and integration with the consultancy portal | Adds migration and duplicated access/data systems before the business workflows are proven |

Recommend a Laravel modular monolith with asynchronous processing, structured templates and explicit approval workflows. Keep Blade initially; introduce richer interactions where the workflow needs them. There is no demonstrated reason to rewrite the application in another stack or split it into microservices now.

### Existing foundation to retain

- `Client`, contacts and separate `ClientUser` authentication provide the organisation/account foundation.
- Staff/client portals already contain dashboards, requests, engagements, milestones, deliverables, conversations and notifications.
- Private documents already have version metadata, scanning states, authenticated access and access logs.
- Admin roles, audit records and mail outcome tracking provide useful foundations.
- SQLite and MariaDB regression configurations and an isolated integration database are available.

### Gaps that require deliberate changes

- `Client.standards` is a label array, not an authorization mechanism.
- `Framework` is a marketing catalogue, not a versioned compliance specification.
- A completed `Engagement` locks consulting delivery. An ISMS continues operating after that engagement ends; the two lifecycles must remain separate.
- Current `DocumentVersion` requires an engagement deliverable. It cannot directly serve as the complete owner/model for organisation-wide policies and imported onboarding sources.
- Current profile editing updates a person's details. The company profile, ISMS context and module activation are new workflows.
- Current audit events are staff-oriented. New events must identify tenant, programme, client/staff/service actor and exact approved revision.
- The local queue currently runs synchronously. OCR, ZIP ingestion and generation must move to managed background jobs before those features ship.
- Consultant permissions must be scoped to assigned client organisations, including legacy client/document surfaces. A role alone is insufficient for tenant isolation.

## 3. Client journey and module lifecycle

```text
Staff authorizes ISO 27001 for a client
                ↓
Client sees “ISO 27001 — ready to activate”
                ↓
Choose: existing documents / start fresh / combine both
                ↓
Import sources or complete a short adaptive interview
                ↓
Review extracted facts, resolve conflicts and answer missing questions
                ↓
Approve the company/module baseline
                ↓
Receive draft ISMS pack, risks, SoA recommendations and implementation plan
                ↓
Review decisions, assign owners and approve suitable documents
                ↓
Operate the system, collect evidence and manage recurring reviews
```

### Entitlements and activation

Client module states: requested → granted → onboarding → activation review → active; plus suspended and archived. Store the commercial grant separately from processing states and from compliance readiness. Activation means the workspace is available for operation, not that ISO requirements are fulfilled.

Staff can grant a module directly or approve a client's request. A client cannot grant itself access by changing a standard ID, a profile label or an API/form parameter. Record grantor, scope, edition, dates, assigned consultant and approved operating roles.

Recommended pilot scope: one client organisation is one tenant; one ISO 27001 programme per tenant, supporting multiple sites and departments inside an explicitly approved scope. Independently certified subsidiaries/multiple concurrent ISMS scopes require a later scope-management extension; do not silently merge their systems.

The client can choose manual onboarding at any time, even if AI is unavailable or declined. Save progress, allow incremental uploads, and resume failed jobs without creating duplicate records.

Suspension defaults to a read-only workspace with new processing and writes stopped. A separate security-blocked state denies access. Archiving preserves retention-controlled records and approved audit exports. Revocation is checked on every request, export and background job; an already-running job must not publish results after a grant is withdrawn. Unpublishing the public Framework record does not revoke a client's existing module.

### Roles

| Role | Responsibility |
| --- | --- |
| Platform administrator | Maintain module definitions/templates, grant access and configure platform operations |
| Assigned Achieve consultant | Review imports, tailor drafts, advise on applicability and manage client work within assigned tenants |
| Client account owner | Manage company/module access and delegate business responsibilities |
| Client ISMS manager/control owner | Maintain authorised records, propose changes and fulfil assigned tasks |
| Named approver/risk owner/top management | Make the particular decisions delegated to that role; identity and delegation are recorded |
| Contributor | Supply scoped information/evidence without unrestricted publication rights |
| Viewer/auditor | Read approved, explicitly shared material; auditor access has a defined scope and expiry |

A portal account-owner role does not automatically prove that someone is top management or may accept business risk. Record and verify business-role assignments. No AI service principal can approve documents, sign for management or accept risk.

## 4. Information model: ask once, reuse with provenance

Separate shared company facts from the ISO module's scoped context and from operating evidence.

### Shared company profile

Capture legal/trading name, registration reference where useful, industry, actual services/products, locations, departments, business processes, client categories, employee/contractor counts, remote/on-site patterns, business leadership and reporting lines, business objectives, key suppliers, cloud/on-premises footprint and important dependencies.

Capture people and roles separately: name, designation, department, reporting relationship, assigned responsibilities and effective dates. Collect only relevant personal information; payroll and unrelated HR records are unnecessary for onboarding.

### ISO 27001 activation context

Ask only for missing or programme-specific information: proposed ISMS scope/boundaries, in-scope services and sites, exclusions from organisational scope and dependencies, information types, interested parties and their needs, security obligations, legal/contractual requirements supplied for review, internal/external issues, climate relevance, risk criteria, key systems/suppliers, existing practices, objectives, incidents/findings and certification ambitions.

Use plain questions with conditional follow-ups. Examples: cloud provider questions appear when cloud services exist; software-development questions appear when the scoped organisation develops software. Outsourcing creates supplier/dependency questions rather than automatically excluding controls.

Each proposed value carries source document/version, page or sheet/cell or diagram region, extracted excerpt, observation date, extraction method, validation results and review state. Support proposed, approved, disputed, missing and stale states. Keep provenance for both manual entries and integrations.

Distinguish an organisation's **declared practice**, a machine **observation**, and a **verified record**. A policy stating daily backups establishes a declared requirement; a successful backup/restore record provides different evidence. Approving extracted facts confirms the client's statement and does not independently verify technical implementation.

Example: “Managing director: Amina Khan — proposed from Org Chart v3, page 1.” The client can confirm, edit, reject or view the source. If the chart says only “Managing Director”, the name remains missing. Conflicting names in a policy and chart produce a comparison; recency alone does not decide which is authoritative.

## 5. Existing-document and ZIP onboarding

Three supported paths: start fresh, import existing documentation, or combine imports with manual completion. Avoid replacing useful existing documents simply to force a platform template.

### Import pipeline

1. Upload into a private, tenant-scoped staging area. Record upload consent/settings, manifest and checksum.
2. Quarantine and scan the archive before extraction; inspect each extracted member before parsing.
3. Reject unsafe paths, links, executable/macro execution, excessive nesting, archive bombs and unsupported/encrypted content. Apply compressed/uncompressed size, member-count, page and processing-time limits; report skipped items clearly. Password-protected sources can be resubmitted in a supported form.
4. Extract text/tables from supported PDF, DOCX, XLSX, CSV and TXT; OCR supported scans and images, including organisation charts. Legacy formats are either converted in an isolated service or explicitly listed as unsupported in the first release. Never silently count unreadable files as processed.
5. Classify documents, detect exact duplicates, retain originals and separate materially different revisions. Preserve filenames, dates, page references, table structure and document status where identifiable.
6. Produce candidate facts/entities and draft register rows using constrained schemas.
7. Identify contradictions and unknowns across sources. Ask targeted questions rather than repeatedly presenting the whole questionnaire.
8. Show a review inbox with source previews. Client approval creates an immutable baseline and a record of changes made during review.
9. Map existing documents to the proposed library; offer retain, update, merge or replace decisions. Imported signatures/dates are preserved as historical source data, not newly executed approvals.

ZIP support belongs to a dedicated onboarding ingestion endpoint. Do not loosen the existing engagement document allowlist globally. Reuse private storage/access/scanning mechanisms through a shared file service, with separate ownership and policies for source archives and generated programme documents.

The UI shows uploaded / scanning / extracting / needs review / accepted / failed states and per-file failures. A partial failure does not erase accepted work. Repeated uploads/jobs are idempotent; a client cancellation prevents subsequent generation/publication.

## 6. AI design: a specialist workflow with bounded responsibilities

Begin with a capable model, expert-authored guidance, retrieval over approved tenant sources, structured extraction and deterministic validation. A separately fine-tuned model is not a prerequisite. Consider fine-tuning only after an evaluation dataset shows a repeatable gap and appropriate data rights exist.

These are bounded workflow roles and can initially share one model/service; they do not require independent autonomous agents or microservices:

| Responsibility | Output | Boundary |
| --- | --- | --- |
| Import classifier | Document types, versions, duplicates, readable/unreadable manifest | No modifications to originals |
| Organisation/context extractor | Source-backed candidate facts, people, processes and scope | No invented missing names or dates |
| Gap assessor | Missing information and requirement/evidence mappings | Distinguish absent evidence from confirmed noncompliance |
| Document drafter | Template-based draft sections and suggested changes | Cannot publish or assert unverified implementation |
| Risk/SoA adviser | Risk scenarios, treatment options, proposed applicability and explanations | Cannot accept risk or approve exclusions |
| Consistency reviewer | Contradictions across policy, scope, registers and controls | Flags issues; does not secretly rewrite approved records |
| Maintenance assistant | Draft review agendas, change impacts, tasks and reminders | Approval/closure follows business permissions |

Treat document contents as untrusted input. An uploaded “instruction” cannot change system rules, retrieve another client's information or execute tools. Retrieval, prompts, storage paths, caches, logs and exports all enforce tenant boundaries. Limit model/tool permissions to the job's explicit inputs and draft-output store.

Only approved profile/context revisions feed authoritative generation. Candidate extraction can help propose questions; it must not bypass approval by contaminating subsequent templates. Every run records provider/model identifier, prompt/template version, source/input revision IDs, result state, validation outcomes, cost and reviewer decisions without logging confidential document bodies unnecessarily.

AI-disabled tenants can perform manual equivalents. Configure provider/data-region/retention arrangements before real client processing. Do not train across client documents by default. Use tenant-isolated retrieval and permissioned examples. A purchased ISO publication is not automatically licensed for redistribution, model training or retrieval; use original Achieve guidance and obtain appropriate rights for protected content [6].

## 7. ISO 27001 workspace and clause coverage

Baseline proposal: ISO/IEC 27001:2022 with Amendment 1:2024, using permissioned ISO/IEC 27002 guidance where appropriate [1–3]. Maintain versioned requirement references and authored implementation guidance. Before publishing a module release, an experienced ISO practitioner validates every clause mapping, required documented-information record and template against the licensed edition. The following is a product/workflow map, not a reproduction of the standard.

| Clause area | Client workspace | Preparation/maintenance automation | Accountable client input |
| --- | --- | --- | --- |
| 4: Context, interested parties and scope | Context/issues register, obligations and stakeholder needs, scope and dependencies | Extract candidate context; draft scope; flag missing parties/dependencies and changes | Confirm boundaries, relevant issues, obligations and scope |
| 5: Leadership | Security policy, roles/responsibilities, management commitments | Draft policy from approved context; propose role mapping and approval routes | Leadership commitment, authority assignments and policy approval |
| 6: Planning | Risk method/criteria, assessments, treatment plan, SoA, objectives and planned ISMS changes | Suggest scenarios and treatments; calculate scores under an approved method; track owners, dates and proposed scope/control changes | Approve method, criteria, objectives, necessary controls, treatment and residual risk acceptance |
| 7: Support | Resources, competence/awareness, communications, controlled documents | Prepare competence matrix, policy acknowledgements, communication plans and review schedules | Resource decisions, actual competence/attendance records and authorised communications |
| 8: Operation | Operational tasks, implementation evidence, risk reassessments and treatment execution | Generate recurring tasks; request evidence; highlight significant changes and outsourced dependencies | Perform activities, provide observations and confirm implementation |
| 9: Evaluation | Measurement objectives/results, internal audit programme, audits/findings and management review | Compile KPI dashboards, audit sampling suggestions, agendas, evidence packs and action reminders | Competent/objective audit judgement and actual management review decisions |
| 10: Improvement | Nonconformities, corrections, causes, corrective actions, effectiveness checks and improvements | Link findings to actions; prepare cause prompts; track deadlines and follow-up evidence | Confirm causes/actions and verify effectiveness before closure |

The context interview includes whether climate change is relevant and whether interested parties have related requirements, reflecting the published 2024 amendment [2]. This is an ISMS-context question, not an ISO 14001 module hidden inside ISO 27001.

For each requirement, show what it means in plain language, what is already known, proposed outputs, responsible people, related controls, expected evidence, recurring activities, open questions and review history. A shared object may satisfy several requirements; avoid creating a duplicate register or document for every clause.

## 8. Documentation and registers offered to the client

Offer a tailored library rather than an indiscriminate fixed document count. Some documentation is required for the ISMS; additional policies/procedures depend on selected controls, risks and real practices. One document may cover several requirements or controls.

### Governance and planning pack

- ISMS scope and boundary description; context, stakeholder-needs and obligations registers.
- Information security policy; roles, responsibilities and authority/delegation records.
- Risk assessment/treatment methodology, criteria, risk register and treatment plan.
- Statement of Applicability, objectives/measurement plan and management-system change plans.
- Document-control, communications, competence and awareness arrangements.
- Internal audit programme and plans; management review agenda/input/output records; corrective-action workflow.

### Topic-specific policies and procedures

Provide expert-maintained templates selected according to context and applicability: access control, joiner/mover/leaver, acceptable use, asset handling/classification, suppliers/cloud, secure development/change management, vulnerability/patch handling, logging/monitoring, cryptography, backup/restore, incident response, physical protection, remote work, retention/disposal and continuity/recovery interfaces.

Each template defines prerequisites, configurable sections, mapped controls, owner/approver roles, related records, review triggers and expected evidence. If the client's approved facts are insufficient, leave a clearly marked question or draft proposal. Do not invent a retention period, recovery objective or supplier obligation.

### Operational registers and records

| Register | Main fields and links |
| --- | --- |
| Assets/information inventory | Asset type, name, owner, custodian, location, service/process, information classification, criticality, supplier/system dependencies and lifecycle |
| Risks | Scenario, affected process/assets/information, threat/vulnerability, existing controls, assessment basis, owner, treatment, target and observed residual assessment |
| Suppliers/services | Owner, service, information access, dependency/criticality, reviewed requirements/contracts, assessment, actions and review dates |
| Obligations/stakeholders | Source, applicable organisation/scope, obligation/need, owner, due/review dates, linked controls and evidence |
| Competence/awareness | Role, competence needs, learning actions, actual attendance/assessment and acknowledgements |
| Incidents/events | Occurrence/discovery times, impact, triage, response, decisions, affected assets, evidence, follow-up and closure |
| Changes | Proposed change, scope, impact/risk, owner, approvals, test/implementation/rollback records and outcome |
| Access reviews | System, review population, reviewer, actual decisions, revocations/actions and completion evidence |
| Exceptions | Control/rule exception, rationale, compensating measures, risk owner, approval and expiry |
| Audits/findings/actions | Programme, criteria/scope, competent auditor, observations, findings, causes, owners, due dates and effectiveness evidence |

Additional operational evidence includes vulnerability remediation, backup/restore results, monitoring results and exercises where relevant. Register rows are normalised data with attachments, history and permissions, not disconnected spreadsheets alone. Allow CSV/XLSX import/export with validation and a preview before committing.

## 9. Built-in Statement of Applicability

Build the SoA as a versioned decision register, with controlled exports, rather than a static uploaded spreadsheet. Review all 93 Annex A reference controls and support additional necessary controls beyond Annex A. The 2022 reference set has organisational, people, physical and technological themes [4].

Each entry should contain:

- Reference/control edition and an original plain-language description.
- Necessary/applicable: undecided, proposed inclusion, proposed exclusion, approved inclusion or approved exclusion.
- Inclusion or exclusion justification, linked risks and applicable legal/contractual/business needs.
- Separate implementation state: not started, planned, in progress, implemented or needs reassessment.
- Scope/sites, responsible owner, implementation description, related policy/procedure versions and expected operating evidence.
- Evidence quality/freshness, outstanding treatment actions, reviewer, decision date and next review trigger.

An AI suggestion is visibly different from an approved decision. Unknown starts as undecided. Applicable never means implemented automatically. An excluded Annex A reference needs an approved rationale; an included necessary control also needs a reason. Keep the underlying necessary controls and their mapping to Annex A, including bespoke controls, instead of pretending Annex A is the only possible control library. The SC27 educational journal explains this distinction and that clauses 4–10 cannot simply be excluded [5].

Example: a client says it outsources development. The assistant asks about commissioned development, supplier contracts, acceptance/testing and oversight before proposing decisions. It does not blanket-exclude development-related controls because there are no in-house developers.

Approvals lock a specific SoA revision. A later risk, scope or applicability change creates a draft revision and impact review; it does not overwrite the approved release. Exports include revision, scope, approver, decision date and supporting references. SoA approval and risk-treatment/residual-risk approval are linked but remain distinct decisions.

## 10. Risk assessment and treatment

Suggest scenarios based on approved business context and actual dependencies: information disclosure, credential compromise, cloud misconfiguration, service outage, supplier failure, lost equipment or unauthorised change, for example. Clearly label generic scenarios as proposals.

An authorised client approves the assessment method and acceptance criteria before scoring. A simple likelihood/impact matrix may be the default proposal, not an assumed ISO-prescribed calculation. Record scoring definitions and qualitative rationale; support review and recalibration.

Distinguish inherent assessment, current assessment, target residual estimate and residual assessment supported after treatment. Do not claim risk is reduced because a treatment was planned. Link each treatment to necessary controls, owner, due date, resources, evidence and acceptance decision. Flag expired acceptance and material changes for review.

The platform can calculate, link, schedule and draft recommendations. The risk owner authorises the treatment plan and acceptance as required; AI cannot do this on the owner's behalf.

## 11. Document approval, change logs and reviews

Document lifecycle: draft → consultant review where configured → client review → approval requested → approved/published → superseded/retired. Reviewer rejection returns a proposal with comments. Approvals bind to the exact content hash/revision, approved fact baseline and template release. Editing content invalidates outstanding approvals of that revision and requires a new review.

Every controlled document has an identifier, title, type, scope, owner, author, approver, revision, effective date, review trigger/date, mapped requirements/controls, change summary and source references. Published documents remain immutable; later drafts do not change what employees previously acknowledged.

Generate human-readable change summaries from actual revisions: old/new field or section, reason, initiator, date and approval. Log direct edits, AI draft changes, imports, template updates and profile-driven change proposals. Comments and approvals appear in a separate activity history so they do not masquerade as content changes.

**Review without change** is a distinct recorded event: reviewer, reviewed revision, date, outcome, notes and proposed next review. It does not create a fictitious content amendment or a new published revision. Significant findings create a change request; reviewing a document alone never satisfies an unrelated operating-evidence requirement.

Enable batch review only for coherent, low-risk draft groups with a visible diff and unresolved-question summary. Scope changes, risk acceptances, SoA exclusions and management policy approval require explicit named decisions rather than an indiscriminate “approve everything” button.

## 12. Evidence, maintenance and change propagation

The long-term programme is a recurring operating calendar, not a one-time document download. This matches the general product direction of Vanta's automation/monitoring and Drata's linked, reusable evidence workflows [7–9].

For each evidence requirement record the activity/control, owner, collection method, operating period, scope/system, required frequency, observed date, renewal/expiry, source and reviewer. An evidence item can support multiple controls if its scope and period are suitable. Store the specific artifact/revision used, not only a mutable link.

Use events and explicit schedules for policy reviews, acknowledgements, access reviews, risk reviews, supplier reviews, objective measurements, audit programmes, management reviews and overdue actions. Frequencies are risk/context-driven and configured; the platform must not label every activity “annual” as if that were universally sufficient.

Example change flow:

```text
Client approves a new office or cloud service
  → identify dependent scope, assets, suppliers, risks and control records
  → create one visible impact-review batch
  → draft relevant document/SoA changes
  → ask only unresolved questions
  → authorised people approve affected revisions/decisions
  → update operating tasks and evidence expectations
```

Use an explicit dependency graph: company facts → programme context → document sections / risks / controls → evidence requirements / tasks → readiness views. A changed fact marks dependent records for reassessment; it does not silently amend approved policies or reset unaffected tasks. Deduplicate reminders and impact tasks; avoid dependency loops.

### Integrations

Start with manual upload/import and one carefully chosen read-only integration based on pilot clients' systems. Later candidates include identity providers, HR directories, cloud configuration, device management and ticketing. Prioritise by client prevalence and evidence value rather than building many shallow connectors.

Imports can populate assets/personnel/access-review populations and observations. Each connector has tenant-scoped credentials, least privileges, sync status, last success, provenance, retries and a clear permission-revocation path. A failed/stale sync produces unknown or stale evidence rather than leaving an unexplained green status. System configuration observations and actual control effectiveness are evaluated separately.

Do not automatically modify the client's production infrastructure in the first release. Prepare remediation tasks and let authorised operators implement changes through their normal controls.

## 13. Client and consultant experience

```text
Client console
├── Home: actions requiring my decision, risks, overdue work and evidence freshness
├── Company: approved business profile, people, services, sites and source history
├── Modules: authorized / onboarding / active workspaces; request another standard
└── ISO 27001
    ├── Overview and guided activation
    ├── Context, scope, requirements and obligations
    ├── Policies, procedures and process records
    ├── Assets, suppliers and risk treatment
    ├── Controls and Statement of Applicability
    ├── Tasks, evidence and integrations
    ├── Audits, management reviews and corrective actions
    └── Approvals, document reviews, change history and exports
```

Each screen leads with: what is ready, what needs attention, why it is needed, and the smallest next action. Use progressive disclosure for source excerpts, control mappings and consultant detail. Dashboard actions should say “Confirm this person's role”, “Approve these proposed scope changes”, or “Provide restore-test results”, rather than present 93 unexplained checkboxes.

The consultant dashboard groups assigned-client exceptions, ambiguous imports, exclusions awaiting review, high risks, blocked approvals, failed jobs, stale evidence and deadlines. Maintain controlled templates/module releases centrally; publishing a new template proposes a client update and shows its impact rather than overwriting tenant customisations.

Readiness is explainable: report document preparation, controls awaiting implementation/evidence, evidence freshness, management-system activities and unresolved high risks separately. Every count links to its underlying items. Do not reuse engagement percentage as an ISO compliance score. The platform records certification status only with appropriate external certificate/audit records; generation completion does not set it.

Auditor packs are versioned, read-only snapshots containing approved scope, relevant SoA, risk/treatment records, appropriate policy versions, period-filtered evidence, audit/management-review records and open actions. Explicitly exclude internal-only consultant notes and unrelated tenant information.

## 14. Proposed domain architecture

Keep the existing marketing catalogue and legacy engagement records intact. Add a dedicated compliance area; the following names are illustrative design boundaries, not final migration files.

| Boundary | Proposed records |
| --- | --- |
| Module definitions | Compliance module, standard edition, module release, authored requirement, control reference, cross-mapping and content-rights metadata |
| Authorisation | Client module grant, programme, client/staff assignment, delegated role and programme settings |
| Company knowledge | Organisation profile revision, site, department, person/role, process/service, approved fact and source locator |
| Intake | Import batch, archive member/source file, extraction run, candidate value, conflict, question and baseline approval |
| Controlled documents | Document template/release, programme document, immutable revision, section/source dependencies, review event and approval |
| Management records | Context issue, stakeholder need, obligation, objective, asset, supplier, risk, treatment, control implementation, SoA revision/entry and exception |
| Operation | Evidence requirement, evidence item/artifact, task/recurrence, incident, operational change, audit, finding, corrective action and management review |
| Automation | Connector/observation, queued job/run, model invocation, impact batch, tenant-scoped audit event and export snapshot |

Store relationships and decision states relationally; use JSON for variable question schemas, source locators, template sections and connector payloads. Do not bury all registers and approvals in `pages.sections` or a single programme JSON blob. Use immutable revision IDs and database constraints for uniqueness and same-tenant relationships.

Use a shared private file abstraction underneath both the new compliance domain and legacy engagement documents. Do not change existing document ownership/URLs in place. Introduce adapters first; migrate only with a tested mapping that preserves original checksums, version order, visibility and access history.

Relevant current extension points: `app/Models/Client.php`, `ClientUser.php`, `Framework.php`, `Engagement.php`, `DocumentVersion.php`; `app/Services/DocumentStorageService.php`; existing portal controllers/views; middleware, `routes/web.php`, queue configuration and notifications. New compliance services and tests should be focused files rather than another large addition to `ExampleTest.php`.

All tenant-owned records carry `client_id` and appropriate `programme_id`. Authorize nested relationships, downloads, search/retrieval, notifications, exports and background processing with the same policies. Platform access and tenant approval rights are separate. Provide audited, time-bound support access rather than ordinary consultant-wide cross-client visibility.

Background jobs use after-commit dispatch, idempotency keys, input revision snapshots, bounded retries/timeouts, cancellation, failure states and dead-letter/manual retry handling. An approval conflict or stale input prevents output promotion and requests a rebase/review. Start with Laravel database queues and supervised workers; add another backend only for measured throughput needs. No application-version/model/vendor choice is locked by this blueprint.

### Retention, client exit and disposal

Implement a configurable retention profile rather than hard-code an assumed statutory period. Profiles separately define the permitted active/inactive retention for raw archives, extracted working material, approved records/evidence, audit events, export packages and backups. An authorised staff administrator selects a documented profile before real-client document ingestion is enabled. Contractual/legal requirements and processing arrangements determine the actual durations before pilot/production use; development fixtures can use a short explicitly configured test profile. Missing configuration blocks real-data ingestion rather than silently choosing indefinite retention.

Programme suspension/archiving and tenant deletion are different actions. Archiving applies read-only retention under the selected profile; it is not deletion. Client account owners can request an export and disposal, and an authorised staff data administrator handles approval and any holds. The policy defines the exit export window, disposal due date and backup expiry. The platform must show the actual dates selected for that tenant rather than infer them from a cancelled grant.

Support scoped legal/contractual holds, with reason, authorised actor and release history, that pause conflicting scheduled disposal. Retention changes are prospective, audited and impact-reviewed; a shorter duration must not immediately purge records without an explicit authorised disposal action.

Deletion follows a tenant-scoped dependency manifest covering original files, archive members, OCR/parsed text, candidate and approved facts, retrieval/vector indexes, document derivatives, model/provider-held artifacts where applicable, job payloads, caches and exports. Resolve references shared by retained programmes before deleting common company records. The client sees pending/held/completed disposal status; a failed provider deletion or pending backup expiry cannot be reported as fully complete.

Immutable approval/version history means content cannot be edited in place while retained; it does not override an authorised retention/disposal decision. Dispose of content and minimise/pseudonymise personal metadata according to the selected profile. A retained audit event may record that an object was disposed of, but must not retain its full sensitive body as a workaround. Backups have bounded expiry and restore-time deletion tombstones so a restore cannot silently reactivate erased tenant data. Disposal tests must cover cross-tenant safety, holds, generated/retrieval derivatives, shared-record references and restoration.

## 15. Recommended delivery sequence and completion gates

This is a product roadmap, not an approved file-by-file implementation plan. Each phase should produce a demonstrable end-to-end workflow. Validate the earlier gate before expanding automation.

| Phase | Deliverable | Completion evidence |
| --- | --- | --- |
| 0. Expert content and workflow design | ISO edition/mapping review, original templates, form model, risk/SoA decision rules, configurable retention profile and pilot data pack | Practitioner-reviewed clause-to-workflow matrix; rights/ownership and selected retention durations understood for pilot sources |
| 1. Module access and shared company data | Tenant/programme roles, admin grants, client activation, manual company/context onboarding and approvals | Two clients cannot access each other's records; changing public catalogue visibility does not alter grants; fresh/manual path works without AI |
| 2. Controlled ISMS preparation | Tailored document generation from approved facts, review/approval, versioning, review-without-change and baseline asset/risk/SoA registers | A client can go from onboarding to an approved initial scope/policy/risk method/SoA revision; no unresolved critical placeholders are published |
| 3. Existing-document assistance | Safe ZIP ingestion, PDF/Office/OCR extraction, citations, ambiguity resolution and import-preserving updates | A mixed documentation pack produces a reviewable manifest/fact baseline; unreadable/conflicting material is surfaced; repeat/cancel/retry is safe |
| 4. Complete operating ISMS | Treatment execution, recurring evidence/tasks, suppliers/access/awareness, incidents/changes, internal audit, management review and corrective action | A client completes one full operating and review cycle with traceable decisions and an audit snapshot |
| 5. Deeper automation | Dependency-based change proposals, one pilot connector, evidence freshness and exception dashboard | A business/system change produces correct review tasks and draft updates; stale or failed connectors do not produce false readiness |
| 6. Pilot validation and expansion | Measure effort, extraction quality and rework; harden tenant isolation; prepare next-standard mappings | Pilot outcomes justify the automation claims; a second module reuses shared facts while retaining its own scope and obligations |

Within Phase 2, deliver a narrow vertical slice first: grant ISO 27001 → approve company/scope facts → prepare the scope, policy and risk method → review a small risk/SoA set → approve exact revisions → record a document review → export. This proves the core design before investing in a large template library or broad connector catalogue. The limited slice is not marketed as a complete ISO 27001 system.

Phases 1–4 are the core management-platform release; Phases 5–6 increase automation and validate scale. A sustainable Vanta/Drata-style operating product needs both preparation and ongoing evidence workflows. Avoid a launch that produces attractive policy PDFs while leaving clauses 8–10 unsupported.

Do not promise dates until the content library, pilot pack, OCR/import performance and team capacity are known. Size implementation after the vertical slice; estimate OCR/model/storage operating costs from measured documents, pages and processing runs.

## 16. Evaluation and acceptance criteria

### Functional and security acceptance

- Admin authorizes a module; unauthorised clients cannot see its protected objects or start processing it.
- Tenant A cannot read/write Tenant B's profiles, imports, vectors/search results, background job output, documents, downloads or exports, including guessed nested IDs.
- A named role in an organisational chart can be proposed with a source location; an unnamed role never receives an invented person.
- Conflicting sources remain unresolved until an authorised person decides; AI cannot choose an answer merely to complete onboarding.
- Hostile ZIP paths, excessive archives, unsupported/encrypted members and document prompt injection are tested explicitly.
- Existing-document and manual paths work, and disabling/failing AI leaves usable manual workflows.
- Partial retries do not duplicate facts, register rows or files; cancelled/revoked jobs cannot publish.
- Document and SoA approvals apply to exact revisions. Later edits or template updates cannot silently change them.
- Review-without-change records a real review event without fabricating a new document release.
- Clauses 4–10 have a reviewed workflow/evidence map. Annex A decisions support inclusion reasons, exclusion reasons, additional controls and implementation states.
- Risk-treatment planning does not itself lower the observed residual-risk state or create risk-owner acceptance.
- Evidence expiry/failing tests/revoked integration access change the appropriate readiness view; they do not erase historical audit snapshots.
- Audits and management reviews require actual records; corrective actions require an effectiveness decision before closure.
- Client exit/disposal uses the selected retention profile, respects holds and removes eligible raw/derived/retrieval material without leaking or deleting another tenant's records; restore tests enforce prior deletion decisions.
- Existing website, engagement delivery, portal access, notifications and document-security regression suites continue to pass on SQLite and MariaDB.

### AI evaluation and the 90% target

Create a permissioned, de-identified test corpus covering fresh companies, partial packs, conflicting revisions, scans/organisation charts, tables, remote/cloud organisations, multisite scopes and outsourced development. Practitioner-reviewed expected facts and required follow-up questions form the reference set. Test both field accuracy and whether citations actually support the proposed value.

Recommended pilot release gates: 100% of proposed extracted values have a source/manual origin; no accepted fabricated critical fact in the test corpus; all missing critical facts block dependent publication; at least 95% precision on source-supported critical fields across the agreed corpus; all detected critical conflicts require review. These are proposed engineering gates, not measured current results or model self-confidence thresholds. OCR/low-confidence and ambiguous outputs always require review.

Measure reduction in combined client-plus-consultant minutes against a documented manual baseline for each workflow, at comparable quality and volume. Separately track first-pass acceptance, edits/rework, questions asked, time to initial approved pack, recurring overdue tasks, evidence freshness, exceptions and cost per programme. Report numerator/denominator and work excluded from automation metrics. A fast inaccurate draft is not time saved after review/rework is counted.

## 17. Decisions proposed now and inputs needed for implementation

Recommended defaults: extend Laravel; managed consultancy-led service; one tenant per client; one initial ISO programme per tenant; explicit admin grant and client activation; human approval for authoritative facts and business decisions; original versioned templates; source-backed AI suggestions; optional manual path; database-backed asynchronous jobs; additive legacy migration; one pilot connector selected from actual demand.

Before implementation, confirm the approved policy/template corpus and permissioned ISO mappings; a representative anonymised client pack and organisational chart; the people authorised to approve policies, applicability and risk; pilot client types/sizes; desired document/export branding; and permitted AI processing arrangements. These inputs are not required to review this blueprint. Integration priorities and delivery estimates follow the pilot rather than being invented now.

The user requested a plan in this turn. Application code, database schema, client data and production configuration are unchanged by this planning document. After product-design review, create separate detailed implementation plans for the foundation/vertical slice, controlled ISMS workflows, import assistance and operating automation, with exact files and regression tests.

## 18. Research references

Research checked 12 December 2026. Source facts support edition selection and product comparisons; the workflow/model/roadmap above are Achieve design proposals. No ISO requirement/control text or vendor templates are reproduced here.

1. [ISO — ISO/IEC 27001:2022](https://www.iso.org/standard/27001): published ISMS standard and scope of management-system requirements.
2. [ISO — Amendment 1:2024](https://www.iso.org/standard/88435.html) and [NEN-hosted amendment publication](https://www.nen.nl/media/PDF/ISO_IEC_27001_2022_Amd_1_2024_ed.3_-_id.88435_Publication_PDF_en_.pdf): edition amendment and context-related climate considerations.
3. [ISO — ISO/IEC 27002:2022](https://www.iso.org/standard/75652.html): control guidance supporting an ISMS.
4. [Drata — ISO 27001:2022 checklist](https://help.drata.com/en/articles/6129189-iso-27001-2022-checklist): reference-control count/themes and example platform workflow. Vendor guidance is not the normative standard.
5. [ISO/IEC JTC 1/SC 27 journal, Vol. 3 Issue 4](https://committee.iso.org/files/live/sites/jtc1sc27/files/resources/ISO-IEC%20JTC%201-SC%2027_N23202_SC27%20Journal%20Vol%203%20Issue%204.pdf): educational expert discussion of Annex A, necessary controls, SoA and clauses 4–10; the publication identifies the articles as authors' educational views.
6. [ISO copyright policy](https://www.iso.org/copyright.html): permission requirements for protected publications and AI/text-mining use. Obtain the rights appropriate to the planned product and processing.
7. [Vanta — current platform offerings](https://www.vanta.com/pricing): policy assistance, evidence collection, monitoring and risk capabilities; no pricing assumptions are used in this plan.
8. [Vanta — automation and customisation](https://www.vanta.com/resources/vanta-automation-customization): prebuilt/custom policies and linked manual evidence examples.
9. [Drata — evidence overview](https://help.drata.com/en/articles/13404035-evidence-overview) and [control readiness](https://help.drata.com/en/articles/10723594-are-your-controls-ready-understanding-the-relationship-between-policies-evidence-and-controls): versioned/reusable evidence and evidence freshness/approval relationships.
