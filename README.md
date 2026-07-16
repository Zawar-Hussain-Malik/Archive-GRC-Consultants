# ISO Pro Solutions Laravel

Pure Laravel, PHP, Blade and MySQL implementation of the ISO Pro Solutions website and operations portal.

## Stack

- Laravel 12
- PHP 8.2+
- Blade templates
- MySQL or MariaDB through XAMPP
- Plain CSS and vanilla JavaScript served from `public/assets`

The project uses server-rendered Blade views and does not require a frontend build step.

## Main Modules

- Public website pages stored in the `pages` table as editable JSON sections
- Public enquiry form stored as `enquiries`
- Admin session login
- Operations dashboard
- Request intake and activity timeline
- Client records, contacts, standards, tags and related requests
- Website page editor for page settings, SEO JSON and section JSON

## Local Setup

Create the database in XAMPP MySQL:

```bash
CREATE DATABASE archive_laravel CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
```

Install dependencies, prepare Laravel, and migrate the database:

```bash
php -d extension=zip C:/ProgramData/ComposerSetup/bin/composer.phar install
php artisan key:generate
php artisan migrate --seed
```

### XAMPP Apache

The repository includes `apache-xampp.conf`, which maps the application to
`http://localhost/archive-laravel` and keeps Laravel's `public` directory as the
only web-accessible document root. Add this line to the end of
`C:/xampp/apache/conf/httpd.conf`:

```apache
Include "D:/Archive GRC Consultants/Archive-laravel/apache-xampp.conf"
```

Start (or restart) Apache and MySQL from the XAMPP Control Panel, then visit
`http://localhost/archive-laravel`. The active `.env` and `.env.example` use the
dedicated local `archive_laravel` database account, avoiding dependency on the
XAMPP root account.

Set the seeded admin account in `.env` before running the seeder:

```bash
ADMIN_EMAIL=admin@example.com
ADMIN_PASSWORD=replace-with-a-strong-password
```

The seeder will not create the admin user unless both values are present.

Email notifications for new website enquiries are sent to `ADMIN_NOTIFICATION_EMAIL`, falling back to `ADMIN_EMAIL`. Local development can use `MAIL_MAILER=log`; production needs real SMTP values for `MAIL_HOST`, `MAIL_PORT`, `MAIL_USERNAME` and `MAIL_PASSWORD`.

## Verification

```bash
php artisan test
```
