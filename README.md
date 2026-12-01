# CodeIgniter 4 Application Starter

## What is CodeIgniter?

CodeIgniter is a PHP full-stack web framework that is light, fast, flexible and secure.
More information can be found at the [official site](https://codeigniter.com).

This repository holds a composer-installable app starter.
It has been built from the
[development repository](https://github.com/codeigniter4/CodeIgniter4).

More information about the plans for version 4 can be found in [CodeIgniter 4](https://forum.codeigniter.com/forumdisplay.php?fid=28) on the forums.

You can read the [user guide](https://codeigniter.com/user_guide/)
corresponding to the latest version of the framework.

## Installation & updates

`composer create-project codeigniter4/appstarter` then `composer update` whenever
there is a new release of the framework.

When updating, check the release notes to see if there are any changes you might need to apply
to your `app` folder. The affected files can be copied or merged from
`vendor/codeigniter4/framework/app`.

## Setup

Copy `env` to `.env` and tailor for your app, specifically the baseURL
and any database settings.

## Frontend styles (Tailwind CSS)

Styling uses Tailwind CSS v4. The source file is `resources/css/app.css`; the
compiled stylesheet is `public/css/app.css` — do not edit the compiled file directly.

```bash
npm install          # first time only
npm run css:build    # one-off minified build
npm run css:watch    # rebuild while editing views (second terminal)
```

Views use Tailwind utility classes directly. Tailwind scans `app/Views` and
`app/Helpers` for class names.

## Deploy to Render with Docker

This app is a CodeIgniter 4/PHP application, so Render must run it as a
**Docker Web Service** (Render does not provide a native PHP runtime).

The repository includes:

- `Dockerfile` — PHP 8.2 + Apache, required extensions, Composer dependencies,
  Tailwind build, and `public/` as the document root.
- `docker/entrypoint.sh` — listens on Render's `PORT` and optionally runs
  migrations before Apache starts.
- `render.yaml` — optional Render Blueprint for the service and env vars.
- `.env.example` — production configuration template (no real secrets).

### Render steps

1. Push this repository to GitHub.
2. In Render, create a **New Web Service** and connect the repository, or use
   **New Blueprint** and point it at `render.yaml`.
3. Choose the Docker runtime. Render uses the `Dockerfile` automatically.
4. Set `app_baseURL` to the public Render URL (with a trailing slash), then fill
   in the database, Redis, Cloudinary, and `encryption_key` values.
5. Keep `RUN_MIGRATIONS=true` so `php spark migrate --all` runs before the web
   server starts. On the first deploy this also creates the `ci_sessions` table
   used for persistent sessions.
6. Set the health check path to `/login`.

If you deploy manually instead of using `render.yaml`, make sure these
environment variables are present. CI4 accepts either dotted names
(`database.default.hostname`) or Render-friendly underscores
(`database_default_hostname`).

| Variable | Purpose |
| --- | --- |
| `CI_ENVIRONMENT` | `production` |
| `app_baseURL` | Exact public URL, e.g. `https://inventory-system.onrender.com/` |
| `cookie_secure` | `true` |
| `auth_allowRegistration` | `false` unless you want public sign-up |
| `database_default_*` | PostgreSQL host, port, database, username, password |
| `cache_redis_*` | Redis host, port, username, password |
| `session_driver` | `CodeIgniter\Session\Handlers\Database\PostgreHandler` |
| `session_savePath` | `ci_sessions` |
| `CLOUDINARY_CLOUD_NAME` / `CLOUDINARY_API_KEY` / `CLOUDINARY_API_SECRET` | Cloudinary credentials |
| `encryption_key` | Strong random key; do not commit it |
| `RUN_MIGRATIONS` | `true` to migrate on container start |

### Local Docker check

```bash
docker build -t inventory-system .
docker run --rm -p 10000:10000 \
  --env-file .env.docker \
  inventory-system
```

Use a Docker env file with `KEY=value` lines (no spaces around `=`). It must not
contain real secrets if you commit it. To use the existing local CI4 `.env`
instead, mount it read-only:

```bash
docker run --rm -p 10000:10000 \
  -v "$(pwd)/.env:/var/www/html/.env:ro" \
  inventory-system
```

Then open `http://localhost:10000/login`.

For a local HTTP test, set `CI_ENVIRONMENT=development` (or `cookie_secure=false`)
in the env file. Production cookies are `Secure`, so login will not persist over
plain `http://` when `CI_ENVIRONMENT=production`.

### Create the first admin

Set `SEED_ADMIN_PASSWORD` (and optionally `SEED_USER_PASSWORD`) and run the seed
once from a Render Shell (or any environment with the same database settings):

```bash
php spark db:seed UserSeed
```

The seed deliberately does not create users with weak default passwords in
production.

### Security notes

- `.env` is gitignored and excluded from the Docker image. Never commit it; if
  credentials were ever exposed, rotate the database, Redis, and Cloudinary
  secrets.
- Public registration is disabled in production by default. Admins can create
  users from `/users`; set `auth.allowRegistration=true` only if you need open
  sign-up.
- Login attempts are rate-limited by email + IP.
- Security headers are enabled, production cookies are `Secure`, CSRF
  protection is on, and image uploads accept only JPEG/PNG/GIF/WEBP files that
  validate as real images.
- The seed users no longer create weak production passwords. Set
  `SEED_ADMIN_PASSWORD` (and optionally `SEED_USER_PASSWORD`) before running the
  seed on a fresh production database.

## Important Change with index.php

`index.php` is no longer in the root of the project! It has been moved inside the *public* folder,
for better security and separation of components.

This means that you should configure your web server to "point" to your project's *public* folder, and
not to the project root. A better practice would be to configure a virtual host to point there. A poor practice would be to point your web server to the project root and expect to enter *public/...*, as the rest of your logic and the
framework are exposed.

**Please** read the user guide for a better explanation of how CI4 works!

## Repository Management

We use GitHub issues, in our main repository, to track **BUGS** and to track approved **DEVELOPMENT** work packages.
We use our [forum](http://forum.codeigniter.com) to provide SUPPORT and to discuss
FEATURE REQUESTS.

This repository is a "distribution" one, built by our release preparation script.
Problems with it can be raised on our forum, or as issues in the main repository.

## Server Requirements

PHP version 8.2 or higher is required, with the following extensions installed:

- [intl](http://php.net/manual/en/intl.requirements.php)
- [mbstring](http://php.net/manual/en/mbstring.installation.php)

> [!WARNING]
> - The end of life date for PHP 7.4 was November 28, 2022.
> - The end of life date for PHP 8.0 was November 26, 2023.
> - The end of life date for PHP 8.1 was December 31, 2025.
> - If you are still using below PHP 8.2, you should upgrade immediately.
> - The end of life date for PHP 8.2 will be December 31, 2026.

Additionally, make sure that the following extensions are enabled in your PHP:

- json (enabled by default - don't turn it off)
- [mysqlnd](http://php.net/manual/en/mysqlnd.install.php) if you plan to use MySQL
- [libcurl](http://php.net/manual/en/curl.requirements.php) if you plan to use the HTTP\CURLRequest library
