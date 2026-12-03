# Security fixes: staff tools, search areas and themes

These notes cover the staff tools, the search areas and the theme creator. The regression checks are in `dev/verify_sec_staff.py`, which `dev/run_all.sh` runs before the crawl. The functional fixes (K25, K26, K27, K32, K33) are now plain PASS steps in `dev/verify_social.py` and `dev/verify_staff.py`.

## H1 Image managers (testviewer.php, sareauploader.php)

Any staff role could list, upload, delete and rename files in any folder the request named, and that could be turned into code running on the server. Both pages now open for the administrator role only, and every action needs the page's CSRF token. `sareauploader.php` works on `images/sareas/` and nothing else. `testviewer.php` works on `images/` and its subfolders, and the folder is picked from a list the server builds from what is on disk, so a typed path is never used. Uploads, deletes and renames only touch image files (jpg, jpeg, png, gif, webp), uploads must really be images, and a rename keeps the file's extension and folder. The two transparent grid images in `images/sareas/` can't be deleted or renamed from the page. The renamer in `testviewer.php` now lists the chosen folder rather than walking every subfolder, and we dropped the script tags that pointed at third-party home pages.

## H2 Search admin pages and the upgrader

The search admin pages and `upgrader.php` only checked that the user was some kind of staff, had no CSRF tokens, and the upgrader would run any `.sql` file a path could reach. We kept the creator's feature where staff write the SQL for a search outcome. Every search admin page (`addsareas`, `addsoutcomes`, `editsearching`, `editsearches`, `searcharealist`, `searchoutcomelist`, `createsearchareas`, `outcomehelp`) and `upgrader.php` is now for the administrator role only, and every form that saves something carries a CSRF token. Ids, levels and chances are cast to numbers, and staff text is escaped when it goes back into a form or a list. The upgrader offers the `.sql` files in `upgrade/` in a drop-down and refuses any name that isn't one of them exactly. When an outcome's SQL fails, `searching.php` writes the error to the PHP error log and the player sees a short generic message without the query.

## H3 and K25 Free search outcomes (searching.php)

Opening an area's map (x=0, y=0) rolled and applied an outcome without using a search, and two requests at once could both spend the same last search. Opening the map now only shows the map. A search needs a square from 1 to 10. The page spends the search first with one conditional update and only rolls an outcome if that update changed a row. It also refuses an area with no outcomes before spending anything, because the roll would never finish there. Energy is still checked and not spent, as the creator wrote it; we left that alone.

## M1 Theme creator (staff_themecreator.php)

Theme fields went into SQL unescaped, folder and CSS names could point outside `themes/`, an edit could rename any file, the edit form had no level check, and nothing had a CSRF token. All theme actions now need the administrator role and a CSRF token. Folder and CSS names may only use letters, numbers, `-` and `_`, the title is escaped, and theme ids are cast. When a theme's folder is renamed, the old name comes from the theme's own row and the new one must pass the same name check, so a rename stays inside `themes/`. The creator refuses a folder name that is already in use.

## K26 Theme creator in strict SQL mode

The insert gave `ThemeID` the value `''`, which strict mode refuses. The insert now leaves `ThemeID` out and lets AUTO_INCREMENT fill it.

## K27 New themes broke every page

A theme made by the creator had no `logo.php`, `logos.txt` or `backdrop.txt`, and `header.php` includes `logo.php` on every page. The creator now copies those three files from `themes/Default`, along with the Default logo and layout images they point at. The game loads `themes/<name>/<name>.css`, so the creator also asks for the CSS name to match the folder name (an empty CSS name takes the folder name).

## M2 staff.php

Basic settings, announcements and the staff notepad had lost the CSRF protection v2 had, the cron log viewer ran any `.log` file it could reach as PHP and echoed the request back, and the admin checks used `user_level`. All three forms carry tokens again. The log viewer only accepts the four cron log names and shows the file as escaped text. Basic settings values are escaped in the form. The admin checks use `check_access('administrator')`. Fire Cron is unchanged and still has no token; that falls under M11.

## L1 announcements.php

Deleting worked by a GET link, the admin branch trusted `user_level`, and the poster's name went into SQL unescaped. The admin branch now uses the administrator role, deletes are POST only with a CSRF token (each row's Delete link is now a button in the same form), the add form carries the token too, and the values in its inserts are escaped. Poster and legend are escaped when shown.

## L3 staff_logs.php (cron failures)

The id in the "mark as handled" update went into SQL unescaped. It is cast to a number now. The `staff_polls.php` half of L3 belongs to another group.

## L4 staff_users.php (guild fields)

`guild` and `guild_points` went into the edit-user update unescaped. In `edit_user_sub()` the guild name is stripped of tags, cut to the column's 20 characters and escaped, and the points are cast to a number.

## K3 staff_fileviewer.php

The page listed every script in the game folder to any staff role. It is now for the administrator role only.

## M11 (staff part) staff_roles.php

Granting or revoking a staff role had no CSRF token, so a forged request could grant the administrator role. Both forms now carry a token and both actions check it. Adding, editing and removing roles still have no token.

## K32 Forum bans never expired

Nothing lowered `users.forumban`. The daily tick in `CronOneDay::updateDailyTicks()` now counts it down by the days that passed, never below 0, next to `mailban`.

## K33 Staff mail ban fatal

`staff_punit.php` passed a stray `false` to `check_access()`, which throws a TypeError under strict types. We removed the extra argument, so the call now matches the fed jail and forum ban handlers.

## K35 Outcome chance help text

The form said a chance of 1000 was the hardest to find, but the code works the other way. Each search draws a number from 1 to 1000 and only outcomes with a chance at least that high can happen, so a higher chance comes up more often. We kept the odds for existing games and rewrote the help text and labels in `addsoutcomes.php` and `editsearches.php` to say this.
