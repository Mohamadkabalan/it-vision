# IT Vision Website

> This is an older copy. The maintained version, with full history and the latest changes, is the `itvision` repository on the same account.

A company website built for a client in IT and web services. Staff manage the services and portfolio gallery, and read contact messages and job applications, in an admin panel. Visitors can browse the services and portfolio, send a contact message, or apply for a job with a CV upload.

**Built on:**
- [Laravel](https://laravel.com) 8 application skeleton (MIT)
- [Voyager](https://voyager.devdojo.com) admin panel (`tcg/voyager`, MIT), mounted at `/admin`
- A third-party HTML/CSS site template (Bootstrap-based, vendor not identified) for the front-end design

The custom work is the Laravel integration: Blade layouts and partials built from the template, models, controllers, routes, and the contact and careers forms.

## Features

- Home page with a video hero banner, a database-driven portfolio gallery, plus about, services, process steps, testimonials and a contact section
- Static services page
- "Works" portfolio page fed from the gallery content
- Careers page: an application form with a resume upload (PDF, Word, JPG or PNG, up to 5 MB), stored on Voyager's storage disk under `careers/` (`app/Services/FileContent.php`)
- Contact form that saves messages through a JSON endpoint
- Both forms are validated server-side, CSRF-protected and rate limited to 5 submissions per minute per IP
- Content managed through Voyager BREAD screens
- `Localization` middleware that applies a session locale (`en` or `ar`); the translation files are currently empty

## Stack

PHP 8.1, Laravel 8, Voyager 1.7, Intervention Image, MySQL, Blade, jQuery, Bootstrap. Docker files for Laravel Sail are included.

Required PHP extensions: `pdo_mysql`, `gd` (or `imagick`), `fileinfo`, `mbstring`, `openssl`, `xml`. Tests also use `pdo_sqlite` if it is installed.

`composer.json` pins Composer's platform to PHP 8.1 (`config.platform.php`), so `composer update` resolves packages that run on 8.1 whatever PHP version runs Composer. Laravel 8 officially supports PHP up to 8.1. Newer PHP versions work but print deprecation notices.

## Getting started

```bash
composer install
cp .env.example .env          # set DB credentials, APP_URL and (optionally) GOOGLE_MAPS_API_KEY
php artisan key:generate
php artisan voyager:install   # Voyager tables, roles, permissions, menus and settings
php artisan voyager:admin you@example.com --create
php artisan storage:link      # serves storage/app/public at /storage (uploads)
php artisan serve
```

The content tables (banners, galleries, services, careers, contacts and so on) are not covered by migrations in this repository. Create them through Voyager's database manager or from a database export. Uploaded files (gallery images, resumes) live in `storage/app/public` and are not tracked in git. Restore them from a backup together with the database.

### Configuration

All secrets come from the environment (`.env` locally, the host's variable settings in production). `.env.example` lists every variable.

| Variable | Purpose |
| --- | --- |
| `GOOGLE_MAPS_API_KEY` | Browser key for the contact page map. Restrict it to your domain in the Google Cloud console. If it is empty, the map is not loaded. |

For production set `APP_ENV=production` and `APP_DEBUG=false`, and point the web server's document root at `public/`.

Run maintenance tasks such as `cache:clear`, `config:clear`, `migrate` and `storage:link` with `php artisan` on the server. The site no longer exposes them as URLs.

## Tests

```bash
php vendor/bin/phpunit
```

The suite needs no `.env` or database server. The form tests intercept the model save, and the Home/Works page tests use in-memory SQLite (they are skipped when `pdo_sqlite` is missing).

Dependency audits:

```bash
composer audit
```

## Project structure

```
app/*.php                       models: Banner, Gallery, Service, Career, Contact, Blog, About
app/Http/Controllers/           Services, Career, Contact (+ shared form validation in Controller)
app/Services/FileContent.php    upload helper for the careers form
resources/views/                Blade views (home/, about/, services/, works/, career/, contact-us/)
resources/lang/{en,ar}/         translation strings
tests/                          PHPUnit feature and unit tests
```

## Known limitations

- **End-of-life dependencies.** Laravel 8 no longer gets security fixes, and Voyager is abandoned with unpatched advisories. `composer audit` lists them.
- The service detail page (`/service-details/{id}`) is still an empty template, and nothing links to it.
- The testimonials on the home page are the template's sample content.
- `package.json` / `webpack.mix.js` (Laravel Mix) are not used by the site. The layout loads the prebuilt template assets in `public/css` and `public/js`.
