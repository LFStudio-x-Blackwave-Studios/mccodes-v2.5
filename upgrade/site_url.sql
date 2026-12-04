-- MCCodes v2.5: the game's own address for absolute links (referral link, gang forum link, PayPal return and notify addresses).
-- Run from the staff upgrader (sql name: site_url), then set it in Basic Settings straight away, e.g. https://example.com or https://example.com/game.
-- While it is empty the game uses the server's own name, which on many hosts still follows the visitor's Host header.
-- Running it again, or on a game installed with the row already there, changes nothing.
INSERT INTO `settings` (`conf_name`, `conf_value`, `data_type`) SELECT 'site_url', '', 'string' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `settings` WHERE `conf_name` = 'site_url');
