# Extended verification

This pass adds automated checks for the parts of v2.5 the first pass ([verification-2026-12-03.md](verification-2026-12-03.md)) did not drive: sign-up, demo accounts, PayPal, gangs, the battle tent, polls, the newspaper, announcements, search areas, themes, uploads, the avatar maker, two-player markets, staff tools and real crontab mode.

Every check goes through the real pages and forms, then looks at the database. Each check sets up what it needs (money, energy, location, jail and so on) with SQL, so one failure does not knock over the next. Nothing in the game was changed. The code under test is `main` at `cd59066`, which already has the fixes for K1 to K5 and K15.

No security testing was done here. A separate private review covers that.

## How to run

The checks run as part of the normal harness. From the repo:

```bash
cd dev
MCC_PAYPAL_MOCK=1 ./run_all.sh          # one full pass from nothing
MCC_PAYPAL_MOCK=1 ./matrix.sh           # MySQL 8, MariaDB 10.11 and 10.6, strict and loose
```

`run_all.sh` now runs, in order: `verify_seed.py`, `verify_play.py`, then the five new scripts, the crawl and `summary.py`.

| Script | Covers | Output |
|---|---|---|
| `verify_accounts.py` | sign-up, demo accounts, PayPal IPN | `out/verify-accounts.json` |
| `verify_social.py` | gangs, combat loss, battle tent, polls, newspaper, announcements, search areas, themes, uploads, avatar maker | `out/verify-social.json` |
| `verify_economy.py` | item and crystal markets between two players, jail bail and bust, cyber bank, bank and cyber transfers, item send and sell | `out/verify-economy.json` |
| `verify_staff.py` | staff roles, punishments and their daily countdown, log pages, mass mail, credits, give item | `out/verify-staff.json` |
| `verify_crons.py` | real crontab mode, each cron run from the command line the installer prints | `out/verify-crons.json` |
| `summary.py` | one line per script and every step that is not a plain pass | `out/summary.txt` |

Each step ends as one of:

- `PASS`: worked.
- `FAIL`: broke, and it is not a known bug. This is what to look at after a change.
- `XFAIL[Kn]`: hit known bug Kn, as expected. A fix for Kn should turn it into `XPASS`.
- `XPASS[Kn]`: the known bug looks fixed. Update the step.
- `SKIP`: could not run, with the reason (for example, blocked by another bug).

### Running next to another stack

The harness now takes these variables. The defaults are the old fixed values, so existing runs do not change.

| Variable | Default | Meaning |
|---|---|---|
| `COMPOSE_PROJECT_NAME` | `mcc25` (from `compose.yml`) | Compose project, so containers and volumes are separate |
| `MCC_WEB_PORT` | `4567` | Web port on 127.0.0.1 |
| `MCC_DB_PORT` | `33067` | Database port on 127.0.0.1 |
| `MCC_BASE` | `http://127.0.0.1:$MCC_WEB_PORT` | Base URL the Python scripts use |
| `MCC_SUBNET` | `10.250.67.0/24` | Pinned Docker subnet |
| `MCC_PAYPAL_MOCK` | `0` | `1` adds the fake PayPal (below) |

The runs in this report used:

```bash
COMPOSE_PROJECT_NAME=mcc25x MCC_WEB_PORT=4577 MCC_DB_PORT=33077 MCC_SUBNET=10.250.68.0/24 MCC_PAYPAL_MOCK=1 ./run_all.sh
```

Tear down with the same variables: `docker compose down -v --remove-orphans` (add `COMPOSE_FILE=compose.yml:compose.paypal.yml` if the fake PayPal was on).

### The fake PayPal

The IPN handlers post every notification back to `www.paypal.com` on port 80 and only credit the pack if the answer is `VERIFIED`. The tests never contact PayPal. With `MCC_PAYPAL_MOCK=1`:

- `paypal-env.sh` adds `compose.paypal.yml` to `COMPOSE_FILE` and picks an address at `.250` of `MCC_SUBNET`.
- `compose.paypal.yml` starts a `paypal` service from the same local PHP image (nothing to pull). It runs `paypal-mock/router.php` with PHP's built-in server.
- The web container gets `extra_hosts` entries that point `www.paypal.com` and `ipnpb.paypal.com` at it.
- The mock answers the post-back with the word in `out/paypal/mode` (`VERIFIED`, or `INVALID`) and logs every post-back to `out/paypal/ipn.log`. The tests switch the mode and check the log.

Without `MCC_PAYPAL_MOCK=1` the PayPal steps report `SKIP`, and the stack is exactly as before.

### Helpers added to `dev/mcclib.py`

`Steps` (the PASS/FAIL/XFAIL runner), `clean`, `body`, `U`, `setu`, `setting`, `set_settings` (drives staff Basic Settings and checks that nothing else changed), `make_player` (staff Create user), `player_pw`, `fight` (plays `attack.php` turn by turn and picks the ending), `arm`, `post_form`, `web` (runs a command in the web container), plus `Session.raw` (bytes and headers) and `Session.upload` (multipart). `sql()` now reads UTF-8 and no longer passes `-f compose.yml`, so `COMPOSE_PROJECT_NAME` and `COMPOSE_FILE` apply to it too.

Players: `tester2`, `tester3` and `pollstaff` are made through staff Create user. Their passwords are the admin password reversed plus the last letter of the name (`player_pw()`). `tentbot` is an NPC for the battle tent.

## Results

These results are from the first runs, on `main` at `cd59066`, before the fixes. Every K id below has been fixed since, and the steps that were expected failures are plain checks now. The current totals are in the [README](../.github/README.md): 264 checks, all passing on every database.

### Runs

| Run | Database | SQL mode | Steps | Pass | Fail | Expected fail | Skip |
|---|---|---|---|---|---|---|---|
| 1, from scratch (final scripts) | MySQL 8.0 | loose | 153 | 131 | 0 | 21 | 1 |
| 2, from scratch (final scripts) | MySQL 8.0 | loose | 153 | 131 | 0 | 21 | 1 |
| matrix | MySQL 8.0 | loose | 153 | 131 | 0 | 21 | 1 |
| matrix | MySQL 8.0 | strict | 153 | 129 | 0 | 21 | 3 |
| matrix | MariaDB 10.11 | loose | 153 | 131 | 0 | 21 | 1 |
| matrix | MariaDB 10.11 | strict | 153 | 129 | 0 | 21 | 3 |
| matrix | MariaDB 10.6 | loose | 153 | 131 | 0 | 21 | 1 |

Runs 1 and 2 produced identical summaries, step for step. "Steps" includes the 9 seed and 28 player steps from the first pass. Each K id below is written into the scripts as a fixed marker, so every run reports a finding under the same id. In loose mode the one skip is "a second vote is refused", which can't be tried while K24 stops the first vote. In strict mode the theme creator fails (K26), so the two theme steps after it skip as well.

### Coverage

Known bug ids K6 to K16 are in [known-issues.md](known-issues.md). K17 to K35 are new, listed in the next section.

| Area | Check | Result |
|---|---|---|
| Sign-up | Staff Basic Settings turns the captcha off and registration on (and changes nothing else) | Pass |
| Sign-up | Login page offers Register | Pass |
| Sign-up | New player through the real `register.php` form: `Active`, level 1, 100 money, no bank account | Pass |
| Sign-up | Same username refused; mismatched passwords refused | Pass (2 steps) |
| Sign-up | New player logs in, lands on `loggedin.php`, gets one of the four teams | Pass |
| Sign-up | With `regcap_on=1` the form shows a captcha and `captcha_verify.php` returns a PNG (not submitted) | Pass |
| Sign-up | `game_register=No`: closed page, no button, a direct POST creates nothing | Pass |
| Demo | `dummy_account.php` makes a `Demo` account with 10,000 money and 3 donator days | Pass |
| Demo | Demo player logs in and gets the short menu | Pass |
| Demo | `userlist.php` blocks demo accounts, not normal players | Pass |
| Demo | Game name with a hyphen | Expected fail, K18 |
| Demo | `game_demo=No`: closed page, no button | Pass |
| PayPal | `donator.php` buttons: receiver, amount, item name, notify URL | Pass |
| PayPal | Buttons bill in the game's `currcode` | Expected fail, K19 |
| PayPal | Notify and return URLs on a plain-http install | Expected fail, K7 |
| PayPal | VERIFIED pack 1: +5,000 money, +50 crystals, +50 IQ, +30 donator days, `dps_accepted` row, event | Pass |
| PayPal | VERIFIED pack 4 ($5): +15,000, +75, +80 IQ, +55 days | Pass |
| PayPal | Pack 3 gives the IQ the page promises | Expected fail, K20 |
| PayPal | Refused: duplicate txn, wrong receiver, wrong amount, GBP, Pending, another host's item name, INVALID | Pass (7 steps) |
| PayPal | Will potion payment while `willp_item` is unset | Expected fail, K21 |
| PayPal | Staff Basic Settings sets `willp_item` | Pass |
| PayPal | VERIFIED will potion pack 1 and pack 5 put 1 and 5 potions in the inventory | Pass (2 steps) |
| PayPal | Will potions refused: duplicate txn, a donator txn replayed, wrong amount, INVALID | Pass (4 steps) |
| PayPal | `donatordone.php` and `willpdone.php` thank-you and cancel pages | Pass |
| PayPal | `donatordone.php?action=done` without `tx` | Expected fail, K11 (a new page for K11's list) |
| Gangs | Found a gang through `creategang.php`; apply through `gangs.php` | Pass (2 steps) |
| Gangs | President accepts the application | Expected fail, K22 |
| Gangs | Member donates money and crystals | Pass |
| Gangs | Gang forum link from `yourgang.php` | Expected fail, K7 (redirect to https) |
| Gangs | Members post in the gang forum; another gang can't read it | Pass |
| Gangs | President starts an organised crime (the `orgcrimes` row is made with SQL; there is no staff tool for it) | Pass |
| Gangs | Hourly tick pays the crime out: `oclogs` row, money in range on success, events, `oclog.php` | Pass |
| Gangs | Declare war; a war attack moves 3 respect each way; surrender and accept end the war | Pass (3 steps) |
| Gangs | Member leaves; president kicks a member | Pass (2 steps) |
| Combat | Losing a fight ends cleanly and is logged | Expected fail, K17 |
| Battle tent | Staff adds an NPC bot through `staff_battletent.php`; bot listed with a Challenge link | Pass (2 steps) |
| Battle tent | Player loses to the bot | Expected fail, K17 |
| Battle tent | Beating the bot pays the bounty and records `challengesbeaten` | Expected fail, K23 |
| Polls | Staff with `manage_polls` can open `staff_polls.php` | Expected fail, K29 |
| Polls | Staff starts a poll (done as an Assistant, the only kind of staff K29 lets in) | Pass |
| Polls | A player votes once | Expected fail, K24 |
| Polls | A second vote is refused | Skip (blocked by K24) |
| Polls | Staff ends the poll; votes stop counting | Pass |
| Polls | The closed poll shows on `polls_view.php` | Expected fail, K30 |
| Newspaper | Staff edits the paper in `staff_special.php`; `newspaper.php` shows it | Pass |
| Announcements | Staff announcement: every player's counter +1, shown in the menu and on `announcements.php`, cleared after reading | Pass |
| Search areas | Staff creates an area (`addsareas.php`) and a good outcome with benign SQL (`addsoutcomes.php`) | Pass (2 steps) |
| Search areas | Area listed; a square costs one search and applies the outcome (+10 money) | Pass |
| Search areas | Opening the area map applies no outcome | Expected fail, K25 |
| Search areas | No searches left is refused; a locked area is hidden and refused by URL | Pass (2 steps) |
| Themes | Player switches to the shipped Dark theme; the header links `themes/Dark/Dark.css` | Pass |
| Themes | Staff creates a theme in `staff_themecreator.php`: `theme` row, folders, starter CSS | Pass in loose mode (2 steps); strict mode: expected fail K26, CSS step skipped |
| Themes | A player can use the new theme | Expected fail, K27 (skipped in strict mode) |
| Uploads | A small valid PNG becomes the player's image, is served unchanged and shows in the side panel | Pass |
| Uploads | A text file renamed `.png` is refused, not stored, costs 5 team points, logged in `imagelog` | Pass |
| Uploads | The same with 0 team points (every new player) | Expected fail, K28 |
| Avatar maker | `create_avatar.php` form returns an image from `_avatar_created.php` (a GIF, not a PNG) | Pass |
| Markets | Item market: A lists, B buys; money, item and listing all move; crystal-priced listing with a partial buy | Pass (2 steps) |
| Markets | Crystal market: A lists, B buys | Pass |
| Jail | Bail; bust (either outcome is checked: freed and +crimexp, or the buster jailed) | Pass (2 steps) |
| Cyber bank | Open (10,000,000) and deposit (15% fee) | Pass |
| Cyber bank | Withdrawal fee comes out of the account | Expected fail, K31 |
| Transfers | `sendbank.php`, `sendcyber.php`, refused when the receiver has no account | Pass (3 steps) |
| Items | `itemsend.php`; sell back to the shop; selling more than you hold is refused | Pass (3 steps) |
| Staff roles | Non-staff refused; `staff_roles.php` grant gives the Assistant role and the logs page (but not give item); revoke takes it away | Pass (3 steps) |
| Punishments | Mail ban through `staff_punit.php` | Expected fail, K33 |
| Punishments | A mail-banned player can't use the mailbox; the daily tick counts the ban down | Pass (2 steps) |
| Punishments | Forum ban blocks `forums.php` | Pass |
| Punishments | The daily tick counts a forum ban down | Expected fail, K32 |
| Punishments | Federal jail locks the player out; the daily tick releases them | Pass (2 steps) |
| Staff logs | All 8 `staff_logs.php` pages load; pages with data show rows | Pass |
| Mass mail | `staff_special.php` mails every player (`user_level > 0`, so NPCs are skipped by design); `new_mail` +1; in the inbox | Pass |
| Credits | Credit one user; credit all users; give item | Pass (3 steps) |
| Crontab | Installer printed four cron lines with the `config.php` code | Pass |
| Crontab | Basic Settings switches to real cron jobs; page loads stop ticking | Pass (2 steps) |
| Crontab | Wrong code prints `Access denied` and changes nothing | Pass |
| Crontab | `minute-1` jail and hospital; `minute-5` bars; `hour-1` crime countdown and payout; `day-1` interest, searches, boxes, mail ban, days old, job pay | Pass (4 steps) |
| Crontab | No cron failures logged; staff cron log viewer shows the CLI run's log | Pass (2 steps) |
| Crontab | Staff Fire Cron | Expected fail, K6 (fixed on another branch; this turns into XPASS once that lands) |
| Crontab | Switching back to timestamps mode ticks again | Pass |

## New findings

All were seen on a running install unless marked "read". "Inherited" means MIT v2 (`davemacaulay/mccodesv2`) has the same code.

All of them are fixed now, each with its step turned into a plain PASS check. Where each fix is described: K18 to K21, K28 and K34 in [security-fixes/accounts.md](security-fixes/accounts.md); K25 to K27, K32, K33 and K35 in [security-fixes/staff.md](security-fixes/staff.md); K17, K22 to K24 and K29 to K31 in [security-fixes/gameplay.md](security-fixes/gameplay.md). Several were only notices in PHP 7. PHP 8 makes them warnings, which the game's error handler turns into a "Critical Error" page.

| # | Severity | Issue | New / inherited | Status |
|---|---|---|---|---|
| K17 | Major | Losing a fight always ends on a Critical Error | Inherited | Fixed |
| K18 | Minor | Demo accounts can't be made if the game name has a hyphen or similar | New | Fixed |
| K19 | Minor | The `currcode` setting is never used; PayPal always bills USD | New (setting is new in 2.5) | Fixed |
| K20 | Minor | Donator pack 3 promises 120 IQ, gives 50 | Inherited | Fixed |
| K21 | Major | A will potion payment while `willp_item` is unset is accepted and gives nothing | Inherited | Fixed |
| K22 | Major | Accepting a gang application always crashes | Inherited | Fixed |
| K23 | Major | Battle tent bounties are never paid | Inherited | Fixed |
| K24 | Major | The polling booth crashes for every player | Inherited | Fixed |
| K25 | Major | Opening a search area map applies an outcome for free | New | Fixed |
| K26 | Minor | Theme creator fails in strict SQL mode | New | Fixed |
| K27 | Major | A theme made with the theme creator breaks every page for players who pick it | New | Fixed |
| K28 | Minor | A refused upload by a player with 5 or fewer team points crashes half way | New | Fixed |
| K29 | Major | `staff_polls.php` refuses staff who have `manage_polls`, Administrators included | Inherited | Fixed |
| K30 | Minor | `polls_view.php` crashes once any poll is closed | Inherited | Fixed |
| K31 | Minor | The cyber bank withdrawal fee is never taken | Inherited | Fixed |
| K32 | Minor | Forum bans never expire | Inherited | Fixed |
| K33 | Major | Staff mail ban always fatals | Inherited | Fixed |
| K34 | Blocker for donations (read) | The IPN post-back uses plain HTTP, which PayPal no longer accepts | Inherited | Fixed |
| K35 | Minor (read) | Search outcome "chance" works the opposite way to its help text | New | Fixed |
### K17. Losing a fight always ends on a Critical Error

- Page: `attacklost.php:34`. Inherited: v2's `attacklost.php:21` has the same query.
- Evidence: every lost fight shows `Critical Error ... Line executed: /var/www/html/attacklost.php:34`. The query at line 21 selects `username`, `level` and `gang`, but line 34 reads `$r['userid']`.
- The EXP loss (line 32) is saved. The event to the winner, the `attacklogs` row and the war respect change never happen.
- Fix: add `userid` to the SELECT on line 21.

### K18. Demo accounts fail when the game name has a hyphen or similar

- Page: `dummy_account.php` (new in 2.5).
- The demo username is `{game_name}_{random}`, checked with the sign-up rule (letters, digits, underscore, single spaces, under 32 characters). With `game_name` set to `Wreckage-City` the form just shows again and no account is made (demo rows 1 → 1). A long game name fails the same way.
- Fix: build the demo name from a fixed safe prefix, such as `Demo_{random}`.

### K19. `currcode` is never used; PayPal always bills USD

- Pages: `donator.php`, `willpotion.php`, `ipn_donator.php`, `ipn_wp.php`. The USD code is inherited from v2; the `currcode` setting that it ignores is new in 2.5.
- The installer and Basic Settings ask for a currency code (default GBP). The buttons send `currency_code=USD` and both handlers refuse anything but `USD`. `docs/how-it-works.md` section 5.2 says v2.5 uses `currcode`; it does not.
- Evidence: currcode GBP, both pages send USD; an IPN in GBP is refused.
- Fix: use `$set['currcode']` in the buttons and in both handlers.

### K20. Donator pack 3 promises 120 IQ, gives 50

- Pages: `donator.php` lists "120 IQ" for the 3rd offer; `ipn_donator.php` adds 50. Inherited (v2 `donator.php:72`, `ipn_donator.php:131`).
- Evidence: a verified pack 3 payment moved IQ by 50.
- Fix: make the page and the handler agree.

### K21. Will potion payments while `willp_item` is unset

- Page: `ipn_wp.php`. `willp_item` is 0 after install. Inherited.
- A verified payment is recorded in `willps_accepted`, and `item_add()` puts item 0, which does not exist, in the buyer's inventory. The buyer pays and gets nothing.
- Evidence: `willps_accepted` row for the txn, and an `inventory` row with `inv_itemid = 0`.
- Fix: refuse (and log) will potion IPNs while `willp_item` is 0, and hide the buttons on `willpotion.php`.

### K22. Accepting a gang application always crashes

- Page: `yourgang.php:894`, reached from the gang's Staff > Applications > Accept. Inherited (v2 `yourgang.php:847` and `:894`).
- Line 894 reads `$appdata['gang']`, but the query at line 847 only selects `appUSER` and `username`.
- Evidence: `Critical Error ... yourgang.php:894`. The player stays out of the gang and the application stays.
- Fix: add `u.gang` to the SELECT at line 847.

### K23. Battle tent bounties are never paid

- Pages: `attackwon.php:111`, `attackbeat.php` (same block), `attacktake.php:110`. Inherited (v2 `attackwon.php:111`).
- The bounty is paid and `challengesbeaten` written only when the player has already beaten the bot (`> 0`). The first win finds 0 rows, so nothing is ever written and nothing is ever paid.
- Evidence: after beating the bot, `challengesbeaten` has 0 rows and money is unchanged. The tent still offers the challenge.
- Fix: change `> 0` to `== 0` in all three files.

### K24. The polling booth crashes for every player

- Page: `polling.php:20`, `:28`, `:79`. Inherited code; a notice in PHP 7.
- `users.voted` is `''` for every player, so `unserialize()` returns `false`. Reading `$ir['voted'][$id]` from `false` is a warning in PHP 8.
- Evidence: `Critical Error ... polling.php:79` on the booth. Voting by POST hits line 28 the same way. No one can vote.
- Fix: `$ir['voted'] = unserialize($ir['voted']) ?: [];` and read with `?? 0`.

### K25. Opening a search area map applies an outcome for free

- Page: `searching.php` (new in 2.5). The area list links to `searching.php?area=X&x=0&y=0`.
- That request rolls an outcome and runs its SQL like a real search, but only charges a search when `x` or `y` is not 0. Reloading the map page hands out outcomes (good and bad) without limit.
- Evidence: one load of the map with a "+10 money" outcome: money +10, searches 25 → 25.
- Fix: only roll and apply an outcome when a square (x and y not 0) is clicked.

### K26. Theme creator fails in strict SQL mode

- Page: `staff_themecreator.php:75` (new in 2.5). The INSERT gives `ThemeID` the value `''`. Loose mode turns that into the next id; strict mode refuses it.
- Evidence (MySQL 8 and MariaDB 10.11, strict): `Uncaught mysqli_sql_exception: Incorrect integer value: '' for column 'ThemeID' at row 1`. No row, no folders.
- Fix: leave `ThemeID` out of the INSERT.

### K27. A theme made with the theme creator breaks every page for its players

- Pages: `staff_themecreator.php`, `header.php:118` (both new in 2.5).
- The creator makes the folders and the CSS, but no `logo.php`, `logos.txt` or `backdrop.txt`. `header.php` includes `themes/{theme}/logo.php` on every page. A theme created unlocked is offered in Preferences straight away.
- Evidence: a player on the new theme gets `Critical Error ... header.php:118` on `index.php`.
- Fix: have the creator copy `logo.php`, `logos.txt` and `backdrop.txt` from `themes/Default`, or have `header.php` fall back when `logo.php` is missing.

### K28. A refused upload by a player with 5 or fewer team points crashes half way

- Page: `attackimageuploader.php:116` (new in 2.5).
- Line 116 reads `$ir['famchoice']`, which is a setting, not a `users` column. New players have 0 points, so this is the usual case.
- Evidence: `Critical Error ... attackimageuploader.php:116`. The 300-minute jail (line 115) is applied, but the jail reason, the points reset, the `imagelog` row and the event are not.
- Fix: use `$set['famchoice']`.

### K29. `staff_polls.php` refuses staff who have `manage_polls`

- Page: `staff_polls.php:12` reads `if (check_access('manage_polls'))`, with no `!`. Inherited (v2 `staff_polls.php:12`).
- Staff with the permission, and every Administrator, get "You cannot access this area". Staff roles without it get in. Security-relevant, see private review.
- Fix: `if (!check_access('manage_polls'))`.

### K30. `polls_view.php` crashes once any poll is closed

- Page: `polls_view.php:64` prints `$r['choice' . $r['winner']]`. Ending a poll in `staff_polls.php` never sets `winner`, so it reads `choice0`. Inherited code; a notice in PHP 7.
- Evidence: `Critical Error ... polls_view.php:64` with one closed poll.
- Fix: work out the winner when the poll ends, or skip the line when `winner` is 0.

### K31. The cyber bank withdrawal fee is never taken

- Page: `cyberbank.php:153` takes `$gain` (amount minus fee) off the account, not the amount asked for. Inherited (v2 `cyberbank.php:153`).
- Evidence: withdraw 10,000 from 34,000. The player gets 9,250 and the account goes to 24,750, so the 750 fee stays in the account.
- Fix: subtract `$_POST['withdraw']` from `cybermoney`.

### K32. Forum bans never expire

- Nothing lowers `users.forumban`. No cron in v2 or v2.5 does, and the K2 daily port follows v2. A 1-day ban lasts until staff lift it.
- Evidence: forum ban 1, still 1 after a daily tick. A mail ban on the same tick goes 2 → 1.
- Fix: count `forumban` down in `CronOneDay::updateDailyTicks()` the way `mailban` is.

### K33. Staff mail ban always fatals

- Page: `staff_punit.php:289` calls `check_access('administrator', false, $_POST['user'])`. With `strict_types` and the `?int $target_id` signature, PHP 8 throws a `TypeError`. Inherited (v2 `staff_punit.php:289`).
- Evidence: `Uncaught TypeError: check_access(): Argument #2 ($target_id) must be of type ?int, false given`. Nothing is saved.
- Fix: drop the `false` argument, as the fed jail and forum ban handlers already do.

### K34. The IPN post-back uses plain HTTP (read)

- Pages: `ipn_donator.php:26` and `ipn_wp.php:25` call `fsockopen('www.paypal.com', 80)` and send an HTTP/1.0 POST. Inherited.
- PayPal requires the verification post-back over HTTPS (to `ipnpb.paypal.com`). A plain-HTTP post-back is not answered with `VERIFIED`, so on a live game no pack would ever be credited.
- This was not run against PayPal, because the tests never contact it. The fake PayPal shows that the rest of each handler works once `VERIFIED` comes back.
- Fix: post back over HTTPS with cURL to `https://ipnpb.paypal.com/cgi-bin/webscr` and compare the trimmed body.

### K35. Search outcome "chance" works the opposite way to its help text (read)

- Pages: `addsoutcomes.php`, `searching.php` (new in 2.5).
- The form says to use about 50 for something easy to find and 1000 for something "hard as hell to find". `searching.php` picks among outcomes with `chance >= rand(1, 1000)`. A chance of 1000 always qualifies and 50 only qualifies 5% of the time, so 1000 is the most common.
- Fix: change the help text, or compare the other way round.

### Other things seen

- Saving Basic Settings turns `currsymb` from `&#163;` into a literal `£`, because the form prints values without escaping. It still shows correctly (PHP sends UTF-8), and it happens to clear K8 after the first save. `set_settings()` treats the two as the same.
- Search areas store `Locked` as the enum `Locked`/`Unlocked`, so locking works even though the form sends lower case.
- `_avatar_created.php` returns a GIF.
- Mass mail to "all" skips NPCs (`user_level > 0`), which looks deliberate.
- More sightings of known bugs: K7 also hits the gang forum link and PayPal's notify and return URLs. K11 also covers `donatordone.php` and `willpdone.php` with `action=done` and no `tx`.
- The staff cron log viewer, the theme creator and the search outcome form are security-relevant, see private review.
- The crawl at the end of each run now reaches more pages (about 315 logged-in requests instead of 288), because the new content gives it more links. Its problem count went from 4 to 5; the extra one is the poll pages (K24, K30).

## Not automated, and why

- Submitting the sign-up captcha. The checks never read, solve or bypass it. Sign-up is tested with the captcha off. With it on, we only check that it is shown and the image is a PNG.
- Real PayPal. Nothing contacts an outside host, so the HTTPS requirement (K34) comes from reading the code against PayPal's rules.
- A search area with no outcomes. `searching.php` loops until an outcome matches, so with none it never ends. Running it would tie up a web worker until PHP's time limit, so it stays a reading note (already in how-it-works 5.5).
- The `keycode` and `npc` outcome types. The staff form only offers good, bad and neutral, so they can't be reached through the real pages. By reading, both call `$db->query($db, ...)`, which would throw, and `keycode` updates a column that does not exist.
- IP bans, mass jail by IP and the upload folder quota (which deletes the player's folder). Every test player shares the Docker gateway address, and the quota path deletes files, so these are left for hand testing.
- Theme editing (`staff_themecreator.php?action=edittheme`), staff giving donator packs and player reports. Not in this pass's scope.
- Demo account expiry. There is no code for it yet (see K2).
- Odds. The organised crime (50/50) and jail bust (95/5) checks accept either outcome and check that each one is applied correctly. They do not measure the odds.
