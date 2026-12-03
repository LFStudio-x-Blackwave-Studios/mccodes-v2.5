<?php

/*
* add search Outcomes
* illusions 2026
*/

require_once("sglobals.php");
// Search area setup is for administrators only (staff-written outcomes run as SQL on every search)
if (!check_access('administrator')) {
    echo 'You cannot access this area.
    <br />&gt; <a href="staff.php">Go Back</a>';
    $h->endpage();
    exit;
}
global $db, $ir, $h;

// PHP 8+ Fix: Safe check for $_GET parameters to prevent 'Undefined array key' warnings
$page = $_GET['page'] ?? '';

if (!$page) {

 echo "<p class=\"heading_sm\" style=\"color: #ff0000;\">Add Search Area</p><br><a href=\"createsearchareas.php\" target=\"_blank\">[ CREATE SEARCH AREA HELP LIST ]</a><br>Opens New Page<br>
  <form action=\"addsareas.php?page=addsearcharea\" method=\"post\">".request_csrf_html('staff_addsarea')."<table style=\"border: solid #292929 0px;\">
  <tr><td><p style=\"text-align: left; font-weight: bold; margin: 0 0 0 0;\"><br><br>Area Name: <small>Keep the name short Example <font color=blue>Highlander</font></small></p></td></tr><td><input type=\"text\" size=\"20\" name=\"display_name\"></td></tr>
    <tr><td><p style=\"text-align: left; font-weight: bold; margin: 0 0 0 0;\"><br>Area URL: <small>This name should also be the same as the <font color=blue>Image Url</font> but without the .jpg extension</small></p></td></tr><td><input type=\"text\" size=\"20\" name=\"url\" /></td></tr>
	<tr><td><p style=\"text-align: left; font-weight: bold; margin: 0 0 0 0;\"><br>Area Level:<small> Level 1 all users can see the map, Level 5 anyone below that level cant see that map and so on.</small><br></p></td></tr><td><input type=\"number\" size=\"20\" name=\"level\" /></td></tr>
  <tr><td><p style=\"text-align: left; font-weight: bold; margin: 0 0 0 0;\"><br>Area Image Url: <small>This name should also be the same as the <font color=blue>Area Url</font> but with the .jpg extension </small></p></td></tr><td><input type=\"text\" size=\"40\" name=\"display\" value=\"images/sareas/imagename.jpg\"><font color=black></font> <button><a href='sareauploader.php' class='button2' target='_blank'>  Upload/Edit/Remove Sarea Images</a> </button></td></tr>
  <tr><td><p style=\"text-align: left; font-weight: bold; margin: 0 0 0 0;\"><br>Area Locked or Unlocked?</td></tr> 
<tr><td><p style=\"text-align: left; font-weight: bold; margin: 0 0 0 0;\"> <select name=\"Locked\">
  <option value=\"locked\">Locked</option>
  <option value=\"unlocked\">Unlocked</option>
  </select></td></tr>
  <tr><td><p style=\"text-align: left; font-weight: bold; margin: 0 0 0 0;\">Area Description:</p></td></tr><td><textarea name=\"description\" cols=\"50\" rows=\"4\"></textarea></td></tr>
  <tr><td></td><td><p style=\"text-align: left; margin: 0 0 0 0;\"><input type=\"submit\" value=\"Add Area\" /></p></td></tr></table></form>
  ";
  $h->endpage();

} elseif ($page === "addsearcharea") {
    staff_csrf_stdverify('staff_addsarea', 'addsareas.php');

    // PHP 8+ Fix: Replaced obsolete 'mkglobal' assignment pattern with direct $_POST checks 
    $url          = trim($_POST['url'] ?? '');
    $display      = trim($_POST['display'] ?? '');
    $level        = (int)($_POST['level'] ?? 0); // Cast to integer for security/safety
    $display_name = trim($_POST['display_name'] ?? '');
    $description  = trim($_POST['description'] ?? '');
    $Locked       = trim($_POST['Locked'] ?? '');

    if (empty($url)) {
        sitemsg("Admin Panel", "addsareas.php", "What Searching Area Name was that again?"); 
        exit;
    }
    if (empty($display)) {
        sitemsg("Admin Panel", "addsareas.php", "We Need a name for this area");
        exit;
    }
    if (empty($level)) {
        sitemsg("Admin Panel", "addsareas.php", "What Level is this area");
        exit;
    }
    if (empty($display_name)) {
        sitemsg("Admin Panel", "addsareas.php", "Display Name not given");
        exit;
    }
    if (empty($description)) {
        sitemsg("Admin Panel", "addsareas.php", "No Description Given");
        exit;
    }
    if (empty($Locked)) {
        sitemsg("Admin Panel", "addsareas.php", "is this area Locked or Unlocked ?");
        exit;
    }
	
    // PHP 8+ Fix: Bypassed broken 'sqlesc' and manually escaped values using the active database object
    $escaped_url          = "'" . $db->escape($url) . "'";
    $escaped_display      = "'" . $db->escape($display) . "'";
    $escaped_level        = $level; // It's an integer, no quotes needed
    $escaped_display_name = "'" . $db->escape($display_name) . "'";
    $escaped_description  = "'" . $db->escape($description) . "'";
    $escaped_Locked       = "'" . $db->escape($Locked) . "'";
	
    $query = $db->query("
        INSERT INTO s_areas (`url`, `display`, `level`, `display_name`, `description`, `Locked`) 
        VALUES ($escaped_url, $escaped_display, $escaped_level, $escaped_display_name, $escaped_description, $escaped_Locked)
    ");
    
    if (!$query) {
        die("Database Query Failed: " . ($db->error ?? 'Unknown error'));
    }
        
    sitemsg("Admin Panel", "addsareas.php", htmlspecialchars($display_name) . " Added Successfully");
} else {
    header("Location: addsareas.php");
    exit;
}
?>
