<?php
include "globals.php";

// Initialize missing variables to prevent PHP 8+ undefined warnings
$_GET['ID'] = isset($_GET['ID']) ? (int)$_GET['ID'] : 0;
$_GET['delsel'] = isset($_GET['delsel']) ? (int)$_GET['delsel'] : 0;
$_POST['box'] = isset($_POST['box']) ? $_POST['box'] : [];
$_POST['announceSubmit'] = isset($_POST['announceSubmit']) ? $_POST['announceSubmit'] : null;
$_POST['legend'] = isset($_POST['legend']) ? $_POST['legend'] : '';
$_POST['announcementValue'] = isset($_POST['announcementValue']) ? $_POST['announcementValue'] : '';

if($ir['user_level'] > 1 && $_GET['ID'] > 0){
	$ancments = $db->query("SELECT * FROM announcements WHERE a_time > {$_GET['ID']}"); 
	$ancs = $db->num_rows($ancments);
	$db->query("DELETE FROM announcements WHERE a_time={$_GET['ID']}"); 
	$db->query("UPDATE users SET new_announcements=new_announcements-1 WHERE new_announcements>$ancs");
}

if($ir['user_level'] > 1 && $_GET['delsel'] == 3){
	$box = $_POST['box'];
	if (is_array($box)) {
		// FIXED: Replaced removed each() with a modern foreach loop
		foreach ($box as $val) {
			$val = (int)$val; // Secure typecasting
			$ancments = $db->query("SELECT * FROM announcements WHERE a_time > $val"); 
			$ancs = $db->num_rows($ancments);
			$db->query("DELETE FROM announcements WHERE a_time=$val"); 
			$db->query("UPDATE users SET new_announcements=new_announcements-1 WHERE new_announcements>$ancs");
		}
	}
}

if ($ir['user_level'] > 1) {
	print "<center><b><a href='staff.php?action=announce'>Add Announcement</a></b></center><br/><br/>";
	print "Non-staff announcements are added below:<br />";
}

if ($ir['user_level'] > 1) {
	if ($_POST['announceSubmit']) {
		// FIXED: Replaced legacy htmlspecialchars syntax
		$announcementValue = htmlspecialchars($_POST['announcementValue'], ENT_QUOTES, 'UTF-8');
		$legendValue = htmlspecialchars($_POST['legend'], ENT_QUOTES, 'UTF-8');
		
		// FIXED: Replaced legacy string literal replacement with a clean native function
		$announcementValue = str_replace("\n", "<br />", $announcementValue);
		
		$db->query("INSERT INTO stafflog (user, ip, action, time) VALUES ('".$ir['userid']."', '".htmlspecialchars($_SERVER['REMOTE_ADDR'], ENT_QUOTES, 'UTF-8')."', 
		'{$ir['username']} added to announcements.', '".time()."')");
		
		$db->query("INSERT INTO announcements (a_text, a_time, poster, legend) VALUES('".$announcementValue."', unix_timestamp(), '{$ir['username']}', '{$legendValue}')");
		$db->query("UPDATE users SET new_announcements=new_announcements+1");
		
		print "Announcement added. Do not refresh the page or you will duplicate the announcement.<br />";
	} else {
		print "Add an announcement:<br />
		Please try to make sure the announcement is concise and covers everything you want it to.
		<form action='announcements.php' method='post'>
		Announcement text:<br />
		Header Name: <input type='text' name='legend'/><br /><br />
		<textarea name='announcementValue' rows='10' cols='60'></textarea><br />
		<input type='submit' value='Add Announcement' name='announceSubmit' /></form>";
	}
}

echo <<<OUT
<script type='text/javascript'>
function checkAll(field)
{
	for (var i = 0; i < field.length; i++)
		field[i].checked = true;

	var blah = document.getElementById('dell');
	if(blah) blah.disabled = false;
}

function uncheckAll(field)
{
	for (var i = 0; i < field.length; i++)
		field[i].checked = false;

	var blah = document.getElementById('dell');
	if(blah) blah.disabled = false;
}
</script>
OUT;

$ac = isset($ir['new_announcements']) ? (int)$ir['new_announcements'] : 0;
$q = $db->query("SELECT * FROM announcements ORDER BY a_time DESC");

print "<form action='announcements.php?delsel=3' method='post'>
<table width='80%' cellspacing='1' class='table'>
<tr>
<th>Time</th>
<th>Announcement</th>";
if($ir['user_level'] > 1){
	print "<th>Delete</th>";
}
print "</tr>";

while($r = $db->fetch_row($q))
{
	if($ac > 0)
	{
		$ac--;
		$new = "<br /><b>New!</b>";
	}
	else
	{
		$new = "";
	}
	
	// FIXED: Fallbacks for array elements to prevent PHP 8 Undefined Index errors
	$r['legend'] = isset($r['legend']) ? $r['legend'] : '';
	$r['a_text'] = isset($r['a_text']) ? $r['a_text'] : '';
	$r['poster'] = isset($r['poster']) ? $r['poster'] : 'Unknown';
	
	print "<tr><td valign=top>".date('F j Y, g:i:s a', $r['a_time']).$new."<br><br><b> {$r['poster']}</b><br><br></td><td valign=top><fieldset class='field_set'><legend class='legend'>{$r['legend']}</legend>{$r['a_text']}</fieldset></td>";
	if($ir['user_level'] > 1){
		print "<td><a href='announcements.php?ID={$r['a_time']}' >Delete </a> - <input type='checkbox' name='box[]' value='{$r['a_time']}' /></td>";
	}
	print "</tr>";
}
print "</table>";

if($ir['user_level'] > 1){
	print "<input type='submit' value='Delete Selected'/>";
}
print "</form>";

if(isset($ir['new_announcements']) && $ir['new_announcements'] > 0)
{
	// FIXED: Handled global $userid fallback safely
	$current_userid = isset($userid) ? (int)$userid : (int)$ir['userid'];
	$db->query("UPDATE users SET new_announcements=0 WHERE userid={$current_userid}");
}
$h->endpage();
?>
