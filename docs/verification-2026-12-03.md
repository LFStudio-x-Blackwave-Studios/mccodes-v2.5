# Verification pass, 2026-12-03

This is the first full check of MCCodes v2.5 exactly as shipped. The rule was: **no code edits unless completely stuck**, and every step is written down. No edit was needed to finish the pass. One diagnostic change was made in a throwaway copy, to test a fix; it is reported under step 7.

- **Code under test:** `mccodesv25.zip`, sha256 `a0e6466da95d05a41c5ea579382a781250923a6e2f40b51601222680dfdb2bd5` (this repo's first commit, minus `testsite.zip`).
- **Stack:** PHP 8.3.37 + Apache (`php:8.3-apache` with `mysqli` and `gd`). The database was MySQL 8.0, MariaDB 10.11 or MariaDB 10.6.
- **Harness:** [`dev/`](../dev). Run `dev/run_all.sh` to repeat the whole pass from nothing, and `dev/matrix.sh` for every database and SQL mode.

## Result in one paragraph

v2.5 installs and most of the game works. On MySQL 8 or MariaDB in non-strict SQL mode, all 8 staff content tools and 25 of 27 player checks passed. Those checks cover the gym, crimes, school, jobs, bank, shops, equipment, item use, transfers, mail, travel, houses, forums, both markets, gangs, the crystal temple, combat through to the hospital, the 1-minute tick, preferences and login/logout. The two failures are the 5-minute and daily ticks, and those are blockers for a live game: with them broken, bars never refill and daily systems never run. Under each database's default **strict** SQL mode, no new player can be created at all. A crawl of 287 logged-in pages found 5 with errors. See [known-issues.md](known-issues.md) for the full list.

## Steps

### 1. Unpack and inventory

- Unzipped into its own empty folder: 378 entries, 175 PHP files.
- Read `README.md` (the MCC2 manual), `READ ME FIRST.txt` (the creator's install notes), `LICENSE` (MIT, © 2024 Dave Macaulay & MCCodes) and `docker-compose.yml`.
- Compared with MIT v2 (`davemacaulay/mccodesv2` at `e911980`): 46 new paths, 10 removed, 54 changed. The details are in [how-it-works.md §6](how-it-works.md#6-what-v25-changed-compared-with-mit-v2).
- Noticed early:
  - `crons/classes/CronFiveMinute (1).php` has the wrong file name (→ K1).
  - `testsite.zip` is a second copy of a hosted site, including its `error_log` files (withheld from this repo).

### 2. Stand up the stack

- The shipped `docker-compose.yml` uses `php:8.3-apache`, which needs `mysqli` and `gd` installed by hand (its own comments say so). The harness bakes both into a small image (`dev/Dockerfile`) and turns on full error reporting so warnings are visible.
- Ports are bound to `127.0.0.1` only. The database lives on tmpfs, so every run starts clean.
- Two snags on this PC, neither in MCCodes:
  - Docker's default address pools were used up, so the compose network is pinned to a subnet (`MCC_SUBNET`).
  - Container DNS is broken here, so the image builds with host networking.

### 3. Run the web installer

`dev/install.sh` does what a person would: it loads diagnostics, loads the config form and posts it. The form had: host `db`, the `mccodes` SQL file, an installer folder name, game words, register and demo on, team names, a PayPal address and an admin account.

- **Diagnostics:** PHP 8.3 ✔, folder writable ✔, MySQL support ✔.
- **Install:** DB connection ✔, `config.php` written ✔, schema loaded ✔ (66 tables), admin and settings written ✔. The cron lines were printed, and the installer moved itself to `installer_archive/` ✔.
- **Seen:**
  - `installer_archive/installer.php` still answers on the web, and dies with a fatal (it can't find `global_func.php`).
  - The `index.php` it wrote there is a parse error (→ K10).
- The default setting `use_timestamps_over_crons = 1` means ticks run "cronless", on page loads.

### 4. First crawl (fresh install, strict MySQL 8)

`dev/crawl.py` logs in as the admin and visits every root page plus every link it finds. It skips links that delete things, end the session or spend money; those were tested by hand in steps 6–7 or are listed as gaps below. For each page it records the HTTP status, any PHP, engine or SQL error text, and any new lines in the PHP error log. It also visits every page logged out.

- 253 pages logged in, 6 with errors. The main ones:
  - **staff home fatal**, `imagelog` missing (→ K4);
  - **cron fatal** `Cannot declare class CronOneHour` (→ K2).
- Logged out, every protected page redirects to `https://…/login.php` (→ K7).

### 5. Unblock the staff home with the game's own tool (no code edit)

The staff side menu still works, so **Install/Upgrade SQLS** (`upgrader.php`) was used to run the shipped `upgrade/imagelog.sql`. After that the staff home loads. The second crawl had 4 errors left, all small (→ K11).

### 6. Staff tools create content (`dev/verify_seed.py`)

A fresh install has no crimes, courses, jobs, shops or items. Each tool was driven through its real form, CSRF token included, and the database row was checked afterwards.

| Step | MySQL 8 strict | Non-strict (all 3 DBs) |
|---|---|---|
| Create player | **FAIL**: `Field 'display_pic' doesn't have a default value` (→ K3) | PASS |
| Item types + weapon, armour, will potion | PASS | PASS |
| City, shop, stock | PASS | PASS |
| Crime group + crime | PASS | PASS |
| Course | PASS | PASS |
| Job + rank | PASS (with requirements ≥ 1, → K12) | PASS |
| House | PASS | PASS |
| Forum | PASS | PASS |

Strict mode stops the run here, because there is no player to log in as. The rest of the pass ran with `sql_mode=NO_ENGINE_SUBSTITUTION`, the usual shared-hosting setting and the one this code expects.

The sign-up page can't be driven by a script because of its captcha. Its exact insert was run against the database instead: it fails in strict mode and works in loose mode (→ K3).

### 7. A player uses it (`dev/verify_play.py`)

Each step uses the real pages and checks the database moved the way the feature says it should.

| Check | Result | Evidence (one run) |
|---|---|---|
| Home page | PASS | name, money, level, bars shown |
| Gym | PASS | strength 10 → 12.95, energy 12 → 10 |
| Crime | PASS | brave 5 → 4; outcome money, fail or jail |
| School | PASS | enrolled in course 1, paid 100 |
| Job | PASS | hired, job 1 rank 1 |
| Bank | PASS | account bought (50,000); deposit 10,000 → 8,500 after the fee; withdraw 5,000 |
| Shop | PASS | 3 items bought, money taken |
| Equip | PASS | weapon in the primary slot, armour in the armour slot |
| Use item | PASS | will potion: will 10 → 100 |
| Send cash / crystals | PASS | both balances moved by the exact amount |
| Mail | PASS | row written; shows in the admin's inbox |
| Events | PASS | page loads |
| Monorail | PASS | city 1 → 2 → 1 |
| Buy house | PASS | max will 100 → 150 (the list page itself is broken, → K5) |
| Forum topic + reply | PASS | in forum 2 (forum 1 is staff-post only by design) |
| Crystal market listing | PASS | listing made, crystals taken |
| Item market listing | PASS | listing made |
| Create gang | PASS | gang made, player is in it |
| Crystal temple refill | PASS | energy back to max |
| Slots, roulette, lucky box | PASS (shallow) | pages load without errors; payouts not checked |
| Attack | PASS | 8 rounds, won, chose "hospitalize"; the admin is in hospital |
| 1-minute tick (cronless) | PASS | jail 5 → 2 after the tick was due |
| **5-minute tick (cronless)** | **FAIL** | energy stays 0 (→ K1) |
| **Daily tick (cronless)** | **FAIL** | `cron_times.day-1` never moves (→ K2) |
| Change display name | PASS | username changed |
| Logout / log back in | PASS | session ends (redirects to https, → K7); new login works |

**Diagnostic, in a throwaway copy only:** copying `CronFiveMinute (1).php` to `CronFiveMinute.php` made the 5-minute tick work. Energy, will, brave and HP all refilled on the next page load. The file was then removed, and the repo is unchanged.

### 8. Crawl again with content in the game

287 logged-in pages, 5 with errors: `estate.php` (500, → K5) plus the four small ones from K11.

### 9. Database matrix (`dev/matrix.sh`)

| Database | SQL mode | Staff seed | Player checks | Crawl errors |
|---|---|---|---|---|
| MySQL 8.0 | non-strict | 8/8 | 25/27 | 5 / 287 |
| MySQL 8.0 | strict (default) | 7/8 | can't run (no player) | 5 / 262 |
| MariaDB 10.11 | non-strict | 8/8 | 25/27 | 5 / 287 |
| MariaDB 10.11 | strict (default) | 7/8 | can't run (no player) | 5 / 262 |
| MariaDB 10.6 | non-strict | 8/8 | 25/27 | 5 / 287 |

The results don't depend on the database. They depend on strict mode.

### 10. Browser check

Opened `login.php` and the logged-in welcome page in a real browser. The theme, logo, bars and menu all render. One display bug: money shows as `&#163;…` on the welcome page (→ K8).

## Fix pass, same day (K1–K5)

After the pass above we fixed the five blockers, each against a check that failed first:

| Check | Before the fix | After |
|---|---|---|
| Staff home loads on a fresh install (K4, no upgrader step) | FAIL, `imagelog` doesn't exist | PASS |
| Staff "Create user" makes an Active player (K15, found while fixing K3) | FAIL, `account_type` Demo | PASS |
| Estate list with a better house (K5) | FAIL, HTTP 500 | PASS |
| 5-minute tick refills bars (K1) | FAIL | PASS, energy 0 → 1 |
| Daily tick does its work (K2) | FAIL, nothing changes | PASS: course done, job paid, bank interest, searches and lucky boxes reset, `daysold` +1 |

The full matrix afterwards:

| Database | SQL mode | Staff checks | Player checks | Crawl errors |
|---|---|---|---|---|
| MySQL 8.0 | non-strict | 9/9 | 28/28 | 4 / 288 |
| MySQL 8.0 | strict (default) | 9/9 | 28/28 | 4 / 288 |
| MariaDB 10.11 | non-strict | 9/9 | 28/28 | 4 / 288 |
| MariaDB 10.11 | strict (default) | 9/9 | 28/28 | 4 / 288 |
| MariaDB 10.6 | non-strict | 9/9 | 28/28 | 4 / 288 |

The 4 crawl errors left are the small K11 pages. With strict mode able to run the player checks for the first time, gang creation failed there too (a missing `gangAMENT`). A sweep of every insert against the schema found that and one more in the installer, and both are fixed. A demo account made through the real form under strict mode works, and `logs_cron_fails` stayed empty.

## Second fix pass (K6–K12)

Each fix again got a check that failed first: Fire Cron runs a cron (K6), logout and logged-out redirects keep http (K7), the welcome page shows the currency symbol (K8), contacts add/list/remove (K9), the installer is locked after setup and its backup `index.php` loads (K10), pages opened without input don't crash (K11), a job rank with 0 requirements can be created (K12).

| Database | SQL mode | Staff checks | Player checks | Crawl errors (logged in / out) |
|---|---|---|---|---|
| MySQL 8.0 | non-strict | 13/13 | 31/31 | 0 / 292, 0 / 119 |
| MySQL 8.0 | strict (default) | 13/13 | 31/31 | 0 / 292, 0 / 119 |
| MariaDB 10.11 | non-strict | 13/13 | 31/31 | 0 / 292, 0 / 119 |
| MariaDB 10.11 | strict (default) | 13/13 | 31/31 | 0 / 292, 0 / 119 |
| MariaDB 10.6 | non-strict | 13/13 | 31/31 | 0 / 292, 0 / 119 |

Fixing K6 uncovered a second problem under it, the same in v2: the cron handler wanted the crontab secret code and answered "Access denied". That's fixed too.

## Later passes

The extended checks ([verification-extended.md](verification-extended.md)) cover everything listed below except solving the captcha and a real PayPal payment. After the K17 to K40 and security fixes, `dev/matrix.sh` with `MCC_PAYPAL_MOCK=1` runs 264 checks on each of the five database setups, all passing, with no crawl errors.

## Not covered by this first pass

The automated checks didn't reach these. They need a human, a second player or more setup:

- Sign-up through the real form (captcha), and demo accounts (`dummy_account.php`).
- PayPal donations and will potions (IPN).
- Gang wars, organised crimes, gang forums and the other gang leader tools.
- The battle tent (needs bots), polls, the newspaper, and staff announcements.
- Search areas and outcomes (new in 2.5), themes and the theme creator, image upload, the avatar maker.
- Buying from the item market and crystal market as a second player; jail bail and bust; the cyber bank; sending from the bank.
- Staff roles (grant and revoke), punishments, logs, mass mail, and the "Credit" tools.
- Real crontab mode, as opposed to cronless.

## How to repeat this

```bash
cd dev && ./run_all.sh                 # MySQL 8, non-strict: full pass in about 1 minute
cd dev && SQL_MODE=strict ./run_all.sh # MySQL 8 defaults
cd dev && ./matrix.sh                  # every DB and mode; results in dev/out/
```

The outputs are `dev/out/verify-seed.json`, `dev/out/verify-play.json`, `dev/out/crawl-seeded/crawl.json` and `dev/logs/php_errors.log`.
