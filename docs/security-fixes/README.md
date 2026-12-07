# Security fixes, December 2026

A private review of MCCodes v2.5 found 27 security issues: 2 critical, 4 high, 12 medium and 9 low. All are fixed. The full review stays private for now; the creator has it. Each area's notes say what was wrong in a sentence and what changed, without exploit steps:

- [accounts.md](accounts.md): theme change and image delete in preferences, demo accounts, passwords and login throttling, the remember-me and session cookies, the PayPal post-back.
- [staff.md](staff.md): the staff file and image tools, search-area outcomes and the upgrader, the free search at the map square, the theme creator, staff settings, announcements and role CSRF.
- [gameplay.md](gameplay.md): public phpinfo pages, error output, web-reachable shipped files, BBCode links and styles, balance races, CSRF on player actions, the avatar maker, dead helpers, the explore gate, remote image fetches.

Every fix has a regression check in `dev/verify_sec_accounts.py`, `dev/verify_sec_staff.py` or `dev/verify_sec_gameplay.py`. Each check failed against the unfixed code first.

## Our own findings, December 2026

Neither private review covered the player attack-image uploader, and the staff image managers were only partly covered, so we hardened those ourselves and wrote down what changed:

- [images-and-menu.md](images-and-menu.md): the player attack-image uploader, the four staff image managers and the staff menu.

The checks are in `dev/verify_sec_images_smenu.py`.

## Second audit, December 2026

The same day, 4 December, we had a second private audit done of this game (ids B1 to B20) and of MCCodes v2 (ids A1 to A25), which shares most of the code, and then two independent reviews of our fixes for it. All 20 of this game's findings are fixed, and so are the v2 findings whose code is here too and what the reviews found. The notes give both audits' ids so the two repositories can be compared:

- [audit2-forum.md](audit2-forum.md): forum topic and post actions, nested BBCode, avatar and picture addresses, player reports and the sign-up captcha.
- [audit2-economy.md](audit2-economy.md): races on money, crystals and items, tokens on player links, fights, gang vice-presidents, the slot machine's odds, the jail and hospital gate and demo sign-ups.
- [audit2-staff.md](audit2-staff.md): the crime formula, the administrator guard, staff SQL injection and form escaping, the log-in throttle, Basic Settings, deleted players' staff roles and the installer's SQL file name.
- [audit2-leftovers.md](audit2-leftovers.md): problems the fix groups noticed on the way, such as the cron failure log, absolute links that followed the Host header and the side panel picture.
- [audit2-review.md](audit2-review.md): what the two reviews found: roulette and slots bets, gangs founded from jail, staff edit forms, the fallback site address, the upgrade files, the session's tokens, one token per link, duplicate gang wars, mail and notepad tokens, EXP after a lost fight, and votes in two polls at once.

Their checks are in `dev/verify_sec2_forum.py`, `dev/verify_sec2_economy.py`, `dev/verify_sec2_staff.py`, `dev/verify_sec2_leftovers.py` and `dev/verify_sec2_review.py`. [verification-audit2-2026-12-04.md](../verification-audit2-2026-12-04.md) has the fail-first results.

One limit stays, and we state it plainly rather than call it fixed: behind a proxy, the log-in throttle and the demo account limit can only be as good as the visitor address they are given. They use a proxy's header only when staff name one in Visitor IP header (Basic Settings). With `X-Forwarded-For` they take the last entry, the one the nearest proxy added, so behind two proxies in a row they see the outer proxy, not the player. With Cloudflare's header they trust that header, so the game must only be reachable through Cloudflare.

## Upgrading an existing 2.5 game

1. Back up your database and game folder.
2. Copy the new game files over yours, keeping your `config.php`. Delete `info.php` and `master.php` if they're still there.
3. As an administrator, open Staff panel, then Install/Upgrade SQLS, and run each of these once: `login_attempts`, `ipn_txn_unique`, `announcements_columns`, `client_ip_header`, and from the second audit `orphan_staff_roles` and `site_url`. `ipn_txn_unique` fails if your PayPal tables already hold a duplicate transaction id; remove the duplicate first. `orphan_staff_roles` removes staff role grants left behind by players deleted earlier, and it, `login_attempts`, `client_ip_header` and `site_url` are safe to run again.
4. Straight after that, set "Site address" in Basic Settings to the address players use, such as `https://example.com`. The referral link and the PayPal return and notify addresses are built from it; until it is set, the game uses the server's own name, which may not be the one players use. A PayPal payment a player started before the upgrade, under a different host name, may come back to an address the game no longer uses: check PayPal for payments around the upgrade that the game didn't credit, and credit those by hand.
5. If the game is behind Cloudflare or another reverse proxy, set "Visitor IP header" in Basic Settings (for Cloudflare: `HTTP_CF_CONNECTING_IP`). Otherwise the log-in throttle and the demo account limit see every player as the proxy's address. Leave it empty when there is no proxy, or visitors could fake their address.
6. On nginx, add the deny rules from [gameplay.md](gameplay.md); the `.htaccess` files only cover Apache.
7. Turn PHP's `display_errors` off on a live server.

Existing passwords keep working. Each one is moved to the new hashing the next time that player logs in.

## Optional: a starter search area

`starter_search_area` is not a security fix and you do not need it. It adds one level 1 search area called The Old Town, with a good, a neutral and a bad outcome, so you can see how searching works before you write your own areas. Run it from the staff upgrader if you want it, and delete the area from the area list when you have your own. It is safe to run again and it does not change any existing area or outcome.
