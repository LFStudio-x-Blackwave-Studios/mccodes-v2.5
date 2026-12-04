-- MCCodes v2.5: staff roles left behind by players deleted before the fix (deleting a player now removes them).
-- Run once from the staff upgrader (sql name: orphan_staff_roles). Safe to run again.
DELETE FROM `users_roles` WHERE `userid` NOT IN (SELECT `userid` FROM `users`);
