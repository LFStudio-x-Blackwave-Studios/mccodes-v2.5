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

// PHP 8 Fix: Ensure connection variables exist from globals
global $db, $ir, $h; 

// PHP 8 Fix: Check if 'page' key exists before reading it to avoid Warning: Undefined array key
$page = $_GET['page'] ?? '';

if (!$page) {

    echo "<p class=\"heading\">Add Search Outcomes</p><br><br>
	<a href=\"outcomehelp.php\" target=\"_blank\">[ OUTCOME HELP LIST AND OTHER INFORMATION ]</a>";

    echo "<p class=\"heading_sm\" style=\"color: #ff0000;\">Add Search Area Outcomes</p>
    <form action=\"addsoutcomes.php?page=addsearchoutcome\" method=\"post\">".request_csrf_html('staff_addsoutcome')."<table style=\"border: solid #292929 0px;\">
    <tr><td><p style=\"text-align: left; font-weight: bold; margin: 0 0 0 0;\">Area Image Name</p><br>This is the name you gave your Map image when you set up the area dont include the .jpg or .png or other extension</td></tr><td><input type=\"text\" size=\"20\" name=\"area\" /><br></td></tr>
    <tr><td><p style=\"text-align: left; font-weight: bold; margin: 0 0 0 0;\">Chance (1 to 1000):</p></td></tr><td><input type=\"text\" size=\"20\" name=\"chance\" /><br>
	<br><small>Each search draws a number from 1 to 1000. Only outcomes whose chance is at least that number can happen, and one of those is picked at random. So a higher chance means the outcome comes up more often: 1000 can happen on any search, 50 only on about 1 search in 20. Use a low number for something rare.</small></td></tr>
    <tr><td><p style=\"text-align: left; font-weight: bold; margin: 0 0 0 0;\"><br><br>Area Outcome Type</td></tr> 
    <tr><td><p style=\"text-align: left; font-weight: bold; margin: 0 0 0 0;\"> <select name=\"type\">
    <option value=\"good\">GOOD OUTCOME</option>
    <option value=\"bad\">BAD OUTCOME</option>
    <option value=\"neutral\">NEUTRAL OUTCOME</option>
    </select></td></tr>
    <tr><td><p style=\"text-align: left; font-weight: bold; margin: 0 0 0 0;\"><br><br>Outcome Message:<br><small>Try add as much Information here as you can for the user to Read </small></p></td></tr><td><textarea name=\"outcome\" cols=\"50\" rows=\"4\"></textarea></td></tr>
    <tr><td><p style=\"text-align: left; font-weight: bold; margin: 0 0 0 0;\"><br><br>SQLSYNTAX<br> <small>Dont use this if your adding a NEUTRAL OUTCOME leave it blank: use the HELP SECTION top of page</small></p></td></tr><td><textarea name=\"sqlsyntax\" cols=\"50\" rows=\"4\"></textarea></td></tr>
    <tr><td></td></tr><td><p style=\"text-align: left; margin: 0 0 0 0;\"><input type=\"submit\" value=\"Add Outcome\" /></p></td></tr></table></form>";
    
    $h->endpage();

} elseif ($page === "addsearchoutcome") {
    staff_csrf_stdverify('staff_addsoutcome', 'addsoutcomes.php');

    // PHP 8 Fix: extract and sanitize the variables from $_POST instead.
    $area      = trim($_POST['area'] ?? '');
    $chance    = (int)($_POST['chance'] ?? 0); // Cast to int for safety
    $type      = trim($_POST['type'] ?? '');
    $outcome   = trim($_POST['outcome'] ?? '');
    $sqlsyntax = trim($_POST['sqlsyntax'] ?? '');
  
    if (empty($area)) {
        sitemsg("Admin Panel", "addsoutcomes.php", "You didn't enter an Area name?");
        exit;
    }

    if (empty($chance)) {
        sitemsg("Admin Panel", "addsoutcomes.php", "You didn't enter a relative Chance?");
        exit;
    }

    if (empty($type)) {
        sitemsg("Admin Panel", "addsoutcomes.php", "No Outcome type was given?");
        exit;
    }
	
    if (empty($outcome)) {
        sitemsg("Admin Panel", "addsoutcomes.php", "No Outcome Message was entered?");
        exit;
    }

    // Escape values securely via McCodes engine wrapper
    $escaped_area      = "'" . $db->escape($area) . "'";
    $escaped_chance    = $chance; // Int value, no quotes needed
    $escaped_type      = "'" . $db->escape($type) . "'";
    $escaped_outcome   = "'" . $db->escape($outcome) . "'";
    $escaped_sqlsyntax = "'" . $db->escape($sqlsyntax) . "'";

    // Execute query via McCodes built-in database framework
    $query = $db->query("
        INSERT INTO s_outcomes (`area`, `chance`, `type`, `outcome`, `sqlsyntax`) 
        VALUES ($escaped_area, $escaped_chance, $escaped_type, $escaped_outcome, $escaped_sqlsyntax)
    ");
    
    if (!$query) {
        die("Database Error: " . ($db->error ?? 'Unknown error'));
    }
        
    sitemsg("Admin Panel", "addsoutcomes.php", htmlspecialchars($area) . " Outcomes Added Successfully");
    
} else {
    header("Location: addsoutcomes.php");
    exit;
}
?>
