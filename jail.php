<?php
declare(strict_types=1);
/**
 * MCCodes v2 by Dabomstew & ColdBlooded
 * 
 * Repository: https://github.com/davemacaulay/mccodesv2
 * License: MIT License
 */

global $db, $h;
require_once('globals.php');
echo "
<h3>Jail</h3>
<table width='75%' class='table' cellspacing='1' cellpadding='1'>
		<tr>
			<th>Name</th>
			<th>Level</th>
			<th>Time</th>
			<th>Reason</th>";
			if ($ir['jail']) {
            echo"<th></th>";
        }
		else {
			echo"
				<th>Actions</th>
		
   ";
}
			
// Bust and bail are links, so they carry a token (A15 / B12), one per link so that
// following one leaves the others working
$res =
        $db->query(
            'SELECT `jail_reason`, `jail`, `level`, `username`, `userid`,
                `gangPREF`
                FROM `users` AS `u`
                LEFT JOIN `gangs` AS `g`
                ON `u`.`gang` = `g`.`gangID`
                WHERE `u`.`jail` > 0
                ORDER BY `u`.`jail` DESC');
while ($row = $db->fetch_row($res))
{
    echo "
		<tr>
			<td>
                {$row['gangPREF']}
				<a href='viewuser.php?u={$row['userid']}'>{$row['username']}</a>
				[{$row['userid']}]
			</td>
			<td>{$row['level']}</td>";
			if ($row['jail'] < 60) {
    $minLabel = ($row['jail'] == 1) ? 'Minute' : 'Minutes';
    echo "<td>{$row['jail']} {$minLabel}</td>";
} else {
    $hours = floor($row['jail'] / 60);
    $mins  = $row['jail'] % 60;

    $hourLabel = ($hours == 1) ? 'Hour' : 'Hours';
    $output    = "{$hours} {$hourLabel}";

    if ($mins > 0) {
        $minLabel = ($mins == 1) ? 'Minute' : 'Minutes';
        $output  .= " {$mins} {$minLabel}";
    }

    echo "<td>{$output}</td>";
}
			
			
			
			
			echo"
			<td>{$row['jail_reason']}</td>
			<td>";
			if ($ir['jail']) {
            echo"</td></tr>";
        }
		else {
			echo"
				[<a href='jailbust.php?ID={$row['userid']}&amp;verf=" . request_csrf_code("jailbust_{$row['userid']}") . "'>Bust</a>]
				[<a href='jailbail.php?ID={$row['userid']}&amp;verf=" . request_csrf_code("jailbail_{$row['userid']}") . "'>Bail</a>]
			</td>
		</tr>
   ";
}
}
$db->free_result($res);
echo '</table>';
$h->endpage();
