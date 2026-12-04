-- MCCodes v2.5: the game's own address for absolute links (referral link, gang forum link, PayPal return and notify addresses).
-- Run once from the staff upgrader (sql name: site_url), then set it in Basic Settings, e.g. https://example.com or https://example.com/game.
-- While it is empty the game uses the server's own name, which on many hosts still follows the visitor's Host header.
INSERT INTO `settings` (`conf_name`, `conf_value`, `data_type`) VALUES ('site_url', '', 'string');
