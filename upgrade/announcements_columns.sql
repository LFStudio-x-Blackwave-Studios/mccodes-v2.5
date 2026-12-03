-- MCCodes v2.5: columns announcements.php writes and shows (poster, header name)
ALTER TABLE `announcements` ADD `poster` varchar(255) NOT NULL DEFAULT '';
ALTER TABLE `announcements` ADD `legend` varchar(255) NOT NULL DEFAULT '';
