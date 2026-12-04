-- MCCodes v2.5: header holding the visitor's real address behind a proxy (empty = use the connection address).
-- Run from the staff upgrader (sql name: client_ip_header). Set it in Basic Settings.
-- Running it again, or on a game installed with the row already there, changes nothing.
INSERT INTO `settings` (`conf_name`, `conf_value`, `data_type`) SELECT 'client_ip_header', '', 'string' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `settings` WHERE `conf_name` = 'client_ip_header');
