# Montessori School Website (PHP/MySQL)

Full-stack school website: public site + admissions + admin CMS + parent portal + Paystack fee payments.

## Quick start
1. Create a MySQL database, then import `database/schema.sql`.
2. Copy all files to your web root (e.g. `public_html`).
3. Edit `includes/config.php` — school name/logo/colours, DB credentials, Paystack keys, admin email.
4. Log in at `/login.php` with `admin@school.local` / `Admin@1234` and **change this immediately** (create a new admin in Students & Parents, or update the DB).
5. Upload your logo to `assets/img/logo.png` and a hero photo to `assets/img/hero.jpg`.

## Local testing
XAMPP/WAMP: put the folder in `htdocs`, import the schema via phpMyAdmin, browse to `http://localhost/montessori-site`.

## Structure
- `/` public pages · `/admin` CMS (admin/staff) · `/portal` parent portal · `/payment` Paystack flow
- `includes/config.php` — the ONLY file you must edit to deploy
- `database/schema.sql` — full schema + sample data

## Workflow
Admin creates parent accounts → registers students → creates fee items → "Invoice Class" generates invoices → parents log in and pay via Paystack → invoice auto-marked paid after server-side verification.

## Testing
`tests/smoke.php` checks the key flows (public pages load, protected pages require a
session, security headers are present, CSRF/webhook signature checks reject bad input) —
safe to run repeatedly against a live site since it never logs in or writes data:
```
php tests/smoke.php http://localhost:8000
php tests/smoke.php https://yourschool.com
```

## Backups
`database/backup.php` dumps the full database plus the `uploads/` folder into `/backups`
(gitignored, and web-access is blocked via its own `.htaccess`) and prunes anything older
than 14 days. It's CLI-only — running it from a browser is refused. Schedule it nightly via
your host's cron (cPanel → Cron Jobs, or any scheduler that can run a shell command):
```
php /full/path/to/database/backup.php
```
Store the `/backups` folder somewhere off-server too (download periodically, or point cron
at a script that also uploads it) — a backup that lives on the same disk as the database
doesn't protect you if that disk fails.
