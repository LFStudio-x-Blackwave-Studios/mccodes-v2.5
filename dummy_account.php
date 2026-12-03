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
$username =
        (isset($_POST['username'])
                && preg_match(
                        "/^[a-z0-9_]+([\\s]{1}[a-z0-9_]|[a-z0-9_])+$/i",
                        $_POST['username'])
                && ((strlen($_POST['username']) < 32)
                        && (strlen($_POST['username']) >= 3)))
                ? stripslashes($_POST['username']) : '';
if (!empty($username))
{
    
    
    // Check Gender
    
   
    $sm = 10000;
    
    $e_username = $db->escape($username);
    $q =
            $db->query(
                    "SELECT COUNT(`userid`)
                     FROM `users`
                     WHERE `username` = '{$e_username}'
                     OR `login_name` = '{$e_username}'");
    
    $u_check = $db->fetch_single($q);

    $db->free_result($q);
    $base_pw =
            (isset($_POST['password']) && is_string($_POST['password']))
                    ? stripslashes($_POST['password']) : '';
    $check_pw =
            (isset($_POST['cpassword']) && is_string($_POST['cpassword']))
                    ? stripslashes($_POST['cpassword']) : '';
    if ($u_check > 0)
    {
        echo "Username already in use. Choose another.<br />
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
        $IP = $db->escape($_SERVER['REMOTE_ADDR']);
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
        $salt = generate_pass_salt();
        $e_salt = $db->escape($salt);
        $encpsw = encode_password($base_pw, $salt);
        $e_encpsw = $db->escape($encpsw);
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

        
        echo "<h1>Your Demo Account has been Created.</h1><br />
		<br><h1>Your Username is <font color='blue'> {$e_username}</font></h1>
		<h3>Login with this ID and your password</h3>
		<br><br><h2>This Username is only Valid for 3 Days</h2><br><br>
		&gt; <a href='login.php'>Login</a>";
    }
}
else
{
    
$dummyrand=rand(100,999999);
    echo "<h3>{$set['game_name']} Dummy Account</h3>";
	echo"<br><h3>Your username will be given once a Password is provided</h3>";
    echo "<form action=dummy_account.php method=post>
            <table width='75%' class='table' cellspacing='1'>
                <tr>
                    <td width='30%'></td>
                    <td width='40%'>
                    	<input type='hidden' name='username'
                    	 value='{$set['game_name']}_$dummyrand' />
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
