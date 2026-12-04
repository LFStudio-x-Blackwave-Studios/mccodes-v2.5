<?php
declare(strict_types=1);
/**
 *  MCCodes v2 by Dabomstew & ColdBlooded
 * 
 * Repository: https://github.com/davemacaulay/mccodesv2
 * License: MIT License
 */

// Refuse to run once an install has finished (installer.lock is written at the end).
// The installer may live in the game root or in the backup folder it moves itself into,
// so look for the lock in the game root. A failed install leaves no lock, so it can be re-run.
$mcc_root = file_exists(__DIR__ . '/global_func.php') ? __DIR__ : dirname(__DIR__);
if (file_exists($mcc_root . '/installer.lock'))
{
    echo 'This game is already installed. To install again, delete installer.lock from the game folder.';
    exit;
}
const MONO_ON = 1;
require_once('global_func.php');
session_name('MCCSID');
set_session_cookie_params();
session_start();
if (!isset($_SESSION['started']))
{
    session_regenerate_id();
    $_SESSION['started'] = true;
}
echo"<center><br><br>";
require_once('installer_head.php');
require_once('global_func.php');
require_once('lib/installer_error_handler.php');
set_error_handler('error_php');
?>
<html>
<style>
body { 
	background-image: url("./dblue109.jpg");
	background-size: cover;
	background-repeat: no-repeat;
  background-attachment: fixed;
  	border-radius: 15px;
  padding: 40px; 
  width: auto;
  height: auto;
	font-family: Arial, Helvetica, sans-serif;	font-size: 22px; margin: 0px; margin-right: 0px; #cdecde}
td { font-family: Arial, Helvetica, sans-serif; font-size: 22px; }
th { font-family: Arial, Helvetica, sans-serif;	font-size: 22px; }
</style>
</html>
<?PHP
if (!isset($_GET['code']))
{
    $_GET['code'] = '';
}
switch ($_GET['code'])
{
case 'install':
    install();
    break;
case 'config':
    config();
    break;
default:
    diagnostics();
    break;
}

/**
 * @param $highlight
 * @return void
 */
function menuprint($highlight): void
{
    $items =
            ['diag' => '1. Diagnostics', 'input' => '2. Configuration',
                    'sql' => '3. Installation & Extras',];
    $c = 0;
    echo '<hr />';
    foreach ($items as $k => $v)
    {
        $c++;
        if ($c > 1)
        {
            echo ' >> ';
        }
        if ($k == $highlight)
        {
            echo '<span style="color: black;">' . $v . '</span>';
        }
        else
        {
            echo '<span style="color: gray;">' . $v . '</span>';
        }
    }
    echo '<hr />';
}

/**
 * @return void
 */
function diagnostics(): void
{
    menuprint('diag');
    if (version_compare(phpversion(), '8.0.0') < 0)
    {
        $pv = '<span style="color: red">Failed</span>';
        $pvf = 0;
    }
    else
    {
        $pv = '<span style="color: green"><center>Your Version </span>'. phpversion();
        $pvf = 1;
    }
    if (is_writable('./'))
    {
        $wv = '<span style="color: green"><center>Your Game Folders Are Writable</center></span>';
        $wvf = 1;
    }
    else
    {
        $wv = '<span style="color: red">Failed</span>';
        $wvf = 0;
    }
    if (function_exists('mysqli_connect'))
    {
        $dv = '<span style="color: green"><center>A Connection has been Established</center></span>';
        $dvf = 1;
    }
    else
    {
        $dv = '<span style="color: red">Failed</span>';
        $dvf = 0;
    }
    echo "
    <h3>Basic Diagnostic Results:</h3>
    <table width='80%' class='table' cellspacing='1' cellpadding='1' align='center'>
    		<tr>
    			<td>PHP version >= 8.0.0</td>
    			<td>{$pv}</td>
    		</tr>
    		<tr>
    			<td>Game folder writable</td>
    			<td>{$wv}</td>
    		</tr>
    		<tr>
    			<td>MySQL support in PHP present</td>
    			<td>{$dv}</td>
    		</tr>
    		
        
    </table>
       ";
    if ($pvf + $wvf + $dvf < 3)
    {
        echo "
		<hr />
		<span style='color: red; font-weight: bold;'>
		One of the basic diagnostics failed, so Setup cannot continue.
		Please fix the ones that failed and try again.
		</span>
		<hr />
   		";
    }
    else
    {
        echo "
		<hr />
		<button><a href='installer.php?code=config' class='button2'>   Continue To Next Step</a>   </button>
		
		<hr />
   		";
    }
}

/**
 * @return void
 */
function config(): void
{
    menuprint('input');
    echo "
    <h3>Configuration:</h3>
    <form action='installer.php?code=install' method='post'>
    <table width='75%' class='table' cellspacing='1' cellpadding='1' align='center'>
	<tr>
    			<th colspan='2' id='even'><br></th>
    		</tr>
    		<tr>
    			<th colspan='2'>Database Config</th>
    		</tr>
			<tr>
    			<th colspan='2' id='even'><br></th>
    		</tr>
    		<tr>
    			<td align='center'>MySQL Driver</td>
    			<td>
    				<input type='text' name='driver' id='even' value='mysqli' readonly>
    			</td>
    		</tr>
    		<tr>
    			<td align='center'>
    				Hostname<br />
    				<small>This is usually localhost</small>
    			</td>
    			<td><input type='text' name='hostname' id='odd' value='localhost' /></td>
    		</tr>
    		<tr>
    			<td align='center'>
    				Username<br />
    				<small>The user must be able to use the database</small>
    			</td>
    			<td><input type='text' name='username' id='even' value='' /></td>
    		</tr>
    		<tr>
    			<td align='center'>Password</td>
    			<td><input type='text' name='password' id='odd' value='' />
				<font color=green><small>If your Xampp/Wamp doesnt have a password leave this blank</font></small></td>
    		</tr>
    		<tr>
    			<td align='center'>
    				Database Name<br />
    				<small>The database should not have any other software using it.</small>
    			</td>
    			<td><input type='text' id='even' name='database' id='even' value='' /></td>
    		</tr>
			
		<tr>
    			<th colspan='2' id='even'><br></th>
    		</tr>
	
	<th colspan='2'>";
	echo"<center><h3>Current available sql file names</h3>
	<font color=green><small>The Fresh Install SQL is <font color=blue>mccodes.sql</font><br><small> (which is advised to use on a Fresh Install)</font></small><br><br>
	";

/* LETS HIDE THE INDEX FILE FROM VIEW I DONT WANT IT SHOWING LOOKS SCRUFFY*/
		
if ($handle = opendir('./sql/')) {
    echo "SQL Entries to work with:<br> ";

    /* Correctly handling directory entries that may be considered falsy */
    while (false !== ($entry = readdir($handle))) {
        if ($entry === '.' || $entry === '..' || $entry === 'index.php' || $entry === 'index.html' ) {
            continue;
        }
        echo "<br><font color=blue>$entry\n\n</font>";
		
    }
	echo"</tr><td align='center'><b>SQL file name to use</b><br />There is a list below of current SQL files to use<br/> Do not add the <b><font color=red>.sql</font></b> at the end</td>
	<td><input type='text' name='sqlname' id='odd' value='mccodes'/></td>
		</tr>";

    closedir($handle);
}
/* END THE SECTION OF THE INDEX FILE*/
echo"<tr>
    			<th colspan='2' id='even'><br></th>
    		</tr></font><br><br>
	<tr>
    			<th colspan='2'><br><h3>Installer Folder Creation</h3><font color=green><small>This will create a folder and place your installer.php inside incase you need to use it again later</font></small><br><br></th>
    		</tr>
			<tr>
    			<td align='center'>Give the Installer Folder a Name</td>
    			<td><input type='text' id='even' name='install_file' value=''/></td>
    		</tr>";
			    echo "<tr>
    			<th colspan='2' id='even'><br></th>
    		</tr><th colspan='2'><br><center><h3>System Setup Configuration:</h3>";

echo"<font color=green><small>Certain things in the Game already have a name so you can rename them here<br>All options can be changed later from the Admin Control Panel<br></font></center></small><br><tr>
    			<th colspan='2' id='even'><br></th>
    		</tr>";
echo"

				</tr>
    				<tr>
    			<td align='center'>Money</td>
    			<td><input type='text' id='even' name='money' value='Money' /></td>
    		</tr>
    		<tr>
    			<td align='center'>Crystals</td>
    			<td><input type='text' id='odd' name='crystals' value='Crystals'/></td>
    		</tr>
			<tr>
    			<td align='center'>Allow Creation Of Demo Accounts ?:<br><small><font color=green> Setting to YES will allow Demo accounts that will last for 3 days then will be deleted</small></font></td>
    			<td><select name='demo' type='dropdown' id='even'>
    					<option value='Yes'>Yes</option>
    					<option value='No'>No</option>
						
    				</select></td>
    		</tr>
			<tr>
    			<td align='center'>Allow User Registration ?:<br><small><font color=green> Setting to NO will allow you to work on your game without user Interference</small></font></td>
    			<td><select name='register' type='dropdown' id='odd'>
    					<option value='No'>No</option>
    					<option value='Yes'>Yes</option>
    				</select></td>
    		</tr>
			<tr>
    			<td align='center'>Currency Symbol:<br><small><font color=green> Currency Symbol can be anything from $ or £ or your own country symbol or HEX</small></font></td>
    			<td><input type='text' id='even' name='currsymb' value='&#163;' maxlength='7'/><br><font color=red><small> Some Symbols Wont show on your game so you may need to use HTML Currency Symbols The Link below will open and image with various well used Symbols and their HEX you can edit this once the game is installed if you make a mistake goto Admin Panel and Basic Settings to change from there</small></font><br><br>
				<center><button><a href='currcodes.png' class='button2' target='_blank'>>> View Common Currency Codes Symbols <<</a>   </button></center><br>
				</td>
    		</tr>
            <tr>
    			<td align='center'>Currency Code:<small><font color=green><br> Currency Code usually has 3 letters GBP, USD, YEN replace to match your country</small></font></td>
    			<td><input type='text' id='odd' name='currcode' value='GBP' maxlength='3'/>
				</td>
    		</tr>
			<tr>
    			<th colspan='2'>Ingame War Families<br><br><br><small><font color=green> From here you can set up users that when registered into the game will be allocated in to one of the 4 families of your choice... When ingame and they achieve things their family will gain Points over the month to find the overall winning family</font></small><br><br><br></th>
    		</tr> 

					<tr>
    			<td align='center'>Create Own Name</td>
    			<td><input type='text' id='odd' name='famchoice' value='' maxlength='20'/><small> Example House, Covenant, Guild, Family, Faction</small><br>
				</td>
    		</tr>
			
			
			<tr>
    			<td align='center'>Choice Name 1</small></font></td>
    			<td><input type='text' id='even' name='fam1' value='' maxlength='20'/><small> Example Hufflepuff </small>
				</td>
    		</tr>
			<tr>
    			<td align='center'>Choice Name 2</small></font></td>
    			<td><input type='text' id='odd' name='fam2' value='' maxlength='20'/><small> Example Slytherin </small>
				</td>
    		</tr>
			<tr>
    			<td align='center'>Choice Name 3</small></font></td>
    			<td><input type='text' id='even' name='fam3' value='' maxlength='20'/><small> Example Griffindor </small>
				</td>
    		</tr>
			<tr>
    			<td align='center'>Choice Name 4</small></font></td>
    			<td><input type='text' id='odd' name='fam4' value='' maxlength='20'/><small> Example Ravenclaw </small>
				</td>
    		</tr>
			<tr>
    			<th colspan='2' id='linebreaker'><br></th>
    		</tr>
    		<tr>
    			<th colspan='2'>Game Config</th>
    		</tr>
			<tr>
    			<th colspan='2' id='linebreaker'><br></th>
    		</tr>
    		<tr>
    			<td align='center'>Game Name</td>
    			<td><input type='text' id='even' name='game_name' value=''/></td>
    		</tr>
    		<tr>
    			<td align='center'>
    				Game Owner<br />
    				<small>This can be your nick, real name, or a company</small>
    			</td>
    			<td><input type='text' id='odd' name='game_owner' value='' /></td>
    		</tr>
    		<tr>
    			<td align='center'>
    				Game Description<br />
    				<small>This is shown on the login page.</small>
    			</td>
    			<td><textarea rows='6' cols='40' id='even' name='game_description'></textarea></td>
    		</tr>
    		<tr>
    			<td align='center'>
    				PayPal Address<br />
    				<small>This is where the payments for game DPs go. Must be at least Premier.</small>
    			</td>
    			<td><input type='text' id='odd' name='paypal' value=''  /></td>
    		</tr>
		<tr>
    			<th colspan='2' id='even'><br></th>
    		</tr>
    		<tr>
    			<th colspan='2'>Admin User</th>
    		</tr>
			<tr>
    			<th colspan='2' id='even'><br></th>
    		</tr>
    		<tr>
    			<td align='center'>Username</td>
    			<td><input type='text' id='even' name='a_username' value='' /></td>
    		</tr>
    		<tr>
    			<td align='center'>Password</td>
    			<td><input type='password' id='odd' name='a_password' value=''/></td>
    		</tr>
    		<tr>
    			<td align='center'>Confirm Password</td>
    			<td><input type='password' id='even' name='a_cpassword' value=''/></td>
    		</tr>
    		<tr>
    			<td align='center'>E-Mail</td>
    			<td><input type='text' id='odd' name='a_email' value=''/></td>
    		</tr>
    		<tr>
    			<td align='center'>Gender</td>
    			<td>
    				<select name='gender' type='dropdown' id='even'>
    					<option value='Male'>Male</option>
    					<option value='Female'>Female</option>
    				</select>
    			</td>
    		</tr>
    		<tr>
    			<td colspan='2' align='center'><br>
				<br><font color=red><h2>Before you submit this form make sure you check all fields are correct, If you dont check and there is an error you will have to start over so best check now before commencing<br><br></font></h2>
    				<input type='submit' value='Install Mccodes Now' class='button2' />
    				<br><br><br>
    			</td>
    		</tr>
    </table>
    </form>
       ";
}

/**
 * @param $text
 * @return string
 */
function gpc_cleanup($text): string
{
    return $text;
}

/**
 * @return void
 */
function install(): void
{
    menuprint('sql');
    $paypal =
            (isset($_POST['paypal'])
                    && filter_input(INPUT_POST, 'paypal',
                            FILTER_VALIDATE_EMAIL))
                    ? gpc_cleanup($_POST['paypal']) : '';
    $adm_email =
            (isset($_POST['a_email'])
                    && filter_input(INPUT_POST, 'a_email',
                            FILTER_VALIDATE_EMAIL))
                    ? gpc_cleanup($_POST['a_email']) : '';
    $adm_username =
            (isset($_POST['a_username']) && strlen($_POST['a_username']) > 3)
                    ? gpc_cleanup($_POST['a_username']) : '';
    $adm_gender =
            (isset($_POST['gender'])
                    && in_array($_POST['gender'], ['Male', 'Female'],
                            true)) ? $_POST['gender'] : 'Male';

/* LETS ADD THE NEW SECTIONS KEEP HERE FOR EASY USE*/
	$game_money =
            (isset($_POST['money']))
                    ? gpc_cleanup($_POST['money']) : '';
	$game_crystals =
            (isset($_POST['crystals']))
                    ? gpc_cleanup($_POST['crystals']) : '';
	$game_register =
            (isset($_POST['register']))
                    ? gpc_cleanup($_POST['register']) : '';
	$game_demo =
            (isset($_POST['demo']))
                    ? gpc_cleanup($_POST['demo']) : '';
    $game_currsymb =
            (isset($_POST['currsymb']))
                    ? gpc_cleanup($_POST['currsymb']) : '';
	$game_currcode =
            (isset($_POST['currcode']))
                    ? gpc_cleanup($_POST['currcode']) : '';
	$game_famchoice =
            (isset($_POST['famchoice']))
                    ? gpc_cleanup($_POST['famchoice']) : '';
    $game_fam1 =
            (isset($_POST['fam1']))
                    ? gpc_cleanup($_POST['fam1']) : '';
    $game_fam2 =
            (isset($_POST['fam2']))
                    ? gpc_cleanup($_POST['fam2']) : '';
					
    $game_fam3 =
            (isset($_POST['fam3']))
                    ? gpc_cleanup($_POST['fam3']) : '';
					
    $game_fam4 =
            (isset($_POST['fam4']))
                    ? gpc_cleanup($_POST['fam4']) : '';
					
/* END OF THE SECTION SHOULD BE EASIER TO FIND */

    $description =
            (isset($_POST['game_description']))
                    ? gpc_cleanup($_POST['game_description']) : '';
    $owner =
            (isset($_POST['game_owner']) && strlen($_POST['game_owner']) > 3)
                    ? gpc_cleanup($_POST['game_owner']) : '';
    $game_name =
            (isset($_POST['game_name'])) ? gpc_cleanup($_POST['game_name'])
                    : '';
    $adm_pswd =
            (isset($_POST['a_password']) && strlen($_POST['a_password']) > 3)
                    ? gpc_cleanup($_POST['a_password']) : '';
    $adm_cpswd =
            isset($_POST['a_cpassword']) ? gpc_cleanup($_POST['a_cpassword'])
                    : '';
    $db_hostname =
            isset($_POST['hostname']) ? gpc_cleanup($_POST['hostname']) : '';
    $db_username =
            isset($_POST['username']) ? gpc_cleanup($_POST['username']) : '';
    $db_password =
            isset($_POST['password']) ? gpc_cleanup($_POST['password']) : '';
    $db_database =
            isset($_POST['database']) ? gpc_cleanup($_POST['database']) : '';
    $db_driver =
            (isset($_POST['driver'])
                    && $_POST['driver'] === 'mysqli') ? $_POST['driver'] : 'mysqli';
    $errors = [];
    if (empty($db_hostname))
    {
        $errors[] = '<h2>
<span style="background:yellow; position: relative;">No Database hostname specified</span>';
    }
    if (empty($db_username))
    {
        $errors[] = '<h2>
<span style="background:yellow; position: relative;">No Database username specified</span>';
    }
    if (empty($db_database))
    {
        $errors[] = '<h2>
<span style="background:yellow; position: relative;">No Database Specified</span>';
    }
    if (!function_exists($db_driver . '_connect'))
    {
        $errors[] = '<h2>
<span style="background:yellow; position: relative;">Invalid database driver specified</span>';
    }
    if (empty($adm_username)
            || !preg_match("/^[a-z0-9_]+([\\s]{1}[a-z0-9_]|[a-z0-9_])+$/i",
                    $adm_username))
    {
        $errors[] = '<h2>
<span style="background:yellow; position: relative;">Invalid admin username specified</span>';
    }
    if (empty($adm_pswd))
    {
        $errors[] = '<h2>
<span style="background:yellow; position: relative;">Invalid admin password specified</span>';
    }
    if ($adm_pswd !== $adm_cpswd)
    {
        $errors[] = '<h2>
<span style="background:yellow; position: relative;">The admin passwords did not match</span>';
    }
    if (empty($adm_email))
    {
        $errors[] = '<h2>
<span style="background:yellow; position: relative;">Invalid admin email specified</span>';
    }
    if (empty($owner)
            || !preg_match("/^[a-z0-9_]+([\\s]{1}[a-z0-9_]|[a-z0-9_])+$/i",
                    $owner))
    {
        $errors[] = '<h2>
<span style="background:yellow; position: relative;">Invalid game owner specified</spam>';
    }
    if (empty($game_name))
    {
        $errors[] = '<h2>
<span style="background:yellow; position: relative;">Invalid game name specified</span>';
    }
	
	/* THIS SECTION IS FOR THE NEW SYSTEM CONFIG SETUP*/
	
    if (empty($game_money))
    {
        $errors[] = '<h2>
<span style="background:yellow; position: relative;">No Currency Given</span>';
    }
	 if (empty($game_crystals))
    {
        $errors[] = '<h2>
<span style="background:yellow; position: relative;">No secondary Currency given</span>';
    }
	if (empty($game_register))
    {
        $errors[] = '<h2>
<span style="background:yellow; position: relative;">Game Registration not entered</span>';
    }
	 if (empty($game_demo))
    {
        $errors[] = '<h2>
<span style="background:yellow; position: relative;">Game Demo type not entered</span>';
    }
	if (empty($game_currsymb))
    {
        $errors[] = '<h2>
<span style="background:yellow; position: relative;">>Game Currency Symbol not entered</span>';
    }
	 if (empty($game_currcode))
    {
        $errors[] = '<h2>
<span style="background:yellow; position: relative;">Game Currency Code not entered</span>';
    }
	
		if (empty($game_fam1))
    {
        $errors[] = '<h2>
<span style="background:yellow; position: relative;">No Name Given For Choice 1</span>';
    }
		if (empty($game_fam2))
    {
        $errors[] = '<h2>
<span style="background:yellow; position: relative;">No Name Given For Choice 2</span>';
    }
		if (empty($game_fam3))
    {
        $errors[] = '<h2>
<span style="background:yellow; position: relative;">No Name For Given Choice 3</span>';
    }
		if (empty($game_fam4))
    {
        $errors[] = '<h2>
<span style="background:yellow; position: relative;">No Name For Given Choice 4</span>';
    }
	
	/* END OF CONFIG SYSTEM*/
	
	 if (empty($description))
    {
        $errors[] = '<h2>
<span style="background:yellow; position: relative;">Invalid game description specified</span>';
    }
    if (empty($paypal))
    {
        $errors[] = '<h2>
<span style="background:yellow; position: relative;">Invalid game PayPal specified</span>';
    }
    // The schema file must be one of the .sql files in sql/, named without the extension
    $sqlname = (isset($_POST['sqlname']) && is_string($_POST['sqlname'])) ? $_POST['sqlname'] : '';
    if (!preg_match('/^[A-Za-z0-9_-]{1,64}$/', $sqlname) || !is_file(__DIR__ . "/sql/{$sqlname}.sql"))
    {
        $errors[] = '<h2>
<span style="background:yellow; position: relative;">Invalid SQL file name specified (use one of the files listed, without .sql)</span>';
    }
    if (count($errors) > 0)
    {
        echo '<h1>Installation failed.</h1><br />
        There were one or more problems with your input.<br />
        <br />
        <b><h2>Problem(s) encountered:</h2></b>
        <ul>';
        foreach ($errors as $error)
        {
            echo "<li><span style='color: red;'>{$error}</span></li>";
        }
        echo "</ul>
		<button><a href='javascript:history.back()' class='button2'>   Go Back To Previous Step</a>   </button>";
        require_once('installer_foot.php');
        exit;
    }
    // Try to establish DB connection first...
    echo 'Attempting DB connection...<br />';
    require_once("class/class_db_mysqli.php");
    $db = new database();
    $db->configure($db_hostname, $db_username, $db_password, $db_database);
    $db->connect();
    $c = $db->connection_id;
    // Done, move on
    echo '... Successful.<br />';
    echo 'Writing game config file...<br />';
    echo 'Write Config...<br />';
    $code = md5((string)rand(1, 100000000000));
    if (file_exists('config.php'))
    {
        unlink('config.php'); 
    }
    $e_db_hostname = addslashes($db_hostname);
    $e_db_username = addslashes($db_username);
    $e_db_password = addslashes($db_password);
    $e_db_database = addslashes($db_database);
    $lit_config = '$_CONFIG';
    $config_file =
            <<<EOF
<?php
            {$lit_config} = array(
	'hostname' => '{$e_db_hostname}',
	'username' => '{$e_db_username}',
	'password' => '{$e_db_password}',
	'database' => '{$e_db_database}',
	'persistent' => 0,
	'driver' => '{$db_driver}',
	'code' => '{$code}',
);
?>
EOF;
    $f = fopen('config.php', 'w');
    fwrite($f, $config_file);
    fclose($f);
    echo '... file written.<br />';
    echo 'Writing base database schema...<br />';
    
	$filename = __DIR__ . "/sql/{$sqlname}.sql";
$templine = '';
// Read in entire file
$lines = file($filename);
// Loop through each line
foreach ($lines as $line)
{
// Skip it if it's a comment
if (substr($line, 0, 2) == '--' || $line == '')
    continue;

// Add this line to the current segment
$templine .= $line;
// If it has a semicolon at the end, it's the end of the query
if (substr(trim($line), -1, 1) == ';')
{
    // Perform the query
   // mysqli_query($templine) or print('Error performing query \'<strong>' . $templine . '\': ' . mysql_error() . '<br /><br />');
    $db->query($templine);
		
	// Reset temp variable to empty
    $templine = '';
}
}
    // The SQL file seeds cron_times with fixed dates; start every tick from now
    // so the first page load doesn't catch up weeks of ticks.
    $db->query('UPDATE `cron_times` SET `last_run` = NOW()');
    echo '... done.<br />';
    echo 'Writing game configuration...<br />';
    $ins_username =
            $db->escape(htmlentities($adm_username, ENT_QUOTES, 'ISO-8859-1'));
    // password_hash() carries its own salt, so pass_salt stays empty
    $e_salt = '';
    $e_encpsw = $db->escape(hash_user_password($adm_pswd));
    $ins_email = $db->escape($adm_email);
    $IP = $db->escape($_SERVER['REMOTE_ADDR']);
	$ins_money =
            $db->escape(htmlentities($game_money, ENT_QUOTES, 'ISO-8859-1'));
	$ins_crystals =
            $db->escape(htmlentities($game_crystals, ENT_QUOTES, 'ISO-8859-1'));
	$ins_register =
            $db->escape($game_register);
    $ins_demo =
            $db->escape($game_demo);
    $ins_currsymb =
            $db->escape($game_currsymb);
    $ins_currcode =
            $db->escape($game_currcode);
	$ins_famchoice =
            $db->escape(htmlentities($game_famchoice, ENT_QUOTES, 'ISO-8859-1'));
	$ins_fam1 =
            $db->escape(htmlentities($game_fam1, ENT_QUOTES, 'ISO-8859-1'));
	$ins_fam2 =
            $db->escape(htmlentities($game_fam2, ENT_QUOTES, 'ISO-8859-1'));
	$ins_fam3 =
            $db->escape(htmlentities($game_fam3, ENT_QUOTES, 'ISO-8859-1'));
	$ins_fam4 =
            $db->escape(htmlentities($game_fam4, ENT_QUOTES, 'ISO-8859-1'));
    $ins_game_name =
            $db->escape(htmlentities($game_name, ENT_QUOTES, 'ISO-8859-1'));
    $ins_game_desc =
            $db->escape(htmlentities($description, ENT_QUOTES, 'ISO-8859-1'));
    $ins_paypal = $db->escape($paypal);
    $ins_game_owner =
            $db->escape(htmlentities($owner, ENT_QUOTES, 'ISO-8859-1'));
    $db->query(
            "INSERT INTO `users`
             (`username`, `login_name`, `userpass`, `level`, `money`,
             `crystals`, `donatordays`, `user_level`, `energy`, `maxenergy`,
             `will`, `maxwill`, `brave`, `maxbrave`, `hp`, `maxhp`, `location`,
             `gender`, `signedup`, `email`, `bankmoney`, `lastip`,
             `lastip_signup`, `pass_salt`, `display_pic`, `staffnotes`, `voted`, `user_notepad`,`account_type`,
             `guild`, `attack_image`)
             VALUES ('{$ins_username}', '{$ins_username}', '{$e_encpsw}', 1,
             100, 0, 0, 2, 12, 12, 100, 100, 5, 5, 100, 100, 1,
             '{$adm_gender}', " . time()
                    . ", '{$ins_email}', -1, '$IP', '$IP',
             '{$e_salt}', '', '', '', '', 'Staff', '', '')");
	        
			
    $i = $db->insert_id();
    $db->query(
            "INSERT INTO `userstats`
    		 VALUES($i, 10, 10, 10, 10, 10)");
    $db->query(
            "INSERT INTO `settings`
             VALUES(NULL, 'game_name', '{$ins_game_name}', 'string')");
    $db->query(
            "INSERT INTO `settings`
             VALUES(NULL, 'game_owner', '{$ins_game_owner}', 'string')");
    $db->query(
            "INSERT INTO `settings`
             VALUES(NULL, 'paypal', '{$ins_paypal}', 'string')");
    $db->query(
            "INSERT INTO `settings`
             VALUES(NULL, 'game_description', '{$ins_game_desc}', 'string')");
    // The address the game was installed at, for absolute links such as the PayPal return
    // and notify addresses. Staff can change it in Basic Settings.
    $site_url = parse_site_url(game_url_scheme() . '://' . (string)($_SERVER['HTTP_HOST'] ?? '')
            . str_replace('\\', '/', dirname((string)($_SERVER['SCRIPT_NAME'] ?? '/'))));
    $ins_site_url = $db->escape($site_url !== null ? $site_url[0] . '://' . $site_url[1] : '');
    $db->query(
            "UPDATE `settings`
             SET `conf_value` = '{$ins_site_url}'
             WHERE `conf_name` = 'site_url'");
	$db->query(
            "INSERT INTO `settings`
             VALUES(NULL, 'money', '{$ins_money}', 'string')");
	$db->query(
            "INSERT INTO `settings`
             VALUES(NULL, 'crystals', '{$ins_crystals}', 'string')");
	$db->query(
            "INSERT INTO `settings`
             VALUES(NULL, 'game_register', '{$ins_register}', 'string')");
	$db->query(
            "INSERT INTO `settings`
             VALUES(NULL, 'game_demo', '{$ins_demo}', 'string')");
    $db->query(
            "INSERT INTO `settings`
             VALUES(NULL, 'currsymb', '{$ins_currsymb}', 'string')");
    $db->query(
            "INSERT INTO `settings`
             VALUES(NULL, 'currcode', '{$ins_currcode}', 'string')");
	 $db->query(
            "INSERT INTO `settings`
             VALUES(NULL, 'famchoice', '{$ins_famchoice}', 'string')");
			 
	 $db->query(
            "INSERT INTO `settings`
             VALUES(NULL, 'fam1', '{$ins_fam1}', 'string')");
 $db->query(
            "INSERT INTO `settings`
             VALUES(NULL, 'fam2', '{$ins_fam2}', 'string')");
 $db->query(
            "INSERT INTO `settings`
             VALUES(NULL, 'fam3', '{$ins_fam3}', 'string')");
 $db->query(
            "INSERT INTO `settings`
             VALUES(NULL, 'fam4', '{$ins_fam4}', 'string')");
     $db->query(
            "INSERT INTO `users_roles`
    		 VALUES(NULL,$i,1)");
    echo '... Done.<br />';
    $path = dirname($_SERVER['SCRIPT_FILENAME']);
    echo "
    <h2>Installation Complete!</h2>
    <hr />
    <h3>Cron Info</h3>
    <br />
    This is the cron info you need for section <b>1.2 Cronjobs</b> of the installation instructions.<br />
    <pre>
<h2> Your cronjobs must match like these below </h2><br><br><small>
    * * * * * php -q $path/crons/CronHandler.php cron=minute-1 code=$code > $path/crons/logs/cron-minute-1.log
    */5 * * * * php -q $path/crons/CronHandler.php cron=minute-5 code=$code > $path/crons/logs/cron-minute-5.log
    0 * * * * php -q $path/crons/CronHandler.php cron=hour-1 code=$code > $path/crons/logs/cron-hour-1.log
    0 0 * * * php -q $path/crons/CronHandler.php cron=day-1 code=$code > $path/crons/logs/cron-day-1.log
    </small></pre><br>
    Alternatively, you can toggle the \"Use Timestamps Instead of Cron Jobs\" option in the Basic Settings on the Staff Panel to use timestamps instead.<br><br>
    Note: You <em>must</em> use one <strong>or</strong> the other. Using neither will mean no ticks/refills, etc., and using both will mean double updates. 
       ";
    echo '<h3>Installer Security </h3>
    Attempting to remove installer... ';
	$source_file = 'installer.php';
	$header_file = 'installer_head.php';
	$footer_file = 'installer_foot.php';
// Folder name from the form: letters, digits, - and _ only, so it stays inside the game folder
$backup_dir = preg_replace('/[^A-Za-z0-9_-]/', '', (string) ($_POST['install_file'] ?? ''));
if ($backup_dir === '')
{
    $backup_dir = 'installer_backup';
}
if (!is_dir($backup_dir))
{
    mkdir($backup_dir, 0700);
}
// Always lock the install, whether or not the move below works
@touch(__DIR__ . '/installer.lock');
$destination_path = "{$backup_dir}/";
rename($source_file, $destination_path . pathinfo($source_file, PATHINFO_BASENAME));

$header_path = "{$backup_dir}/";
rename($header_file, $header_path . pathinfo($header_file, PATHINFO_BASENAME));

$footer_path = "{$backup_dir}/";
rename($footer_file, $footer_path . pathinfo($footer_file, PATHINFO_BASENAME));






    $success = !file_exists('./installer.php');


    echo "<h1><span style='color: "
            . ($success ? "green;'>3 files Moved To $destination_path " : "red;'>Failed")
            . '</span><br />';
    if (!$success)
    {
        echo 'Attempting to lock installer... ';
        @touch('./installer.lock');
        $success2 = file_exists('installer.lock');
        echo "<h1><span style='color: "
                . ($success2 ? "green;'>Succeeded" : "red;'>Failed")
                . '</span><br />';
        if ($success2)
        {
            echo "<span style='font-weight: bold;'>"
                    . 'You should now remove installer.php from your server.'
                    . '</span>';
        }
        else
        {
            echo "<span style='font-weight: bold; font-size: 20pt;'>"
                    . 'YOU MUST REMOVE installer.php '
                    . 'from your server.<br />'
                    . 'Failing to do so will allow other people '
                    . 'to run the installer again and potentially '
                    . 'mess up your game entirely.' . '</span>';
        }
    }
    else
    {
		echo "<center>";
		require_once("$destination_path/installer_head.php");
        require_once("$destination_path/installer_foot.php");
        $index_file =
            <<<EOF
<style type="text/css">
<!--
}
BODY {
FONT-SIZE: 20px; 
CURSOR: default; 
COLOR: #9699BA; 
BACKGROUND-color: #9FA1B2; 
FONT-FAMILY:  verdana, arial, helvetica, sans-serif; 
TEXT-DECORATION: none;
}
TABLE {
FONT-SIZE: 12px; 
COLOR: #9699BA;
BACKGROUND-color: #F2F3FF; 
FONT-FAMILY:  verdana, arial, helvetica, sans-serif; 
TEXT-DECORATION: none
}
-->
</style>
</HEAD>
<BODY leftmargin="0" topmargin="0" marginwidth="0" marginheight="0" style="color: #FF0000; background-color: #000000">
<br><br><br><ol>
  <div align="center">
    <center>
    <TABLE bgcolor=#A1A3B1 borderColorDark=#0000FF borderColorLight=#FFFF00 border=1 CELLPADDING=3 style="border-collapse: collapse" bordercolor="#000000">
  <tr>
    <th scope="col" bgcolor="#FF0000" bordercolor="#000000">
    <font face="Verdana" color="#FFFF00" size="3">Restricted Access</font></th>
  </tr>
  <tr>
    <td bgcolor="#FF0000" align="center" bordercolor="#000000"><center>
    <font face="Verdana" color="#FFFF00">You are not authorized to view this page.<br>
                Please redirect to an unrestricted page.</font></center>
     </td>
  </tr>
  </tr></center>
  </div>
  <table>
</table></ol>
<script language=JavaScript>
var message="";
function clickIE() {if (document.all) {(message);return false;}}
function clickNS(e) {if 
(document.layers||(document.getElementById&&!document.all)) {
if (e.which==2||e.which==3) {(message);return false;}}}
if (document.layers) 
{document.captureEvents(Event.MOUSEDOWN);document.onmousedown=clickNS;}
else{document.onmouseup=clickNS;document.oncontextmenu=clickIE;}
document.oncontextmenu=new Function("return false")
</script>
<script language="JavaScript1.2">
function disableselect(e){
return false
}
function reEnable(){
return true
}
document.onselectstart=new Function ("return false")
if (window.sidebar){
document.onmousedown=disableselect
document.onclick=reEnable
}
</script>
EOF;
     $f = fopen("$destination_path/index.php", 'w');
    fwrite($f, $index_file);
    fclose($f);
        exit;
		
    }
	
}

require_once('installer_foot.php');