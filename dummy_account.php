<?php
declare(strict_types=1);
/**
 * MCCodes v2 by Dabomstew & ColdBlooded
 * 
 * Repository: https://github.com/davemacaulay/mccodesv2
 * License: MIT License
 */

global $db, $set;

require_once('globals_nonauth.php');
if ($set['game_demo'] == "No") {

	include "demo_closed.php";

}

//thx to http://www.phpit.net/code/valid-email/ for valid_email

/**
 * @param $email
 * @return bool
 */

print
        <<<EOF
<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
<html xmlns="http://www.w3.org/1999/xhtml">
<head>
<title>{$set['game_name']}</title>
<meta http-equiv="Content-Type" content="text/html; charset=iso-8859-1" />
<script type="text/javascript" src="{$set['jquery_location']}"></script>
<script type="text/javascript" src="js/register.js"></script>
<link href="css/login.css" type="text/css" rel="stylesheet" />
</head>
<body>
<center>
<table width="970" border="0" cellpadding="0" cellspacing="0" class="table2">
<tr>
<td class="lgrad"></td>
<td class="center"><img src="title.jpg" alt="Mccodes Version 2.5" height="200" width="932"/><br />
<!-- Begin Main Content -->
<center>
EOF;
$IP = str_replace(['/', '\\', '\0'], '', $_SERVER['REMOTE_ADDR']);
if (file_exists('ipbans/' . $IP))
{
    die(
            "<span style='font-weight: bold; color:red;'>
            Your IP has been banned, there is no way around this.
            </span></body></html>");
}
/**
 * A free demo username: the game name made safe for the sign-up rule (letters, digits,
 * underscores, single spaces) and kept short, then _ and a random number.
 * Returns '' if no free name turned up.
 */
function demo_username(): string
{
    global $db, $set;
    $prefix = html_entity_decode((string) $set['game_name'], ENT_QUOTES, 'ISO-8859-1');
    $prefix = preg_replace('/[^A-Za-z0-9_ ]+/', '_', $prefix);
    $prefix = trim(substr(preg_replace('/ +/', ' ', $prefix), 0, 20));
    if ($prefix === '')
    {
        $prefix = 'Demo';
    }
    for ($try = 0; $try < 10; $try++)
    {
        $name = $prefix . '_' . random_int(100, 999999);
        $e_name = $db->escape($name);
        $q = $db->query(
                "SELECT COUNT(`userid`)
                 FROM `users`
                 WHERE `username` = '{$e_name}'
                 OR `login_name` = '{$e_name}'");
        $taken = $db->fetch_single($q);
        $db->free_result($q);
        if (!$taken)
        {
            return $name;
        }
    }
    return '';
}

if (isset($_POST['password']))
{
    if (!isset($_POST['verf']) || !is_string($_POST['verf'])
            || !verify_csrf_code('demo_signup', stripslashes($_POST['verf'])))
    {
        echo "Your sign-up has been blocked for your security. Please use the form again.<br />
		&gt; <a href='dummy_account.php'>Back</a>";
        register_footer();
    }
    // The captcha follows the sign-up setting, as on register.php
    if ($set['regcap_on'])
    {
        if (empty($_SESSION['captcha']) || !isset($_POST['captcha'])
                || $_SESSION['captcha'] != $_POST['captcha'])
        {
            unset($_SESSION['captcha']);
            echo "Captcha Test Failed<br />
			&gt; <a href='dummy_account.php'>Back</a>";
            register_footer();
        }
        unset($_SESSION['captcha']);
    }
    // At most demo_ip_limit demo accounts per address per day (default 3)
    $demo_limit = (int) ($set['demo_ip_limit'] ?? 3);
    $e_ip = $db->escape(client_ip());
    // Count and create under a per-address lock, so a burst of sign-ups can't all pass
    // the count before any of them is saved (B14). MySQL drops the lock when this
    // request's connection closes, whichever way the page ends.
    $demo_lock = $db->escape('mcc_demo_' . md5(client_ip()));
    $lq = $db->query("SELECT GET_LOCK('{$demo_lock}', 10)");
    $got_lock = (int) $db->fetch_single($lq);
    $db->free_result($lq);
    if ($got_lock !== 1)
    {
        echo "The demo sign-up is busy. Please try again in a moment.<br />
		&gt; <a href='dummy_account.php'>Back</a>";
        register_footer();
    }
    $q = $db->query(
            "SELECT COUNT(`userid`)
             FROM `users`
             WHERE `account_type` = 'Demo' AND `lastip_signup` = '{$e_ip}'
             AND `signedup` > " . (time() - 86400));
    $made_today = (int) $db->fetch_single($q);
    $db->free_result($q);
    if ($made_today >= $demo_limit)
    {
        echo "Too many demo accounts have been made from your address today. Please try again tomorrow.<br />
		&gt; <a href='login.php'>Back</a>";
        register_footer();
    }

    $sm = 10000;

    $username = demo_username();
    $e_username = $db->escape($username);
    $u_check = ($username === '') ? 1 : 0;
    $base_pw =
            (isset($_POST['password']) && is_string($_POST['password']))
                    ? stripslashes($_POST['password']) : '';
    $check_pw =
            (isset($_POST['cpassword']) && is_string($_POST['cpassword']))
                    ? stripslashes($_POST['cpassword']) : '';
    if ($u_check > 0)
    {
        echo "No free demo username was found. Please try again.<br />
		&gt; <a href='dummy_account.php'>Back</a>";
    }

    elseif (empty($base_pw) || empty($check_pw))
    {
        echo "You must specify your password and confirm it.<br />
		&gt; <a href='dummy_account.php'>Back</a>";
    }
    elseif ($base_pw != $check_pw)
    {
        echo "The passwords did not match, go back and try again.<br />
		&gt; <a href='dummy_account.php'>Back</a>";
    }
    else
    {
        $rem_IP = '';
        $_POST['ref'] =
                (isset($_POST['ref']) && is_numeric($_POST['ref']))
                        ? abs(intval($_POST['ref'])) : '';
        $IP = $db->escape(client_ip());
        if ($_POST['ref'])
        {
            $q =
                    $db->query(
                            "SELECT `lastip`
                             FROM `users`
                             WHERE `userid` = {$_POST['ref']}");
            if ($db->num_rows($q) == 0)
            {
                $db->free_result($q);
                echo "Referrer does not exist.<br />
				&gt; <a href='dummy_account.php'>Back</a>";
                register_footer();
            }
            $rem_IP = $db->fetch_single($q);
            $db->free_result($q);
            if ($rem_IP == $_SERVER['REMOTE_ADDR'])
            {
                echo "No creating referral multies.<br />
				&gt; <a href='dummy_account.php'>Back</a>";
                register_footer();
            }
        }
        // password_hash() carries its own salt, so pass_salt stays empty
        $e_salt = '';
        $e_encpsw = $db->escape(hash_user_password($base_pw));
        $db->query(
                "INSERT INTO `users`
                 (`username`, `login_name`, `userpass`, `level`,
                 `money`, `crystals`, `donatordays`, `user_level`,
                 `energy`, `maxenergy`, `will`, `maxwill`, `brave`,
                 `maxbrave`, `hp`, `maxhp`, `location`, `gender`,
                 `signedup`, `email`, `bankmoney`, `lastip`,
                 `lastip_signup`, `pass_salt`, `account_type`, `ThemeName`,
                 `display_pic`, `staffnotes`, `voted`, `user_notepad`, `guild`, `attack_image`)
                 VALUES('{$e_username}', '{$e_username}', '{$e_encpsw}', 1,
                 $sm, 0, 3, 1, 12, 12, 100, 100, 5, 5, 100, 100, 1,
                 'Male', " . time()
                        . ",'Dummy_Account@test.com', -1, '$IP',
                 '$IP', '{$e_salt}', 'Demo', 'Default',
                 '', '', '', '', '', '')");
        $i = $db->insert_id();
        $db->query(
                "INSERT INTO `userstats`
        	     VALUES($i, 10, 10, 10, 10, 10)");
        $db->query("DO RELEASE_LOCK('{$demo_lock}')");

        
        echo "<h1>Your Demo Account has been Created.</h1><br />
		<br><h1>Your Username is <font color='blue'> {$e_username}</font></h1>
		<h3>Login with this ID and your password</h3>
		<br><br><h2>This Username is only Valid for 3 Days</h2><br><br>
		&gt; <a href='login.php'>Login</a>";
    }
}
else
{
    if ($set['regcap_on'])
    {
        /** @noinspection SpellCheckingInspection */
        $chars               =
                "123456789abcdefghijklmnpqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ!?\\/%^";
        $len                 = strlen($chars);
        $_SESSION['captcha'] = '';
        for ($i = 0; $i < 6; $i++)
            $_SESSION['captcha'] .= $chars[rand(0, $len - 1)];
    }
    $demo_csrf = request_csrf_html('demo_signup');
    echo "<h3>{$set['game_name']} Dummy Account</h3>";
	echo"<br><h3>Your username will be given once a Password is provided</h3>";
    echo "<form action=dummy_account.php method=post>
            <table width='75%' class='table' cellspacing='1'>
                <tr>
                    <td width='30%'></td>
                    <td width='40%'>
                    	{$demo_csrf}
                    </td>
                    <td width='30%'><div id='usernameresult'></div></td>
                </tr>
                <tr>
                    <td>Password:</td>
                    <td>
                    	<input type='password' id='pw1' name='password'
                    	 onkeyup='CheckPasswords(this.value);PasswordMatch();' />
                    </td>
                    <td><div id='passwordresult'></div></td>
                </tr>
                <tr>
                    <td>Confirm Password</td>
                    <td>
                    	<input type='password' name='cpassword' id='pw2'
                    	 onkeyup='PasswordMatch();' />
                    </td>
                    <td><div id='cpasswordresult'></div></td>
                </tr>
                ";
    if ($set['regcap_on'])
    {
        echo "<tr>
				<td colspan='3'>
					<img src='captcha_verify.php?bgcolor=C3C3C3' /><br />
					<input type='text' name='captcha' />
				</td>
			  </tr>";
    }
    echo "
			<tr>
				<td colspan='3' align='center'>
					<input type='submit' value='Submit' />
				</td>
			</tr>
	</table>
	</form><br />
	&gt; <a href='login.php'>Go Back</a>";
}
register_footer();

/**
 * @return void
 */
function register_footer(): void
{
    print
            <<<OUT

</td>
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
</center>
</body>
</html>
OUT;
    exit;
}
