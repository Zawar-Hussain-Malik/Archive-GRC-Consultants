# Local pilot-readiness assessment

Assessment date: 25 December 2026. Application baseline: `d7563258`, the completed auditor-pack checkpoint. Scope: local engineering inspection and available project evidence. No practitioner approval, real-client pilot acceptance or production commissioning is claimed.

## Observed local evidence

| Area | Result | What it establishes |
| --- | --- | --- |
| PHP and installed non-dev dependencies | PHP 8.5.12; Composer platform requirements pass | This installed CLI satisfies its installed production package requirements. This is not a dependency vulnerability review or host attestation. |
| Database and migrations | MariaDB connected; 49 recorded migrations, 0 pending | Current development schema is installed. No migration was executed during this assessment. |
| Record preservation | All 99 application table counts unchanged before/after inspection | The inventory did not add/delete records. No tenant record bodies were exported. |
| Private storage | Local root exists, is readable and resolves outside public; document disk uses local storage | Current resolved path boundary is private. OS writability flag is true; a real upload/scan/download test and actual web-root isolation remain necessary. |
| Import queue | Database queue uses the application connection | Matches the transactional queue contract in `ImportWorkflow`. No worker/job was started. |
| Schedule definitions | Three hourly commands: expire imports, expire evidence, run tasks | Definitions are registered. Their execution, supervision and failure alerting have not been established. |
| Local import tools | ZIP reader and configured PDF extractor present | Installed capabilities exist; corpus extraction quality is unmeasured. |
| Security/session configuration | Valid application key; persistent sessions, HTTP-only enabled, SameSite lax | Local configuration observations only. Key, paths, connection details and addresses are not included in this report. |
| Local services | MariaDB3306 running; web ports8000/8002 off | Initial service state preserved. |

The inspection's redacted helper/results remain ignored under `storage/local-pilot-*`. Its database access consisted of SELECT/schema metadata reads; no application configuration, schema or business records were changed. `artisan schedule:list` was informational. `composer check-platform-reqs --no-dev` used installed packages and did not update dependencies.

## Production configuration still pending

The inspected installation is intentionally local: debug enabled, canonical HTTP URL, secure-session-cookie flag false, capture-only log mail, optional scanning and no configured scanner file. These settings were observed and preserved. They must not be presented as an approved production configuration.

The current main database has zero programmes and zero import/evidence retention profiles. That is consistent with preserving real data during development. Permissioned pilot clients, actual named approval mandates and explicitly selected retention terms are still needed before real ingestion. Do not manufacture those inputs or seed them into the main database to make a check green.

## Evidence gaps and next actions

| Gate | Current evidence | Required next evidence |
| --- | --- | --- |
| Practitioner mapping and content permission | Original engineering templates, source workflows and tests | Qualified review against the permitted edition/content; agreed coverage/gap matrix and accountable reviewer. No normative coverage sign-off exists. |
| Representative pilot corpus | Synthetic feature fixtures only | Permissioned/de-identified fresh, partial, conflicting, unreadable, multisite and outsourced-service examples with practitioner reference answers. OCR remains deferred. |
| Full pilot operating cycle | Separate synthetic workflows and auditor-pack browser cycles; last recorded complete regressions are in DEVELOPMENT_STATUS.md | One linked, permissioned client cycle with exact source/decision/task/review/pack IDs and practitioner/client acceptance. Synthetic approvals are not human sign-offs. |
| Measured value | No measured manual baseline or pilot effort/rework data | Comparable client-plus-consultant minutes, reference counts, first-pass acceptance, edits/rework, questions and exclusions. No automation percentage can yet be substantiated. |
| Workers and scheduler | Matching queue connection and three schedule definitions | Supervised imports worker, scheduler invocation and controlled success/failure/restart evidence. |
| Mail and scanning | Log mail; no configured scanner | Approved delivery/receipt test and pass/quarantine/unavailable scanner tests on the intended host, including signature/update ownership. |
| Hosting edge and private volume | Local path boundary; global trusted-proxy setting in bootstrap | Host-specific document root, HTTPS/proxy-header trust boundary, request limits and private-volume permissions validated before release. |
| Backups and restore | Development SQL backups retained from earlier additive migrations | Paired database/private-file recovery set, agreed objectives/retention, isolated restore with hashes/downloads and recorded outcome. A SQL file alone does not establish recoverability. |
| Client exit and disposal | Import/evidence retention and holds exist | Remaining whole-client exit/dependency disposal, provider/backup handling and restore-time deletion decisions implemented and tested. This is a product gap, not a manual check that can be signed away. |
| Operations guide accuracy | Imports worker/scheduler/role/rollback instructions and explicit commissioning decisions are documented, together with available preflight usage and exit limits | Operators still need to supply approved values and actual execution evidence; a documented command is not a commissioned control. |

## Repeatable configuration preflight

The approved `app:preflight` command repeats safe configuration checks and keeps all eight manual gates visible. It does not send mail, scan files, start services, migrate records or certify readiness. Run it from the project directory using the installed PHP executable:

```text
php artisan app:preflight
php artisan app:preflight --profile=production --json
```

Actual execution against the unchanged development configuration returned local exit0 (6passed,0failed) and production exit1 (8passed,6failed), with8manual gates unverified in both reports. Production failures were `production_environment`, `https_url`, `session_cookies`, `mail_transport`, `required_scanning` and `scanner_file`. Invalid-profile JSON returned exit2 without reflecting the supplied value. Text mode agreed with JSON scope/exit semantics. Before/after comparisons against the preserved development SQL backup confirmed unchanged existing record counts and empty pack tables. No configuration was repaired or service started by the command.

Exit0 is limited to automatic configuration checks. It cannot establish delivery, real scanner behavior, scheduler/worker operation, recoverability, practitioner coverage or a pilot outcome. Known outbound transports include effective URL/query/legacy overrides; unsupported adapters and network/stream filesystem locators fail closed.

Local implementation verification includes25focused scenarios, both full524-test engine suites, the effective-session/sender/legacy-composite regressions and separate real-process stdout/stderr checks. See [development status](../../DEVELOPMENT_STATUS.md) for assertion totals, the intentional SQLite engine-specific skip, timings and source checkpoints. This establishes tested software contracts, not any of the unverified human/operational outcomes above. Implementation references:

- [Design](../superpowers/specs/2026-12-25-pilot-readiness-design.md)
- [Implementation plan](../superpowers/plans/2026-12-25-pilot-readiness.md)
- [Pilot acceptance guide](ACCEPTANCE_GUIDE.md)

The guide can be used for review now. Actual practitioner approval, operational commissioning and real-client processing still require their appropriate evidence and authorisation; no status in this assessment substitutes for them.
