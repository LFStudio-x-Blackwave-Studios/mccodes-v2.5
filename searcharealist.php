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

global $db, $r, $ir, $usrid, $h;
echo "<p class=\"heading\">Search Area Outcome List</p>";

// PHP 8+ Fix: Handled query errors using object-oriented syntax directly on the connection
$res = $db->query("SELECT COUNT(*) FROM s_areas") or die($db->error ?? 'Query Failed');
$row = $res->fetch_array();
$count = $row[0];

$addparam = "";

list($pagertop, $pagerbottom, $limit) = pager(25, $count, "searcharealist.php?" . $addparam);
$query = "SELECT id, url, display, display_name, level, description, Locked FROM s_areas ORDER BY id ASC $limit";
$res = $db->query($query) or die($db->error ?? 'Query Failed');

echo "<p style=\"text-align: center;\">Outcomes sorted by their ID.</p>
$pagertop";
echo "<table style=\"margin: 0 auto 0 auto; border: solid #292929 0px; width: 50%;\">
<tr style=\"background-color: #500001;\"><td><p style=\"margin: 0 0 0 0; font-weight: bold; color: #ffffff;\">ID</p></td>
<td><p style=\"margin: 0 0 0 0; font-weight: bold; color: #ffffff;\">Image Url</p></td>
<td><p style=\"margin: 0 0 0 0; font-weight: bold; color: #ffffff;\">Thumb Image</p></td>
<td><p style=\"margin: 0 0 0 0; font-weight: bold; color: #ffffff;\">Display Name</p></td>
<td><p style=\"margin: 0 0 0 0; font-weight: bold; color: #ffffff;\">Level</p></td>
<td><p style=\"margin: 0 0 0 0; font-weight: bold; color: #ffffff;\">Description</p></td>
<td><p style=\"margin: 0 0 0 0; font-weight: bold; color: #ffffff;\">Access</p></td>";

// The page is administrator-only (checked above), so the edit links always show
echo "<td><p style=\"margin: 0 0 0 0; font-weight: bold; color: #ffffff;\">Action</p></td></tr>";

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
    // PHP 8+ Fix: Encased complex array structures inside strings with curly braces and proper quotes
    echo "<tr style=\"background-color: $bg;\"><td><p style=\"margin: 0 0 0 0;\">{$row['id']}</p></td>
    <td><p style=\"margin: 0 0 0 0;\">{$row['url']}</p></td>
    <td><p style=\"margin: 0 0 0 0;\">{$row['display']}</p></td>
    <td><p style=\"margin: 0 0 0 0;\">{$row['display_name']}</p></td>
    <td><p style=\"margin: 0 0 0 0;\">{$row['level']}</p></td>
    <td><p style=\"margin: 0 0 0 0;\">{$row['description']}</p></td>
    <td><p style=\"margin: 0 0 0 0;\">{$row['Locked']}</p></td>";
    
    echo "<td><p style=\"margin: 0 0 0 0;\"><form action=\"editsearching.php?page=startoutcomeedit\" method=\"post\" target=\"blank\"><input type=\"hidden\" size=\"20\" name=\"id\" value=\"{$row['id']}\"/><input type=\"submit\" value=\"Edit\" /></form></p></td></tr>";
}
echo "</table>$pagerbottom";
$h->endpage();
?>
