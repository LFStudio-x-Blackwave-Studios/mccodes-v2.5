-- Upgrade for existing games: log-in throttling and the demo account limit.
-- Run once from the staff upgrader (sql name: login_attempts).
-- Fresh installs already have all of this in sql/mccodes.sql.
--
-- login_attempts holds failed log-ins for authenticate.php. Until this table
-- exists, log-ins work as before, without the throttle.
-- login_max_ip / login_max_account: failed log-ins allowed per 15 minutes
-- from one address / for one login name.
-- demo_ip_limit: demo accounts allowed per address per day (dummy_account.php).

CREATE TABLE `login_attempts` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `ip` varchar(45) NOT NULL DEFAULT '',
  `login_name` varchar(255) NOT NULL DEFAULT '',
  `attempt_time` int(11) NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  KEY `ip_time` (`ip`, `attempt_time`),
  KEY `login_time` (`login_name`(191), `attempt_time`)
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT INTO `settings` (`conf_name`, `conf_value`, `data_type`) VALUES
('login_max_ip', '30', 'int'),
('login_max_account', '10', 'int'),
('demo_ip_limit', '3', 'int');
