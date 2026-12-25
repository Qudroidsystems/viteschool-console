# Viteschool Console

Watches the school portals and switches their features on and off. Laravel 12, PHP 8.2 or newer, MySQL or MariaDB. No build step.

## Run it on this Mac (XAMPP)

Start Apache and MySQL in XAMPP, then in Terminal:

```bash
cd /Applications/XAMPP/xamppfiles/htdocs/viteschool-console
/Applications/XAMPP/bin/php artisan console:install
```

This creates the database `viteschool_console` and asks for the first owner's email, name and password. Safe to run again, for example after an update.
If Apache cannot write files, run `chmod -R 777 storage bootstrap/cache` (this Mac only).

Console: http://localhost/viteschool-console/public

## Connect a school

1. The portal needs the update that adds the console files. On the portal run `php artisan migrate` and `php artisan view:clear`. Do not run `route:cache` on a portal: older pages there do not allow it.
2. On the portal, signed in as an admin: **Module Access**, **Make a connection code**. (Or run `php artisan console:key`.) The code holds the portal's address, so make it while using the address the console will call. Check `APP_URL` in the portal's `.env`.
3. In the console: **Add school**, paste the code.

A connection code is a password for that portal. Anyone who has it can switch its features. Making a new code ends the old one.

From then on the switches are changed here, and the portal's Module Access page only shows them. To give them back, remove the school here, or run `php artisan console:key --release` on the portal.

## What it does

- **Overview**: every school, whether its portal answers, active students, boys and girls, growth, staff, features that are off, and anything that needs a look.
- **A school**: numbers, growth by term, class sizes, attendance, use of the portal, health (cron, backups, waiting database updates, failed jobs), features, history.
- **Features**: every feature against every school, one switch each, or all schools at once.
- **People**: owners do everything, managers also switch features, viewers only look.

Only totals leave a portal: no names, scores or payments.

A feature that is off disappears from the menu, and its pages and app calls are refused. Nothing is deleted. Payments already started, checks on issued documents and exams already taken offline always get through.
If a portal is down, the switch waits and is sent at the next check. Portals with a working cron also ask once an hour.

## Put it on a server

1. Upload the whole folder and point a subdomain, for example `console.example.com`, at its `public` folder. If you cannot, the `.htaccess` here sends visitors into `public`.
2. Create a database and set these in `.env`:
   ```
   APP_ENV=production
   APP_DEBUG=false
   APP_URL=https://console.example.com
   SESSION_SECURE_COOKIE=true
   DB_DATABASE=...  DB_USERNAME=...  DB_PASSWORD=...
   ```
3. Run `php artisan console:install`, then add the cron job:
   ```
   * * * * * cd /path/to/viteschool-console && php artisan schedule:run >/dev/null 2>&1
   ```
   It checks every school every 10 minutes. Without it the numbers refresh when someone opens a page.

**Moving the database too?** Keep the same `APP_KEY`. The portal keys are encrypted with it. If it is lost, make a new code on each portal and paste it in the school's settings.

A console on the Mac can reach live portals, and local ones. It cannot be reached by them, so the hourly check from the portal's side only works once the console is on a server.

## Everyday jobs

- **Forgotten password:** `php artisan console:admin their@email`
- **Check all schools now:** `php artisan schools:check`

## The API on each portal

`routes/console_api.php` in the portal, all under `/api/console`: `GET overview`, `statistics`, `health`, `features`; `POST features`, `connect`, `disconnect`. Every call is signed with the portal's key (HMAC-SHA256 over method, path, time, a one-time number and the body); the key itself is never sent.

New page in a portal? Add its route-name prefix to `app/Support/FeatureCatalog.php` there, then run `php artisan features:check`.

Tests: `composer install`, then `php artisan test`.
