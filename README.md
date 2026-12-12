# Achieve GRC Consultants

Laravel 12, PHP 8.2+, Blade and MySQL/MariaDB application combining the public website, staff operations portal and client delivery portal. CSS and vanilla JavaScript are served directly from public/assets; no frontend build is required.

## Product and content

The public site has five main pages: Home, Frameworks, Services, About Us and Contact, plus service/framework detail pages. Case Studies and Insights are intentionally unavailable.

Administrators edit landing copy, trust statements, gateway introductions, PDCA descriptions, calls to action, services, standards, header/footer settings and general page content. Blade owns the approved layout. The catalogue in services, frameworks and framework_service supplies detail/overview pages and public, staff and client intake forms. The homepage stays introductory. Unpublishing a catalogue entry removes it from new choices while historical requests and engagements retain their recorded labels.

Staff manage enquiries, clients, contacts, engagements, milestones, deliverables, private document versions, conversations, reporting, team access, audit logs and email delivery records. Client accounts use a separate authentication guard and can access only their organisation.

## Compliance foundation

Administrators authorise ISO 27001 access from `/admin/compliance` and each client's module screen. This catalogue is separate from public standards, services and engagement labels. Administrators explicitly assign consultants to clients; existing consultant names do not automatically grant access. Consultants can still triage unlinked enquiries and are assigned clients they create.

Clients maintain shared business information at `/portal/company`. Active members can prepare drafts; an account owner approves a revision containing the legal name, services, sites and named management roles. Approved revisions remain preserved when later drafts are edited.

At `/portal/modules`, clients can request access and open authorised modules. Account owners assign programme managers, contributors, approvers or viewers to existing users in their organisation. Managers/contributors prepare the ISO 27001 context and scope, submit the saved draft against the company revision they reviewed, and an owner or named approver approves or returns it for changes. Base read-only users cannot gain write access through programme roles. Suspended and archived modules retain readable baselines; blocked access is hidden from clients. Access changes and approvals are audited, and stale forms are rejected.

Activation records a declared setup baseline. Automated document imports, generated policies, Statement of Applicability, risks, evidence and certification readiness are planned for later phases. This phase uses manual forms and named approvals.

## Local setup on Windows

The current workstation uses C:/xampp85, MariaDB on port 3306 and this checkout on E:. The scripts locate PHP on PATH, then try C:/xampp85/php/php.exe and C:/xampp/php/php.exe. They resolve project paths from their own location.

Enable PHP's intl, pdo_mysql, pdo_sqlite and fileinfo extensions. Composer's check-platform-reqs command checks the remaining package requirements.

1. Install Composer dependencies with composer install.
2. Copy .env.example to .env if needed. Set DB_PASSWORD, ADMIN_EMAIL and ADMIN_PASSWORD to your own local values. Keep APP_ENV=local, MAIL_MAILER=log and APP_URL=http://127.0.0.1:8000.
3. Start the site from the repository directory:

~~~powershell
.\scripts\start-local.ps1 -Setup
~~~

The setup starts the installed XAMPP MariaDB server if port 3306 is unavailable, creates this application's databases/account, generates a missing app key, migrates and safely seeds, then serves the site. It does not stop other database instances. If the local MySQL root account has a password, supply it through LOCAL_MYSQL_ROOT_PASSWORD for provisioning.

Once initialized, start without setup:

~~~powershell
.\scripts\start-local.ps1
~~~

Open:
- Website: http://127.0.0.1:8000
- Staff login: http://127.0.0.1:8000/admin/login
- Client login: http://127.0.0.1:8000/portal/login

The staff account is initialized from .env. Existing accounts and passwords are never reset by reseeding; use the application's account-management workflow for changes. Client access is provisioned from a client profile.

## Seeder safety and demo data

Normal seeding creates missing default pages and the initial administrator. It preserves edited content, custom pages, archived records, existing credentials, clients and request history. Newly created pages receive the current public design content even when migrations ran before seeding.

Demo clients/requests are disabled by default. To explicitly initialize sample operations records, set SEED_DEMO_DATA=true locally and run php artisan db:seed. The separate ClientPortalDemoSeeder and WebsiteDemoContentSeeder are optional local/testing utilities. Repeated demo seeding preserves edited accounts and content, and the explicit demo seeders refuse non-development environments.

Do not use migrate:fresh on the application database. It deletes existing data. PHPUnit's MariaDB configuration uses only archive_laravel_testing, with a test bootstrap guard rejecting the application database.

## Verification

~~~powershell
.\scripts\test-local.ps1
.\scripts\test-local.ps1 -MySql
~~~

Or, with PHP on PATH:

~~~text
php artisan test
php vendor/phpunit/phpunit/phpunit --configuration phpunit.mysql.xml
php artisan view:cache
php vendor/laravel/pint/builds/pint --test
~~~

The first suite uses in-memory SQLite. The second tests actual MariaDB migrations and workflows against the isolated integration database. Both use fake private storage and captured mail. The GitHub Actions workflow runs both suites on PHP 8.2 and 8.5 after push; local verification does not imply CI has run remotely.

## Optional XAMPP Apache mapping

The included apache-xampp.conf maps http://localhost/archive-laravel to this checkout's public directory. If using Apache instead of artisan serve, include it from your installed XAMPP Apache conf/httpd.conf:

~~~apache
Include "E:/Archive GRC Consultants/Archive-laravel/apache-xampp.conf"
~~~

Adjust the two project paths in the mapping if relocating the checkout, set APP_URL=http://localhost/archive-laravel, and validate/restart Apache. Keep .env, database files, storage and backups outside the public web root.

start-tunnel.ps1 is an optional development sharing helper. It uses the current checkout and manages only the tunnel process it starts. It is not needed for ordinary local development.

## Mail, documents and production

Local email uses MAIL_MAILER=log. Enquiries and invitations are recorded rather than delivered to external inboxes. ADMIN_NOTIFICATION_EMAIL falls back to ADMIN_EMAIL.

Documents remain on the private disk behind authenticated, scoped preview/download routes. File types, sizes, checksums, versions, visibility and access logs are checked. Local development allows uploads without an external malware scanner; the known antivirus test signature is still quarantined.

Production deployment is intentionally pending. Before release, configure HTTPS hosting, real email transport, DOCUMENT_REQUIRE_MALWARE_SCAN=true and a valid DOCUMENT_SCANNER_PATH, backups, restore verification and operational monitoring. Follow PRODUCTION_OPERATIONS_GUIDE.md.

See PROJECT_CONTEXT.md and DEVELOPMENT_STATUS.md for the project handover and current verification.
