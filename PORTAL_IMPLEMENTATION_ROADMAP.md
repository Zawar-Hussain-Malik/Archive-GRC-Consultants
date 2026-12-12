# Achieve GRC Consultants Portal Roadmap

Development update, 12 December 2026: the phases below describe implemented application features. Production hosting and operational commissioning remain pending by agreement. See DEVELOPMENT_STATUS.md for current local verification.

The platform will be delivered in separate, testable portions. Each phase should be completed and accepted before the next phase adds more operational complexity.

## Phase 1 — Brand, Admin Foundation and Website Content

Status: completed in the current implementation.

- Correct the public and portal brand to **Achieve GRC Consultants**.
- Provide an admin dashboard with business and website-content summaries.
- Group all existing public pages into core pages, services, standards/frameworks, case studies and other pages.
- Edit page title, URL, publication status, SEO content and every visible section from structured fields.
- Add, hide, reorder and remove page sections without editing JSON.
- Edit global brand, navigation, contact and footer content in one place.
- Render public pages from the editable page records so custom hard-coded templates cannot bypass the CMS.

## Phase 2 — Client Directory and Service Profiles

Status: completed in the current implementation.

- Upgrade the current client list into a complete client directory.
- Add a structured client profile: organisation details, contacts, locations, status, owner, notes and important dates.
- Show all services and engagements for the client in one timeline.
- Add service status, dates, scope, consultant owner, framework and commercial reference.
- Add client-level activity history and internal notes.
- Add filters and dashboard reporting for active, on-hold, completed and prospective clients.

## Phase 3 — Client Portal Provisioning and Access

Status: completed in the current implementation.

- Add a **Create online portal** action on the client profile.
- Create one or more client users with roles and active/inactive status.
- Show the portal URL and username at any time.
- Reveal a generated temporary password only once when access is created, then provide a secure reset/rotate action instead of storing a readable password.
- Record access creation, password reset, activation and deactivation in an audit trail.
- Allow the administrator to resend or copy a portal invitation.

## Phase 4 — Service Delivery Workspaces

Status: completed in the current implementation.

- Give every engagement a delivery workspace.
- Track milestones, current stage, target dates, responsible consultant and percentage complete.
- Separate deliverables into policies, procedures, registers, records, reports and other evidence.
- Track deliverable status: planned, requested, received, in review, client review, approved and complete.
- Add a plain-language progress summary and next actions for administrators and clients.
- Keep completed services readable after closure while preventing accidental editing.

## Phase 5 — Client Portal Experience

Status: completed in the current implementation.

- Client dashboard with active services, completed services, progress and next actions.
- Detailed engagement pages with milestones, deliverables, updates and downloadable documents.
- New-service request form that creates an admin-side request linked to the client.
- Queries and conversations linked to either a current service, a completed service or a general account question.
- Notifications for new replies, document uploads, approvals and status changes.
- Client profile and password-management controls.

## Phase 6 — Documents, Policies and Records

Status: completed in the current implementation.

- Secure upload area on the admin engagement workspace.
- File metadata: category, engagement, version, status, owner, visibility and uploaded date.
- Online preview for supported documents plus controlled download.
- Client-visible/internal-only permissions on every file.
- Version history so replacing a policy or record does not erase the previous version.
- Download and view audit trail for sensitive records.
- File-size, type and malware-scan controls before production use.

## Phase 7 — Reporting, Security and Production Readiness

Status: completed in the current implementation.

- Portfolio dashboard for client count, active services, overdue milestones and completion trends.
- Role-based permissions for administrators, consultants and client users.
- Audit logs for content, client, access, service and document changes.
- Backup, retention and recovery procedures.
- Email templates and delivery monitoring.
- Accessibility, responsive behavior, performance and security review.
- Production deployment checklist and administrator operating guide.

## Recommended Core Records

- `clients` and `client_contacts`
- `client_users` and portal-access audit records
- `engagements` and `engagement_milestones`
- `deliverables` and `document_versions`
- `service_requests`
- `conversation_threads` and `messages`
- `activity_logs`
- `pages` and `site_settings`

The existing Laravel client, engagement and portal scaffolding should be extended in place during later phases rather than replaced.
