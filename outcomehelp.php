<?php

/*
* help section for Search Areas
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


  echo "<p class=\"heading\">ADDING OUTCOME GAINS HELP!</p>";

  echo"<center><p>HOSPITAL: (BAD OUTCOME)<br><textarea cols=\"50\" rows=\"4\">UPDATE users SET hospital = 25, hospreason = 'REASON FOR BEING IN HOSPITAL HERE' WHERE userid = :myid: LIMIT 1 </textarea></p>
  <p>JAIL: (BAD OUTCOME)<br> <textarea cols=\"50\" rows=\"4\">UPDATE users SET jail = 200, jail_reason = 'REASON FOR BEING IN JAIL HERE' WHERE userid = :myid: LIMIT 1</textarea></p>
  <p>ITEMS: <br><textarea cols=\"50\" rows=\"4\">INSERT INTO useritems (userid, itemid, class)  VALUES (:myid:, 24, 'Medical'),(:myid:, 23, 'Medical')</textarea></p>
   <p>SEARCHES: <br><textarea cols=\"50\" rows=\"4\">UPDATE users SET searches = searches + 2 WHERE userid = :myid:  AND searches > 1 LIMIT 1</textarea></p>
   <p>MONEY: <br><textarea cols=\"50\" rows=\"4\">UPDATE users SET money = money + 1000 WHERE userid = :myid: LIMIT 1</textarea></p>
   <p>OTHER STATS: <br><textarea cols=\"50\" rows=\"4\">UPDATE users SET courage = courage_max WHERE userid = :myid: LIMIT 1</textarea></p><hr></hr>
   <p class=\"heading\">Extra Information About Outcomes </p>
   <hr></hr>
   <p class=\"heading\">Neutral Outcomes: </p><p><br><textarea cols=\"100\" rows=\"4\">A neutral outcome is an outcome that doesnt offer any good/bad outcome its just a script for the user to read whilst searching the areas</textarea></p>
 ";
 $h->endpage();
?>