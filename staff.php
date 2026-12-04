<?php
declare(strict_types=1);

include "sglobals.php";
if (!isset($_GET['action'])) {
    $_GET['action'] = 'index';
}

function view_file(): void
{
    global $db, $h, $set;

if (!check_access('administrator')) {
        echo 'You cannot access this area.
    <br />&gt; <a href="index.php">Go Home</a>';
        $h->endpage();
        exit;
    }
	
	

// Only the four logs the installer's crontab lines write, shown as text (never included as PHP)
$logs = ['cron-minute-1', 'cron-minute-5', 'cron-hour-1', 'cron-day-1'];
$view = is_string($_POST['view'] ?? null) ? $_POST['view'] : '';
if (!in_array($view, $logs, true)) {
    echo "That is not one of the cron logs.<br /><br /><button><a href='staff.php?action=cron_view'>Check Another Cron</a></button>";
    return;
}
$file = __DIR__ . '/crons/logs/' . $view . '.log';
echo"<fieldset><legend> Your Cron Run For <font color=blue>{$view}</font></legend>";	
echo is_readable($file) ? nl2br(htmlspecialchars((string)file_get_contents($file), ENT_QUOTES, 'UTF-8')) : 'No log has been written for this cron yet.';
echo "<br><br><br>{$view}<font color=green> !Success</font></fieldset><br><br><button><a href='staff.php'></a> Back To Staff Page</button> OR <button><a href='staff.php?action=cron_view'>Check Another Cron</a></button><br><br><br>";
	
}




function view_cron_runs(): void
{
    global $db, $h, $set;

if (!check_access('administrator')) {
        echo 'You cannot access this area.
    <br />&gt; <a href="index.php">Go Home</a>';
        $h->endpage();
        exit;
    }
	
	
//

echo '<fieldset>
    <legend><h3>View Current Running Crons</h3></legend>

    <form action="staff.php?action=cron_view_accept" method="post">
       View Which Running Cron:
    		<select name="view" type="dropdown">
    			<option>cron-minute-1</option>
				<option>cron-minute-5</option>
				<option>cron-hour-1</option>
				<option>cron-day-1</option>


    		</select>
			
            
        </select><br><br>
        <button type="submit" name="submit">
            View CronJob
        </button>
    </form></fieldset>';
    
	
}
function manually_fire_cron(): void
{
    global $db, $h, $set;
    if (!check_access('administrator')) {
        echo 'You cannot access this area.
    <br />&gt; <a href="index.php">Go Home</a>';
        $h->endpage();
        exit;
    }
	// Timestamp mode already runs every tick on page loads, so firing one by hand would run it twice.
	if ((int)($set['use_timestamps_over_crons'] ?? 0) > 0){
		
		echo "<fieldset><legend><h3><center><font color=red>!ERROR Timestamps are running the crons</h3></legend></font><br>The game already runs its crons on page loads, so firing one here would run it twice. If you wish to fire crons by hand, turn Time Stamps off from Basic Settings</font></fieldset><br><br>
		<button><a href='staff.php'>Go Back To Staff Page</a></center>";
		$h->endpage();
		exit();
		
	}
    $get_crons = $db->query(
        'SELECT id, name FROM cron_times ORDER BY name',
    );
    $crons = [];
    while ($row = $db->fetch_row($get_crons)) {
        $crons[] = $row['name'];
    }
    $_POST['cron'] = array_key_exists('cron', $_POST) && in_array($_POST['cron'], $crons) ? strtolower($_POST['cron']) : null;
    if (array_key_exists('submit', $_POST)) {
        staff_csrf_stdverify('staff_firecron', 'staff.php?action=fire-cron');
        if (empty($_POST['cron'])) {
            echo 'Invalid cron name given';
            $h->endpage();
            exit;
        }
        // An administrator is firing it, so skip the crontab secret-code check (as cronless mode does)
        if (!defined('CRON_OVERRIDE')) {
            define('CRON_OVERRIDE', true);
        }
        require_once __DIR__.'/crons/CronHandler.php';
        (CronHandler::getInstance($db))->run($_POST['cron'], 1);
        stafflog_add('Manually fired cron: '.$_POST['cron']);
        echo $_POST['cron'].' cron fired.';
    }
    echo '
    <h3>Manually Fire Cron</h3>
    There is no confirmation. Be certain you have selected the correct cron before submitting the form.<br>
    <form action="staff.php?action=fire-cron" method="post">'.request_csrf_html('staff_firecron').'
        <label for="cron">Select Cron</label>
        <select name="cron" id="cron">
            <option value="0" disabled selected>-- SELECT --</option>
            ';
            foreach ($crons as $cron) {
                echo '<option value="'.$cron.'"'.($cron === $_POST['cron'] ? ' selected' : '').'>'.$cron.'</option>';
            }
    echo '
        </select><br>
        <button type="submit" name="submit">
            Fire!
        </button>
    </form>';
}

// Safely route the action using PHP 8's match expression
$action = is_string($_GET['action'] ?? null) ? $_GET['action'] : '';

match ($action) {
    'basicset' => basicsettings(),
    'announce' => announcements(),
    'fire-cron' => manually_fire_cron(),
	'cron_view' => view_cron_runs(),
	'cron_view_accept' => view_file(),
    default    => index(),
};

function basicsettings(): void
{
    global $db, $ir, $c, $h, $userid, $set;

    if (!check_access('administrator')) {
        die("403");
    }

    if (isset($_POST['submit'])) {
        staff_csrf_stdverify('staff_basicset', 'staff.php?action=basicset');
        unset($_POST['submit'], $_POST['verf']);

        // Whitelist allowed setting keys so arbitrary POST fields cannot be injected
        $allowed_keys = [
            'game_name', 'game_owner', 'game_description', 'paypal',
            'validate_on', 'validate_period', 'regcap_on', 'sendcrys_on',
            'sendbank_on', 'use_timestamps_over_crons', 'ct_refillprice', 'ct_iqpercrys', 'ct_moneypercrys',
            'willp_item','game_register','game_demo','currsymb','currcode','famchoice','fam1','fam2','fam3','fam4',
            'client_ip_header', 'money', 'crystals', 'site_url'
        ];

        // The site address is used for absolute links, so it is saved only as a plain http(s) address (or empty)
        if (isset($_POST['site_url']) && is_string($_POST['site_url'])) {
            $site_url = parse_site_url($_POST['site_url']);
            $_POST['site_url'] = $site_url !== null ? $site_url[0] . '://' . $site_url[1] : '';
        }
        // The currency words are printed as they are all over the game, so they are stored encoded, as the installer does
        foreach (['money', 'crystals'] as $word) {
            if (isset($_POST[$word]) && is_string($_POST[$word])) {
                $_POST[$word] = htmlentities(html_entity_decode($_POST[$word], ENT_QUOTES, 'ISO-8859-1'), ENT_QUOTES, 'ISO-8859-1');
            }
        }

        // On/off settings are stored as 0 or 1 only
        foreach (['validate_on', 'regcap_on', 'sendcrys_on', 'sendbank_on', 'use_timestamps_over_crons'] as $onoff) {
            if (isset($_POST[$onoff])) {
                $_POST[$onoff] = ($_POST[$onoff] === '1') ? '1' : '0';
            }
        }
        foreach ($_POST as $k => $v) {
            if (in_array($k, $allowed_keys, true) && (is_string($v) || is_numeric($v))) {
                $safe_k = $db->escape((string) $k);
                $safe_v = $db->escape((string) $v);
                $db->query("UPDATE `settings` SET `conf_value` = '{$safe_v}' WHERE `conf_name` = '{$safe_k}'");
            }
        }

        echo "<fieldset class='fiel_dset1'>
<legend>Settings Updated</legend>
        <button><a href='staff.php?action=basicset'>Back To Settings</a></button> OR <button><a href='index.php'>Back To Game</a></button></fieldset>";
        stafflog_add("Updated the basic game settings");
    } else {
        // Escape existing values safely for HTML output
		$game_register = htmlspecialchars((string) ($set['game_register'] ?? ''), ENT_QUOTES, 'UTF-8');
        $game_demo = htmlspecialchars((string) ($set['game_demo'] ?? ''), ENT_QUOTES, 'UTF-8');
		$currsymb = htmlspecialchars((string) ($set['currsymb'] ?? ''), ENT_QUOTES, 'UTF-8');
		$client_ip_header = htmlspecialchars((string) ($set['client_ip_header'] ?? ''), ENT_QUOTES, 'UTF-8');
		$site_url = htmlspecialchars((string) ($set['site_url'] ?? ''), ENT_QUOTES, 'UTF-8');
		$currcode = htmlspecialchars((string) ($set['currcode'] ?? ''), ENT_QUOTES, 'UTF-8');
		$famchoice = htmlspecialchars((string) ($set['famchoice'] ?? ''), ENT_QUOTES, 'UTF-8');
		$fam1 = htmlspecialchars((string) ($set['fam1'] ?? ''), ENT_QUOTES, 'UTF-8');
		$fam2 = htmlspecialchars((string) ($set['fam2'] ?? ''), ENT_QUOTES, 'UTF-8');
		$fam3 = htmlspecialchars((string) ($set['fam3'] ?? ''), ENT_QUOTES, 'UTF-8');
		$fam4 = htmlspecialchars((string) ($set['fam4'] ?? ''), ENT_QUOTES, 'UTF-8');
		
		
        $game_name        = htmlspecialchars((string) ($set['game_name'] ?? ''), ENT_QUOTES, 'UTF-8');
        $game_owner       = htmlspecialchars((string) ($set['game_owner'] ?? ''), ENT_QUOTES, 'UTF-8');
        $game_description = htmlspecialchars((string) ($set['game_description'] ?? ''), ENT_QUOTES, 'UTF-8');
        $paypal           = htmlspecialchars((string) ($set['paypal'] ?? ''), ENT_QUOTES, 'UTF-8');
        $ct_refillprice   = htmlspecialchars((string) ($set['ct_refillprice'] ?? ''), ENT_QUOTES, 'UTF-8');
        $ct_iqpercrys     = htmlspecialchars((string) ($set['ct_iqpercrys'] ?? ''), ENT_QUOTES, 'UTF-8');
        $ct_moneypercrys  = htmlspecialchars((string) ($set['ct_moneypercrys'] ?? ''), ENT_QUOTES, 'UTF-8');
        $money_word       = htmlspecialchars((string) ($set['money'] ?? ''), ENT_QUOTES, 'UTF-8');
        $crystals_word    = htmlspecialchars((string) ($set['crystals'] ?? ''), ENT_QUOTES, 'UTF-8');

        echo "<fieldset><legend><h2>Basic Settings</h2></legend>
        <form action='staff.php?action=basicset' method='post'>
        " . request_csrf_html('staff_basicset') . "
        <input type='hidden' name='submit' value='1' />
        Game Name: <input type='text' name='game_name' value='{$game_name}' /><br />
        Game Owner: <input type='text' name='game_owner' value='{$game_owner}' /><br />
        Game Description:<br />
        <textarea rows='7' cols='50' name='game_description'>{$game_description}</textarea><br />
        Paypal Address: <input type='text' name='paypal' value='{$paypal}' /><br />
        Gym/Crimes Validation: <select name='validate_on'>";

        $yes_no = ["1" => "On", "0" => "Off"];
      

        foreach ($yes_no as $k => $v) {
            $selected = ((string) $k === (string) ($set['validate_on'] ?? '')) ? " selected='selected'" : "";
            echo "<option value='{$k}'{$selected}>{$v}</option>";
        }

        echo "</select><br />
        Validation Period: <select name='validate_period'>";

        $periods = [
            "5"     => "Every 5 Minutes",
            "15"    => "Every 15 Minutes",
            "60"    => "Every Hour",
            "login" => "Every Login"
        ];

        foreach ($periods as $k => $v) {
            $selected = ((string) $k === (string) ($set['validate_period'] ?? '')) ? " selected='selected'" : "";
            echo "<option value='{$k}'{$selected}>{$v}</option>";
        }

        echo "</select><br />
        Registration CAPTCHA: <select name='regcap_on'>";

        foreach ($yes_no as $k => $v) {
            $selected = ((string) $k === (string) ($set['regcap_on'] ?? '')) ? " selected='selected'" : "";
            echo "<option value='{$k}'{$selected}>{$v}</option>";
        }

        echo "</select><br />
        Send Crystals: <select name='sendcrys_on'>";

        foreach ($yes_no as $k => $v) {
            $selected = ((string) $k === (string) ($set['sendcrys_on'] ?? '')) ? " selected='selected'" : "";
            echo "<option value='{$k}'{$selected}>{$v}</option>";
        }
        

        echo "</select><br />
        Bank Transfers: <select name='sendbank_on'>";

        foreach ($yes_no as $k => $v) {
            $selected = ((string) $k === (string) ($set['sendbank_on'] ?? '')) ? " selected='selected'" : "";
            echo "<option value='{$k}'{$selected}>{$v}</option>";
        }
         /* sort the crons out */
      echo "</select><br />
        <br>Are CronJobs On or Off: <select name='use_timestamps_over_crons'>";

        foreach ($yes_no as $k => $v) {
            $selected = ((string) $k === (string) ($set['use_timestamps_over_crons'] ?? '')) ? " selected='selected'" : "";
            echo "<option value='{$k}'{$selected}>{$v}</option> ";
        }
     
     /* end the crons */

        echo "</select><small><i> If Off you are using Timestamps</i></small><br /><br>
        Energy Refill Price (crystals): <input type='text' name='ct_refillprice' value='{$ct_refillprice}' /><br />
        IQ per crystal: <input type='text' name='ct_iqpercrys' value='{$ct_iqpercrys}' /><br />
        {$money_word} per {$crystals_word}: <input type='text' name='ct_moneypercrys' value='{$ct_moneypercrys}' /><br />
		Allow Registration : {$game_register} <input type='text' name='game_register' value='{$game_register}' /><br />
		Allow Demo Acc : {$game_demo} <input type='text' name='game_demo' value='{$game_demo}' /><br />
		
		
		
		Change the word {$money_word} to: <input type='text' name='money' value='{$money_word}' /><br />
			 Change the word {$crystals_word} to: <input type='text' name='crystals' value='{$crystals_word}' /><br />
			 Change the symbol {$set['currsymb']} to: <input type='text' name='currsymb' value='{$currsymb}' /><br />
			 Change the Curency code {$currcode} to: <input type='text' name='currcode' value='{$currcode}' /><br />
			  Change Family Name {$famchoice} to: <input type='text' name='famchoice' value='{$famchoice}' /><br />
			 Change Guild 1 Name {$fam1} to: <input type='text' name='fam1' value='{$fam1}' /><br />
Change Guild 2 Name {$fam2} to: <input type='text' name='fam2' value='{$fam2}' /><br />
Change Guild 3 Name {$fam3} to: <input type='text' name='fam3' value='{$fam3}' /><br />
Change Guild 4 Name {$fam4} to: <input type='text' name='fam4' value='{$fam4}' /><br />
Visitor IP header (only behind a proxy such as Cloudflare, e.g. HTTP_CF_CONNECTING_IP; leave empty otherwise): <input type='text' name='client_ip_header' value='{$client_ip_header}' /><br />
Site address for links and PayPal (e.g. https://example.com or https://example.com/game; empty uses the server's own name): <input type='text' name='site_url' value='{$site_url}' /><br />
         <br />
        Will Potion Item: <select name='willp_item'>
        <option value='0'>None</option>";

        $item_q = $db->query("SELECT `itmid`, `itmname` FROM `items` ORDER BY `itmname` ASC");
        while ($item = $db->fetch_row($item_q)) {
            $itm_id   = (int) $item['itmid'];
            $itm_name = htmlspecialchars((string) $item['itmname'], ENT_QUOTES, 'UTF-8');
            $selected = ($itm_id === (int) ($set['willp_item'] ?? 0)) ? " selected='selected'" : "";
            echo "<option value='{$itm_id}'{$selected}>{$itm_name}</option>";
        }

        echo "</select><br /><br><br>
        <button><input type='submit' value='Update Settings' /></button></form><br><br></fieldset>";

    }
}

function announcements(): void
{
    global $db, $ir, $c, $h, $userid, $set;

    if (!check_access('administrator')) {
        die("403");
    }

    if (isset($_POST['text']) && is_string($_POST['text']) && trim($_POST['text']) !== '') {
        staff_csrf_stdverify('staff_announcement', 'staff.php?action=announce');
        $safe_text = $db->escape($_POST['text']);
        $db->query("INSERT INTO `announcements` (`a_text`, `a_time`) VALUES('{$safe_text}', UNIX_TIMESTAMP())");
        $db->query("UPDATE `users` SET `new_announcements` = `new_announcements` + 1");

        echo "Announcement added!<br />
        &gt; <a href='staff.php'>Back</a>";
        stafflog_add("Added a new announcement");
    } else {
        echo "Adding an announcement...<br />
        Please try to make sure the announcement is concise and covers everything you want it to.
        <form action='staff.php?action=announce' method='post'>
        " . request_csrf_html('staff_announcement') . "
        Announcement text:<br />
        <textarea name='text' rows='10' cols='60'></textarea><br />
        <input type='submit' value='Add Announcement' /></form>";
    }
}

function index(): void
{
    global $db, $ir, $c, $h, $userid, $set, $_CONFIG;

    $pv = phpversion();
    $mv = $db->fetch_single($db->query("SELECT VERSION()"));
    $dv = htmlspecialchars((string) ($_CONFIG['driver'] ?? 'Unknown'), ENT_QUOTES, 'UTF-8');

    if (check_access('administrator')) {
        $versionno = 20200;
        $version   = "2.0.2";

        echo "<h3>System Info</h3><hr />
        <table width='75%' cellspacing='1' class='table'>
        <tr>
            <th>PHP Version:</th>
            <td>{$pv}</td>
        </tr>
       
        </table><hr />
        <fieldset><legend><h3>Last 10 Staff Actions</h3></legend>
        <table width='100%' cellspacing='1' class='table'>
        <tr>
            <th>Staff</th>
            <th>Action</th>
            <th>Time</th>
            <th>IP</th>
        </tr>";

        $q = $db->query("SELECT s.*, u.username FROM `stafflog` AS s LEFT JOIN `users` AS u ON s.user = u.userid ORDER BY s.time DESC LIMIT 10");
        while ($r = $db->fetch_row($q)) {
            $username = htmlspecialchars((string) ($r['username'] ?? 'Deleted User'), ENT_QUOTES, 'UTF-8');
            $user_id  = (int) ($r['user'] ?? 0);
            $act      = htmlspecialchars((string) ($r['action'] ?? ''), ENT_QUOTES, 'UTF-8');
            $time     = date('F j Y g:i:s a', (int) ($r['time'] ?? 0));
            $ip       = htmlspecialchars((string) ($r['ip'] ?? ''), ENT_QUOTES, 'UTF-8');

            echo "<tr><td>{$username} [{$user_id}]</td> <td>{$act}</td> <td>{$time}</td> <td>{$ip}</td></tr>";
        }
        echo "</table><br><br></fieldset><br><fieldset><legend>
        <h3>Last 10 Image Violations</h3></legend>
        <table width='100%' cellspacing='1' class='table'>
        <tr>
            <th>user</th>
            <th>Message</th>
            <th>Time</th>
            <th>IP</th>
        </tr>";
		$q = $db->query("SELECT s.*, u.username FROM `imagelog` AS s LEFT JOIN `users` AS u ON s.user = u.userid ORDER BY s.time DESC LIMIT 10");
        while ($r = $db->fetch_row($q)) {
            $username = htmlspecialchars((string) ($r['username'] ?? 'Deleted User'), ENT_QUOTES, 'UTF-8');
            $user_id  = (int) ($r['user'] ?? 0);
            $act      = htmlspecialchars((string) ($r['action'] ?? ''), ENT_QUOTES, 'UTF-8');
            $time     = date('F j Y g:i:s a', (int) ($r['time'] ?? 0));
            $ip       = htmlspecialchars((string) ($r['ip'] ?? ''), ENT_QUOTES, 'UTF-8');

            echo "<tr><td>{$username} [{$user_id}]</td> <td>{$act}</td> <td>{$time}</td> <td>{$ip}</td></tr>";
        }
        echo "</table></fieldset>";
    }

    echo "<fieldset><legend><h3>Staff Notepad</h3></legend>";

    if (isset($_POST['pad']) && is_string($_POST['pad'])) {
        staff_csrf_stdverify('staff_notepad', 'staff.php');
        $safe_pad = $db->escape($_POST['pad']);
        $db->query("UPDATE `settings` SET `conf_value` = '{$safe_pad}' WHERE `conf_name` = 'staff_pad'");
        $set['staff_pad'] = $_POST['pad'];
        echo "<b>Staff Notepad Updated!</b><hr />";
    }

    $notepad_content = htmlspecialchars((string) ($set['staff_pad'] ?? ''), ENT_QUOTES, 'UTF-8');

    echo "<form action='staff.php' method='post'>
    " . request_csrf_html('staff_notepad') . "
    <textarea rows='10' cols='60' name='pad'>{$notepad_content}</textarea><br />
    <input type='submit' value='Update Notepad' /></form><br><br></fieldset>";
}

$h->endpage();
