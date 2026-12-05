-- Upgrade for existing games: log-in throttling and the demo account limit.
-- Safe to run more than once. Run it from the staff upgrader (sql name: login_attempts).
-- Fresh installs already have all of this in sql/mccodes.sql.
--
-- login_attempts holds failed log-ins for authenticate.php. Until this table
-- exists, log-ins work as before, without the throttle.
-- login_max_ip / login_max_account: failed log-ins allowed per 15 minutes
-- from one address / for one login name.
-- demo_ip_limit: demo accounts allowed per address per day (dummy_account.php).

CREATE TABLE IF NOT EXISTS `login_attempts` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `ip` varchar(45) NOT NULL DEFAULT '',
  `login_name` varchar(255) NOT NULL DEFAULT '',
  `attempt_time` int(11) NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  KEY `ip_time` (`ip`, `attempt_time`),
  KEY `login_time` (`login_name`(191), `attempt_time`)
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT INTO `settings` (`conf_name`, `conf_value`, `data_type`) SELECT 'login_max_ip', '30', 'int' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `settings` WHERE `conf_name` = 'login_max_ip');
INSERT INTO `settings` (`conf_name`, `conf_value`, `data_type`) SELECT 'login_max_account', '10', 'int' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `settings` WHERE `conf_name` = 'login_max_account');
INSERT INTO `settings` (`conf_name`, `conf_value`, `data_type`) SELECT 'demo_ip_limit', '3', 'int' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `settings` WHERE `conf_name` = 'demo_ip_limit');
