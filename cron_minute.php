<?php
declare(strict_types=1);

require_once __DIR__ . '/config.php';

global $_CONFIG;

// Safely verify the cron secret code without triggering Undefined Array Key warnings
$config_code = $_CONFIG['code'] ?? '';
$provided_code = $_GET['code'] ?? ($argv[1] ?? '');

if ($config_code === '' || $provided_code !== $config_code) {
    exit;
}

if (!defined('MONO_ON')) {
    define('MONO_ON', 1);
}

$driver = $_CONFIG['driver'] ?? 'mysqli';
require_once __DIR__ . "/class/class_db_mysqli.php";

$db = new database();
$db->configure(
    $_CONFIG['hostname'] ?? 'localhost',
    $_CONFIG['username'] ?? '',
    $_CONFIG['password'] ?? '',
    $_CONFIG['database'] ?? '',
    $_CONFIG['persistent'] ?? 0
);
$db->connect();
$c = $db->connection_id;

// Safely decrement timers without allowing negative values
$db->query("UPDATE `users` SET `hospital` = GREATEST(`hospital` - 1, 0) WHERE `hospital` > 0");
$db->query("UPDATE `users` SET `jail` = GREATEST(`jail` - 1, 0) WHERE `jail` > 0");

// Use COUNT(*) instead of SELECT * for speed and memory efficiency
$hc_res = $db->query("SELECT COUNT(*) AS `cnt` FROM `users` WHERE `hospital` > 0");
$hc_row = $db->fetch_row($hc_res);
$hc = (int) ($hc_row['cnt'] ?? 0);

$jc_res = $db->query("SELECT COUNT(*) AS `cnt` FROM `users` WHERE `jail` > 0");
$jc_row = $db->fetch_row($jc_res);
$jc = (int) ($jc_row['cnt'] ?? 0);

$db->query("UPDATE `settings` SET `conf_value` = '{$hc}' WHERE `conf_name` = 'hospital_count'");
$db->query("UPDATE `settings` SET `conf_value` = '{$jc}' WHERE `conf_name` = 'jail_count'");

// Note: $a was undefined in the original script, which causes a fatal TypeError in PHP 8+
if (isset($a) && $a) {
    while ($rr = $db->fetch_row($a)) {
        $userid = (int) ($rr['userid'] ?? 0);
        $petname = $db->escape((string) ($rr['petname'] ?? ''));
        $pounddays = (int) ($rr['pounddays'] ?? 0);

        $msg = $db->escape(
            "<span style='color:red;'>Your pet {$petname} has been in the pound for {$pounddays} days! " .
            "It will be put down when this counter says 5 days. CLICK <a href='petpound.php'>here</a>!</span>"
        );

        // Omit auto-increment ID instead of inserting '' (which fails in strict MySQL 8 / PHP 8 setups)
        $db->query(
            "INSERT INTO `events` (`evUSER`, `evTIME`, `evREAD`, `evTEXT`) 
             VALUES ({$userid}, UNIX_TIMESTAMP(), 0, '{$msg}')"
        );
        $db->query("UPDATE `users` SET `new_events` = `new_events` + 1 WHERE `userid` = {$userid}");
        $db->query("UPDATE `userpets` SET `pound` = 7200, `poundreason` = 'Owner neglect' WHERE `petloyalty` = 0 AND `pound` = 7201");
    }
}
echo "<br><br><br><center><h2>1 Minute cron ran successfully</h2></center>";
