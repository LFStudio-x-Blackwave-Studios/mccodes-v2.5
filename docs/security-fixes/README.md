# Security fixes, December 2026

A private review of MCCodes v2.5 found 27 security issues: 2 critical, 4 high, 12 medium and 9 low. All are fixed. The full review stays private for now, and the creator gets it first. Each area's notes say what was wrong in a sentence and what changed, without exploit steps:

- [accounts.md](accounts.md): theme change and image delete in preferences, demo accounts, passwords and login throttling, the remember-me and session cookies, the PayPal post-back.
- [staff.md](staff.md): the staff file and image tools, search-area outcomes and the upgrader, the free search at the map square, the theme creator, staff settings, announcements and role CSRF.
- [gameplay.md](gameplay.md): public phpinfo pages, error output, web-reachable shipped files, BBCode links and styles, balance races, CSRF on player actions, the avatar maker, dead helpers, the explore gate, remote image fetches.

Every fix has a regression check in `dev/verify_sec_accounts.py`, `dev/verify_sec_staff.py` or `dev/verify_sec_gameplay.py`. Each check failed against the unfixed code first.

## Upgrading an existing 2.5 game

1. Back up your database and game folder.
2. Copy the new game files over yours, keeping your `config.php`. Delete `info.php` and `master.php` if they're still there.
3. As an administrator, open Staff panel, then Install/Upgrade SQLS, and run each of these once: `login_attempts`, `ipn_txn_unique`, `announcements_columns`, `client_ip_header`. `ipn_txn_unique` fails if your PayPal tables already hold a duplicate transaction id; remove the duplicate first.
4. If the game is behind Cloudflare or another reverse proxy, set "Visitor IP header" in Basic Settings (for Cloudflare: `HTTP_CF_CONNECTING_IP`). Otherwise the log-in throttle and the demo account limit see every player as the proxy's address. Leave it empty when there is no proxy, or visitors could fake their address.
5. On nginx, add the deny rules from [gameplay.md](gameplay.md); the `.htaccess` files only cover Apache.
6. Turn PHP's `display_errors` off on a live server.

Existing passwords keep working. Each one is moved to the new hashing the next time that player logs in.
