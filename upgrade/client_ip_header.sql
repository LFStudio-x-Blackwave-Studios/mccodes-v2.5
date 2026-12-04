-- MCCodes v2.5: header holding the visitor's real address behind a proxy (empty = use the connection address).
-- Run once from the staff upgrader (sql name: client_ip_header). Set it in Basic Settings.
INSERT INTO `settings` (`conf_name`, `conf_value`, `data_type`) VALUES ('client_ip_header', '', 'string');
