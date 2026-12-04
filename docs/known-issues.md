# Known issues in MCCodes v2.5 (as shipped)

Found during the first verification pass on 2026-12-03 ([verification-2026-12-03.md](verification-2026-12-03.md)). Every item was seen on a running install unless it says otherwise. The first commit in this repo is the zip exactly as shipped; fixes land as separate commits on top of it, and the Status column says which are done.

"New" means the problem is not in the MIT v2 release ([`davemacaulay/mccodesv2`](https://github.com/davemacaulay/mccodesv2)). "Inherited" means v2 has it too.

Security findings are not listed here; see [security-fixes/](security-fixes/) for what was fixed. The full review stays private for now.

## Summary

| # | Severity | Issue | New / inherited | Status |
|---|---|---|---|---|
| K1 | Blocker | 5-minute tick never runs, so energy, will, brave and HP never refill | New | Fixed |
| K2 | Blocker | Daily tick is missing; about once an hour a player's page dies with a fatal error | New | Fixed |
| K3 | Blocker | Strict SQL mode (the MySQL 8 / MariaDB default) breaks sign-up, staff "Create user" and creating a gang | Inherited | Fixed |
| K4 | Major | Staff panel home page crashes on a fresh install (`imagelog` table missing) | New | Fixed |
| K5 | Major | `estate.php` returns HTTP 500 once any house is better than yours | New | Fixed |
| K6 | Major | Staff "Fire Cron" button never works | New | Fixed |
| K7 | Major | Logout and logged-out redirects always go to `https://`, which breaks plain-http installs | Inherited | Fixed |
| K8 | Minor | Welcome page shows the currency as `&#163;` instead of `£` | New | Fixed |
| K9 | Minor | "My Contacts" and "Add Contact" links go to `contactlist.php`, which was removed (404) | New | Fixed |
| K10 | Minor | The moved installer folder holds a broken `index.php` and an installer that fatals | New | Fixed |
| K11 | Minor | Pages that crash when opened without their expected input | Mixed | Fixed |
| K12 | Minor | Staff can't create a job whose rank has a requirement of 0 (form silently reloads) | Inherited | Fixed |
| K13 | Note | Withdrawn: the shipped `.gitignore` is fine (our misreading); it now also ignores runtime files | n/a | Done |
| K14 | Note | Shipped `docker-compose.yml` needs PHP extensions added by hand | New | Fixed |
| K15 | Major | Players made with staff "Create user" become Demo accounts | New | Fixed |
| K16 | Minor | `cron_times` is seeded with fixed November 2026 dates, so the first page load after install catches up weeks of ticks | New | Fixed |

Later passes found more, all fixed:

- K17 to K35 came from the extended checks ([verification-extended.md](verification-extended.md)).
- K36 to K40 were noticed while fixing those and the security findings:

| # | Severity | Issue | New / inherited | Status |
|---|---|---|---|---|
| K36 | Major | Adding an announcement from `announcements.php` crashed: it writes `poster` and `legend`, which the table didn't have | New | Fixed |
| K37 | Minor | The `npc` and `keycode` search outcomes called the database wrongly and crashed | New | Fixed |
| K38 | Major | Staff Edit user reset the player's level to 1 on every save (the field was renamed `number`) | New | Fixed |
| K39 | Minor | The staff menu showed grant/revoke under `manage_staff`, but the page needs `manage_roles` | Inherited | Fixed |
| K40 | Minor | The image manager listed a folder that may not exist yet | New | Fixed |

K41 to K44 were noticed while fixing the second security audit ([security-fixes/audit2-leftovers.md](security-fixes/audit2-leftovers.md)):

| # | Severity | Issue | New / inherited | Status |
|---|---|---|---|---|
| K41 | Minor | Basic Settings never saved the money and crystals words | New | Fixed |
| K42 | Minor | Staff could never delete from a player's inventory: it checked a permission that doesn't exist (v2's K27) | Inherited | Fixed |
| K43 | Minor | Staff Edit crime refused 0 crystals, 0 jail time or 0 XP (v2's K31) | Inherited | Fixed |
| K44 | Note | The lucky boxes page said 5 a day; the limit is 15 | New | Fixed |

Also fixed in that pass: the `[userbox]` BBCode tag crashed the forum topic page, the theme drop-down printed staff-set text unescaped, and the gym and school had the same double-spend race as the money pages. Checks are in `dev/verify_followups.py`. The security fixes are summarised in [security-fixes/](security-fixes/).

## Details

### K1. 5-minute tick never runs (Blocker, new)

- **What happens:** `crons/classes/` ships the file as `CronFiveMinute (1).php`. The cron autoloader looks for `crons/classes/CronFiveMinute.php`, so the class is never found. `CronHandler::run()` catches the error and says nothing, so nothing is logged either.
- **Evidence:**
  - Running `php crons/CronHandler.php cron=minute-5 code=…` prints `Class "CronFiveMinute" not found` / `Fail: minute-5`.
  - In cronless mode, energy stayed at 0 after the tick was due.
- **Fix (tested):** rename the file to `CronFiveMinute.php`. With that one change, the next page load refilled energy 0→1, will 0→10, brave 0→1 and HP 10→43.
- **Fixed:** the file is renamed. No other change.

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
- **Fixed:** `crons/classes/CronOneDay.php` is a real `CronOneDay` again, ported from v2 into the 2.5 class style. It also resets `searches` to 25, which `searching.php` promises. Three things differ from v2 on purpose:
  - Job pay uses an inner join on `jobranks`. v2's left join would have set money to NULL (0 in loose mode) for anyone whose job rank was deleted.
  - Job stat gains are multiplied by the number of days being caught up. v2's formula only ever added one day's gain.
  - A course that was deleted while a player was on it is cleared, where v2 would have crashed.
- **Checked:** a 25-hour-old `day-1` finished a course, paid the job, added bank interest (10,000,000 → 10,000,542), reset searches 3 → 25 and lucky boxes 5 → 0, and added one day to `daysold`. `logs_cron_fails` stayed empty.
- **Demo expiry, added later:** the installer and `dummy_account.php` both say demo accounts last 3 days and are then deleted. The daily tick now deletes demo accounts older than 3 days, with the same rows the staff "Delete user" tool removes, plus their market listings, friend, enemy and contact lists, gang applications and staff roles. A check makes two demo accounts, ages one by 4 days, and confirms only that one (and its crystal market listing) is deleted.

### K3. Strict SQL mode breaks sign-up and staff "Create user" (Blocker, inherited)

- **What happens:** the `users` table has six `NOT NULL` columns with no default: `display_pic`, `staffnotes`, `voted`, `user_notepad`, `guild` and `attack_image`. The insert in `register.php` and the one in `staff_users.php` (Create user) leave them out.
  - MySQL 8.0 and MariaDB 10.2+ turn on `STRICT_TRANS_TABLES` by default, so those inserts fail.
  - They only work when the server runs without strict mode, which is the usual setting on cPanel shared hosting.
- **Evidence:**
  - Staff Create user, strict mode: `Uncaught mysqli_sql_exception: Field 'display_pic' doesn't have a default value`.
  - `register.php`'s exact column list, run under strict mode: `ERROR 1364 … Field 'display_pic' doesn't have a default value`.
  - The same insert under `NO_ENGINE_SUBSTITUTION` succeeds with 6 warnings.
  - Results were the same on MySQL 8.0 and MariaDB 10.11.
- **Also affected:** `creategang.php` leaves out `gangs.gangAMENT`, so creating a gang failed in strict mode too (found once strict mode could get that far). The installer's admin insert left out `guild` and `attack_image`; it only worked because `sql/mccodes.sql` starts with `SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO"`, which turns strict mode off for the installer's connection.
- **Fixed:** every insert now names those columns with an empty value, which is what loose mode stored anyway: `register.php`, `dummy_account.php`, `staff_users.php`, `creategang.php` and `installer.php`. A sweep of every `INSERT INTO … (columns)` in the code against the schema finds no others. No schema change, so existing games need nothing but the new files.
- **Checked:** the full pass is 9/9 staff and 28/28 player on MySQL 8.0 and MariaDB 10.11 in their default strict mode. A demo account made through the real form under strict mode works, and so does `register.php`'s new column list.

### K4. Staff panel home crashes on a fresh install (Major, new)

- **What happens:** `staff.php:366` reads the `imagelog` table. That table is only in `upgrade/imagelog.sql`, not in `sql/mccodes.sql`.
- **Evidence:** `Uncaught mysqli_sql_exception: Table 'mccv2.imagelog' doesn't exist` on `staff.php`.
- **Workaround (no code change):** the side menu still works. Open **Staff panel → Install/Upgrade SQLS**, enter the DB details and run `imagelog`. The staff home works after that.
- **Fixed:** `sql/mccodes.sql` now creates `imagelog`. Fresh installs don't need the upgrader step. Games that already ran `upgrade/imagelog.sql` are fine as they are.

### K5. `estate.php` returns HTTP 500 once any house is better than yours (Major, new)

- **What happens:** `estate.php:100` prints `$r['hDESCRIPT']`, but `houses` has no `hDESCRIPT` column. In PHP 8, "Undefined array key" is a warning, and the 2.5 error handler turns warnings into a 500 page.
- **When it shows:** a fresh install looks fine, because the seeded "New House" has less will than the default. The page breaks as soon as staff add a better house.
- **Buying still works:** `estate.php?property=N` is fine (we bought a house that way). Only the list is broken.
- **Fixed:** `estate.php` prints the description only when there is one. No schema change: if a `hDESCRIPT` column is added later (with a field in the staff house form), it will show up.

### K6. Staff "Fire Cron" never works (Major, new; fixed)

- **What happens:** `staff.php:72` reads `if ($set='use_timestamps_over_crons' > 0)`. That is an assignment, not a comparison, and it is always true. So the page always says "Currently running Cronjobs" and stops.
- **Status:** found by reading the code, then confirmed by a check that presses the button.
- **Also broken underneath:** with the condition fixed, `crons/CronHandler.php` answered "Access denied", because it expects the crontab secret code. v2 has the same problem; it only worked there when timestamp mode had already loaded the handler.
- **Fixed:** the condition reads the setting, the admin check runs first, and the page defines `CRON_OVERRIDE` before running the cron, as cronless mode does. While timestamp mode is on, the page still refuses, now with a message that says why: the game already runs its crons on page loads, so firing one by hand would run it twice.

### K7. Redirects hard-code `https://` (Major for local and plain-http installs, inherited)

- **What happens:** `globals.php:28` and `:102` and `logout.php:40` always redirect to `https://{domain}/…`. `authenticate.php` was updated in 2.5 to detect http or https, but these redirects were not.
- **Evidence:**
  - After logout, `index.php` answered `302 → https://127.0.0.1:4567/login.php`.
  - The shipped `docker-compose.yml` maps port 443, but `php:8.3-apache` has no TLS set up, so logout goes nowhere.
- **Fixed:** a new helper, `game_url_scheme()` in `global_func.php`, picks http or https the way `authenticate.php` already did (HTTPS, port 443, or `X-Forwarded-Proto: https` from a proxy). `globals.php`, `logout.php`, `macro2.php` and `authenticate.php` all use it. Since the second audit, those redirects are relative and need no scheme at all ([audit2-staff.md](security-fixes/audit2-staff.md)).

### K8. Welcome page shows `&#163;` (Minor, new)

`loggedin.php:124` runs `htmlspecialchars()` on `$set['currsymb']`. The installer stores the symbol as an HTML entity (default `&#163;`), so the welcome page prints `Money: &#163;1,431,766`. The side panel shows `£` correctly.

**Fixed:** the welcome page prints the stored symbol as-is, the same way the header does.

### K9. Links to the removed `contactlist.php` (Minor, new)

v2.5 removed `contactlist.php`, but `mailbox.php:30` and `viewuser.php:243` still link to it (404). The `contactlist` table and `mailbox.php:190` still use the data.

**Fixed:** `contactlist.php` is restored from v2, with two PHP 8 fixes so a missing `action` or `ID` doesn't turn into a 500 page under the 2.5 error handler. Adding, listing and removing a contact are checked.

### K10. Moved installer folder (Minor, new)

- **What happens:** at the end of setup, `installer.php` moves itself, `installer_head.php` and `installer_foot.php` into a folder you name, inside the web root.
  - Opening `<folder>/installer.php` gives `Failed opening required 'global_func.php'`.
  - The `index.php` it writes there (`installer.php:895-966`) starts `<?php <style…`, so it is a PHP parse error.
- **Reachability:** both stay reachable from the web. (Apache can read the folder even though it is created with `0700`, because Apache made it.)
- **Fixed, keeping the creator's backup folder:**
  - The installer finds the game root (it may be running from the backup folder) and refuses to run once `installer.lock` is there. It checks only the lock, not `config.php`, so an install that failed partway can still be re-run, as `READ ME FIRST.txt` says.
  - `installer.lock` is now always written after a successful install. Before, it was only written when the move failed.
  - The backup folder name is cleaned to letters, digits, `-` and `_`, with `installer_backup` as the default.
  - The `index.php` written into the folder is plain HTML now, not a parse error.
- **Checked:** after install, the backup copy of the installer prints a one-line "already installed" message, its `index.php` loads, and `installer.php` is gone from the root.

### K11. Pages that crash on missing input (Minor)

| Page | Request | Result |
|---|---|---|
| `imadd.php` | no `ID` | SQL syntax error (`near 'AND inv_userid = 1'`) |
| `captcha_verify.php` | opened outside the register page | `imagestring()` TypeError, because there is no captcha in the session |
| `login_options.php` | opened while logged in | 2× "Trying to access array offset on null" |
| `staff_themecreator.php` | no `action` | "Undefined array key action" warning |

These are rough edges, not broken features. The normal links always pass the input.

**Fixed:** each page now handles the missing input. `imadd.php` says "Invalid Item ID", the captcha image draws with no text, `login_options.php` exits when it isn't included by `login.php`, and the theme creator shows its "requires an action" message without a warning. The crawl now finds no errors on any page, logged in or out.

### K12. Job ranks can't have a 0 requirement (Minor, inherited)

`staff_jobs.php:105-108` checks the requirements with `!empty()`. A requirement of `0` counts as empty, so the form just reloads with no message. Use 1 or more.

**Fixed:** the requirement fields are already cleaned to 0 when missing, so the three `!empty()` checks on them (new job, new rank, edit rank) are removed. Name, description and pay are still required.

### K13. Shipped `.gitignore` (withdrawn)

We first reported that the zip's `.gitignore` excluded the installer, LICENSE, README, SQL and the compose file. That was our mistake: we read the file in the same output as a folder listing. The shipped `.gitignore` is four lines (`.idea/*`, `.DS_Store`, `config.php`, `vendor`) and is fine. The first commit's message repeats the wrong claim; this note corrects it.

It now also ignores two files the game writes at run time: `installer.lock` and the cron logs in `crons/logs/`.

### K14. Shipped `docker-compose.yml` needs extensions by hand (Note, new)

`php:8.3-apache` has no `mysqli` or `gd`. The file's own comments say to `docker-php-ext-install mysqli gd` inside the container. The phpMyAdmin service also mapped container port 8080, but that image listens on 80, so phpMyAdmin was unreachable. All ports were published on every network interface, with a known root password.

**Fixed:** the web service builds from `dev/Dockerfile` (PHP 8.3, Apache, mysqli, gd), MySQL is pinned to 8.0, phpMyAdmin maps to port 80, and every port is bound to `127.0.0.1`. Checked from a throwaway copy: the installer's diagnostics pass and phpMyAdmin answers.

### K15. Staff-made players become Demo accounts (Major, new)

`staff_users.php` didn't set `account_type`, so new players got the column default, `Demo`. Demo accounts get the short menu and are hidden from the user list.

**Fixed:** "Create user" sets `Active` for a regular member and `NPC` for an NPC, plus `ThemeName = 'Default'`.

### K16. Fixed `cron_times` seed dates (Minor, new)

`sql/mccodes.sql` seeds `cron_times` with dates in November 2026, where v2 seeded "now". On a fresh install, the first page load catches up every tick since those dates. On an empty game that's harmless (bars are capped, no one has a bank balance yet), but the seed should be the install time.

**Fixed:** the installer sets every `cron_times.last_run` to the install time right after loading the schema.

## Updating an existing 2.5 game with these fixes

Copy these files over your game's copies:

- `crons/classes/CronFiveMinute.php` (delete the old `CronFiveMinute (1).php`)
- `crons/classes/CronOneDay.php`
- `register.php`, `dummy_account.php`, `staff_users.php`, `creategang.php`, `estate.php`
- K17 onward and the security fixes change many more files and add upgrade SQL; see [security-fixes/](security-fixes/) for the upgrade steps. Copying the whole game folder (keeping your `config.php`) is simpler than copying files one by one.
- For K6 to K12: `staff.php`, `global_func.php`, `globals.php`, `logout.php`, `macro2.php`, `authenticate.php`, `loggedin.php`, `contactlist.php` (new), `imadd.php`, `captcha_verify.php`, `login_options.php`, `staff_themecreator.php`, `staff_jobs.php`

`installer.php` only matters for new installs. If you already installed and the installer is in a backup folder, delete that folder, or create an empty `installer.lock` file in the game folder.

K1 to K16 need no database change. If the staff home page crashes, run `imagelog` from **Staff panel → Install/Upgrade SQLS** once. The later fixes add more upgrade files; see [security-fixes/README.md](security-fixes/README.md).

## By design (not bugs, but they catch people out)

- **Forum #1 is staff-post only.** `forums.php:287` only shows "New Topic" in forum 1 to staff with `manage_forums`, the same as v2. Make your announcements board first.
- **Fresh installs ship with no content.** There are no crimes, courses, jobs, shops or items, and only two houses and one city. Everything is created from the staff panel.
- **Buying a house sets will to 0.** It refills through the 5-minute tick.
