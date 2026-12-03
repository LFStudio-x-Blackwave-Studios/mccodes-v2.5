# Known issues in MCCodes v2.5 (as shipped)

Found during the first verification pass on 2026-12-03 ([verification-2026-12-03.md](verification-2026-12-03.md)). Every item was seen on a running install unless it says otherwise. Nothing here has been changed in the code yet: the repo holds the zip exactly as shipped.

"New" means the problem is not in the MIT v2 release ([`davemacaulay/mccodesv2`](https://github.com/davemacaulay/mccodesv2)). "Inherited" means v2 has it too.

Security findings are not listed here. They have been shared privately with the maintainer first (see [SECURITY.md](../.github/SECURITY.md)).

## Summary

| # | Severity | Issue | New / inherited |
|---|---|---|---|
| K1 | Blocker | 5-minute tick never runs, so energy, will, brave and HP never refill | New |
| K2 | Blocker | Daily tick is missing; about once an hour a player's page dies with a fatal error | New |
| K3 | Blocker | Strict SQL mode (the MySQL 8 / MariaDB default) breaks sign-up and staff "Create user" | Inherited |
| K4 | Major | Staff panel home page crashes on a fresh install (`imagelog` table missing) | New |
| K5 | Major | `estate.php` returns HTTP 500 once any house is better than yours | New |
| K6 | Major | Staff "Fire Cron" button never works | New |
| K7 | Major | Logout and logged-out redirects always go to `https://`, which breaks plain-http installs | Inherited |
| K8 | Minor | Welcome page shows the currency as `&#163;` instead of `£` | New |
| K9 | Minor | "My Contacts" and "Add Contact" links go to `contactlist.php`, which was removed (404) | New |
| K10 | Minor | The moved installer folder holds a broken `index.php` and an installer that fatals | New |
| K11 | Minor | Pages that crash when opened without their expected input | Mixed |
| K12 | Minor | Staff can't create a job whose rank has a requirement of 0 (form silently reloads) | Inherited |
| K13 | Note | Repo hygiene: the shipped `.gitignore` excludes the installer, LICENSE, README and SQL | New |
| K14 | Note | Shipped `docker-compose.yml` needs PHP extensions added by hand | New |

## Details

### K1. 5-minute tick never runs (Blocker, new)

- **What happens:** `crons/classes/` ships the file as `CronFiveMinute (1).php`. The cron autoloader looks for `crons/classes/CronFiveMinute.php`, so the class is never found. `CronHandler::run()` catches the error and says nothing, so nothing is logged either.
- **Evidence:**
  - Running `php crons/CronHandler.php cron=minute-5 code=…` prints `Class "CronFiveMinute" not found` / `Fail: minute-5`.
  - In cronless mode, energy stayed at 0 after the tick was due.
- **Fix (tested):** rename the file to `CronFiveMinute.php`. With that one change, the next page load refilled energy 0→1, will 0→10, brave 0→1 and HP 10→43.

### K2. Daily tick is missing (Blocker, new)

- **What happens:** `crons/classes/CronOneDay.php` contains a copy of the hourly class (`final class CronOneHour`). There is no `CronOneDay` class. The same file is inside `testsite.zip`.
  - On its own, `day-1` fails with `Class "CronOneDay" not found`.
  - When the hourly tick runs in the same request (cronless mode, once an hour), loading this file causes `Fatal error: Cannot declare class CronOneHour`. That can't be caught, so one player's page dies.
- **What is lost** (it lived in v2's `CronOneDay`):
  - releasing players from federal jail;
  - mail-ban, donator-day and course-day countdowns;
  - finishing courses;
  - job pay;
  - bank interest (2%) and cyber bank interest (7%);
  - resetting daily lucky boxes;
  - clearing votes.
  - Search counts (`users.searches`) and demo-account expiry, both new in 2.5, have no daily code at all.
- **Evidence:**
  - CLI run: `Class "CronOneDay" not found` / `Fail: day-1`.
  - `cron_times.day-1` stays at its seeded date.
  - The crawl logged `Cannot declare class CronOneHour … CronOneDay.php on line 8`.
- **Fix:** restore a real `CronOneDay` (v2's is a good base) and add the new 2.5 daily jobs to it.

### K3. Strict SQL mode breaks sign-up and staff "Create user" (Blocker, inherited)

- **What happens:** the `users` table has six `NOT NULL` columns with no default: `display_pic`, `staffnotes`, `voted`, `user_notepad`, `guild` and `attack_image`. The insert in `register.php` and the one in `staff_users.php` (Create user) leave them out.
  - MySQL 8.0 and MariaDB 10.2+ turn on `STRICT_TRANS_TABLES` by default, so those inserts fail.
  - They only work when the server runs without strict mode, which is the usual setting on cPanel shared hosting.
- **Evidence:**
  - Staff Create user, strict mode: `Uncaught mysqli_sql_exception: Field 'display_pic' doesn't have a default value`.
  - `register.php`'s exact column list, run under strict mode: `ERROR 1364 … Field 'display_pic' doesn't have a default value`.
  - The same insert under `NO_ENGINE_SUBSTITUTION` succeeds with 6 warnings.
  - Results were the same on MySQL 8.0 and MariaDB 10.11.
- **Workaround:** run the database with `sql_mode=NO_ENGINE_SUBSTITUTION`.
- **Fix:** give those columns defaults in `sql/mccodes.sql`, plus an `upgrade/` SQL for existing games.

### K4. Staff panel home crashes on a fresh install (Major, new)

- **What happens:** `staff.php:366` reads the `imagelog` table. That table is only in `upgrade/imagelog.sql`, not in `sql/mccodes.sql`.
- **Evidence:** `Uncaught mysqli_sql_exception: Table 'mccv2.imagelog' doesn't exist` on `staff.php`.
- **Workaround (no code change):** the side menu still works. Open **Staff panel → Install/Upgrade SQLS**, enter the DB details and run `imagelog`. The staff home works after that.
- **Fix:** add the `imagelog` table to `sql/mccodes.sql`.

### K5. `estate.php` returns HTTP 500 once any house is better than yours (Major, new)

- **What happens:** `estate.php:100` prints `$r['hDESCRIPT']`, but `houses` has no `hDESCRIPT` column. In PHP 8, "Undefined array key" is a warning, and the 2.5 error handler turns warnings into a 500 page.
- **When it shows:** a fresh install looks fine, because the seeded "New House" has less will than the default. The page breaks as soon as staff add a better house.
- **Buying still works:** `estate.php?property=N` is fine (we bought a house that way). Only the list is broken.
- **Fix:** add the column (and a field for it in the staff house form), or stop printing it.

### K6. Staff "Fire Cron" never works (Major, new)

- **What happens:** `staff.php:72` reads `if ($set='use_timestamps_over_crons' > 0)`. That is an assignment, not a comparison, and it is always true. So the page always says "Currently running Cronjobs" and stops.
- **Status:** found by reading the code; the crawl did not press the button.

### K7. Redirects hard-code `https://` (Major for local and plain-http installs, inherited)

- **What happens:** `globals.php:28` and `:102` and `logout.php:40` always redirect to `https://{domain}/…`. `authenticate.php` was updated in 2.5 to detect http or https, but these redirects were not.
- **Evidence:**
  - After logout, `index.php` answered `302 → https://127.0.0.1:4567/login.php`.
  - The shipped `docker-compose.yml` maps port 443, but `php:8.3-apache` has no TLS set up, so logout goes nowhere.
- **Workaround locally:** open `/login.php` yourself.

### K8. Welcome page shows `&#163;` (Minor, new)

`loggedin.php:124` runs `htmlspecialchars()` on `$set['currsymb']`. The installer stores the symbol as an HTML entity (default `&#163;`), so the welcome page prints `Money: &#163;1,431,766`. The side panel shows `£` correctly.

### K9. Links to the removed `contactlist.php` (Minor, new)

v2.5 removed `contactlist.php`, but `mailbox.php:30` and `viewuser.php:243` still link to it (404). The `contactlist` table and `mailbox.php:190` still use the data.

### K10. Moved installer folder (Minor, new)

- **What happens:** at the end of setup, `installer.php` moves itself, `installer_head.php` and `installer_foot.php` into a folder you name, inside the web root.
  - Opening `<folder>/installer.php` gives `Failed opening required 'global_func.php'`.
  - The `index.php` it writes there (`installer.php:895-966`) starts `<?php <style…`, so it is a PHP parse error.
- **Reachability:** both stay reachable from the web. (Apache can read the folder even though it is created with `0700`, because Apache made it.)
- **Fix:** move the installer outside the web root, or delete it and write `installer.lock`.

### K11. Pages that crash on missing input (Minor)

| Page | Request | Result |
|---|---|---|
| `imadd.php` | no `ID` | SQL syntax error (`near 'AND inv_userid = 1'`) |
| `captcha_verify.php` | opened outside the register page | `imagestring()` TypeError, because there is no captcha in the session |
| `login_options.php` | opened while logged in | 2× "Trying to access array offset on null" |
| `staff_themecreator.php` | no `action` | "Undefined array key action" warning |

These are rough edges, not broken features. The normal links always pass the input.

### K12. Job ranks can't have a 0 requirement (Minor, inherited)

`staff_jobs.php:105-108` checks the requirements with `!empty()`. A requirement of `0` counts as empty, so the form just reloads with no message. Use 1 or more.

### K13. Shipped `.gitignore` (Note, new)

The zip's `.gitignore` lists `config.php` (good), but also `installer.php`, `installer_head.php`, `installer_foot.php`, `LICENSE`, `README.md`, `sql` and `docker-compose.yml`. A plain `git add` would leave the game uninstallable. This repo force-added them; the file itself is kept as shipped.

### K14. Shipped `docker-compose.yml` needs extensions by hand (Note, new)

`php:8.3-apache` has no `mysqli` or `gd`. The file's own comments say to `docker-php-ext-install mysqli gd` inside the container. The harness in [`dev/`](../dev) builds an image with both ([local-setup.md](local-setup.md)).

## By design (not bugs, but they catch people out)

- **Forum #1 is staff-post only.** `forums.php:287` only shows "New Topic" in forum 1 to staff with `manage_forums`, the same as v2. Make your announcements board first.
- **Fresh installs ship with no content.** There are no crimes, courses, jobs, shops or items, and only two houses and one city. Everything is created from the staff panel.
- **Buying a house sets will to 0.** It refills through the 5-minute tick, which is broken (K1).
