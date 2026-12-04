# Second audit: staff tools

In December 2026 we had a second private audit done of this game (ids B1 to B20) and of [MCCodes v2](https://github.com/LFStudio-x-Blackwave-Studios/mccodes-v2) (ids A1 to A25), which shares most of the code. Most findings turned up in both, under different ids, so each section below gives both. This file covers the staff panel, crimes, the log-in throttle and the installer. The checks are in `dev/verify_sec2_staff.py`, which `dev/run_all.sh` runs with the other security checks.

One upgrade file goes with these fixes: `upgrade/orphan_staff_roles.sql`. Run it once against an existing game's database. It removes staff role grants left behind by players who were deleted before this fix.

## A10 / B5 crime success formulas

A crime's success formula was run as PHP code, so anyone allowed to edit crimes could run any code on the server. Formulas are now worked out by a small calculator in `lib/crime_formula.php` that only knows numbers, `+ - * /`, brackets and the names LEVEL, CRIMEXP, EXP, WILL and IQ. The crimes page refuses to save anything else. If a game already has a stored formula the calculator can't read, that crime counts as 0% and the error log names the crime, so the old formula never runs. The stock formula gives the same result as before.

## A6 (crime part) brave cost and rewards

Doing a crime read the player's brave, money and experience, then wrote back totals worked out in PHP, so two crimes at once could spend the same brave twice and lose one reward. The brave cost is now taken in one statement that only succeeds if the player still has enough, and the rewards are added to what is in the database at that moment.

## A11 / B15 and A18 / B4 staff acting on administrators

Staff with lesser roles could act on administrators, or give themselves more power: create, edit or grant a role with the administrator permission, fed-jail or mass-jail an administrator, and edit, delete or log out an administrator's account. Each of those now needs the person doing it to hold the administrator permission themselves. The same check covers removing an administrator role, deleting items from an administrator's inventory and writing staff notes on an administrator. A new helper, `staff_may_act_on()` in `global_func.php`, does the check. Saving an edited role also works again: a missing comma in its query broke it.

## A12 / B9 / B19 SQL in staff pages

A few staff forms put values into queries without casting or escaping them: the job rank's job in `staff_jobs.php`, the course id when saving a course, the crime id when saving a crime, the group keys when reordering crime groups, and the role name when checking for duplicates. All of them are cast or escaped now, and the reorder only accepts its own field names. We looked through the other staff pages and found nothing else of this kind.

## A16 / B13 log-in throttle and the visitor's address

A burst of log-in attempts sent at the same moment could all get through before any of them was counted, and with `X-Forwarded-For` set as the visitor address header the throttle read the first entry, which the visitor writes. Each attempt is now recorded before the count is taken, so a burst is held to the limit, and `client_ip()` reads the last entry, the one the proxy added. The demo account's limit uses the same helper, so it gets the same fix.

## A19 / B16 escaping in staff pages

Names and text that staff or players can set were printed into staff pages without escaping: item names and descriptions in `staff_items.php`, forum names and descriptions in `staff_forums.php`, the fields of the crime edit form, role and user names in `staff_roles.php`, and the guild field in the user edit form. They are escaped now. The crime edit form also opens again: it crashed on a type error when it filled in the item and group lists.

## B10 staff_logs.php page number

The page number on the staff log pages went into the query as it came. It is cast to a whole number of at least 1 now, the same as in v2.

## A23 Basic Settings saves any key

This game's Basic Settings already saved only the settings on its form. The on/off settings are now stored as 0 or 1 whatever the form sends.

## A24 staff roles left after deleting a player

Deleting a player left their rows in `users_roles`, so a new account could pick up an old staff role. Deleting a player now removes them too, and `upgrade/orphan_staff_roles.sql` cleans up rows from players deleted earlier.

## A15 / B12 (staff part) "mark as handled" and staff notes

The "mark as handled" link on the failed-cron log and the staff notes form on a player's profile changed data without a token. Both carry one now and do nothing without it. Staff who aren't administrators also can't write notes on an administrator any more.

## Installer SQL file name

The installer built the path of the SQL file to load from a form field without checking it. It only runs before the game is installed, but it now accepts only the plain name of a file that is in `sql/`. The audit raised this as a note on K4.

## Redirects from the Host header

Some redirects (after log-in, after logout, the logged-out bounce in `globals.php` and `sglobals.php`, and the "are you human" check in `globals.php` and `macro2.php`) built a full address from the Host header the visitor sent. Behind a proxy or cache that passes that header through, a visitor could get those redirects pointed at another site. They are relative now, so they always stay on the game's own site. The audit raised this as a note on L7.
