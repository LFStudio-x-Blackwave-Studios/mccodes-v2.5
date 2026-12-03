<?php
declare(strict_types=1);
/**
 * MCCodes v2 by Dabomstew & ColdBlooded
 * 
 * Repository: https://github.com/davemacaulay/mccodesv2
 * License: MIT License
 */

include "sglobals.php";
include "config.php";
if (!check_access('administrator')) {
    echo 'You cannot access this area.
    <br />&gt; <a href="staff.php">Go Back</a>';
    $h->endpage();
    exit;
}

/**
 * The .sql files in upgrade/, by name without the extension. Only these can be run.
 * @return string[]
 */
function upgrade_sql_files(): array
{
    $names = [];
    foreach (glob(__DIR__ . '/upgrade/*.sql') ?: [] as $file) {
        $names[] = basename($file, '.sql');
    }
    sort($names);
    return $names;
}
?>
<html>
<style>

#odd {
background: #cdecde;
color: #000000;
font-family: arial,helvetica,sans-serif;
}

#even {
background: #fdefde;
color: #000000;
font-family: arial,helvetica,sans-serif;
}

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
    config();
    break;
}

/**
 * @param $highlight
 * @return void
 */
function menuprint($highlight): void
{
    $items =
            ['diag' => '1. Configuration',
                    'sql' => '2. Upgrading',];
    $c = 0;
    echo '<hr />';
    foreach ($items as $k => $v)
    {
        $c++;
        if ($c > 1)
        {
            echo ' > ';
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


function config(): void
{
    menuprint('input');
    echo "
    <h3>Upgrader/Updater Dbase Connection:</h3>
    <form action='upgrader.php?code=install' method='post'>
    " . request_csrf_html('staff_upgrader') . "
    <table width='75%' class='table' cellspacing='1' cellpadding='1' align='center'>
    		<tr>
    			<th colspan='2'>Database Config for Upgrades</th>
    		</tr>
    		<tr>
    			<td align='center'></td>
    			<td>
    				<input type='hidden' name='driver' id='even' value='mysqli' readonly>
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
    			<td><input type='text' name='password' id='odd' value='' /></td>
    		</tr>
    		<tr>
    			<td align='center'>
    				Database Name<br />
    				<small>The database should not have any other software using it.</small>
    			</td>
    			<td><input type='text' id='even' name='database' id='even' value='' /></td>
    		</tr>
			<td align='center'><b>SQL file name to use</b><br />This will be in the Upgrade folder</td>
	<td><select name='sqlname' id='odd'>";
    foreach (upgrade_sql_files() as $name) {
        $name = htmlspecialchars($name, ENT_QUOTES);
        echo "<option value='{$name}'>{$name}.sql</option>";
    }
    echo "</select></td>
		</tr>
	
	<th colspan='2'><br>";

if ($handle = opendir('./upgrade/')) {
    echo "SQL Files in your Upgrade Folder:\n\n";

    /* Correctly handling directory entries that may be considered falsy */
    while (false !== ($entry = readdir($handle))) {
        if ($entry === '.' || $entry === '..') {
            continue;
        }
        echo "<br><font color=green>" . htmlspecialchars($entry) . "\n</font>";
    }

    closedir($handle);
}
global $db,$h;
echo"<br></font><br><small><i>(From here you can choose to Upgrade or Update Existing Tables from the SQL files that you place in this folder)</small></i><br><br>

    		<tr>
    			<td colspan='2' align='center'>
    				<input type='submit' value='Upgrade' />
    			</td>
    		</tr>
    </table>
    </form>
       ";
	    $h->endpage();
	   exit();
	  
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
    staff_csrf_stdverify('staff_upgrader', 'upgrader.php?code=config');
    menuprint('sql');
   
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
        $errors[] = 'No Database hostname specified';
    }
    if (empty($db_username))
    {
        $errors[] = 'No Database username specified';
    }
    if (empty($db_database))
    {
        $errors[] = 'No Database database specified';
    }
    if (!function_exists($db_driver . '_connect'))
    {
        $errors[] = 'Invalid database driver specified';
    }
	$sqlname = is_string($_POST['sqlname'] ?? null) ? $_POST['sqlname'] : '';
	if ($sqlname === '')
    {
        $errors[] = 'No SQL name was Given';
    }
    elseif (!in_array($sqlname, upgrade_sql_files(), true))
    {
        // Only a file that is in the upgrade folder, by its exact name
        $errors[] = 'That SQL file is not in the upgrade folder';
    }
	
   
    if (count($errors) > 0)
    {
        echo 'Upgarde failed.<br />
        There were one or more problems with your input.<br />
        <br />
        <b>Problem(s) encountered:</b>
        <ul>';
        foreach ($errors as $error)
        {
            echo "<li><span style='color: red;'><h2>{$error}</h2></span></li>";
        }
		 global $db, $h;
        echo "</ul>
       <button><a href='upgrader.php?code=config' class='button2'>  Return to Upgrader Page</a>   </button>";
        $h->endpage();
        exit;
    }
	echo "
		<hr />
		<button><a href='index.php' class='button2'>  Back To Game</a>   </button> OR <button><a href='upgrader.php?code=config' class='button2'>  Add Another SQL</a>   </button>
		
		<hr />
   		";
    // Try to establish DB connection first...
    echo '<h2>Attempting DB connection...<br />';
    require_once("class/class_db_{$db_driver}.php");
    $db = new database();
    $db->configure($db_hostname, $db_username, $db_password, $db_database);
    $db->connect();
    $c = $db->connection_id;
    // Done, move on
global $db, $h;
    echo '<h1><font=green> Congrats Database has been updated</font></h1><br />';
	
    
	$filename = __DIR__ . "/upgrade/{$sqlname}.sql";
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
    echo "<b>...All tasks Completed <font color=green>" . htmlspecialchars($sqlname) . ".sql</font> was added to your database</b><br />";
	$h->endpage();
}

		
		


