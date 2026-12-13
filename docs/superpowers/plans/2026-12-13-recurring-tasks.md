# Recurring ISO 27001 tasks and local reminders

User authorises recurring compliance tasks, evidence-review reminders and overdue tracking with owners/due dates, local processing and full regression verification. Source: platform design section12. Base becbc213; preserve all existing workflows.

## Delivery and interfaces

1. Versioned task schedules: explicit title/instructions, owner, first due date, timezone, cadence (once/days/weeks/months/years), interval and reminder lead. Calendar recurrence is anchored (Jan31→Feb28→Mar31), handles DST/end-of-day correctly, and never claims missed work was done. Materialise through at least30days ahead or the longer configured reminder lead, always showing the first occurrence; bounded100-per-rule catch-up continues later without skipping dates. Unique rule/sequence prevents duplicates.
2. Issued tasks snapshot schedule revision, owner, due date/timezone and instructions. Schedule title/owner/lead changes affect future issuance only; cadence/anchor/timezone stay fixed for that series (pause it and create another to change cadence). Pause stops future issuance, while already issued tasks remain actionable. Explicit version-checked reassignment/rescheduling/cancellation and approver reopening preserve before/after history.
3. Named owners submit completion with actual result/date/reference and optional exact currently approved evidence; programme approvers approve/return the exact submission. Completion records activity and does not approve documents/evidence, implement controls or accept risk. Outstanding overdue tasks remain visible across periods.
4. Current approved evidence releases automatically receive a review task pinned to release/owner/review_due, using the evidence application's date timezone. These tasks lead to the existing evidence review/approval workflow, not a parallel completion shortcut. A replacement approval or withdrawal supersedes prior review tasks without labelling them completed. GETs derive source changes immediately; command reconciliation records history. Draft evidence never creates approved-release obligations.
5. A local scheduled command materialises/reconciles tasks and writes targeted in-app notifications only. No email, external AI or outbound delivery even if email preferences are enabled. Daily per-recipient/task/due/stage deduplication; opt-outs respected. Open tasks notify eligible active owners, submitted tasks notify current programme approvers. Suspended/blocked/archived clients/modules produce no new reminders or occurrences; overdue display is live, in the task's timezone. Inactive/viewer owners are flagged and not notified, while issued obligations remain visible.
6. Module-scoped task/schedule screens, due/overdue/review filters, source links/history, and a portal dashboard summary. Existing notifications accept an optional module scope, with revoked module notices hidden across inbox/read/count/dashboard without affecting legacy notices. Safe bounded choices/search and pagination.
7. RED/GREEN coverage, complete SQLite/MariaDB suites sequentially, isolated browser/mobile checks, one fresh independent final review and regression fixes, additive backed-up migration, updated project docs and local feature checkpoint. Production commissioning remains deferred.

## Review focus

- Cross-tenant/nested IDs and owners, fresh permissions under module/actor/client locks; exact version/submission/evidence checks and stale/replayed actions.
- Calendar boundaries, leap years, DST, explicit timezones, missed-run/backfill limits, pause/resume, independent outstanding periods and immutable history.
- Automatic evidence review supersession/withdrawal, no draft-derived tasks, no completion/freshness shortcut and immediate stale-source display before scheduled reconciliation.
- Reminder recipient ownership/reassignment/approval-role changes, deduplication under concurrent runs, opt-outs, no external sends, blocked/suspended modules and notification confidentiality after revocation.
- Query bounds, index/filter/count correctness, migration safety and unchanged legacy notifications/website/portal flows.

## Gates

- [x] Failing tests observed and schema/workflow/recurrence implemented.
- [x] Local command/reminders/evidence reconciliation and client UI working.
- [x] Full database suites and browser/mobile/static checks passed.
- [x] One independent review resolved; migration/docs/local checkpoint complete.

## Final verification and reviewed boundaries

31 task scenarios/519 assertions passed; complete SQLite and isolated MariaDB runs passed sequentially at246 tests/2648 assertions each. Existing functionality remains covered. Browser checks include owner/client approval separation, early pending review notification deduplication, explicit lifecycle changes and eight390px screens. Formatting/Blade/PHP/JS/routes/Composer checks passed. Additive migrations009/010 followed local database backups and preserved existing counts; the isolated8002 fixture server was stopped and the main8000 runtime retained.

One independent final review identified owner submission bypass and calendar batch poisoning. One regression/fix pass tightened owner-only submission, required explicit inactive-owner changes and source-owner guidance, exposed bounded-choice exact IDs, rejected zero proof IDs, batched reconciliation/approver queries and made early completion reviews eligible before due lead windows. Generated skipped civil dates roll forward with original-period/audit preservation. Legacy unrepresentable evidence cutoffs create blocked source-review obligations; invalid series preserve their cursor with visible diagnostics and a failing command exit while other reminders commit.

Single-owner approval remains possible when the assigned owner is also the programme approver. Pause retains issued obligations/reminders; immutable cadence requires a replacement series. Source approval remains the sole way to renew evidence. Notification history remains visible within permitted programmes after reassignment; blocked/requested programme notices are hidden. Production commissioning, email/OS alerts, wider connectors and real-client practitioner validation remain outside this phase.
