# MCCodes v2.5

MCCodes v2.5 is a community update of the open-source **MCCodes v2** browser game engine, for PHP 8. It was written by **Illusions (Uridum) of [MakeWebGames](https://makewebgames.io)**. This repository is its public home, with full history from the release zip onward.

- **Licence:** MIT ([LICENSE](../LICENSE)), Copyright (c) 2024 Dave Macaulay & MCCodes.
- **Based on:** the MIT release of MCCodes v2, [`davemacaulay/mccodesv2`](https://github.com/davemacaulay/mccodesv2), by Dabomstew and ColdBlooded.
- **Maintained by:** LF Studio × Blackwave Studios, with the creator's blessing and kept in the loop.

> [!WARNING]
> Don't run v2.5 on a public server yet. See [SECURITY.md](SECURITY.md).

## Status

The first verification pass ran on 2026-12-03 against the code exactly as shipped, on PHP 8.3 with MySQL 8.0, MariaDB 10.11 and MariaDB 10.6. The same day we fixed the issues it found, K1 to K12 in [known-issues](../docs/known-issues.md).

| Area | As shipped | With the K1–K12 fixes |
|---|---|---|
| Install | Works | Works, and the staff home no longer needs a manual SQL step |
| Staff content tools | 8/8, but only in non-strict SQL mode | 13/13 checks in strict and non-strict mode |
| Player features | 25/27 | 31/31 checks in strict and non-strict mode |
| Page crawl | 5 of 287 pages with errors | 0 of 292 logged in, 0 of 119 logged out |
| Game ticks | 5-minute refill and daily tick broken | All four ticks run |
| Sign-up | Fails under MySQL 8 / MariaDB default strict mode | Its insert works in both modes; the form (captcha) still needs a hand test |

Security problems are still open (see [SECURITY.md](SECURITY.md)), so 2.5 isn't ready for a public server yet. Details: [docs/verification-2026-12-03.md](../docs/verification-2026-12-03.md), [docs/known-issues.md](../docs/known-issues.md).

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
| [Known issues](../docs/known-issues.md) | What's broken, with evidence and suggested fixes |
| [Verification, 2026-12-03](../docs/verification-2026-12-03.md) | Every step of the first check and what it found |
| [Local setup](../docs/local-setup.md) | Running it on your machine |

## Repository layout

- **Root:** the game, exactly as the creator ships it. The first commit is his `mccodesv25.zip` byte for byte. Only `testsite.zip` is left out: it is a copy of a hosted test site with server logs in it, and the game doesn't use it.
- **`dev/`:** the local Docker stack and the verification scripts.
- **`docs/`:** our notes.
- **`.github/`:** this page and the security policy. The root `README.md` is the original MCC2 manual, left as it was.

Nothing in `dev/`, `docs/` or `.github/` is needed to run the game. Don't upload them to your web host.

## v2 and v2.5

We plan to offer both side by side: the MIT v2 release, and this v2.5 with its extra features. These include search areas, themes, demo accounts, renameable currencies, teams, an image uploader, an avatar maker and a reworked installer. That way game owners can pick the one that fits them. [How it works §6](../docs/how-it-works.md#6-what-v25-changed-compared-with-mit-v2) has the comparison.

## Contributing

Issues and pull requests are welcome. Please report security problems privately ([SECURITY.md](SECURITY.md)).

Some older files still carry "MCCodes Customer License" headers (CSS, JS and `class/bbcode_engine.php`). The same headers appear in the official MIT v2 release. They have been left untouched for now and flagged for cleanup.
