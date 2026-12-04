<?php
declare(strict_types=1);

class headers
{

    /**
     * The player's theme folder. A stored ThemeName that is not a plain folder name, or names
     * no folder under themes/, falls back to Default. $ir['ThemeName'] is set to the result,
     * so the CSS link, logo.php and the files it reads all use the checked name.
     * @return string
     */
    public static function theme_folder(): string
    {
        global $ir;
        $name = (string) ($ir['ThemeName'] ?? '');
        if (!preg_match('/^[A-Za-z0-9_-]{1,50}$/', $name) || !is_dir(__DIR__ . '/themes/' . $name))
        {
            $name = 'Default';
        }
        $ir['ThemeName'] = $name;
        return $name;
    }

    /**
     * @return void
     */
    public function startheaders(): void
    {
        global $set;
        echo <<<EOF
<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
<html xmlns="http://www.w3.org/1999/xhtml">
<head>
<meta http-equiv="Content-Type" content="text/html; charset=ISO-8859-1" />
EOF;
global $db,$ir,$userid;
$db->query("SELECT * FROM users WHERE userid=$userid");
self::theme_folder();
echo <<<EOF
<link href="themes/{$ir['ThemeName']}/{$ir['ThemeName']}.css" type="text/css" rel="stylesheet" />
<title>{$set['game_name']}</title>
</head>
<body>
<center>
<table width="970" border="0" cellpadding="0" cellspacing="0" class="table2">
<tr>
<td class="lgrad"></td>
<td class="center">
EOF;
    }
	
    public function startstaffheaders(): void
    {
        global $set;
        echo <<<EOF
<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
<html xmlns="http://www.w3.org/1999/xhtml">
<head>
<meta http-equiv="Content-Type" content="text/html; charset=ISO-8859-1" />
EOF;
global $db,$ir,$userid;
$db->query("SELECT * FROM users WHERE userid=$userid");
self::theme_folder();
echo <<<EOF
<link href="themes/{$ir['ThemeName']}/{$ir['ThemeName']}.css" type="text/css" rel="stylesheet" />
<title>{$set['game_name']}</title>
</head>
<body>
<center>
<table width="970" border="0" cellpadding="0" cellspacing="0" class="table2">
<tr>
<td class="lgrad"></td>
<td class="center">
EOF;
    }

    /**
     * @param $ir
     * @param $lv
     * @param $fm
     * @param $cm
     * @param int $dosessh
     * @return void
     */
    public function userdata($ir, $lv, $fm, $cm, int $dosessh = 1): void
    {
        global $db, $userid, $set;
        $IP = $db->escape($_SERVER['REMOTE_ADDR']);
        $db->query(
            "UPDATE `users`
                 SET `laston` = {$_SERVER['REQUEST_TIME']}, `lastip` = '$IP'
                 WHERE `userid` = $userid");
        if (!$ir['email']) {
            global $domain;
            die(
            "<body>Your account may be broken. Please mail help@{$domain} stating your username and player ID.");
        }
        if (!isset($_SESSION['attacking'])) {
            $_SESSION['attacking'] = 0;
        }
        if ($dosessh && ($_SESSION['attacking'] || $ir['attacking'])) {
            echo 'You lost all your EXP for running from the fight.';
            $db->query(
                "UPDATE `users`
                     SET `exp` = 0, `attacking` = 0
                     WHERE `userid` = $userid");
            $_SESSION['attacking'] = 0;
        }
		if ($ir['donatordays']==0) { $enperc=(int) ($ir['energy']/$ir['maxenergy']*100); }
        if ($ir['donatordays'] > 0) { $enperc=(int) ($ir['energy']/$ir['maxenergy']*150); }
        $enperc = min((int)($ir['energy'] / $ir['maxenergy'] * 100), 100);
        $wiperc = min((int)($ir['will'] / $ir['maxwill'] * 100), 100);
        $experc = min((int)($ir['exp'] / $ir['exp_needed'] * 100), 100);
        $brperc = min((int)($ir['brave'] / $ir['maxbrave'] * 100), 100);
        $hpperc = min((int)($ir['hp'] / $ir['maxhp'] * 100), 100);
        $enopp  = 100 - $enperc;
        $wiopp  = 100 - $wiperc;
        $exopp  = 100 - $experc;
        $bropp  = 100 - $brperc;
        $hpopp  = 100 - $hpperc;
        $d      = '';
        $u      = $ir['username'];
		global $ir,$userid,$db;
        if ($ir['donatordays']) {
            $u = "<span style='color: red;'>". getname($ir['userid']) ."</span>";
            $d =
                "<img src='donator.gif'
                     alt='Donator: {$ir['donatordays']} Days Left'
                     title='Donator: {$ir['donatordays']} Days Left' />";
        }

        $gn = '';
        $bgcolor = 'AEAEAE';
		
global $db,$set,$fm,$ir,$r;
$randomise = 'themes/' . self::theme_folder() . '/logo.php';
include "$randomise";

        print
            <<<OUT


<img src='themes/{$ir['ThemeName']}/$worded' align='center' height='121' width='100%' alt='wizwych' />
<!-- Begin Main Content -->
<table width="100%" border="10" cellpadding="0" cellspacing="0">
<tr>
<td width="20%" bgcolor="#$bgcolor" valign="top">
OUT;
if($ir['attack_image'])
{
// Both go inside quoted attributes. Names are stored already encoded, so don't encode twice.
$side_pic = htmlspecialchars((string)$ir['attack_image'], ENT_QUOTES, 'ISO-8859-1');
$side_name = htmlspecialchars((string)$ir['username'], ENT_QUOTES, 'ISO-8859-1', false);
print "<center><a href='preferences.php?action=uploadAvatar'><img src='images/display_pic/{$ir['userid']}/{$side_pic}' width='200' height='100' border='5' alt='{$side_name} YourDisplay Pic' title='{$side_name} Your Display Pic'  /></a></center><br><br>";
}
if ($ir['attack_image'] == '')
{
global $db,$ir,$userid;
print "<center><a href='preferences.php?action=uploadAvatar'><img src='images/noav.gif' width='100' height='100'></a></center><br>";
}
print <<<OUT
<!-- Side Panel -->
<br><br>
<b>Name:</b> <a href='viewuser.php?u={$ir['userid']}'>$gn{$u}</a> [{$ir['userid']}] $d<br>
<b>{$set['money']}:</b> {$set['currsymb']}$fm<br />
<b>Level:</b> {$ir['level']}<br />
<b>{$set['crystals']}:</b> {$ir['crystals']}<br />
<hr />
<b>Energy:</b> {$enperc}%<br />
<img src='images/bars/bar_green.png' width='$enperc' height='10' /><img src='images/bars/bar_red.png' width='$enopp' height='10' /><br />
<b>Will:</b> {$wiperc}%<br />
<img src='images/bars/bluebar.png' width='$wiperc' height='10' /><img src='images/bars/redbar.png' width='$wiopp' height='10' /><br />
<b>Brave:</b> {$ir['brave']}/{$ir['maxbrave']}<br />
<img src='images/bars/yellowbar.png' width='$brperc' height='10' /><img src='images/bars/redbar.png' width='$bropp' height='10' /><br />
<b>EXP:</b> {$experc}%<br />
<img src='images/bars/green_bar.jpg' width='$experc' height='10' /><img src='images/bars/redbar.png' width='$exopp' height='10' /><br />
<b>Health:</b> {$hpperc}%<br />
<img src='images/bars/greenbar.png' width='$hpperc' height='10' /><img src='images/bars/redbar.png' width='$hpopp' height='10' /><br /><hr />
<!-- Links -->
OUT;

        if ($ir['fedjail'] > 0) {
            $q =
                $db->query(
                    "SELECT *
                             FROM `fedjail`
                             WHERE `fed_userid` = $userid");
            $r = $db->fetch_row($q);
            die(
            "<span style='font-weight: bold; color:red;'>
                    You have been put in the {$set['game_name']} Federal Jail
                     for {$r['fed_days']} day(s).<br />
                    Reason: {$r['fed_reason']}
                    </span></body></html>");
        }
        if (file_exists('ipbans/' . $IP)) {
            die(
            "<span style='font-weight: bold; color:red;'>
                    Your IP has been banned from {$set['game_name']},
                     there is no way around this.
                    </span></body></html>");
        }
    }

    /**
     * @return void
     * @noinspection SpellCheckingInspection
     */
    public function menuarea(): void
    {
        define('JDSF45TJI', true);
		global $db,$ir;
                $randomise = "mainmenu.php";
include "$randomise";
        global $ir, $set;
        $bgcolor = 'aeaeae';
        print
            '</td><td width="2" class="linegrad" bgcolor="#' . $bgcolor
            . '">&nbsp;</td><td width="80%"  bgcolor="#'
            . $bgcolor . '" valign="top"><br /><center>';
        
       
    }

    /**
     * @return void
     * @noinspection SpellCheckingInspection
     */
    public function smenuarea(): void
    {
        define('JDSF45TJI', true);
		global $ir;
        $randomise = "smenu.php";
include "$randomise";
        $bgcolor = 'aeaeae';
        print
            '</td><td width="2" class="linegrad" bgcolor="#' . $bgcolor
            . '">&nbsp;</td><td width="80%"  bgcolor="#'
            . $bgcolor . '" valign="top"><center>';
    }

    /**
     * @return void
     */
    public function endpage(): void
    {
        global $db;
        $query_extra = '';
        if (isset($_GET['mysqldebug']) && check_access('administrator')) {
            $query_extra = '<br />' . implode('<br />', $db->queries);
        }
        print
            <<<OUT
</center>
</td>
</tr>
</table></td>
<td class="rgrad"></td>
</tr>
<tr>
<td colspan="3">
<table cellpadding="0" cellspacing="0" border="0" width="100%">
<tr>
<td class="dgradl">&nbsp;</td>
<td class="dgrad">&nbsp;</td>
<td class="dgradr">&nbsp;</td>
</tr>
</table>
</td>
</tr>
</table>
                {$db->num_queries} queries{$query_extra}</body>
</html>
OUT;
    }
}
