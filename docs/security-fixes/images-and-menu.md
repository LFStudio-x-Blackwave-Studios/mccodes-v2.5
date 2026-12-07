# Security fixes: image uploaders, staff image viewers and the staff menu

These notes cover the player attack-image uploader, the four staff image managers and the staff menu. The regression checks are in `dev/verify_sec_images_smenu.py`, which `dev/run_all.sh` runs with the other security scripts.

Nothing here was in either private security review. We found these ourselves while hardening the v2.5 image tools, because the staff image managers had only been partly covered by the first review and the player uploader had not been looked at at all.

## The player attack-image uploader (attackimageuploader.php)

- A folder over its quota limit was emptied with a shell `rm -rf` built from the request. The quota is now checked in PHP, counting only real files and refusing the upload, so an over-quota folder keeps what it has and the player's existing image is untouched.
- The user id was read out of the mysqli result with a reflection trick. It is cast to an integer at the point of use and the query values go through the database class's own escaping.
- The log entries and the event payload were escaped twice, and the player name, guild and file names went into the page unescaped. The escaping is right once now and the output is escaped for the browser.
- Folders are created with mode 0755, file names that start with a dot or contain `..` are refused, and the file is checked with `is_uploaded_file()`, `is_writable()` and `move_uploaded_file()` before the player's row is changed.
- A request with no file at all used to clear the player's image. It now leaves the image alone, and only an explicitly empty file input resets it.
- The jail log said 5 minutes where the game jails for 300. It says 300 minutes now.

## The staff image managers (testviewer.php, avatarviewer.php, userdisplayviewer.php, themeviewer.php)

The four pages were near-copies of each other, about 244 lines each, and each had its own copy of the same mistakes.

- The logic now lives in one place, `lib/image_viewer.php`, and each page passes its own root folder and its own CSRF token id.
- A missing folder used to throw an uncaught exception. It is now an empty list.
- Uploads are checked properly: the file must really have been uploaded, the size comes from the file on disk and not from the request, the type comes from `finfo` and has to match the extension, and the image has to parse with `getimagesize()`.
- New names are made with `random_bytes()` rather than `rand()`.
- Listing, renaming and deleting refuse to follow symlinks, and a path that leaves the root folder is refused.
- Output is escaped consistently as UTF-8 with quotes handled, and the malformed markup in the pages is fixed.

## The staff menu (smenu.php)

- The names of staff who were online were printed without escaping, so a staff name with a quote in it could put markup on the page.
- The menu did not link the three new viewers, so they were only reachable by typing the address. There are now administrator-only links to all four, and the script checks that every one of the 33 pages it links to actually exists.
- The page had an invalid `<html>` wrapper, CSS comment markers, hard-coded red text, broken tags and a button wrapped around a link. The markup is valid now.
- Two role checks and a duplicate Edit User link are gone.

## Checks

`dev/verify_sec_images_smenu.py` has 13 steps: the four viewers need the administrator role, each viewer's token is scoped to that viewer and cannot be replayed against another, uploads, renames and deletes work on all four, fake images and MIME and extension mismatches and traversal and dotfiles and oversized files are refused, symlinks are excluded from listings and refused on delete and rename, a missing root folder does not throw, the uploader runs no shell command and uses no reflection, the quota refuses an overflow without deleting anything, bad file names and oversized uploads are refused, a missing `$_FILES` keeps the player's image while an explicitly empty one resets it, the move happens before the database row changes, the escaping and the jail log are right, and the staff menu escapes names, links all four viewers to administrators and outputs valid markup.
