# MCCodes v2.5

MCCodes v2.5 is a community update of the open-source **MCCodes v2** browser game engine, for PHP 8. It was written by **Illusions (Uridum) of [MakeWebGames](https://makewebgames.io)**. This repository is its public home, with full history from the release zip onward.

- **Licence:** MIT ([LICENSE](../LICENSE)), Copyright (c) 2024 Dave Macaulay & MCCodes.
- **Based on:** the MIT release of MCCodes v2, [`davemacaulay/mccodesv2`](https://github.com/davemacaulay/mccodesv2), by Dabomstew and ColdBlooded.
- **Maintained by:** LF Studio × Blackwave Studios, with the creator's blessing and kept in the loop.

> [!IMPORTANT]
> If you run a game on the original v2.5 zip, update it. The zip has known security holes, all fixed here. See [SECURITY.md](SECURITY.md).

## Status

The first verification pass ran on 2026-12-03 against the code exactly as shipped, on PHP 8.3 with MySQL 8.0, MariaDB 10.11 and MariaDB 10.6. Since then we have fixed every bug it and the later passes found (K1 to K44 in [known-issues](../docs/known-issues.md) and [verification-extended](../docs/verification-extended.md)), and all 27 findings of a security review ([security-fixes](../docs/security-fixes/)). A second private audit the same day found 20 more, and two independent reviews of those fixes found a few more problems; all are fixed, and each has a check that failed without its fix ([verification-audit2](../docs/verification-audit2-2026-12-04.md)). We then hardened the image uploaders and staff menu ourselves, which neither review had covered ([images-and-menu](../docs/security-fixes/images-and-menu.md)).

| Area | As shipped | Now |
|---|---|---|
| Automated checks | 8 staff and 27 player checks; 25 player checks pass | 374 checks, all passing, on every database below |
| Coverage | Install, staff content tools, core player features | Also sign-up, demo accounts, PayPal (local mock), gangs, combat, battle tent, polls, search areas, themes, uploads, two-player markets, staff tools, real crontab mode, and a regression check per security fix |
| Strict SQL mode (MySQL 8 / MariaDB default) | New players can't be created | Works |
| Game ticks | 5-minute refill and daily tick broken | All four run, in cronless and crontab mode |
| Page crawl | 5 of 287 pages with errors | 0 problems on every page crawled, logged in and out |
| Security | 2 critical, 4 high, 12 medium, 9 low, then 20 more from a second audit | All fixed, plus the image uploaders and staff menu |

Checked on MySQL 8.0 (strict and non-strict), MariaDB 10.11 (strict and non-strict) and MariaDB 10.6 (strict and non-strict). Not automated: solving the sign-up captcha, and a real PayPal payment.

## Quick start (local)

```bash
git clone https://github.com/LFStudio-x-Blackwave-Studios/mccodes-v2.5.git
cd mccodes-v2.5/dev
./run_all.sh            # builds, installs, seeds and checks it; about a minute
# then open http://127.0.0.1:4567/login.php (credentials are in dev/test-accounts.env)
```

The details, plus the creator's own `docker-compose.yml` route, are in [docs/local-setup.md](../docs/local-setup.md). To install on hosting, see the creator's `READ ME FIRST.txt` and the original manual in [README.md](../README.md).

## Docs

| Doc | What's in it |
|---|---|
| [How it works](../docs/how-it-works.md) | Request lifecycle, database layer, ticks, staff permissions, every feature page, what changed from v2, and how to extend it |
| [Known issues](../docs/known-issues.md) | Every bug found (K1 to K44), with evidence and how each was fixed |
| [Extended verification](../docs/verification-extended.md) | The checks for sign-up, PayPal, gangs, staff tools, crontab mode and more, and the bugs they found |
| [Security fixes](../docs/security-fixes/) | What changed for each security finding, and how to upgrade an existing game |
| [Image uploaders and staff menu](../docs/security-fixes/images-and-menu.md) | What we found and fixed in the attack-image uploader, the staff image managers and the staff menu |
| [Verification, 2026-12-03](../docs/verification-2026-12-03.md) | Every step of the first check and what it found |
| [Second audit, 2026-12-04](../docs/verification-audit2-2026-12-04.md) | What the second audit covered, what changed, and its fail-first and final results |
| [Local setup](../docs/local-setup.md) | Running it on your machine |

## Repository layout

- **Root:** the game. The first commit is the creator's `mccodesv25.zip` byte for byte, minus `testsite.zip` (a copy of a hosted test site with server logs in it, which the game doesn't use). Our fixes are separate commits on top, so you can see exactly what changed.
- **`dev/`:** the local Docker stack and the verification scripts.
- **`docs/`:** our notes.
- **`upgrade/`:** SQL files run from the staff panel's Install/Upgrade SQLS page when upgrading an existing game (see [SECURITY.md](SECURITY.md)). One of them, `starter_search_area`, is optional and adds a sample search area so you can see how searching works.
- **`.github/`:** this page and the security policy. The root `README.md` is the original MCC2 manual, left as it was.

Nothing in `dev/`, `docs/` or `.github/` is needed to run the game. Don't upload them to your web host.

## v2 and v2.5

We maintain both side by side: [MCCodes v2](https://github.com/LFStudio-x-Blackwave-Studios/mccodes-v2) (the MIT release), and this v2.5 with its extra features. These include search areas, themes, demo accounts, renameable currencies, teams, an image uploader, an avatar maker and a reworked installer. That way game owners can pick the one that fits them. [How it works §6](../docs/how-it-works.md#6-what-v25-changed-compared-with-mit-v2) has the comparison.

## Contributing

Issues and pull requests are welcome. Please report security problems privately ([SECURITY.md](SECURITY.md)).

Some older CSS, JS and PHP files carried the pre-MIT "MCCodes Customer License" notice, as they do in the official MIT v2 release. We replaced it with an MIT notice that keeps the original copyright line.
