-- MCCodes v2.5: a starter search area, so an administrator can see how the search map works
-- without building one from scratch.
--
-- Run from the staff upgrader (sql name: starter_search_area). It is safe to run again: the area
-- is only added if it is not there, and the outcomes are only added when that area has none.
--
-- The map picture is images/sareas/starter.jpg. It is part of the repository, so copy the game
-- files over your install and the picture comes with them. If you moved the game into a
-- subfolder the path still works, the picture is found relative to the game.
--
-- What it shows:
--   * an area at level 1, so every player can open it
--   * one good outcome that gives money
--   * one neutral outcome, which is only text
--   * one bad outcome that puts the player in jail
--   * the SQL each outcome runs, written the way the staff form expects
--
-- Change it however you like. The area list is under Staff panel, Search area setup, and the
-- outcomes are under Search area outcomes. Delete it from the area list when you do not want it.

INSERT INTO `s_areas` (`url`, `display`, `level`, `display_name`, `description`, `Locked`)
SELECT 'starter', 'images/sareas/starter.jpg', 1, 'The Old Town',
  'A starter area, so you can see how searching works. Edit it or delete it once you have your own.',
  'Unlocked'
FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM `s_areas` WHERE `url` = 'starter');

-- Each outcome is only added when that exact outcome is not already there, so running this again
-- does not put a second set on top of outcomes an administrator has since edited.
INSERT INTO `s_outcomes` (`area`, `chance`, `type`, `outcome`, `sqlsyntax`)
SELECT 'starter', 1000, 'good',
  'You find a wallet full of notes and hand it in. The owner thanks you.',
  'UPDATE users SET money = money + 500 WHERE userid = :myid: LIMIT 1'
FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM `s_outcomes` WHERE `area` = 'starter' AND `outcome` = 'You find a wallet full of notes and hand it in. The owner thanks you.');

INSERT INTO `s_outcomes` (`area`, `chance`, `type`, `outcome`, `sqlsyntax`)
SELECT 'starter', 1000, 'neutral',
  'You search the old town but find nothing but cobwebs and a cat looking at you like it owes you money.',
  ''
FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM `s_outcomes` WHERE `area` = 'starter' AND `outcome` = 'You search the old town but find nothing but cobwebs and a cat looking at you like it owes you money.');

-- The chance is how often an outcome can happen: the search draws a number from 1 to 1000 and
-- only outcomes whose chance is at least that number are in the running. A higher chance comes up
-- more often. The bad one is at 500 so it turns up about one search in six.
INSERT INTO `s_outcomes` (`area`, `chance`, `type`, `outcome`, `sqlsyntax`)
SELECT 'starter', 500, 'bad',
  'A man you do not know stops you and asks for a donation. He does not ask nicely.',
  'UPDATE users SET jail = 30, jail_reason = ''You were asked for a donation and said no.'' WHERE userid = :myid: LIMIT 1'
FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM `s_outcomes` WHERE `area` = 'starter' AND `outcome` = 'A man you do not know stops you and asks for a donation. He does not ask nicely.');
