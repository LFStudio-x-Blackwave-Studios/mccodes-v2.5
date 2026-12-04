# Verification of the second audit's fixes, 2026-12-04

After the first round of security fixes we had a second private audit done of this game (ids B1 to B20) and of MCCodes v2 (ids A1 to A25), which shares most of the code. The audit stays private for now. This page says what it covered, what we changed and how we checked it. [security-fixes/](security-fixes/) has the notes for each finding.

## What the audit covered

The second audit read the code that players and staff reach every day, with the first round's fixes in place. It looked at the forum and BBCode, profile pictures and player reports, everything that moves money, crystals or items, fights and gangs, demo sign-ups, links that change data, the staff panel and its permissions, staff forms, the log-in throttle, the installer and redirects. Most findings were in code the two games share, so each one went into both, including the v2 findings whose code is here too.

## What changed

We split the findings into three groups and fixed each group on its own branch, in both games:

- Forum ([audit2-forum.md](security-fixes/audit2-forum.md)): topic and post actions need forum staff and a token, nested BBCode can't add attributes, avatar and picture addresses are checked and escaped, the player report page escapes what it echoes, and the sign-up captcha fails cleanly.
- Economy ([audit2-economy.md](security-fixes/audit2-economy.md)): every debit of money, crystals or items is a conditional update, so requests sent at once can't spend the same thing twice. Player links that change data carry a token. Fights check location, gang and health on every turn. Gang vice-presidents can't declare war, surrender or mass mail. The slot machine returns about 95% over time. Pages linked from the explore page refuse players in jail or hospital, and a burst of demo sign-ups stays within the per-address limit.
- Staff ([audit2-staff.md](security-fixes/audit2-staff.md)): crime formulas are worked out by a small calculator instead of being run as code, staff can't act on an administrator without the administrator permission, staff pages take only numbers where they expect numbers, staff forms escape what they print, the log-in throttle holds under a burst, Basic Settings saves only its own keys, deleting a player removes their staff roles, and the installer only loads an SQL file from `sql/`.

Then we merged the three branches and fixed the problems the groups had noticed outside their own areas ([audit2-leftovers.md](security-fixes/audit2-leftovers.md)): the cron failure log, absolute links and PayPal addresses that followed the Host header (now a site address setting), the first turn of a fight, the signature box, the side panel picture, and four plain bugs (K41 to K44 in [known-issues](known-issues.md)).

Existing games run two new upgrade files from the staff upgrader: `orphan_staff_roles` and `site_url`. [security-fixes/README.md](security-fixes/README.md) has the steps.

## Each check failed without its fix

Every fix has a check in `dev/verify_sec2_forum.py`, `dev/verify_sec2_economy.py`, `dev/verify_sec2_staff.py` or `dev/verify_sec2_leftovers.py`. Each fix was kept as a patch. We took it out of a fresh site copy with `git apply -R`, installed and seeded the game, ran the checks, and put it back.

| Group | Steps | Without the fixes | With the fixes |
|---|---|---|---|
| Forum | 13 | One run per fix (11 patches). Every run failed that fix's own step or steps, and nothing else | 13 of 13 pass |
| Economy | 31 | With all fixes out, 31 of 31 fail. One run per fix also failed each fix's own steps | 31 of 31 pass |
| Staff | 25 | With all fixes out, 23 of 25 fail. The two that pass are the check that the new calculator gives the stock formula's old numbers, and the clean-up step | 25 of 25 pass |
| Loose ends | 11 | One run per fix (9 patches). Each failed its own step: the cron log, the first turn (energy 6 of 12 went to -30 after 8 turns at once), the signature box, the side panel, the currency words, inventory delete, Edit crime and the lucky box text. The site address patch shares lines in `staff.php` with the currency words patch, so we took both out together: the 3 site address steps and the currency words step failed | 11 of 11 pass |

## Integration

The three branches merged without conflicts. The first full pass on the merged code, before the loose ends, passed everything, so the groups' fixes didn't break each other:

```
TOTAL     333 steps: 333 pass, 0 fail, 0 expected-fail, 0 unexpectedly pass, 0 skip
```

with 0 problems in the crawl (423 requests logged in, 117 logged out).

## A check that depended on timing

On v2's first full matrix the first-turn energy check failed once, because a 5-minute tick added 1 energy back during the burst. The check now asks that energy was charged and never went below zero, rather than that it ended at exactly 0. We ran this game's matrix again with that change.

## Final pass

`MCC_PAYPAL_MOCK=1 ./run_all.sh` at the final commit:

```
TOTAL     344 steps: 344 pass, 0 fail, 0 expected-fail, 0 unexpectedly pass, 0 skip
```

with 0 problems in the crawl (430 requests logged in, 117 logged out).

`MCC_PAYPAL_MOCK=1 ./matrix.sh`, all five combinations:

| Database | TOTAL | Crawl problems |
|---|---|---|
| MySQL 8.0, loose | 344 of 344 pass | 0 of 422 logged in, 0 of 117 logged out |
| MySQL 8.0, strict | 344 of 344 pass | 0 of 422 logged in, 0 of 117 logged out |
| MariaDB 10.11, loose | 344 of 344 pass | 0 of 422 logged in, 0 of 117 logged out |
| MariaDB 10.11, strict | 344 of 344 pass | 0 of 426 logged in, 0 of 117 logged out |
| MariaDB 10.6, loose | 344 of 344 pass | 0 of 422 logged in, 0 of 117 logged out |

Not automated, as before: solving the sign-up captcha, and a real PayPal payment.
