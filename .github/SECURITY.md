# Security

A code review of MCCodes v2.5 in December 2026 found 27 security issues. Some could be reached by any logged-in player, and a few by anyone. All of them are fixed in this repository. The full review stays private for now, and the creator gets it first. [docs/security-fixes/](../docs/security-fixes/) says what changed in each area, without exploit steps.

If you run a game on the original v2.5 zip, update it:

1. Back up your database and game folder.
2. Copy this repository's game files over yours, keeping your `config.php`.
3. Delete `info.php`, `master.php` and `testsite.zip` from your web root if they're there.
4. Run the four upgrade files from the staff panel, as listed in [docs/security-fixes/README.md](../docs/security-fixes/README.md).
5. Delete the folder the installer moved itself into.
6. Behind Cloudflare or another proxy, set "Visitor IP header" in Basic Settings (see the upgrade notes).
7. Turn PHP's `display_errors` off on a live server. On nginx, add the deny rules from [docs/security-fixes/gameplay.md](../docs/security-fixes/gameplay.md).

## Reporting a vulnerability

Please use GitHub's private vulnerability reporting (**Security → Report a vulnerability** on this repository). Please don't open a public issue.
