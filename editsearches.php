<?php

/*
Searches editor illusions 2010
*/

require_once("sglobals.php");
// Search area setup is for administrators only (staff-written outcomes run as SQL on every search)
if (!check_access('administrator')) {
    echo 'You cannot access this area.
    <br />&gt; <a href="staff.php">Go Back</a>';
    $h->endpage();
    exit;
}

// Pull database connection into local scope
global $db;

$page = $_GET['page'] ?? '';

if (!$page) {

    echo "<p class=\"heading\">Admin Panel</p>";
    echo "<p class=\"heading_sm\" style=\"color: #ff0000;\">Edit Search Area Outcomes</p>
    <form action=\"editsearches.php?page=startoutcomeedit\" method=\"post\"><table style=\"border: solid #292929 0px;\">
    <tr><td><p style=\"text-align: right; font-weight: bold; margin: 0 0 0 0;\">Choose Area:</p></td><td>".soutcomes_dropdown($row ?? null,'id')."<input type=\"submit\" value=\"View\" /></p></td></tr></table></form>
    <form action=\"editsearches.php?page=startoutcomeedit\" method=\"post\"><table style=\"border: solid #292929 0px;\">
    <tr><td><p style=\"text-align: right; font-weight: bold; margin: 0 0 0 0;\">or Input ID:</p></td><td><input type=\"text\" name=\"id\" value=\"0\"><input type=\"submit\" value=\"View\" /></p></td></tr></table></form>
    <form action=\"editsearches.php?page=startoutcomeedit\" method=\"post\"><table style=\"border: solid #292929 0px;\">
    <tr><td><p style=\"text-align: right; font-weight: bold; margin: 0 0 0 0;\">Find NPC:</p></td><td>".searanpc_dropdown($row ?? null,'id')."<input type=\"submit\" value=\"View\" /></p></td></tr></table></form>
    <form action=\"editsearches.php?page=startoutcomeedit\" method=\"post\"><table style=\"border: solid #292929 0px;\">
    <tr><td><p style=\"text-align: right; font-weight: bold; margin: 0 0 0 0;\">Good:</p></td><td>".goodoutcomes_dropdown($row ?? null,'id')."<input type=\"submit\" value=\"View\" /></p></td></tr></table></form>
    <form action=\"editsearches.php?page=startoutcomeedit\" method=\"post\"><table style=\"border: solid #292929 0px;\">
    <tr><td><p style=\"text-align: right; font-weight: bold; margin: 0 0 0 0;\">Bad:</p></td><td>".badoutcomes_dropdown($row ?? null,'id')."<input type=\"submit\" value=\"View\" /></p></td></tr></table></form>
    <form action=\"editsearches.php?page=startoutcomeedit\" method=\"post\"><table style=\"border: solid #292929 0px;\">
    <tr><td><p style=\"text-align: right; font-weight: bold; margin: 0 0 0 0;\">Neutral:</p></td><td>".neutraloutcomes_dropdown($row ?? null,'id')."<input type=\"submit\" value=\"View\" /></p></td></tr></table></form>";

} elseif ($page == "startoutcomeedit") {
    
    // Support ID regardless of whether the dropdown used GET or POST
    $id = $_POST['id'] ?? $_GET['id'] ?? 0;
    
    // Safely cast to integer to prevent errors and ensure security
    $id = (int)$id;

    // Execute via standard engine query pattern
    $res = $db->query("SELECT * FROM s_outcomes WHERE id = {$id}");
    
    // Fetch result cleanly using the native engine methods
    if (method_exists($db, 'fetch_row')) {
        $row = $db->fetch_row($res);
    } elseif (is_object($res) && method_exists($res, 'fetch_assoc')) {
        $row = $res->fetch_assoc();
    } else {
        $row = mysqli_fetch_array($res, MYSQLI_ASSOC);
    }

    if (!$row) {
        $row = ['id' => $id, 'area' => '', 'chance' => '', 'type' => '', 'outcome' => '', 'sqlsyntax' => ''];
    }
    // Staff-written text goes back into form fields, so escape it
    foreach (['area', 'chance', 'type', 'outcome', 'sqlsyntax'] as $k) {
        $row[$k] = htmlspecialchars((string)($row[$k] ?? ''), ENT_QUOTES);
    }
    $row['id'] = (int)$row['id'];
    $csrf = request_csrf_html('staff_editsoutcome');

    echo "<p class='heading'>Admin Panel</p>";
    echo "<p class='heading_sm' style='color: #ff0000;'>Editing {$row['area']} Area Outcomes</p>
    <form action='editsearches.php?page=editsearchoutcome' method='post'><table style='border: solid #292929 0px;'>
    {$csrf}
    <input type='hidden' name='id' value='{$row['id']}' />
    <tr><td><p style='text-align: left; font-weight: bold; margin: 0 0 0 0;'>Area Image Name</p></td></tr><td><input type='text' size='20' name='area' value='{$row['area']}'/></td></tr>
    <tr><td><p style='text-align: left; font-weight: bold; margin: 0 0 0 0;'>Chance (1 to 1000, a higher chance comes up more often):</p></td></tr><td><input type='number' size='20' name='chance' value='{$row['chance']}'/></td></tr>
    <tr><td><p style='text-align: left; font-weight: bold; margin: 0 0 0 0;'>Search type:</p></td></tr><td><select name='type' type='dropdown'>
	<option>{$row['type']}</option>
    			<option>good</option>
    			<option>bad</option>
				<option>neutral</option>
    		</select> Your original Selection was {$row['type']}</td></tr>
    <tr><td><p style='text-align: left; font-weight: bold; margin: 0 0 0 0;'>Outcome Message:</p></td></tr><td>
    <textarea name='outcome' cols='70' rows='10' >{$row['outcome']}</textarea></td></tr>
    <tr><td><p style='text-align: left; font-weight: bold; margin: 0 0 0 0;'>Outcome Gains: [ Or Just enter NPC ID if youve chosen NPC ] <a href='npclist.php' target='blank'>[ FIND NPC TO ADD ]</a></p></td></tr><td>
    <textarea name='sqlsyntax' cols='70' rows='10' >{$row['sqlsyntax']}</textarea></td></tr>
    <tr><td></td></tr><td><p style='text-align: left; margin: 0 0 0 0;'><input type='submit' value='Edit Outcome' /><a href='editsearches.php'> Return to Choice Page</a></p></td></tr></table></form>";
 
} elseif ($page == "editsearchoutcome") {
    staff_csrf_stdverify('staff_editsoutcome', 'editsearches.php');

    $id = (int)($_POST['id'] ?? 0);
    
    $area      = $_POST['area'] ?? '';
    $chance    = (int)($_POST['chance'] ?? 0);
    $type      = $_POST['type'] ?? '';
    $outcome   = $_POST['outcome'] ?? '';
    $sqlsyntax = $_POST['sqlsyntax'] ?? '';
  
    if (empty($area)) {
        sitemsg("Admin Panel", "editsearches.php", "You didnt enter a Area name?");
    }
    if (empty($chance)) {
        sitemsg("Admin Panel", "editsearches.php", "You didnt enter a relative Chance?");
    }
    if (empty($type)) {
        sitemsg("Admin Panel", "editsearches.php", "No Outcome type was given?");
    }
    if (empty($outcome)) {
        sitemsg("Admin Panel", "editsearches.php", "No Outcome Message was entered?");
    }

    // Escape raw values utilizing native engine class methods safely on PHP 8
    // If $db->escape doesn't exist on your specific engine fork, we use real_escape_string
    if (method_exists($db, 'escape')) {
        $area      = $db->escape($area);
        $type      = $db->escape($type);
        $outcome   = $db->escape($outcome);
        $sqlsyntax = $db->escape($sqlsyntax);
    } else {
        $area      = $db->real_escape_string($area);
        $type      = $db->real_escape_string($type);
        $outcome   = $db->real_escape_string($outcome);
        $sqlsyntax = $db->real_escape_string($sqlsyntax);
    }
    
    // PHP 8 Fix: Reinserted precise surrounding single quotes around the parsed text strings inside the SQL command
    $db->query("UPDATE s_outcomes SET area = '{$area}', chance = {$chance}, type = '{$type}', outcome = '{$outcome}', sqlsyntax = '{$sqlsyntax}' WHERE id = {$id}");
    
    sitemsg("Admin Panel", "editsearches.php", "Outcome Edited Successfully");
    
} else {
    header("Location: editsearches.php");
    exit;
}
?>
