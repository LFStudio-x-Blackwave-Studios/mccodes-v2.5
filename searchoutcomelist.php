<?php
/*//////////////////////////
//   illusions 2026		  //
//////////////////////////*/
require_once("sglobals.php");
// Search area setup is for administrators only (staff-written outcomes run as SQL on every search)
if (!check_access('administrator')) {
    echo 'You cannot access this area.
    <br />&gt; <a href="staff.php">Go Back</a>';
    $h->endpage();
    exit;
}

global $db, $h; // Ensure global game classes are accessible

echo "<p class=\"heading\">Search Area Outcome List</p>";

// PHP 8+ Fix: Changed procedural mysqli_error() to object-oriented fallback
$res = $db->query("SELECT COUNT(*) FROM s_outcomes") or die($db->error ?? 'Query Failed');
$row = $res->fetch_array();
$count = $row[0];

$addparam = "";

list($pagertop, $pagerbottom, $limit) = pager(25, $count, "searchoutcomelist.php?" . $addparam);
$query = "SELECT * FROM s_outcomes ORDER BY area ASC $limit";
$res = $db->query($query) or die($db->error ?? 'Query Failed');

echo "<p style=\"text-align: center;\">Outcomes sorted by their ID.</p>
$pagertop";
echo "<table style=\"margin: 0 auto 0 auto; border: solid #292929 0px; width: 100%;\">
<tr style=\"background-color: #500001;\"><td><p style=\"margin: 0 0 0 0; font-weight: bold; color: #ffffff;\">ID</p></td>
<td><p style=\"margin: 0 0 0 0; font-weight: bold; color: #ffffff;\">Area</p></td>
<td><p style=\"margin: 0 0 0 0; font-weight: bold; color: #ffffff;\">Chance</p></td>
<td><p style=\"margin: 0 0 0 0; font-weight: bold; color: #ffffff;\">Type</p></td>
<td><p style=\"margin: 0 0 0 0; font-weight: bold; color: #ffffff;\">Outcome Message</p></td>
<td><p style=\"margin: 0 0 0 0; font-weight: bold; color: #ffffff;\">Sqlsyntax</p></td>
<td><p style=\"margin: 0 0 0 0; font-weight: bold; color: #ffffff;\">Action</p></td></tr>";

// PHP 8+ Fix: Initialize variable to avoid undefined variable Fatal Errors
$i = 0; 

while ($row = $res->fetch_array()) {
    if ($i === 0) {
        $bg = "#aeaeae";
        $i = 1;
    } else {
        $bg = "#adcade";
        $i = 0;
    }
    
    $row = array_map(fn($v) => htmlspecialchars((string)$v, ENT_QUOTES), $row);
    // PHP 8+ Fix: Wrapped array outputs in curly braces and string tokens
    echo "<tr style=\"background-color: $bg;\"><td><p style=\"margin: 0 0 0 0;\">{$row['id']}</p></td>
    <td><p style=\"margin: 0 0 0 0;\">{$row['area']}</p></td>
    <td><p style=\"margin: 0 0 0 0;\">{$row['chance']}</p></td>
    <td><p style=\"margin: 0 0 0 0;\">{$row['type']}</p></td>
    <td><p style=\"margin: 0 0 0 0;\">{$row['outcome']}</p></td>
    <td><p style=\"margin: 0 0 0 0;\">{$row['sqlsyntax']}</p></td>
    <td><p style=\"margin: 0 0 0 0;\"><form action=\"editsearches.php?page=startoutcomeedit\" method=\"post\" target=\"_blank\"><input type=\"hidden\" size=\"20\" name=\"id\" value=\"{$row['id']}\"/><input type=\"submit\" value=\"Edit\" /></form></p></td></tr>";
}
echo "</table>$pagerbottom";
$h->endpage();
?>
