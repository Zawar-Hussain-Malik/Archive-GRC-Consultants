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

Install dependencies and run the app:

```bash
php -d extension=zip C:/ProgramData/ComposerSetup/bin/composer.phar install
php artisan key:generate
php artisan migrate --seed
php artisan serve
```

Default admin account after seeding:

- Email: `admin@isoprosolutions.com`
- Password: `password1234`

Change these in `.env` with `ADMIN_EMAIL` and `ADMIN_PASSWORD` before production seeding.

## Verification

```bash
php artisan test
```
