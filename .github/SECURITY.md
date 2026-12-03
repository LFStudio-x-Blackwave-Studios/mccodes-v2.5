# Security

**Don't run MCCodes v2.5 on a public server yet.**

A code review of v2.5 (December 2026) found several serious issues. Some are reachable by any logged-in player, and some by anyone. Details have been shared privately with the maintainer, so fixes can land before the details are public. We'll publish the full write-up when fixes are released.

If you already run a 2.5 game:

- Delete `info.php` and `master.php` from your web root.
- Delete `testsite.zip` from your web root if you uploaded it.
- Delete the folder the installer moved itself into once setup has finished.
- Keep an eye on this repository for fixes.

## Reporting a vulnerability

Please use GitHub's private vulnerability reporting (**Security → Report a vulnerability** on this repository). Please don't open a public issue.
