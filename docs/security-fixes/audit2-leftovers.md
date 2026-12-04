# Second audit: loose ends

While fixing the second audit's findings, the three fix groups noticed a few more problems in code they were not assigned. We fixed them once the groups' work was merged. None of them has an audit id. The checks are in `dev/verify_sec2_leftovers.py`, which `dev/run_all.sh` runs with the other second-audit checks. Each check failed on the code without its fix.

The first five are shared with [MCCodes v2](https://github.com/LFStudio-x-Blackwave-Studios/mccodes-v2) and went into both games the same way. The rest are in this game only.

## Cron failure log

The staff page that lists failed cron runs printed each failure's cron name, method and message as HTML. A message can hold text from outside the game, such as a database error, so the page now escapes all three like the other log pages.

## Absolute links and the Host header

The referral link on the explore page, the gang forum link and the PayPal return and notify addresses were built from the Host header of the request. A visitor chooses that header, so they could make the game print links to another site. These links now come from a new `site_url` setting. The installer fills it in with the address the game was installed at, and Basic Settings can change it. It only accepts a plain `http://` or `https://` address. While it is empty the game uses the server's own name, which on many hosts still follows the Host header, so set it.

The PayPal notification handlers used to compare the pack's host with the Host header of the notification. They now compare it with the same site address.

Existing games run `site_url` once from Staff panel, Install/Upgrade SQLS, and then set the address in Basic Settings.

## First turn of a fight

The first turn of a fight took half the energy bar without a condition, so first turns sent at the same moment could all pay and push energy below zero. The update now only takes the energy while the player still has half a bar, and the fight starts only if it did.

## Forum signature box

The signature text box in Preferences printed the stored signature as it was. It is now escaped, so the box always shows the signature as text.

## Side panel picture

The side panel printed the player's picture file name and username inside the image's attributes without escaping them. Both are escaped now. Usernames are stored already encoded, so they are not encoded a second time.

## Bugs fixed on the way

These are plain bugs rather than security holes. They are K41 to K44 in [known-issues](../known-issues.md).

- Basic Settings showed the money and crystals words but never saved them, because they were missing from the list of settings the form may change. They save now, encoded the way the installer stores them.
- Deleting from a player's inventory in the staff panel checked a `manage_user_inventory` permission that doesn't exist, so nobody could do it. It now checks `manage_users`, as v2 does since its K27, and an item of an administrator still needs an administrator.
- Staff Edit crime refused a crime that pays 0 crystals, 0 jail time or 0 XP, because it used `empty()`. This is v2's K31, fixed the same way.
- The lucky boxes page said you can open 5 a day, but the limit in the code is 15. The text now says 15.
