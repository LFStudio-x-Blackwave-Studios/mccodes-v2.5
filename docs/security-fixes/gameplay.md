# Security fixes: gameplay, money and output

This group covers player actions, money transfers, forum output and error pages, plus seven functional bugs (K17 to K31) found in the same files. The regression checks are in `dev/verify_sec_gameplay.py`, which `dev/run_all.sh` runs before the crawl. The functional fixes turned their old expected-fail steps in `dev/verify_social.py` and `dev/verify_economy.py` into plain passes.

## K1 phpinfo pages

`info.php` and `master.php` called `phpinfo()` for anyone, logged in or not. We deleted both files.

## M4 error output

With debug off, the error page printed the file path and line of every warning, and an uncaught exception (a failed query, for example) printed the full SQL and a stack trace. The non-debug error page now shows the short message, as v2 did, and writes the file and line to the PHP error log. A new exception handler in `lib/basic_error_handler.php` logs the exception in full and shows the generic error page. `globals.php`, `sglobals.php` and `globals_nonauth.php` each register it. Debug mode still shows the details.

Pages without the game's error handler (the ones on `globals_nonauth.php`) still print plain PHP warnings when the server has `display_errors` on. Live servers should keep `display_errors` off; our dev image turns it on so the checks can see warnings.

## M5 shipped files on the web

The schema in `sql/`, the files in `upgrade/`, `docker-compose.yml` (with the database root password), `READ ME FIRST.txt`, the markdown notes, cron logs and `installer.lock` could all be downloaded. A root `.htaccess` now refuses `*.sql`, `*.md`, `*.log`, `installer.lock`, `docker-compose.yml`, `READ ME FIRST.txt` and anything under `.git`. Each of `sql/`, `upgrade/`, `dev/` and `docs/` has its own `.htaccess` that refuses the whole folder, which keeps working when the game sits in a subfolder. The rules use Apache 2.4 syntax and need `AllowOverride All` (cPanel hosting has it). The installer and the staff upgrader read the `.sql` files from disk, so they are not affected.

Our local image (`dev/Dockerfile`) now sets `AllowOverride All` for `/var/www/html`, like shared hosting does.

nginx ignores `.htaccess`. On nginx, add matching rules to the server block, for example:

```nginx
location ~* ^/(sql|upgrade|dev|docs|\.git)(/|$) { deny all; }
location ~* \.(sql|md|log)$ { deny all; }
location ~* /(installer\.lock|docker-compose\.yml|READ\ ME\ FIRST\.txt)$ { deny all; }
```

## M6 BBCode in forum posts and signatures

The `javascript:` filter ran once, so a doubled or entity-encoded scheme still produced a script link, and `[style]` could cover the whole page. `[url]` now decodes the address and links it only if it is an absolute http or https URL; anything else is left as the poster typed it, with no link (changed by the second audit's A3 fix, see [audit2-forum.md](audit2-forum.md)). `[style]` keeps text styling only (colour, background colour, weight, italics, decoration and font family), so a post can't position or resize itself. The other tags are unchanged.

## M10 balance races

The money pages checked the balance loaded at the start of the request and then subtracted without a condition, so two requests at once could both pass and push a balance below zero. In `sendcash.php`, `sendbank.php`, `sendcrys.php`, `sendcyber.php`, `bank.php`, `cyberbank.php`, `cmarket.php` and `itemmarket.php` the debit is now one `UPDATE ... WHERE balance >= amount`, and the page credits anyone only if that update changed a row. Market purchases also take the items off the listing with a conditional update or delete and refund the buyer if someone else got there first. Removing your own listing deletes it before returning the items, so it can't happen twice.

All these tables are MyISAM, which has no transactions. Each step is a single statement, which MyISAM runs atomically, and the order (take the money, claim the listing, refund on failure, then credit) means no request can create money or items. We changed no table engines.

The same one-line guard went into the estate agent (buying or selling a house twice at once paid out twice) and the shop (`itembuy.php` now takes the money before adding the items).

## M11 CSRF on player actions

Banking, the crystal market, the estate agent, attacking, shop purchases, using and equipping items, the friends and black lists, voting, jobs, courses, the gym and crimes all acted on a plain link or form, so another site could make a logged-in player do them. Each action now needs a token from the game's existing `request_csrf_code` / `verify_csrf_code` functions. Forms carry it as a hidden field. Action links (crimes, courses, jobs, houses, item use, unequip, listing and friend removal, bank sign-up, attack turns) carry it in the URL; we kept them as links so play feels the same. The pages that show these links (`criminal.php`, `inventory.php`, `shops.php`) now add the token too.

A request without a valid token does nothing and shows a short message with a link back, and for crimes a fresh "Try Again" link. Mid-fight, an expired attack link shows the weapon choices again and the fight carries on. The attack result buttons (mug, hospitalise, leave, continue) act only on a fight the player just won or lost in their own session, so they work as before.

## L2 avatar maker

`_avatar_created.php` built the font path straight from the URL, which allowed `../` and acted as an oracle for `.ttf` files elsewhere on the server, and a huge `size` kept it busy for the whole time limit. Fonts now come from a list of the files in `avatars/fonts`, with `01` as the fallback. The size is clamped to 4 to 60 and the name to 32 characters.

## L3 poll `hidden` flag

`staff_polls.php` put the posted `hidden` value into SQL as it came. It is now stored as 0 or 1.

## L5 dead helpers

`format_text`, `allusers`, `justme` and `putlog` in `global_func.php` were unused and unsafe (unfiltered links and SQL built from parameters). Nothing called them, so we deleted them.

## L6 explore page gate

The check that keeps jailed and hospitalised players out of `explore.php` was commented out. We restored it; the page now shows the message inside the normal layout.

## L7 server-side image fetches

The forum checked every `[img]` address by fetching it from the server, and the avatar and signature settings do the same through `get_filesize_remote()`. Both now refuse anything except https on the standard port to a host whose addresses are all public, which rules out private, loopback, link-local and reserved ranges and unusual spellings of IP addresses. They connect to the address that was checked, and the forum fetch doesn't follow redirects. The check is `remote_url_public_ip()` in `global_func.php`.

As shipped, `check_image()` was handed the whole regex match rather than the URL, so any post with `[img]` crashed the topic page. The fixed callback reads the URL from the match, so `[img]` works again for public https images.

`preferences.php` still calls `getimagesize()` on the address after `get_filesize_remote()` accepts it. That second fetch resolves the name again, so a host that changes its DNS between the two requests could still be reached. That file belongs to another fix group.

## K17 losing a fight

`attacklost.php` read the winner's `userid` but never selected it, so every lost fight ended on a critical error before the event, the attack log and the war respect change. The query now selects it.

## K22 accepting a gang application

`yourgang.php` checked the applicant's gang without selecting it, so accepting always crashed. The query now selects `gang`.

## K23 battle tent bounty

The bounty was paid only when the player had already beaten the bot, so it was never paid and `challengesbeaten` was never written. `attackwon.php`, `attackbeat.php` and `attacktake.php` now pay it on the first win.

## K24 polling booth

A player who had never voted has an empty `voted` field, and `unserialize('')` returned false, which crashed the booth. It now starts from an empty list. The choice number is also limited to 1 to 10.

## K29 staff_polls.php permission check

The check was inverted, so staff with `manage_polls`, Administrators included, were refused and staff without it got in. It now admits only staff with the permission.

## K30 closed polls

Ending a poll never set its winner, and `polls_view.php` crashed reading `choice0`. Ending a poll now records the choice with the most votes (the lower number wins a tie, and 0 means nobody voted), and the view prints "None" when there is no winner, which also covers polls closed before this fix.

## K31 cyber bank withdrawal fee

A withdrawal took only the amount after the fee out of the account, so the fee was never charged. The account now drops by the full amount asked for, and the player receives that amount less the fee.
