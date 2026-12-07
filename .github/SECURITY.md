# Security

A code review of MCCodes v2.5 in December 2026 found 27 security issues. Some could be reached by any logged-in player, and a few by anyone. All of them are fixed in this repository. The full review stays private for now; the creator has it. [docs/security-fixes/](../docs/security-fixes/) says what changed in each area, without exploit steps.

On 4 December 2026 a second private audit looked at v2.5 and MCCodes v2 again, and two independent reviews then checked our fixes. All 20 of its v2.5 findings are fixed here, along with the v2 findings whose code this game shares, what the reviews found, and a few smaller problems we found while fixing them. That audit also stays private for now.

If you run a game on the original v2.5 zip, update it:

1. Back up your database and game folder.
2. Copy this repository's game files over yours, keeping your `config.php`.
3. Delete `info.php`, `master.php` and `testsite.zip` from your web root if they're there.
4. Run the six upgrade files from the staff panel, as listed in [docs/security-fixes/README.md](../docs/security-fixes/README.md).
5. Delete the folder the installer moved itself into.
6. Set "Site address" in Basic Settings to the address players use, such as `https://example.com`.
7. Behind Cloudflare or another proxy, set "Visitor IP header" in Basic Settings (see the upgrade notes).
8. Turn PHP's `display_errors` off on a live server. On nginx, add the deny rules from [docs/security-fixes/gameplay.md](../docs/security-fixes/gameplay.md).

There is one more upgrade file, `starter_search_area`, which is optional and not a security fix. It adds a sample search area so you can see how searching works. See [docs/security-fixes/README.md](../docs/security-fixes/README.md).

## Reporting a vulnerability

Please use GitHub's private vulnerability reporting (**Security → Report a vulnerability** on this repository). Please don't open a public issue.
