<?php

/*//////////////////////////
//   illusions 2026		  //
//////////////////////////*/
require_once("globals.php");

// PHP 8 Fix: Array keys must be enclosed in quotes
if(($ir['jail'] ?? 0) > 0) {
    sitemsg("<center><h3>OOOPS!</h3></center>", "jail.php", "You Seem to be in Jail.");
}

if(($ir['hospital'] ?? 0) > 0) {
    sitemsg("<center><h3>OOOPS!</h3></center>", "hospital.php", "You have been admitted to the Hospital.");
}

if (($ir['searches'] ?? 0) <= 0) {
    sitemsg("<center><h3>OOOPS!</h3></center>", "index.php", "Seems you have used all your searches for today come back tomorrow</center>");
}

if (($ir['energy'] ?? 0) < 1) {
    sitemsg("<center><h3>OOOPS!</h3></center>", "index.php", "You need at least 10 energy to continue on your adventure.");
}
  
function putmap($area) {
  $x = 1;
  $y = 1;
  $area = htmlspecialchars(rawurlencode((string)$area), ENT_QUOTES);

  echo "<br /><br /><table style=\"width: 580px; height: 580px; border-left: solid #333333 1px; border-top: solid #333333 1px; padding: 0px; outline: 0px; margin: 0 auto 0 auto; background: url(images/sareas/$area.jpg);\" cellspacing=\"0\">";
  while ($y <= 10) {
    echo "<tr style=\"padding: 0px; outline: 0px;\">";
    while ($x <= 10) {
      echo "<td style=\"width: 60px; height: 60px; vertical-align: middle;";
      if ($x == 10)
        echo "border-right: solid #333333 1px;";
      else
        echo "border-right: dashed #333333 1px;";
      if ($y == 10)
        echo "border-bottom: solid #333333 1px;";
      else
        echo "border-bottom: dashed #333333 1px;";
      echo "padding: 0px; outline: 0px;\"><p style=\"text-align: center; margin: 0 0 0 0;\"><a href=\"searching.php?area=$area&amp;x=$x&amp;y=$y\"><img src=\"images/sareas/transparentsquare.png\" alt=\"". $x . "x". $y ."\" style=\"border: none; width: 50px; height: 50px;\" /></a></p></td>";
      $x++;
    }
    echo "</tr>";
    $x = 1;
    $y++;
  }
  echo "</table>";
}

const OUTCOME_FAILED = "Something went wrong with what you found here. Please tell a member of staff.";

/**
 * Run a staff-written outcome query. A failure is logged for staff and never shown to the player.
 */
function run_outcome_sql(string $sql, int $outcome_id): bool {
  global $db;
  if (trim($sql) === '') {
    return true;
  }
  try {
    $db->query($sql);
    return true;
  } catch (Throwable $e) {
    error_log("searching.php: search outcome {$outcome_id} failed: " . $e->getMessage());
    return false;
  }
}

  // PHP 8 Fix: Replaced undefined function mkglobal-style behavior with direct isset checks
  $get_area = $_GET['area'] ?? null;
  $get_x = $_GET['x'] ?? null;
  $get_y = $_GET['y'] ?? null;

  if(!$get_area && $get_x === null && $get_y === null) {

  echo "<p style=\"text-align: center;\"><center><table class=\"table\" style=\"background: url(images/sareas/hollie.jpg); margin: 0 auto 0 auto; border: solid #333333 1px; padding: 5px; padding-left: 5px; padding-right: 5px;\"><tr><td><font color='abcdef'><p>{$ir['username']} Below are areas youve unlocked you can search unlocked areas 25 times a day Not all outcomes are good and you may find yourself face to face with an attacking opponent. </p></font></td></tr></table></center></p>";

$addparam = "";

// PHP 8 Fix: Extracted dynamic variables cleanly, sanitized array access
$query = "SELECT level FROM users WHERE userid = ". sqlesc($ir['userid']) ."";

echo "<p>Areas Sorted By Achieved level. you have {$ir['searches']} Searches Remaining</p>";

$res = $db->query($query);
$res = $db->query("SELECT * FROM s_areas WHERE level <= {$ir['level']} AND Locked='unlocked' ORDER BY level ASC");


  echo "<table style=\"margin: 0 auto 0 auto; border: solid #292929 0px; width: 80%;\">
<tr class=\"tablecellheader\"><td><p style=\"margin: 0 0 0 0; font-weight: bold; color: #ffffff;\"></p></td>
<td><p style=\"margin: 0 0 0 0; font-weight: bold; color: #ffffff;\">Area</p></td>
<td><p style=\"margin: 0 0 0 0; font-weight: bold; color: #ffffff;\">Description</p></td>
<td><p style=\"margin: 0 0 0 0; font-weight: bold; color: #ffffff;\">Level</p></td>
<td><p style=\"margin: 0 0 0 0; font-weight: bold; color: #ffffff;\">Action</p></td></tr>";
  
  $i = 0;
  while ($row = mysqli_fetch_assoc($res)) {
     if (!$i) {
    $bg = "#414141";
    $i = 1;
  }
  else {
    $bg = "#626262";
    $i = 0;
  }
  echo "<tr style=\"background-color: $bg;\" width=\"100\"><td></td>
  <td><p style=\"margin: 0 0 0 0;\"><font color=\"#ffffff\">{$row['display_name']}</font></p></td>
  <td><p style=\"margin: 0 0 0 0;\"><font color=\"#ffffff\">{$row['description']}</font></p></td>
  <td><p style=\"margin: 0 0 0 0;\"><font color=\"#ffffff\">{$row['level']}</font></p></td>
  <td><p style=\"margin: 0 0 0 0;\"><font color=\"#ffffff\"><a href=\"searching.php?area={$row['url']}&amp;x=0&amp;y=0\"><img src='{$row['display']}' height=50 width-50></a></font></p></td></tr>";
  }
  echo "</table>";
  $h->endpage();

  }
  elseif ($get_area && is_numeric($get_x) && is_numeric($get_y)) {
    $area = $get_area;
    $x = (int)$get_x;
    $y = (int)$get_y;

  // x=0,y=0 only opens the map; a search needs a real square from 1 to 10
  $map_only = ($x == 0 && $y == 0);
  if (!$map_only && ($x < 1 || $x > 10 || $y < 1 || $y > 10)) {
    sitemsg("Not Allowed", "searching.php", "Yeah, you're not allowed to travel outside the map.");
  }

  // PHP 8 Fix: Select both variables at once to avoid interrupting sequential array fetching
  $res = $db->query("SELECT level, Locked FROM s_areas WHERE url = ". sqlesc($area) ." LIMIT 1");



  if (!mysqli_num_rows($res)) {
    sitemsg("Error","searching.php","Area not found.");
    die();
  }
  
  $row = mysqli_fetch_assoc($res);
  
  if (($row['Locked'] ?? '') == 'Locked') {
    sitemsg("Error","searching.php","This Area Is Locked.");
    die();
  }
  
  if ($row['level'] > $ir['level']) {
    sitemsg("Not allowed","searching.php","Your level isnt high enough for this area.");
    die();
  }

  if ($map_only) {
     // Opening the map shows it and nothing else: no outcome is rolled and no search is used
     echo "<p style=\"text-align: center;\"><center><table style=\"margin: 0 auto 0 auto; border: solid #333333 1px; padding: 5px;\"><tr><td><p><span style=\"color: #cdecde; width: 300px;\"><center> Click on any area on the map to start your quest</p></center></span></td></tr></table></center></p>";
     putmap($area);
     $h->endpage();
     exit;
  }

  // Don't use up a search in an area that has nothing to find (the roll below would never end)
  $has_outcomes = $db->fetch_single($db->query("SELECT COUNT(*) FROM s_outcomes WHERE area = ". sqlesc($area) ." AND chance >= 1"));
  if (!$has_outcomes) {
    sitemsg("Error", "searching.php", "There is nothing to find in this area yet.");
  }

  // Spend the search before rolling, in one conditional statement, so parallel requests
  // can't use the same search twice. Energy is checked above but not spent, as before.
  $db->query("UPDATE users SET searches = searches - 1 WHERE userid = ". sqlesc($ir['userid']) ." AND searches > 0");
  if ($db->affected_rows() < 1) {
    sitemsg("<center><h3>OOOPS!</h3></center>", "index.php", "Seems you have used all your searches for today come back tomorrow</center>");
  }

  do {
    $rfc = mt_rand(1,1000);

	$res = $db->query("SELECT id, type, outcome, sqlsyntax FROM s_outcomes WHERE area = ". sqlesc($area) ." AND chance >= ". sqlesc($rfc) ." ORDER BY RAND() LIMIT 1");

  } while(!mysqli_num_rows($res));
  
  $row = mysqli_fetch_assoc($res);

  if ($row['type'] == "neutral") {
     $outcome = "<p style=\"padding: 3px; color: #ffffff\"><fieldset><legend class='legend'><b>Neutral Outcome:</b></legend><p style=\"text-align: center;\"><center><table class=\"table\" style=\"margin: 0 auto 0 auto; border: solid #333333 1px; padding: 5px;\"><tr><td><p><span style=\"color: #333333; width: 300px;\">{$row['outcome']}</p></fieldset></span></tr></td></table></center></p>";
  }
  elseif ($row['type'] == "good") {
	  global $ir;
    $sqlsyntax = str_replace(":myid:", sqlesc($ir['userid']), $row['sqlsyntax']);
    if (!run_outcome_sql($sqlsyntax, (int)$row['id'])) {
      $row['outcome'] = OUTCOME_FAILED;
    }
    $outcome = "<p style=\"padding: 3px; color: #ccdded\"><fieldset><legend class='legend'><b> Good Outcome:</b></legend><h3><p style=\"text-align: center;\"><center><table class=\"table\" style=\"margin: 0 auto 0 auto; border: solid #333333 1px; padding: 5px;\"><tr><td><p><span style=\"color: #00aa00; width: 300px;\">{$row['outcome']}<br></p></span></tr></td></table></fieldset></center></h3>";
  }
  elseif ($row['type'] == "bad") {
	  global $ir;
    $sqlsyntax = str_replace(":myid:", sqlesc($ir['userid']), $row['sqlsyntax']);
    $sqlsyntax = str_replace(":time:", time(), $sqlsyntax);
    if (!run_outcome_sql($sqlsyntax, (int)$row['id'])) {
      $row['outcome'] = OUTCOME_FAILED;
    }
    $outcome = "<p style=\"padding: 3px; color: #ff0000\"><fieldset><legend class='legend'><b>Bad Outcome:</b></legend><h3><p style=\"text-align: center;\"><center><table class=\"table\" style=\"margin: 0 auto 0 auto; border: solid #333333 1px; padding: 5px;\"><tr><td><p><span style=\"color: #ff0000; width: 300px;\">{$row['outcome']}</p></span></tr></td></table></fieldset></center></h3>";
  }
  elseif ($row['type'] == "keycode") {
	$db->query($db, "UPDATE users SET keycode=keycode+1 WHERE id = ". sqlesc($ir['userid']) ."");
    $outcome = "<p><span style=\"color: #00aa00;\">{$row['outcome']}</p></span>";
	header("Location: smessage.php");
	exit;
  }
  else {
    $db->query($db, "SELECT type, attack FROM s_outcomes WHERE attack > 1 LIMIT 1");
    $db->query($db, "UPDATE `users` SET hp = maxhp, energy = maxenergy, will = maxwill WHERE user_level=0");
    $db->query($db, "UPDATE `users` SET hospital = 0, brave = maxbrave WHERE user_level=0");
	//$db->query($db, "UPDATE users SET npcattack='yes' WHERE userid = ". sqlesc($ir['userid']) ."");
	//$cost = rand(10,1000);
	//$db->query($db, "UPDATE users SET npccash = npccash+$cost WHERE userid = ". sqlesc($ir['userid']) ."");
    header("Location: attack.php?ID=".urlencode($row['outcome']));
    exit;
  }

  echo "<p style=\"text-align: center;\"><center><table style=\"margin: 0 auto 0 auto; border: solid #333333 1px; padding: 5px;\"><tr><td> $outcome</td></tr></table></center></p>";
  putmap($area);
  $h->endpage();
}
else {
  sitemsg("Not Allowed", "searching.php", "What do you think you are doing?");
}
?>
