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
<h3>hospital</h3>
<table width='75%' class='table' cellspacing='1' cellpadding='1'>
		<tr>
			<th>Name</th>
			<th>Level</th>
			<th>Time</th>
			<th>Reason</th>";
			if ($ir['hospital']) {
            echo"<th></th>";
        }
		else {
			echo"
				<th>Actions</th>
		
   ";
}
			
$res =
        $db->query(
            'SELECT `hospreason`, `hospital`, `level`, `username`, `userid`,
                `gangPREF`
                FROM `users` AS `u`
                LEFT JOIN `gangs` AS `g`
                ON `u`.`gang` = `g`.`gangID`
                WHERE `u`.`hospital` > 0
                ORDER BY `u`.`hospital` DESC');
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
			$hospital = (float)$row['hospital'];

if ($hospital < 1) {
    $secs = round($hospital * 60);
    $secLabel = ($secs == 1) ? 'Second' : 'Seconds';
    echo "<td>{$secs} {$secLabel}</td>";
} elseif ($hospital < 60) {
    $mins = floor($hospital);
    $secs = round(($hospital - $mins) * 60);
    $minLabel = ($mins == 1) ? 'Minute' : 'Minutes';
    $output = "{$mins} {$minLabel}";

    if ($secs > 0) {
        $secLabel = ($secs == 1) ? 'Second' : 'Seconds';
        $output .= " {$secs} {$secLabel}";
    }

    echo "<td>{$output}</td>";
} elseif ($hospital < 1440) {
    $hours = floor($hospital / 60);
    $mins = floor($hospital % 60);
    $secs = round(($hospital - floor($hospital)) * 60);
    $hourLabel = ($hours == 1) ? 'Hour' : 'Hours';
    $output = "{$hours} {$hourLabel}";

    if ($mins > 0) {
        $minLabel = ($mins == 1) ? 'Minute' : 'Minutes';
        $output .= " {$mins} {$minLabel}";
    }
    if ($secs > 0) {
        $secLabel = ($secs == 1) ? 'Second' : 'Seconds';
        $output .= " {$secs} {$secLabel}";
    }

    echo "<td>{$output}</td>";
} else {
    $days = floor($hospital / 1440);
    $hours = floor(($hospital % 1440) / 60);
    $mins = floor($hospital % 60);
    $secs = round(($hospital - floor($hospital)) * 60);
    $dayLabel = ($days == 1) ? 'Day' : 'Days';
    $output = "{$days} {$dayLabel}";

    if ($hours > 0) {
        $hourLabel = ($hours == 1) ? 'Hour' : 'Hours';
        $output .= " {$hours} {$hourLabel}";
    }
    if ($mins > 0) {
        $minLabel = ($mins == 1) ? 'Minute' : 'Minutes';
        $output .= " {$mins} {$minLabel}";
    }
    if ($secs > 0) {
        $secLabel = ($secs == 1) ? 'Second' : 'Seconds';
        $output .= " {$secs} {$secLabel}";
    }

    echo "<td>{$output}</td>";
}

			
			
			
			
			echo"
			<td>{$row['hospreason']}</td>
			<td>";
			if ($ir['hospital']) {
            echo"</td></tr>";
        }
		else {
			echo"
				[<a href='heal.php?ID={$row['userid']}'>Bust</a>]
				
			</td>
		</tr>
   ";
}
}
$db->free_result($res);
echo '</table>';
$h->endpage();
