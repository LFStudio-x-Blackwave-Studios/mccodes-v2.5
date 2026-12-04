# Security fixes: accounts and payments

This covers the account, password and payment items from the private security review (C1, C2, M3, M7, M8, M9), plus the functional items K18 to K21, K28 and K34 from [verification-extended.md](../verification-extended.md). The checks live in `dev/verify_sec_accounts.py` (security items) and in `dev/verify_accounts.py` and `dev/verify_social.py` (the K items). `dev/run_all.sh` runs all of them.

Existing games need two upgrade files, run from the staff upgrader: `login_attempts` and `ipn_txn_unique`. Fresh installs get the same schema from `sql/mccodes.sql`.

## C1 Theme change in preferences

The theme picker wrote whatever the browser sent straight into an SQL query, with no CSRF token. Now the form carries a token, and the value must be the name of an unlocked theme from the `theme` table before anything is saved. The header also checks the stored theme name before using it for the stylesheet link and `logo.php`: a name that isn't a plain folder name, or names no folder under `themes/`, falls back to Default.

The picker sends `ThemeDATA`, and the header uses the stored name as the folder, so that is the column we match on. In the shipped data it is the same as `FolderName`.

A theme folder that exists but has no `logo.php` (K27, from the theme creator) still breaks the page. That is a separate item.

## C2 Image delete in preferences

Deleting an uploaded image used the posted file name as part of a path, so it could remove files outside the player's folder, and it had no CSRF token. Now only the base name is used, it must be an existing image file (jpg, jpeg, png, gif or webp) inside the player's own folder, and the form carries a token.

The upload form on the same page now carries a token too, and `attackimageuploader.php` refuses any request without it. Before, simply opening that page reset the player's attack image.

## M3 Demo accounts

Anyone could make unlimited demo accounts with no token or captcha. The demo form now has a CSRF token, shows the captcha when the sign-up captcha (`regcap_on`) is on, just as `register.php` does, and limits demo accounts per address per day. The limit is the new setting `demo_ip_limit` (default 3). The username is now made on the server and no longer comes from a hidden form field.

Demo accounts still start with the money and donator days the creator chose, and they still expire through the daily cron.

## M7 Password cookie and session cookie flags

"Remember me" on the log-in page saved the password itself in a year-long cookie that page scripts could read. It now saves only the username, and it clears any password cookie an older version left behind.

The session cookie had no HttpOnly, SameSite or Secure flag. Every place that starts a session now sets HttpOnly and SameSite=Lax first, and adds Secure when the request came over HTTPS (directly or through a proxy that says so). That covers `globals.php`, `sglobals.php`, `globals_nonauth.php`, `captcha_verify.php`, `installer.php` and `logout.php`. To make the helper available that early, those files now load `global_func.php` before the session starts, with `require_once`.

## M8 Password storage, log-in throttling and CSRF tokens

Passwords were stored as fast, salted md5 hashes, and log-ins had no attempt limit. New passwords are now stored with PHP's `password_hash()` and checked with `password_verify()`. Since the new hashes carry their own salt, `pass_salt` is saved as an empty string. That applies to sign-up, demo accounts, the installer's admin, staff Create user and the preferences password change. Staff Edit user doesn't set passwords.

Old hashes keep working: both the salted md5 hashes of 2.x and the unsalted md5 of v2 are still checked, and they are replaced with a `password_hash()` hash at the next successful log-in.

Failed log-ins are recorded in a new `login_attempts` table. After too many in 15 minutes from one address (setting `login_max_ip`, default 30) or for one login name (`login_max_account`, default 10), further tries are refused until the older ones age out. A successful log-in clears that name's failures. If a game hasn't run the upgrade yet, log-ins work as before without the throttle, so staff can still log in to run it.

CSRF tokens now come from `random_bytes()`, and the check compares them in constant time.

Games that move their players out of 2.5 will now carry `password_hash()` (bcrypt) hashes, so any importer needs to accept those as well as the old md5 forms.

## M9 and K34 PayPal IPN post-back

The IPN handlers posted the notification back to PayPal over plain HTTP, which PayPal no longer accepts, so packs never credited on a live game. Both handlers now use a shared helper that posts the notification back unchanged over HTTPS to `https://ipnpb.paypal.com/cgi-bin/webscr`, with certificate checks on, and only accepts an answer of exactly `VERIFIED`. The environment variable `MCC_PAYPAL_IPN_URL` can point it elsewhere, such as PayPal's sandbox. The test stack sets it to its local stand-in for PayPal.

The transaction is now recorded before anything is credited, and `dpTXN` has a unique key in both tables, so a repeated or simultaneous notification can only be credited once. A transaction id already used in either table is refused. The record and the credit run inside a database transaction; the shipped tables are MyISAM, where that has no effect, but it does on InnoDB.

The unique keys need `upgrade/ipn_txn_unique.sql` on existing games. If a table already holds the same transaction id twice, that statement fails and the duplicate has to be removed first.

## K18 Demo sign-up with a hyphenated or long game name

The demo username was built from the full game name, which could break the username rule and silently fail. It now uses the game name with anything outside letters, digits, underscores and single spaces replaced, cut to 20 characters, then a random number. An empty result becomes `Demo`.

## K19 Currency code

The PayPal buttons always billed in USD and the handlers refused anything else, so the `currcode` setting did nothing. The buttons now use `currcode`, the handlers require it, and the prices on the pages show it.

## K20 Donator pack 3

The page promised 120 IQ for pack 3 but the handler gave 50. The handler now gives 120, as the page says.

## K21 Will potions with no item set

With `willp_item` unset (0, the install default), a will potion payment was accepted and gave an item that doesn't exist. The will potion page now says potions are not on sale and shows no buy buttons. A notification that still arrives is not credited and not marked as accepted. It is written to the staff log and the PHP error log with its transaction id, and the buyer gets an event, so staff can credit it by hand.

## K28 Refused upload with few team points

A refused upload by a player with 5 or fewer team points crashed half way, because it read the team setting from the player's row. It now reads `famchoice` from the game settings, so the jail reason, the points reset, the image log row and the event are all saved.

## Follow-ups from the code review

- The per-name log-in throttle now counts failures per login name and address together, so nobody can lock another player out of their account. The per-address limit is unchanged.
- Per-address limits (log-in throttle, demo accounts) use `client_ip()`. Behind a proxy, staff set the header that carries the visitor's real address in Basic Settings ("Visitor IP header"). It's empty by default, so a forged header is ignored. Upgrade file: `client_ip_header`.
- If crediting a PayPal payment fails after the transaction was recorded, the handler removes that record, so PayPal's retry can credit it. MyISAM ignores ROLLBACK, so this is done by hand.
- CSRF tokens: each form keeps its last 10 tokens, so a second tab or the Back button still works. Each token still works once, for 15 minutes.
