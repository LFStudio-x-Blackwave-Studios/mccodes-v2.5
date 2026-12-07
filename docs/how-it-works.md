# MCCodes v2.5: how it works

A code-reading guide for developers joining v2.5.

- Source read: the v2.5 zip as shipped (this repository's first commit, `a981c2e`; flat layout, 175 PHP files). Line citations point at that commit.
- Since then we have fixed every bug in [known-issues.md](known-issues.md) and every finding in [security-fixes/](security-fixes/). Where that changed how something works, the text below says so with **Now:**. The comparison with v2 in section 6 still describes the zip as shipped.
- Compared against: MIT v2, [`davemacaulay/mccodesv2`](https://github.com/davemacaulay/mccodesv2) at HEAD `e911980`.
- Written from reading the code, then checked against a running install (see [verification-2026-12-03.md](verification-2026-12-03.md)). Claims confirmed on the running game are marked **(verified)**; anything worked out but not seen directly is marked **(inferred)**.
- Citations are `file.php:line` in the v2.5 tree unless marked v2.

---

## 0. The 60-second picture

- Every page is a flat PHP script. There is no router, no autoloader (except for crons), no templates (except the staff-roles views).
- A page starts by including one bootstrap file. The bootstrap opens the session, connects to MySQL, loads settings into `$set`, loads the player into `$ir`, and prints the page header and side menu.
- The page then echoes HTML and runs SQL through the global `$db`. It ends with `$h->endpage()`.
- Game time moves through "ticks": four cron jobs (1 min, 5 min, 1 hour, 1 day). They run either from the system crontab or "cronless", piggy-backed on page loads.
- Staff rights come from roles (`staff_roles` + `users_roles`) checked with `check_access()`. (**Now:** the admin-only pages check the `administrator` role; as shipped,) v2.5 also brings back the old `users.user_level == 2` check in a few places.
- v2.5 adds: search areas, themes, a player image uploader, an avatar maker, demo accounts, teams ("famchoice"/guilds), renameable currencies, open/close registration, an SQL upgrader, and a reworked installer.

---

## 1. Request lifecycle

### 1.1 The three bootstraps

| File | Used by | Logged in? | Error handler | Header and menu |
|---|---|---|---|---|
| `globals.php` | almost every player page | required | yes (`globals.php:22-23`) | player menu (`mainmenu.php`) |
| `sglobals.php` | every `staff_*.php` and the new v2.5 admin pages | required, plus `is_staff()` | **no** (v2.5 removed it) | staff menu (`smenu.php`) |
| `globals_nonauth.php` | `login.php`, `authenticate.php`, `register.php`, `dummy_account.php`, `logout.php`, IPN callbacks, crons run by URL | not required | **no** (v2.5 removed it) | none |

### 1.2 `globals.php` step by step

| Step | Code | What happens |
|---|---|---|
| Direct-access guard | `globals.php:10-13` | Exits if the URL is `globals.php` itself. |
| Session | `globals.php:14-20` | `session_name('MCCSID')`, `session_start()`. First visit: `session_regenerate_id()` and `$_SESSION['started'] = true`. |
| Output buffer | `globals.php:21` | `ob_start()`, so the error handler can wipe partial output. |
| Error handler | `globals.php:22-23` | Loads `lib/basic_error_handler.php`, sets `error_php`. |
| Helpers | `globals.php:24` | `require 'global_func.php'`. |
| Auth check | `globals.php:25-31` | If `$_SESSION['loggedin']` is not set, redirect to `{scheme}://{domain}/login.php`, where `game_url_scheme()` picks http or https from the request. (As shipped, this was hard-coded to https.) |
| User id | `globals.php:32` | `$userid = (int)$_SESSION['userid']`. |
| Header class | `globals.php:33` | `require 'header.php'` (defines class `headers` only). |
| Config and DB | `globals.php:35-43` | `include 'config.php'` (gives `$_CONFIG`), defines `MONO_ON`, loads `class/class_db_{driver}.php`, `new database()`, `connect()`. `$c` is the raw mysqli link. |
| Settings | `globals.php:44` | `$set = get_site_settings()` (see 1.3). |
| Cronless ticks | `globals.php:45-53` | If `$set['use_timestamps_over_crons']`, define `SILENT_CRONS` and include `crons/cronless_crons.php` (section 3). |
| Load the player | `globals.php:54-92` | Fills `$ir` with one of three queries (1.4). |
| Type the row | `globals.php:93` | `set_userdata_data_types($ir)` casts each column to int/float/bool/string by reading `information_schema` (`global_func.php:1245-1264`). This is one extra query on every page. |
| Forced logout | `globals.php:94-105` | If `users.force_logout > 0`, clear it, destroy the session, redirect to login. |
| Macro check | `globals.php:106-112` | If the page set `$macropage` and the player is not `verified` and `validate_on == 1`, redirect to `macro1.php` (a captcha). Used by `gym.php`, `criminal.php`, `docrime.php`. |
| Level up | `globals.php:113` | `check_level()` (`global_func.php:741-769`). EXP needed = `(level+1)^3 * 2.2`. Level up gives +2 energy/brave caps, +50 HP cap. |
| Header | `globals.php:114-136` | Unless `$nohdr` is set: `startheaders()`, then `userdata()`, then `menuarea()` unless `$menuhide`. `$atkpage` stops the "ran from a fight" penalty on attack pages. |

Page flags a script sets **before** `require 'globals.php'`:

| Flag | Effect | Example |
|---|---|---|
| `$nohdr = true` | No HTML header or menu. | `dlarchive.php`, `macro2.php`, `staff_api.php` |
| `$jobquery = 1` | Joins `jobs` and `jobranks` into `$ir`. | `job.php` |
| `$housequery = 1` | Joins `houses` on `hWILL = maxwill` into `$ir`. | `index.php`, `loggedin.php` |
| `$macropage = '...'` | Requires macro verification. | `gym.php` |
| `$atkpage = 1` | Skips the flee penalty. | `attack*.php` |
| `$menuhide = 1` | No side menu. | `attack.php` |

### 1.3 Settings (`$set`)

- Table `settings` holds `conf_name`, `conf_value`, `data_type`.
- `get_site_settings()` (`global_func.php:1266-1276`) reads every row and `settype()`s the value by `data_type`.
- `globals_nonauth.php:80-87` reads the same table but does **not** cast. On non-auth pages every setting is a string.
- The SQL file seeds 14 rows (`sql/mccodes.sql:862-876`). The installer adds 15 more: `game_name`, `game_owner`, `paypal`, `game_description`, `money`, `crystals`, `game_register`, `game_demo`, `currsymb`, `currcode`, `famchoice`, `fam1`-`fam4` (`installer.php:773-819`).
- `game_register` and `game_demo` hold the strings `Yes`/`No`. Pages compare them to those strings (`register.php:13`, `dummy_account.php:13`, `login_options.php`).

### 1.4 The player row (`$ir`)

The default query is `SELECT u.*, us.* FROM users u INNER JOIN userstats us ON u.userid = us.userid WHERE u.userid = {$userid}` (`globals.php:83-90`). So `$ir` is one flat array of all `users` and `userstats` columns. The two variants add `jobs` + `jobranks` (`globals.php:57-67`) or `houses` (`globals.php:71-79`). Pages use `$ir` directly and often update it in memory after a write.

### 1.5 Header and theme rendering (`header.php`)

- `startheaders()` (`header.php:10-32`) prints the doctype and links `themes/{$ir['ThemeName']}/{$ir['ThemeName']}.css`. It also runs an unused `SELECT * FROM users` (`header.php:20`).
- `userdata()` (`header.php:66-181`):
  - updates `laston` and `lastip` (`header.php:69-73`);
  - dies if the account has no email (`header.php:74-78`);
  - applies the flee penalty: EXP to 0 if `$_SESSION['attacking']` or `users.attacking` is set and this is not an attack page (`header.php:82-89`);
  - works out bar percentages; the donator lines at `header.php:90-91` are overwritten by `header.php:92`, so donators see no difference;
  - includes `themes/{ThemeName}/logo.php` (`header.php:117-118`), which picks a random logo from `logos.txt`. **Now** `headers::theme_folder()` checks the stored theme name first and falls back to Default if it isn't a plain folder name or the folder is missing;
  - prints the player's display picture (`images/display_pic/{userid}/{attack_image}`) or `images/noav.gif`;
  - prints name, money (`$set['money']`, `$set['currsymb']`), level, crystals and the five bars;
  - dies with a message if the player is in federal jail (`header.php:160-173`) or if a file `ipbans/{IP}` exists (`header.php:174-180`).
- `menuarea()` (`header.php:187-201`) defines `JDSF45TJI` and includes `mainmenu.php`. `smenuarea()` (`header.php:207-218`) does the same with `smenu.php`.
- `endpage()` (`header.php:223-253`) closes the layout tables and prints the query count. With `?mysqldebug` and the `administrator` permission it lists every query.

### 1.6 How a page ends

A page calls `$h->endpage()` and usually `exit`. Many v2.5 pages instead call `sitemsg()` (`global_func.php:1635-1643`), which prints a message and dies. It only dies when `$ir` is set; otherwise it returns and the page carries on.

### 1.7 Login, logout and sessions

- `login.php` includes `installer.php` when `config.php` is missing (`login.php:92`). `index.php:79` does the same. So a fresh upload opens the installer.
- `login.php` shows the form with a CSRF token. `login_options.php` adds Register/Demo buttons depending on `game_register` and `game_demo`.
- `authenticate.php`:
  - checks the `login` CSRF token (`authenticate.php:13-17`);
  - looks up `login_name`;
  - verifies the password as `md5(salt . md5(password))` (`global_func.php:1061-1085`). Rows with no salt are migrated in place (`authenticate.php:50-63`). **Now:** new passwords use `password_hash()`; old md5 hashes still log in and are rehashed on that log-in. Failed log-ins are throttled per address, and per login name from one address (`login_attempts` table; behind a proxy, set the `client_ip_header` setting);
  - sets `$_SESSION['loggedin'] = 1` and `$_SESSION['userid']` (`authenticate.php:75-77`);
  - redirects to `loggedin.php`, using `game_url_scheme()` for http or https. As shipped, only this redirect detected the scheme; `globals.php`, `logout.php` and `macro2.php` were hard-coded to https.
- `globals_nonauth.php:35-57` (new in v2.5): it expires the session after 20 minutes without a visit to a non-auth page, and rotates the session id every 3 minutes. **(inferred)** Because `globals.php` stores `started = true` and nonauth casts it to `1`, a session first started on an authed page counts as expired the first time it reaches a nonauth page. A logged-in player who opens a nonauth page more than 20 minutes after the last nonauth hit also loses the session.
- `logout.php` wipes EXP if the player logs out mid-fight, then destroys the session.

### 1.8 CSRF

- `request_csrf_code($formid)` stores `md5(mt_rand())` in `$_SESSION["csrf_{$formid}"]` (`global_func.php:988-997`). **Now:** tokens come from `random_bytes()`, each form keeps its last 10 (so a second tab works), each is single-use, and every state-changing player and staff action carries one, links included (`&verf=`).
- `request_csrf_html()` returns a hidden `verf` input. `verify_csrf_code()` accepts the token for 15 minutes and then deletes it (`global_func.php:1016-1043`).
- Staff pages use `staff_csrf_stdverify()` (`sglobals.php:28-36`). Most of the new v2.5 pages use no CSRF token. **Now:** they all do.

---

## 2. Database layer

### 2.1 `class/class_db_mysqli.php`

`config.php` (written by the installer, `installer.php:672-684`) sets `$_CONFIG` with `hostname`, `username`, `password`, `database`, `persistent`, `driver` (always `mysqli`) and `code` (the cron secret).

| Method | Line | Does |
|---|---|---|
| `configure($host,$user,$pass,$db)` | 42 | Stores the credentials. |
| `connect()` | 54 | `mysqli_connect`. Throws `Exception` on failure. No charset is set (`// @overridecharset` placeholder at line 69). |
| `query($sql)` | 105 | Logs the SQL in `$queries`, counts it, runs `mysqli_query`. Throws `Exception` with the SQL text on failure. |
| `fetch_row($res)` | 123 | `mysqli_fetch_assoc`. Defaults to the last result. |
| `num_rows($res)` | 135 | |
| `fetch_single($res)` | 155 | Seeks to row 0, returns the first column. |
| `insert_id()`, `affected_rows()`, `free_result()` | 146, 207, 216 | |
| `escape($text)` | 199 | `mysqli_real_escape_string`. |
| `easy_insert($table, $data)` | 171 | Builds an INSERT with escaped values. Column names are not escaped. |
| `__call` | 226 | Forwards unknown calls to the mysqli object (and drops the return value). |

### 2.2 How queries are built

- There are no prepared statements. SQL is built by string interpolation.
- Integers are made safe with `(int)` or `abs(intval())` before use. Strings go through `$db->escape()`. v2.5 code also uses `sqlesc()` (`global_func.php:1725-1733`), which escapes and adds quotes.
- Some v2.5 code calls `mysqli_*` functions directly on `$db` results (`searching.php:80`, `113`).
- **(inferred)** A few v2.5 calls pass `$db` as the first argument (`$db->query($db, "...")` at `searching.php:160`, `166-168`). The class ignores the second argument and tries to run the object as SQL, so those lines would throw.

### 2.3 Error handling and `DEBUG`

- `lib/basic_error_handler.php:18` defines `const DEBUG = false`. Edit the file to turn it on.
- `error_php()` (`basic_error_handler.php:78-137`) turns `E_WARNING`, `E_RECOVERABLE_ERROR`, `E_USER_ERROR` and `E_USER_WARNING` into `error_critical()`. That wipes the buffer, sends HTTP 500 and exits. Notices and deprecations show only when `DEBUG` is on.
- In PHP 8, "Undefined array key" is an `E_WARNING`. So on `globals.php` pages any missing array key kills the page.
- v2.5 change: with `DEBUG` off, `error_critical()` now prints `$debug_error` (file and line) instead of `$human_error` (`basic_error_handler.php:64`). Players see server paths. **Now:** players see the short message again and the details go to the error log. All three bootstraps also register `error_exception()`, so an uncaught exception (a failed query, say) is logged and shows the generic error page, never SQL or a stack trace.
- v2.5 change: the DB class now throws `Exception` instead of calling `error_critical()`. Nothing sets `set_exception_handler`, so a failed query becomes an uncaught exception. What the player sees then depends on PHP's `display_errors`. The only `try` around normal page code is the cronless block (`globals.php:47-52`).
- `sglobals.php` and `globals_nonauth.php` no longer install the error handler at all (they did in v2).
- `lib/installer_error_handler.php` is a separate handler used only by `installer.php:25-26`.

### 2.4 Schema (`sql/mccodes.sql`)

It is a phpMyAdmin dump (MariaDB 10.11, `sql/mccodes.sql:1-8`) with 66 tables. Most are MyISAM. The cron, role and log tables are InnoDB. Seed rows exist only for `cities`, `cron_times`, `houses`, `papercontent`, `settings`, `staff_roles` and `theme`.

| Feature | Table | One line |
|---|---|---|
| Players | `users` | Account, money, bars, timers, location, gang, job, equipment, flags (key columns below). |
| | `userstats` | Battle and work stats: `strength`, `agility`, `guard`, `labour`, `IQ` (floats). |
| | `referals` | Who referred whom, with IPs. |
| | `friendslist`, `blacklist` | Donator friend and enemy lists. |
| | `contactlist` | Mail contacts. |
| | `votes` | Which vote sites a user has voted at today. |
| Staff | `staff_roles` | One row per role. One boolean column per permission. |
| | `users_roles` | User to role links. |
| | `stafflog` | Staff action log. |
| | `staffnotelogs` | History of staff notes on users. |
| | `preports` | Player reports. |
| | `fedjail` | Federal jail sentences (days, reason, jailer). |
| | `jaillogs`, `unjaillogs` | Fedjail and un-fedjail actions. |
| Settings and ticks | `settings` | Key/value game settings with a `data_type`. |
| | `cron_times` | Last run of each cron (`minute-1`, `minute-5`, `hour-1`, `day-1`). |
| | `logs_cron_runtimes` | One row per cron run: start, end, rows updated. |
| | `logs_cron_fails` | One row per failed cron method. |
| Messaging | `mail` | Private messages. |
| | `events` | Per-user event feed (`event_add()`). |
| | `announcements` | Game announcements. |
| | `papercontent` | Newspaper text (one row). |
| | `polls` | Polls, up to 10 choices, with vote counts. |
| Forums | `forum_forums`, `forum_topics`, `forum_posts` | Boards, topics, posts. Board auth can be public, gang or staff. |
| Items | `items` | Item definitions: prices, `weapon`/`armor` power, up to 3 serialized effects. |
| | `itemtypes` | Item categories. |
| | `inventory` | Who holds what, and how many. |
| | `shops`, `shopitems` | NPC shops per city and their stock. |
| | `itemmarket` | Player item market listings. |
| | `crystalmarket` | Player crystal market listings. |
| | `itembuylogs`, `itemselllogs`, `itemxferlogs` | Shop buys, shop sells, item gifts. |
| | `imarketaddlogs`, `imbuylogs`, `imremovelogs` | Item market add, buy, remove logs. |
| Money | `cashxferlogs`, `bankxferlogs`, `crystalxferlogs` | Transfer logs for cash, bank/cyber, crystals. |
| | `dps_accepted`, `willps_accepted` | PayPal IPN records for donator packs and will potions. |
| World | `cities` | Cities for the monorail, with minimum level. |
| | `houses` | Properties. `hWILL` becomes the player's `maxwill`. |
| Activities | `crimes`, `crimegroups` | Crimes (brave cost, success formula, rewards, jail time) and their groups. |
| | `courses`, `coursesdone` | Education courses and who finished them. |
| | `jobs`, `jobranks` | Jobs and their ranks (pay, stat gains, requirements). |
| | `challengebots`, `challengesbeaten` | Battle tent NPCs and who beat them. |
| | `attacklogs` | Fight results. |
| Gangs | `gangs` | Gang money, crystals, respect, leaders, capacity, current organised crime. |
| | `gangwars`, `surrenders` | Active wars and surrender offers. |
| | `gangevents` | Gang event feed. |
| | `applications` | Join requests. |
| | `orgcrimes`, `oclogs` | Organised crime definitions and results. |
| v2.5 search areas | `s_areas` | Searchable map areas (url key, image, level, locked). |
| | `s_outcomes` | Outcomes per area: chance, type, text, and **raw SQL** to run. |
| v2.5 themes | `theme` | Theme list (title, CSS name, locked, folder). |
| v2.5 images | `imagelog` | Image upload violations. **Not in `mccodes.sql`.** It only exists in `upgrade/imagelog.sql`. `staff.php:366` reads it, so the staff home page fails on a fresh install until the upgrader has run **(verified)**. |

Key `users` columns (`sql/mccodes.sql:1067-1146`):

| Group | Columns |
|---|---|
| Identity | `userid`, `username` (display), `login_name`, `userpass`, `pass_salt`, `email`, `gender` |
| Progress | `level`, `exp` (decimal), `crimexp`, `daysold`, `signedup`, `laston`, `last_login` |
| Bars | `energy`/`maxenergy`, `will`/`maxwill`, `brave`/`maxbrave`, `hp`/`maxhp` |
| Money | `money`, `crystals`, `bankmoney` (-1 means no account), `cybermoney` (-1 means no account) |
| Timers (minutes) | `hospital`, `hospreason`, `jail`, `jail_reason` |
| Timers (days) | `fedjail` (flag), `mailban`, `forumban`, `donatordays`, `cdays` (course days left) |
| Links | `location` (city), `gang`, `daysingang`, `job`, `jobrank`, `course` |
| Equipment | `equip_primary`, `equip_secondary`, `equip_armor` (item ids) |
| Counters | `new_events`, `new_mail`, `new_announcements`, `friend_count`, `enemy_count`, `boxes_opened`, `posts` |
| Flags | `user_level` (0 NPC, 1 player, 2 admin by convention), `verified` (macro), `attacking`, `force_logout` |
| v2.5 | `account_type` (`Demo`/`Active`/`Staff`/`NPC`), `guild`, `guild_points`, `ThemeName`, `attack_image`, `searches` (default 25) |

---

## 3. Ticks (crons)

### 3.1 Moving parts

| Piece | Code | Role |
|---|---|---|
| `crons/CronHandler.php` | whole file | Entry point and base class. |
| CLI or URL input | `CronHandler.php:7-21` | CLI: `php CronHandler.php cron=minute-1 code=XXXX`. URL: `?cron=minute-1&code=XXXX`. |
| Secret check | `CronHandler.php:28-32` | The code must equal `$_CONFIG['code']` unless `CRON_OVERRIDE` is defined (cronless sets it). |
| Autoloader | `CronHandler.php:34-39` | Loads `crons/classes/{ClassName}.php`. |
| `run($cron, $increments)` | `CronHandler.php:88-120` | Maps the cron name to a class, calls `doFullRun($increments)`, catches any `Throwable`, and prints progress unless `SILENT_CRONS`. |
| `doFullRunActual()` | `CronHandler.php:154-171` | Calls each listed method. A failing method is logged to `logs_cron_fails` and the rest still run. |
| `logCronRuntime()` | `CronHandler.php:239-264` | Sets `cron_times.last_run` to now, floored to the period, and inserts into `logs_cron_runtimes`. |
| `crons/cronless_crons.php` | whole file | Reads `cron_times`. For each cron, if `now - last_run >= period`, runs it with `increments = floor(diff / period)` (`cronless_crons.php:37-61`). So missed ticks are caught up in one go. |
| Setting | `settings.use_timestamps_over_crons` | `1` = cronless (run from `globals.php:45-53` and `sglobals.php`); `0` = system crontab. The seed is `1`. The staff form labels it "Are CronJobs On or Off". |
| `cron_minute.php` | whole file | A separate, old-style 1-minute script (code check, hospital/jail countdown, dead pet-pound code). Nothing in the tree calls it. |

The installer prints the crontab lines (`installer.php:831-835`). Output goes to `crons/logs/cron-*.log`, which staff can view at `staff.php?action=cron_view`.

`cron_times` is seeded with fixed November 2026 dates (`sql/mccodes.sql:247-251`). **(inferred)** On a fresh install the first page load will catch up every tick since then. v2's `dbdata.sql` seeded "now" instead.

### 3.2 What each cron does in v2.5

| Cron | Class file | Methods | Effect |
|---|---|---|---|
| `minute-1` | `CronOneMinute.php` | `updateJailHospitalTimes` | Takes N off `hospital` and `jail` (not below 0). Writes `hospital_count` and `jail_count` to `settings` (`CronOneMinute.php:42-67`). |
| `minute-5` | `CronFiveMinute (1).php` | `updateUserStatBars` | Brave +(maxbrave/10 + 0.5), HP +maxhp/3, will +10, energy +maxenergy/12.5 (donators: /6), all times N and capped at max. Also sets `verified = 0` for everyone (`CronFiveMinute (1).php:49-66`). **Broken (verified):** the autoloader looks for `CronFiveMinute.php`. The class is never found, `run()` catches the error silently, and bars never refill. Renaming the file to `CronFiveMinute.php` is enough to make it work (tested). **Now:** the file is `CronFiveMinute.php` and the tick runs. |
| `hour-1` | `CronOneHour.php` | `processGangCrimes`, `resetVerifiedStatus` | Counts down `gangCHOURS`. When it hits 0, a 50/50 roll pays the gang `ocMINMONEY`-`ocMAXMONEY`, writes `oclogs`, and sends every member an event. Then sets `verified = 0` (`CronOneHour.php:44-130`). |
| `day-1` | `CronOneDay.php` | (none that work) | **Broken:** the file declares `final class CronOneHour`, a copy of the hourly job (`CronOneDay.php:8`). `CronOneDay` never exists. **(verified)** If the hour cron already loaded in the same request, loading this file is a fatal "Cannot declare class CronOneHour" that `catch` cannot stop, so one player's page dies about once an hour. Otherwise it is a silent "class not found". Either way `day-1` never updates `cron_times`, so cronless mode retries it on every page load. **Now:** a real `CronOneDay` again: everything in 3.3, plus resetting `searches` to 25, counting `forumban` down, and deleting demo accounts older than 3 days. |
> **Fixed after this guide was written:** the 5-minute file is now named `CronFiveMinute.php`, and `CronOneDay.php` is a real daily class again (v2's work below, plus the daily search reset). See [known-issues K1 and K2](known-issues.md).

### 3.3 What v2's `CronOneDay` did (all missing in v2.5 as shipped)

From v2 `crons/classes/CronOneDay.php:38-202`:

| Method | Effect |
|---|---|
| `updatePunishments` | Takes N days off `fedjail.fed_days`. Releases users at 0 (`users.fedjail = 0`) and deletes their rows. |
| `updateDailyTicks` | `daysingang + N` for gang members. `boxes_opened = 0` (lucky boxes). Takes days off `mailban`, `donatordays` and `cdays` (min 1 each). Then `daysold + N` for `user_level > 0`. |
| `processCourses` | For users with `course > 0` and `cdays <= 0`: insert `coursesdone`, add the course's STR/GUARD/LABOUR/AGIL/IQ gains, clear `course`, send an event. |
| `payJobWages` | Adds `jrPAY * N` money, `jrPAY/20 * N` EXP and the rank's strength/labour/IQ gains to everyone with a job. |
| `updateBankInterests` | Bank 2% and cyber bank 7% a year, compounded daily (`pow(1 + r, 1/365.2425)`). |
| `clearVotes` | `TRUNCATE votes`. |

**Now** the daily tick also resets `users.searches`, counts forum bans down and expires demo accounts; the monthly team "cup" still has no code. As shipped, v2.5 also needed daily work that no cron did **(inferred from the columns and page text)**: reset `users.searches` to 25 (`searching.php:59` says "25 times a day"), expire demo accounts (`dummy_account.php` says "only valid for 3 days"), and the monthly team "cup" (`loggedin.php:58`).

### 3.4 Manual firing

`staff.php?action=fire-cron` runs a chosen cron once, for administrators. It refuses while timestamp mode is on, because the game already runs its crons on page loads and firing one would run it twice. It defines `CRON_OVERRIDE` so the handler doesn't ask for the crontab secret code.

As shipped, line 72 read `if ($set='use_timestamps_over_crons' > 0)`, an assignment rather than a comparison, so the page always refused and the button never worked (fixed, K6).

---

## 4. Staff and permissions

### 4.1 Two systems side by side

1. **Roles (from v2).** `staff_roles` has one boolean column per permission (`sql/mccodes.sql:938-966`). `users_roles` links users to roles. Seed roles: Administrator (id 1, `administrator = 1`), Secretary, Assistant, Helper (`sql/mccodes.sql:973-977`). The installer gives the first account role 1 (`installer.php:820-822`).
2. **`users.user_level` (from v1, brought back in v2.5).** **Now:** every staff check uses roles: the admin pages check `administrator`, force-logout checks `manage_users`, and `viewuser.php` shows staff duties for any role holder and the staff column to `manage_punishments`. `user_level` only marks NPCs (0) and the installer's admin (2). As shipped: the installer sets the admin to `user_level = 2` (`installer.php:763`). These checks use it, not roles: `staff.php:140` (basic settings), `staff.php:296` (announcements), `staff.php:326` (system info and logs on the staff home), `staff_themecreator.php:28` and `:62`, `searcharealist.php:33` (edit links), `announcements.php` (delete).

### 4.2 The checks

| Function | Code | Behaviour |
|---|---|---|
| `is_staff()` | `global_func.php:1347-1354` | True if the user has any `users_roles` row with `staff_role > 0`. `sglobals.php:131-135` dies for non-staff. |
| `check_access($perms, $target_id = null)` | `global_func.php:1288-1342` | Takes a string or array. Normalises spaces and dashes to `_`. Loads the target's roles, merges their true columns, and grants everything if any role has `administrator`. Returns true if **any** listed permission matches. |
| `get_online_staff()` | `global_func.php:1356-1375` | Staff seen in the last 15 minutes, for the menus. |
| `stafflog_add($text)` | `global_func.php:963-971` | Writes to `stafflog`. |

The role permissions are: `administrator`, `credit_all_users`, `credit_item`, `credit_user`, `edit_newspaper`, `manage_challenge_bots`, `manage_cities`, `manage_courses`, `manage_crimes`, `manage_donator_packs`, `manage_forums`, `manage_gangs`, `manage_houses`, `manage_items`, `manage_jobs`, `manage_player_reports`, `manage_polls`, `manage_punishments`, `manage_roles`, `manage_shops`, `manage_staff`, `manage_users`, `mass_mail`, `use_staff_forums`, `view_logs`, `view_user_inventory`.

**Now:** every one of these pages checks `check_access('administrator')` and uses CSRF tokens. **Gap, as shipped:** the new v2.5 admin pages use `sglobals.php` (any role) but call no `check_access()`. They are only *linked* from the admin block of `smenu.php:90-115`. Any staff member, even a Helper, can open them by URL: `addsareas.php`, `addsoutcomes.php`, `editsearching.php`, `editsearches.php`, `searchoutcomelist.php`, `createsearchareas.php`, `outcomehelp.php`, `sareauploader.php`, `testviewer.php`, `staff_fileviewer.php`, `upgrader.php`.

### 4.3 The staff menu (`smenu.php`)

`smenu.php` is included by `headers::smenuarea()`. It shows a block only when `check_access` allows it:

| Block | Permission | Links |
|---|---|---|
| General | any staff | Back to game, Staff home |
| Admin (new in v2.5) | `administrator` | Upgrader, Edit user, Check running crons, Basic settings, Add announcement, Fire cron, View all files, Theme setup, Search area setup, Game images uploader, and the four staff image viewers (`smenu.php:90-115`) |
| Staff roles | `manage_roles` / `manage_staff` | View/create/edit/delete roles; grant/revoke roles |
| Users | `manage_users`, `view_user_inventory`, `credit_user`, `credit_all_users`, `manage_player_reports` | Create/edit/delete user, inventory, credit, mass payment, force logout, reports |
| Items | `manage_items`, `credit_item` | Create/edit/delete item, add item type, give item |
| Logs | `view_logs` | Attack, cash, crystal, bank, item, mail, cron-fail logs |
| Gangs, Shops, Polls, Jobs, Houses, Cities, Forums, Courses, Crimes, Battle tent, Punishments | the matching `manage_*` | Add/edit/delete for each |
| Special | `edit_newspaper`, `mass_mail`, `manage_donator_packs` | Newspaper, mass mail, give donator pack |

### 4.4 What each staff area does

| File | Guard | Does | Tables |
|---|---|---|---|
| `staff.php` | `sglobals` + `user_level` / `administrator` per action | Home (PHP version, last 10 staff actions, last 10 image violations, staff notepad), basic settings form (whitelisted keys, `staff.php:148-161`), announcements, cron log viewer, fire cron | `settings`, `stafflog`, `imagelog`, `announcements`, `cron_times` |
| `staff_users.php` | per action | Create/edit/delete users (v2.5 adds `guild`, `guild_points`), view inventory, credit one or all users, force logout, player reports | `users`, `userstats`, `inventory`, `preports`, `fedjail`, `houses` |
| `staff_roles.php` | `manage_roles` (page), `manage_staff` (grant/revoke) | Role CRUD and grant/revoke. Uses HTML templates in `views/staff-roles/` with `{{TOKEN}}` replacement | `staff_roles`, `users_roles` |
| `staff_api.php` | `is_staff()` | JSON: `?get=user-roles` / `non-user-roles&id=N`, used by `views/assets/js/staff.js` | `staff_roles`, `users_roles` |
| `staff_items.php` | `manage_items` / `credit_item` | Item and item-type CRUD, give item | `items`, `itemtypes`, `inventory`, `shopitems`, `itemmarket` |
| `staff_logs.php` | `view_logs` | Browse transfer, attack, mail, staff and cron-fail logs | all `*logs`, `mail`, `logs_cron_fails` |
| `staff_gangs.php` | `manage_gangs` | Gang record, credit, wars, edit | `gangs`, `gangwars` |
| `staff_shops.php` | `manage_shops` | Shop CRUD and stock | `shops`, `shopitems` |
| `staff_polls.php` | `manage_polls` | Start or end polls | `polls` |
| `staff_jobs.php` | `manage_jobs` | Jobs and ranks CRUD | `jobs`, `jobranks` |
| `staff_houses.php` | `manage_houses` | Houses CRUD | `houses` |
| `staff_cities.php` | `manage_cities` | Cities CRUD | `cities` |
| `staff_forums.php` | `manage_forums` | Boards CRUD | `forum_*` |
| `staff_courses.php` | `manage_courses` | Courses CRUD | `courses` |
| `staff_crimes.php` | `manage_crimes` | Crimes and crime groups CRUD, reorder | `crimes`, `crimegroups` |
| `staff_battletent.php` | `manage_challenge_bots` | Battle tent bots | `challengebots` |
| `staff_punit.php` | `manage_punishments` | Mail ban, forum ban, fedjail, IP search | `users`, `fedjail`, `jaillogs`, `unjaillogs` |
| `staff_special.php` | per action | Newspaper, mass mailer, donator packs | `papercontent`, `mail` |
| `jailuser.php`, `mailban.php`, `staffnotes.php` | `manage_punishments` / `manage_users` | Quick actions from a profile | `fedjail`, `users`, `staffnotelogs` |
| `stafflist.php` | player page | Public staff list | `users_roles`, `staff_roles` |
| `staff_themecreator.php` (v2.5) | `administrator` (was `user_level == 2`) | Adds a `theme` row, creates `themes/{Folder}/images/{layout,logos}` and writes a starter CSS file | `theme` |
| `staff_fileviewer.php` (v2.5) | `administrator` (was any staff) | Lists every `*.php` in the web root as links | none |
| `testviewer.php`, `sareauploader.php` (v2.5) | `administrator` (was any staff) | **Now:** upload, delete or rename images in `images/` (subfolders from a list) and `images/sareas/` only. As shipped: browse, upload or delete files in any folder typed into a form (allowed: jpg, png, pdf, zip, txt, docx, sql, ttf...) | none |
| `avatarviewer.php`, `userdisplayviewer.php`, `themeviewer.php` (v2.5) | `administrator` | Staff image viewers for `avatars/`, `images/display_pic/` and `themes/`. **Now:** all four viewers share `lib/image_viewer.php`, each with its own CSRF token id, and refuse symlinks, traversal, dotfiles and files whose real type does not match the extension | none |
| `upgrader.php` (v2.5) | `administrator` (was any staff) | Asks for DB credentials, then runs a file picked from the `upgrade/` folder line by line | any |
| `searcharealist.php`, `addsareas.php`, `editsearching.php`, `createsearchareas.php` (v2.5) | `administrator` (was any staff) | Search areas CRUD | `s_areas` |
| `searchoutcomelist.php`, `addsoutcomes.php`, `editsearches.php`, `outcomehelp.php` (v2.5) | `administrator` (was any staff) | Outcomes CRUD and SQL snippet help | `s_outcomes` |

---

## 5. Game features (player pages)

"Tables" lists the tables each file names in SQL. Every authed page also touches `users`/`userstats` through `globals.php`.

### 5.1 Account, profile, social

| File | Does | Tables |
|---|---|---|
| `login.php` / `authenticate.php` / `logout.php` | Login form, password check, logout (section 1.7) | `users` |
| `register.php` | Sign-up with optional captcha (`regcap_on`) and referral. Closed when `game_register == 'No'` (`register.php:13-17`). New users get `account_type 'Active'` and `ThemeName 'Default'` | `users`, `userstats`, `referals` |
| `register_closed.php`, `demo_closed.php`, `error_page.php` (v2.5) | Static pages that exit. `error_page.php` is the generic login error ("blame Illusions") | none |
| `login_options.php` (v2.5) | Register and Demo buttons under the login box | none |
| `dummy_account.php` (v2.5, demo accounts) | Makes `{game_name}_{random}` with a password the visitor chooses. `account_type 'Demo'`, 10,000 money, 3 donator days (`dummy_account.php:138-150`). Demo users get a short menu (`mainmenu.php:105-108`) and are blocked from `userlist.php:12` **Now:** the server picks the name, the form carries a CSRF token, the captcha follows `regcap_on`, at most `demo_ip_limit` accounts per address a day (default 3), and the daily tick deletes demo accounts after 3 days. | `users`, `userstats` |
| `checkun.php`, `checkem.php`, `check.php` | AJAX checks for username, email and password strength on sign-up (POST and XHR only) | `users` |
| `captcha_verify.php` | Draws `$_SESSION['captcha']` as an image | none |
| `macro1.php`, `macro2.php` | Anti-macro captcha that sets `verified = 1` | `users` |
| `loggedin.php` | Landing page. Warns admins if `installer.php` exists. v2.5: on first visit, puts the player in a random team `fam1`-`fam4` and creates `images/display_pic/{id}/` (`loggedin.php:36-74`). Shows stats and the newspaper | `users`, `papercontent` |
| `index.php` | Home: name, level, money, crystals, HP, property, team (`$set['famchoice']: $ir['guild']`, `index.php:20-23`) | `users` (+`houses`) |
| `preferences.php` | Change gender, password, name, display picture URL, forum avatar and signature. v2.5 adds theme change (`preferences.php:447-472`) and the image manager (upload, list, delete, `preferences.php:474-699`) | `users` |
| `attackimageuploader.php` (v2.5, avatars) | Uploads the profile image to `images/display_pic/{id}/` and sets `users.attack_image`. A bad file costs 5 `guild_points`, or 300 minutes of jail when points are low (`attackimageuploader.php:110-130`). Logs to `imagelog`. **Now:** the folder quota is checked in PHP instead of emptying the folder with a shell command, and the file is checked before the player's row changes | `users`, `imagelog` |
| `create_avatar.php` + `_avatar_created.php` (v2.5, avatars) | Avatar maker. Pick a background (`avatars/1-16.gif`), font and colour. `_avatar_created.php` draws the PNG with GD from GET parameters. Not saved anywhere | none |
| `viewuser.php` | Profile: v2.5 shows the uploaded image and hours/minutes for jail and hospital | `users`, `gangs`, `houses`, `cities`, `fedjail`, `referals` |
| `userlist.php`, `usersonline.php`, `halloffame.php`, `stats.php` | Player list (v2.5 shows account type), online list, rankings, game statistics | `users`, `userstats`, `gangs`, `events`, `mail`, `inventory` |
| `search.php`, `searchname.php`, `searchlocation.php` | Find players by name, id or city | `users`, `cities` |
| `friendslist.php`, `blacklist.php` | Donator-only friend and enemy lists | `friendslist`, `blacklist` |
| `mailbox.php`, `dlarchive.php` | Mail in/out, contacts, compose. `dlarchive.php` downloads your mail as a file | `mail`, `contactlist` |
| `events.php` | Event feed. Clears `new_events` | `events` |
| `announcements.php` | Read announcements. v2.5 adds add and delete for staff (**now** the `administrator` role, POST with a token) | `announcements` |
| `newspaper.php` | Shows the paper | `papercontent` |
| `polling.php`, `polls_view.php` | Vote, view closed polls | `polls` |
| `forums.php` | Boards, topics, posts, BBCode (`class/bbcode_engine.php`), avatars and signatures. Gang and staff boards are gated | `forum_forums`, `forum_topics`, `forum_posts` |
| `preport.php` | Report a player | `preports` |
| `helptutorial.php`, `gamerules.php` | Static text | none |

### 5.2 Money and items

| File | Does | Tables |
|---|---|---|
| `bank.php` | Buy a bank account, deposit, withdraw. Interest was paid by the (now missing) day cron | `users` |
| `cyberbank.php` | Higher-interest bank with fees | `users` |
| `sendcash.php`, `sendcrys.php`, `sendbank.php`, `sendcyber.php` | Transfers (crystal and bank transfers can be switched off in settings) | `cashxferlogs`, `crystalxferlogs`, `bankxferlogs` |
| `crystaltemple.php` | Spend crystals on an energy refill, IQ or money (`ct_*` settings) | `users`, `userstats` |
| `cmarket.php` | Crystal market: list, buy, remove | `crystalmarket` |
| `shops.php`, `itembuy.php`, `itemsell.php` | City shops, buy, sell back | `shops`, `shopitems`, `items`, `itembuylogs`, `itemselllogs` |
| `inventory.php`, `iteminfo.php`, `itemuse.php`, `itemsend.php` | Inventory, item details, use (applies serialized effects), gift | `inventory`, `items`, `itemtypes`, `itemxferlogs` |
| `equip_weapon.php`, `equip_armor.php`, `unequip.php` | Equip slots | `inventory`, `items`, `users` |
| `itemmarket.php`, `imadd.php` | Player item market | `itemmarket`, `imarketaddlogs`, `imbuylogs`, `imremovelogs` |
| `donator.php`, `donatordone.php`, `ipn_donator.php` | PayPal donator packs. The IPN callback credits the pack. v2.5 uses `currcode` as the PayPal currency | `dps_accepted`, `users`, `userstats` |
| `willpotion.php`, `willpdone.php`, `ipn_wp.php` | PayPal will potions. Gives item `willp_item` | `willps_accepted` |

### 5.3 Activities

| File | Does | Tables |
|---|---|---|
| `gym.php` | Spend energy to train a stat. Gain is scaled by will, and will drops each train (`gym.php:40-55`). Works in jail ("Jail Gym") | `users`, `userstats` |
| `criminal.php`, `docrime.php` | Crime list. A crime costs brave; failure can mean jail for `crimeJAILTIME` (`docrime.php:43-87`) | `crimes`, `crimegroups` |
| `job.php` | Apply for jobs, get promoted. Pay came from the day cron | `jobs`, `jobranks` |
| `education.php` | Start a course (`course`, `cdays`). Completion came from the day cron | `courses`, `coursesdone` |
| `estate.php` | Buy or sell a house. The house's `hWILL` becomes your `maxwill`. v2.5 shows `hDESCRIPT`, which **is not a column** (`estate.php:100`). **(verified)** The page returns HTTP 500 once any house beats your current will | `houses` |
| `explore.php` | City hub with links to everything. v2.5 removed the jail/hospital block (`explore.php:13-16`) | none |
| `monorail.php` | Travel between cities for 1,000 money (`monorail.php:13`) | `cities` |
| `battletent.php` | Fight staff-made challenge bots for rewards | `challengebots`, `challengesbeaten` |
| `hospital.php`, `jail.php`, `jailbail.php`, `jailbust.php` | Lists of hospitalised and jailed players. Bail costs money; busting costs brave and may jail you. v2.5 shows hours and minutes and hides actions while you are inside | `users`, `gangs` |
| `roulette.php`, `slotsmachine.php`, `lucky.php` | Casino. Lucky boxes are capped at 15 a day by `boxes_opened` (`lucky.php:17`), which only the missing day cron reset | `users` |
| `searching.php` (v2.5, search areas) | See 5.5 | `s_areas`, `s_outcomes`, `users` |

### 5.4 Combat and gangs

Attack flow:

1. `attack.php?ID=n` (sets `$atkpage`, `$menuhide`). Checks both players (hospital, jail, city, energy). Each `nextstep` is one round of weapon damage against armour. `$_SESSION['attacking']` and `users.attacking` mark the fight. Running away costs all EXP (`header.php:82-89`).
2. You win: choose **Mug** (`attackwon.php`: EXP plus a share of their cash), **Hospitalize** (`attackbeat.php`: hospital time, gang respect ±3) or **Leave** (`attacktake.php`: EXP, short hospital).
3. You lose: `attacklost.php` costs EXP and moves gang respect.
4. In a gang war, the losing gang loses respect. At 0 respect the gang is disbanded (`attackwon.php:76-88`).
5. All outcomes write `attacklogs`. Battle tent bots are recorded in `challengesbeaten`.

| File | Does | Tables |
|---|---|---|
| `creategang.php` | Found a gang (costs money) | `gangs` |
| `gangcentral.php`, `gangs.php` | List gangs, view one, apply | `gangs`, `applications`, `gangevents` |
| `gangwars.php` | List active wars | `gangwars` |
| `yourgang.php` | Member area: summary, members, donate, forums, organised crimes, wars, surrenders, leave. Leader area: staff functions, declare war, start a crime | `gangs`, `gangwars`, `surrenders`, `orgcrimes`, `applications`, `gangevents` |
| `oclog.php` | Organised crime result (written by the hour cron) | `oclogs` |

### 5.5 Search areas (new in v2.5)

- Staff create areas (`s_areas`: `url` key, image, `display_name`, min `level`, `Locked`) and outcomes (`s_outcomes`: `area`, `chance` 1-1000, `type`, `outcome` text, `sqlsyntax`).
- The menu link sits in the donator block (`mainmenu.php:102`). The page itself does not check donator status.
- `searching.php` with no parameters lists unlocked areas at or below your level (`searching.php:69`).
- `searching.php?area=X&x=0&y=0` draws a 10x10 grid over `images/sareas/{area}.jpg` (`searching.php:25-50`).
- Clicking a square rolls `rfc = 1..1000` and picks a random outcome with `chance >= rfc`. It loops until one matches (`searching.php:130-135`). **Now:** an area with no outcomes is refused before a search is spent (as shipped it would loop forever).
- Each click costs one search (`users.searches`). It costs no energy, even though the page requires at least 1 (`searching.php:21`). **Now:** the search is spent with one conditional update before the roll, and opening the map (x=0,y=0) only shows the map; as shipped it rolled an outcome for free.
- `good` and `bad` outcomes run the row's `sqlsyntax` after replacing `:myid:` (and `:time:` for bad) (`searching.php:146-158`). `outcomehelp.php` gives examples. One example targets `useritems`, a v1 table that does not exist.
- `keycode` updates a `keycode` column that does not exist and redirects to `smessage.php`, which does not exist (`searching.php:159-164`). **Now:** it shows its text as a neutral outcome until that feature is built.
- `npc` resets every `user_level = 0` account and redirects to `attack.php?ID={outcome}` (`searching.php:165-174`).
- **Now** the daily tick resets `searches` to 25 (it didn't as shipped).
- **The starter area.** `upgrade/starter_search_area.sql` adds one level 1 area called The Old Town, with a good, a neutral and a bad outcome, so an administrator can see how the whole thing works before writing their own. The map picture is `images/sareas/starter.jpg`, a 10x10 grid of 60px cells that `dev/make_starter_map.py` draws. It is not seeded into a fresh install: run the file from the staff upgrader when you want it, and delete the area from the area list when you do not. The file is safe to run again.

### 5.6 Themes (new in v2.5)

- `users.ThemeName` names a folder in `themes/`. `header.php:22` links `themes/{T}/{T}.css`. `header.php:117-124` includes `themes/{T}/logo.php`, which picks a random line of `logos.txt` (and `backdrop.txt`) as `$worded` and `$backdrop`.
- Shipped themes: `Default` and `Dark` (rows 8 and 9 in `theme`, `sql/mccodes.sql:1044-1046`).
- Players pick from unlocked themes with `Theme_dropdown()` (`global_func.php:2060-2074`). Saved by `preferences.php:466`.
- `login.php:24` always uses `themes/Default/Default.css`.

### 5.7 Teams ("famchoice")

- The installer asks for a group word (`famchoice`, for example "House", "Guild" or "Family") and four group names (`fam1`-`fam4`) (`installer.php:310`).
- `loggedin.php` puts each new player into a random group (`users.guild`).
- `users.guild_points` is only used as a penalty pot for bad image uploads. The "cup" has no code yet.
- Staff can edit both fields in `staff_users.php:384-386`.

### 5.8 Renameable currency

`$set['money']`, `$set['crystals']`, `$set['currsymb']` and `$set['currcode']` replace the hard-coded "Money", "Crystals" and "$" across pages. `money_formatter()` no longer adds a symbol (`global_func.php:39-42`). Callers print `$set['currsymb']` themselves.

---

## 6. What v2.5 changed compared with MIT v2

Method: `diff -rq --strip-trailing-cr -x .git` between the trees, then `diff -w -B` on the samples. Many files differ only in line endings; those are not counted.

### 6.1 Files

New in v2.5 (no v2 equivalent):

- Search areas: `searching.php`, `searcharray.php`, `searcharealist.php`, `searchoutcomelist.php`, `addsareas.php`, `addsoutcomes.php`, `editsearching.php`, `editsearches.php`, `createsearchareas.php`, `outcomehelp.php`, `sareauploader.php`, `images/sareas/`.
- Images and avatars: `attackimageuploader.php`, `create_avatar.php`, `_avatar_created.php`, `avatars/`, `images/display_pic/`, `imagemeta.php`, `imagetest.css`, `testviewer.php`.
- Themes: `themes/Default`, `themes/Dark`, `staff_themecreator.php`.
- Accounts: `dummy_account.php`, `demo_closed.php`, `register_closed.php`, `login_options.php`, `error_page.php`.
- Admin and ops: `upgrader.php`, `upgrade_head.php`, `upgrade/imagelog.sql`, `staff_fileviewer.php`, `cron_minute.php`, `crons/logs/`, `sql/mccodes.sql` (replaces `dbdata.sql`), `sql/index.php`.
- Debug pages with no auth: `info.php` and `master.php`, both of which ran `phpinfo()` (deleted in the security fixes).
- Assets and docs: `READ ME FIRST.txt`, `css/test.css`, `currcodes.png`, several jpgs, `cgi-bin/` (empty).
- `testsite.zip` (3.8 MB, 382 files): a full copy of a game (`4kitty/...`) sitting in the web root.

Removed or renamed:

- `dbdata.sql` became `sql/mccodes.sql`.
- `contactlist.php` was removed. The `contactlist` table remains and `mailbox.php` still uses it.
- `crons/classes/CronFiveMinute.php` became `CronFiveMinute (1).php`.
- Root bar images (`bargreen.gif`, `barred.gif`, `bluebar.png`, `greenbar.png`, `redbar.png`, `yellowbar.png`) and `logo.png` moved to `images/bars/` and the themes.

Modified files with substantial changes: `installer.php` (549 to 972 lines), `global_func.php` (+740 lines), `staff.php`, `smenu.php`, `preferences.php`, `loggedin.php`, `header.php`, `announcements.php`, `hospital.php`, `jail.php`, `viewuser.php`, `staff_users.php`, `globals_nonauth.php` and all cron files. Small edits: `authenticate.php`, `register.php`, `login.php`, `index.php`, `estate.php`, `explore.php`, `bank.php`, `crystaltemple.php`, casino pages, `mainmenu.php`, CSS.

### 6.2 Nature of the changes (sampled diffs)

| Area | v2 | v2.5 |
|---|---|---|
| `installer.php` | Diagnostics, config, install. Loads `dbdata.sql`. Tries to delete itself or writes `installer.lock` | Same flow plus: choose the SQL file from `sql/`; game words (money, crystals, currency symbol and code); register/demo toggles; team word and four names. Admin gets `user_level 2` and `account_type 'Staff'`. Moves `installer.php`, `installer_head.php` and `installer_foot.php` into a folder named by the admin (`installer.php:845-853`). Adds no-right-click JS |
| `globals.php` | Bootstrap | Almost identical. Adds an unused `$curr = $set['currsymb']` (`globals.php:119`) |
| `sglobals.php` | Bootstrap with error handler | Error handler lines removed. Otherwise the same |
| `globals_nonauth.php` | Simple bootstrap with error handler | No error handler. Session timeout and id rotation. Driver name sanitised. Absolute `__DIR__` paths. Settings not type-cast |
| `header.php` | Single `css/game.css`, fixed logo, bars in the root folder, donate banner, hospital/jail notes, Emergency Logout link | Theme CSS and random logo per theme. Player image in the side panel. Renamed currency labels. Bars in `images/bars/`. Hospital/jail notes and donate banner removed. Extra `startstaffheaders()` (unused). Stray `SELECT * FROM users` |
| `register.php` | Always open | Closed when `game_register = No`. Sets `account_type` and `ThemeName` |
| `authenticate.php` | Inline error text, always https | Includes `error_page.php`. Detects http or https |
| `login.php`, `index.php` | Plain | Run the installer when `config.php` is missing. Theme CSS. Login buttons from `login_options.php`. Team on the home page |
| `staff.php` | Class-style settings form with `render_menu_options`. Version check iframe to mccodes.com. `check_access('administrator')` | Rewritten as functions with a PHP 8 `match` router. Basic settings gated by `user_level == 2` with a key whitelist. New actions: `cron_view`, `cron_view_accept` (includes the cron log file), `fire-cron` (broken, 3.4). Image-violation log on the home page. Version check removed |
| `smenu.php` | Plain links, roles-based | Styled buttons. New admin block of v2.5 tools |
| `global_func.php` | v2 helpers | Adds v1-era helpers: `sitemsg`, `sqlesc`, `getname` (ignores its argument and always uses `$ir['userid']`), `pager`, `format_text`, `mkglobal`/`unesc` (`unesc` calls `get_magic_quotes_gpc()`, removed in PHP 8), time helpers, dropdowns for search areas and themes, `imagelog_add`. `money_formatter()` loses its symbol argument. `event_add()` loses its type hints |
| DB class | Calls `error_critical()` on errors | Throws `Exception` |
| Error handler | Non-debug shows the human message | Non-debug shows file and line |
| Crons | Four working classes | Cosmetic PHP 8 tidy-ups (`random_int`, typed locals). Five-minute file misnamed. Day file replaced by a copy of the hour class |
| Schema (`dbdata.sql` vs `sql/mccodes.sql`) | 63 tables, hand-written DDL, seeds `cron_times` with NOW(), creates `users_roles` row 1 | 66 tables (+`s_areas`, `s_outcomes`, `theme`). `users` gains `account_type`, `guild`, `guild_points`, `ThemeName`, `attack_image`, `searches`. Settings `data_type` `bool` becomes `int`. `cron_times` has fixed dates. `imagelog` missing. phpMyAdmin dump format |
| Permissions | Roles only | Roles plus `user_level == 2` checks. New admin pages need only "any staff" |
| Licence headers | The official MIT release still carries old "MCCodes Customer License" headers in `header.php`, CSS and JS; our maintained v2 replaced them with an MIT notice | Replaced with an MIT notice that keeps the copyright line, in CSS, JS, `bbcode_engine.php` and the theme CSS `staff_themecreator.php` writes. New files carry "Illusions 20xx" notices, one saying "this notice must stay intact" (`staff_themecreator.php:2-4`). The repo `LICENSE` is MIT |

---

## 7. Extension points

### 7.1 Add a player page

1. Create `myfeature.php` in the root.
2. Set any flags first (`$nohdr`, `$jobquery`, `$housequery`, `$macropage`), then `global $db, $ir, $userid, $h, $set; require_once 'globals.php';`.
3. Use `$ir` for the player, `$db->query()` for SQL, `(int)` and `$db->escape()` for input. Use `request_csrf_html('myform')` and `verify_csrf_code()` on forms.
4. Echo HTML. Finish with `$h->endpage();`.
5. Add a link in `mainmenu.php` (or `explore.php` for city features).
6. New tables: add the DDL to `sql/mccodes.sql` for fresh installs, and an `upgrade/<name>.sql` for existing games (run through `upgrader.php`).
7. New `users` columns appear in `$ir` automatically and are typed by `set_userdata_data_types()`.

### 7.2 Add a setting

1. Seed it: `INSERT INTO settings VALUES (NULL, 'my_key', 'default', 'int')` in `sql/mccodes.sql` (and an upgrade SQL). Or insert it from `installer.php` next to `installer.php:773-819`.
2. Read it as `$set['my_key']`. It is typed on authed pages and a string on nonauth pages.
3. To edit it in the panel, add `my_key` to `$allowed_keys` (`staff.php:148-153`) **and** add an input to the form in `basicsettings()`. The handler only updates existing rows.

### 7.3 Add a staff tool

1. Create `staff_mytool.php`. Start with `require 'sglobals.php';`.
2. Gate it at once: `if (!check_access('manage_mytool')) { echo 'You cannot access this area.'; $h->endpage(); exit; }`.
3. For a new permission, add a `tinyint(1)` column to `staff_roles`. `check_access()` reads every column except `id` and `name`, and `staff_roles.php` builds the edit form from the column list (`getPermCols`, `staff_roles.php:161`). No code list to update.
4. Use `staff_csrf_stdverify('formid', 'staff_mytool.php')` on POST and `stafflog_add()` for audit.
5. Add a block to `smenu.php` inside `if (check_access('manage_mytool'))`.

### 7.4 Add a cron task

1. Add a public method to the right class in `crons/classes/` (for example `CronOneHour`). Use `$this->pendingIncrements` as "number of periods to apply", so cronless catch-up works. Call `$this->updateAffectedRowCnt()` after writes.
2. Add the method name to the list in that class's `doFullRun()`.
3. A new period needs: a name in `CronHandler::$crons` (`CronHandler.php:43`), a `match` arm (`CronHandler.php:100-106`), a divisor in `logCronRuntime()` (`CronHandler.php:244-250`), a row in `cron_times`, an entry in `$diffs` (`cronless_crons.php:37-54`) and a class file named exactly like the class.
4. The file name must match the class name exactly (`CronFiveMinute.php` for `CronFiveMinute`), because the autoloader builds the path from the class name.

### 7.5 Add a theme

- **From the panel:** `staff_themecreator.php?action=newtheme` (the `administrator` role). It inserts the `theme` row, makes the folders and writes `{ThemeDATA}.css`. **Now** it also copies `logo.php`, `logos.txt`, `backdrop.txt` and the Default images, so the theme works straight away; the CSS name must match the folder name.
- **By hand:** copy `themes/Default` to `themes/MyTheme`, rename the CSS to `MyTheme.css`, edit `logos.txt` and `backdrop.txt` (one image path per line), then `INSERT INTO theme (ThemeTITLE, ThemeDATA, ThemeLOCK, FolderName, PrevName) VALUES ('My Theme', 'MyTheme', 'No', 'MyTheme', 'MyTheme')`.
- **Rules:** the folder name and the CSS base name must be equal, because `header.php` builds both from `ThemeName`. Players only see themes with `ThemeLOCK = 'No'`.

---

## 8. Things to know before changing code

These are the patterns the code follows now, after the fixes. New code should follow them too. The bugs and security issues behind them are in [known-issues.md](known-issues.md) and [security-fixes/](security-fixes/).

| Topic | What to do |
|---|---|
| Staff pages | Start with `sglobals.php`, then `check_access('the_permission')`. Use `check_access('administrator')` for admin-only tools, not `user_level`. |
| Forms and action links | Every state change carries a CSRF token: `request_csrf_html('id')` in forms, `&verf=` + `request_csrf_code('id')` in links, then `verify_csrf_code()` (players) or `staff_csrf_stdverify()` (staff). Request one token per page, outside any loop. |
| Money and other balances | Take the amount in one conditional update (`... WHERE money >= X`), check `affected_rows()`, then credit. The tables are MyISAM, so there are no transactions to lean on. |
| Output | Escape player and staff text with `htmlspecialchars()`. BBCode links and images accept only http(s) addresses. |
| Errors | Players see a short message; details go to the error log. Don't `die()` with SQL or paths. |
| Passwords | `hash_user_password()` and `verify_user_password()`; never md5. |
| Remote URLs | Fetch only through `remote_url_public_ip()`, `remote_image_size()` or `get_filesize_remote()`, which refuse private addresses. |
| Image files | Use `lib/image_viewer.php` for staff image management. Check the real file on disk with `finfo` and `getimagesize()`, match the MIME type to the extension, refuse symlinks and paths outside the root, and never build a shell command from a request. |
| Visitor address | Use `client_ip()` for per-address limits, not `REMOTE_ADDR`, so proxies work. |
| Strict SQL mode | Name every `NOT NULL` column without a default in an INSERT. The game must work under MySQL 8 and MariaDB defaults. |
| Schema changes | Add them to `sql/mccodes.sql` (fresh installs) and to a new `upgrade/<name>.sql` (existing games, run from the staff upgrader). |
| Cron classes | The file name must match the class name exactly. |
| Checks | Add a step to the `dev/verify_*.py` scripts, make it fail first, and run `dev/run_all.sh` (and `dev/matrix.sh` before a release). |
