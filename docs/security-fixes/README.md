# Security fixes, December 2026

A private review of MCCodes v2.5 found 27 security issues: 2 critical, 4 high, 12 medium and 9 low. All are fixed. The full review stays private for now; the creator has it. Each area's notes say what was wrong in a sentence and what changed, without exploit steps:

- [accounts.md](accounts.md): theme change and image delete in preferences, demo accounts, passwords and login throttling, the remember-me and session cookies, the PayPal post-back.
- [staff.md](staff.md): the staff file and image tools, search-area outcomes and the upgrader, the free search at the map square, the theme creator, staff settings, announcements and role CSRF.
- [gameplay.md](gameplay.md): public phpinfo pages, error output, web-reachable shipped files, BBCode links and styles, balance races, CSRF on player actions, the avatar maker, dead helpers, the explore gate, remote image fetches.

Every fix has a regression check in `dev/verify_sec_accounts.py`, `dev/verify_sec_staff.py` or `dev/verify_sec_gameplay.py`. Each check failed against the unfixed code first.

## Second audit, December 2026

Later in December we had a second private audit done of this game (ids B1 to B20) and of MCCodes v2 (ids A1 to A25), which shares most of the code. All 20 of this game's findings are fixed, and so are the v2 findings whose code is here too. The notes give both audits' ids so the two repositories can be compared:

- [audit2-forum.md](audit2-forum.md): forum topic and post actions, nested BBCode, avatar and picture addresses, player reports and the sign-up captcha.
- [audit2-economy.md](audit2-economy.md): races on money, crystals and items, tokens on player links, fights, gang vice-presidents, the slot machine's odds, the jail and hospital gate and demo sign-ups.
- [audit2-staff.md](audit2-staff.md): the crime formula, the administrator guard, staff SQL injection and form escaping, the log-in throttle, Basic Settings, deleted players' staff roles and the installer's SQL file name.
- [audit2-leftovers.md](audit2-leftovers.md): problems the fix groups noticed on the way, such as the cron failure log, absolute links that followed the Host header and the side panel picture.

Their checks are in `dev/verify_sec2_forum.py`, `dev/verify_sec2_economy.py`, `dev/verify_sec2_staff.py` and `dev/verify_sec2_leftovers.py`. [verification-audit2-2026-12-04.md](../verification-audit2-2026-12-04.md) has the fail-first results.

## Upgrading an existing 2.5 game

1. Back up your database and game folder.
2. Copy the new game files over yours, keeping your `config.php`. Delete `info.php` and `master.php` if they're still there.
3. As an administrator, open Staff panel, then Install/Upgrade SQLS, and run each of these once: `login_attempts`, `ipn_txn_unique`, `announcements_columns`, `client_ip_header`, and from the second audit `orphan_staff_roles` and `site_url`. `ipn_txn_unique` fails if your PayPal tables already hold a duplicate transaction id; remove the duplicate first. `orphan_staff_roles` removes staff role grants left behind by players deleted earlier and is safe to run again.
4. Set "Site address" in Basic Settings to the address players use, such as `https://example.com`. The referral link and the PayPal return and notify addresses are built from it.
5. If the game is behind Cloudflare or another reverse proxy, set "Visitor IP header" in Basic Settings (for Cloudflare: `HTTP_CF_CONNECTING_IP`). Otherwise the log-in throttle and the demo account limit see every player as the proxy's address. Leave it empty when there is no proxy, or visitors could fake their address.
6. On nginx, add the deny rules from [gameplay.md](gameplay.md); the `.htaccess` files only cover Apache.
7. Turn PHP's `display_errors` off on a live server.

Existing passwords keep working. Each one is moved to the new hashing the next time that player logs in.
