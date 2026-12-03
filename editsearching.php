<?php

/*
Searches editor illusions 2026
*/

require_once("sglobals.php");
// Search area setup is for administrators only (staff-written outcomes run as SQL on every search)
if (!check_access('administrator')) {
    echo 'You cannot access this area.
    <br />&gt; <a href="staff.php">Go Back</a>';
    $h->endpage();
    exit;
}
global $db, $h, $ir;

//$menuhide = 1;
/*if ($me['staff'] < ADMIN)
  sitemsg("Admin Panel", "index.php", "You do <b>NOT</b> have access to this page!");*/

// PHP 8+ Fix: Safe check for $_GET parameters to prevent 'Undefined array key' warnings
$page = $_GET['page'] ?? '';

if (!$page) {
  // PHP 8+ Fix: Ensure variable fallback for dropdown functions that expect a parameter row
  $row = ['id' => ''];

  echo "<p class=\"heading\">Admin Panel</p>";
  echo "<p class=\"heading_sm\" style=\"color: #ff0000;\">Edit Search Area </p>
  <form action=\"editsearching.php?page=startoutcomeedit\" method=\"post\"><table style=\"border: solid #292929 0px;\">
  <tr><td><p style=\"text-align: right; font-weight: bold; margin: 0 0 0 0;\">Choose Area:</p></td><td>".sareas_dropdown($row,'id')."<input type=\"submit\" value=\"View\" /></p></td></tr></table></form>
  <form action=\"editsearching.php?page=startoutcomeedit\" method=\"post\"><table style=\"border: solid #292929 0px;\"></tr></td>
   <tr><td><p style=\"text-align: right; font-weight: bold; margin: 0 0 0 0;\">or By Level:</p></td><td>".sarealevel_dropdown($row,'id')."<input type=\"submit\" value=\"View\" /></p></td></tr></table></form>
  <form action=\"editsearching.php?page=startoutcomeedit\" method=\"post\"><table style=\"border: solid #292929 0px;\"></tr></td></table></form>";
  $h->endpage();
}
elseif ($page === "startoutcomeedit") {
  // PHP 8+ Fix: Enforce standard data gathering from $_POST instead of obsolete 'mkglobal'
  $id = intval($_POST['id'] ?? 0);
  
  // PHP 8+ Fix: Upgraded legacy mysql_query to native framework OOP database query
  $res = $db->query("SELECT url, display, display_name, level, description, Locked FROM s_areas WHERE id = $id") or die($db->error ?? 'Query Failed');
  $row = $res->fetch_array() ?: ['display_name' => '', 'Locked' => 'Locked'];
  $row['display_name'] = htmlspecialchars((string)$row['display_name'], ENT_QUOTES);
  $row['Locked'] = htmlspecialchars((string)$row['Locked'], ENT_QUOTES);

  echo "<p class=\"heading\">Admin Panel</p>";
  echo "<p class=\"heading_sm\" style=\"color: #ff0000;\">Editing {$row['display_name']} Search Area</p>
  <form action=\"editsearching.php?page=editsearchoutcome\" method=\"post\"><table style=\"border: solid #292929 0px;\">
  ".request_csrf_html('staff_editsarea')."
   <input type='hidden' name='id' value='{$id}' />
  <tr><td><p style=\"text-align: left; font-weight: bold; margin: 0 0 0 0;\">Area Name</p></td></tr><td><input type=\"text\" size=\"20\" name=\"display_name\" value=\"".htmlspecialchars($row['display_name'] ?? '')."\" ></td></tr>
  <tr><td><p style=\"text-align: left; font-weight: bold; margin: 0 0 0 0;\">Area URL:</p></td></tr><tr><td><input type=\"text\" size=\"20\" name=\"url\" value=\"".htmlspecialchars($row['url'] ?? '')."\"></td></tr>
   <tr><td><p style=\"text-align: left; font-weight: bold; margin: 0 0 0 0;\">Area Level:</p></td></tr><tr><td><input type=\"number\" size=\"20\" name=\"level\" value=\"".htmlspecialchars($row['level'] ?? '')."\"></td></tr>
<tr><td><p style=\"text-align: left; font-weight: bold; margin: 0 0 0 0;\">Area Locked or Unlocked ?</p></td></tr><td>";
if ($row['Locked'] == 'Unlocked') {
	echo"
<select name='Locked' type='dropdown'>
	<option>{$row['Locked']}</option>
    			<option>Locked</option>
   </select></td></tr>";
}
else {
	echo"
<select name='Locked' type='dropdown'>
	<option>{$row['Locked']}</option>
    			<option>Unlocked</option>
   </select></td></tr>";
}
echo"
  <tr><td><p style=\"text-align: left; font-weight: bold; margin: 0 0 0 0;\">Area Description:</p></td></tr><tr><td><textarea name=\"description\" cols=\"50\" rows=\"4\">".htmlspecialchars($row['description'] ?? '')."</textarea></td></tr>
    <tr><td><p style=\"text-align: left; font-weight: bold; margin: 0 0 0 0;\">Area Image URL</p></td></tr><td><input type=\"text\" size=\"30\" name=\"display\" value=\"".htmlspecialchars($row['display'] ?? '')."\"><br /></td></tr>
  <tr><td><p style=\"text-align: left; font-weight: bold; margin: 0 0 0 0;\">Area Image Thumbnail Display</p></td></tr><td><left><img src=\"".htmlspecialchars($row['display'] ?? '')."\" height=100 width=100></left></td></tr>
  <tr><td><p style=\"text-align: left; margin: 0 0 0 0;\"><input type=\"submit\" value=\"Edit Area\" /></p></td></tr></table></form>
  ";
  $h->endpage();
}
elseif ($page === "editsearchoutcome") {
  staff_csrf_stdverify('staff_editsarea', 'editsearching.php');
  // PHP 8+ Fix: Gather explicitly structured array properties from $_POST
  $id           = intval($_POST['id'] ?? 0);
  $url          = trim($_POST['url'] ?? '');
  $display      = trim($_POST['display'] ?? '');
  $display_name = trim($_POST['display_name'] ?? '');
  $level        = (int)($_POST['level'] ?? 0);
  $description  = trim($_POST['description'] ?? '');
  $Locked       = trim($_POST['Locked'] ?? '');

  if (empty($display)) {
    sitemsg("Admin Panel", "editsearching.php", "You didn't enter a Menu Name?");
  }
  if (empty($display_name)) {
    sitemsg("Admin Panel", "editsearching.php", "No Display Name was given?");
  }
  if (empty($level)) {
    sitemsg("Admin Panel", "editsearching.php", "No Area Level was entered?");
  }
  if (empty($description)) {
    sitemsg("Admin Panel", "editsearching.php", "No Outcome notices was given?");
  }
	
  // PHP 8+ Fix: Run properties safely through framework sqlesc format mapping
 /* 
  $esc_url      = sqlesc($url);
  $esc_display  = sqlesc($display);
  $esc_name     = sqlesc($display_name);
  $esc_level    = sqlesc($level);
  $esc_desc     = sqlesc($description);
  $esc_Locked   = sqlesc($Locked);
*/

if (method_exists($db, 'escape')) {
        $url      = $db->escape($url);
        $display    = $db->escape($display);
        $name      = $db->escape($display_name);
		$desc   = $db->escape($description);
        $Locked = $db->escape($Locked);
    } else {
        $url      = $db->real_escape_string($url);
        $display    = $db->real_escape_string($display);
        $name      = $db->real_escape_string($display_name);
		$desc   = $db->real_escape_string($description);
        $Locked = $db->real_escape_string($Locked);
    }
	
$db->query("UPDATE s_areas SET url = '{$url}', display = '{$display}', display_name = '{$name}', level = {$level}, description = '{$desc}', Locked = '{$Locked}' WHERE id = {$id}") 
    or die($db->error ?? 'Query Failed');
    
  echo"<h1><center>".htmlspecialchars($display_name)." Edited successfully</h1><br><br><br>
  <a href='editsearching.php'> Return to Editing Page</a>";
  $h->endpage();
}

else {
  header("Location: editsearching.php");
  exit;
  

}

?>
