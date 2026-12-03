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


  echo "<p class=\"heading\">CREATING NEW SEARCH AREAS HELP!</p>";

  echo"<center><p>Area Name: <br><textarea cols=\"50\" rows=\"2\">This is the name shown as the  Area Name on the Searching main page: Example Mafialand</textarea></p>
  <p>Area URL<br> <textarea cols=\"50\" rows=\"2\">This is the name of the Searchmap your using Example mafialand</textarea></p>
  <p>Area Level: <br><textarea cols=\"50\" rows=\"2\">This will be the level you want your users to access new search areas at</textarea></p>
  <p>Area Image:<br><textarea cols=\"50\" rows=\"1\">This will be the backdrop image for the searching area</textarea></p>
  <p>Locked Levels<br><textarea cols=\"50\" rows=\"1\">Lets You Lock or Unlock Levels</textarea></p>
   <p>Area Description: <br><textarea cols=\"50\" rows=\"4\">This is where you add some info about the area your user is about to embark on</textarea></p><hr>
   </hr><p class=\"heading\">Extra Information If Needed </p><hr>

   </hr><p class=\"heading\">Area Image and Area URL: </p><p><textarea cols=\"50\" rows=\"4\">The AREA IMAGE should match the name of the AREA URL so if your AREA URL is for example mafialand then your AREA IMAGE should be called mafialand.jpg when uploaded to the images/sareas folder.</textarea></p>
   <p class=\"heading\">Making a Mistake: </p><p><br><textarea cols=\"90\" rows=\"2\">
If you make a mistake once you have Submitted the Entry dont panic you can Edit the Area from the Edit Areas link on the main menu.</textarea></p>
<p class=\"heading\">Using Levels: </p><p><textarea cols=\"90\" rows=\"2\">
You can make Areas for any Levelled Users LEVEL 1 will always show to Anyone in game where as a LEVEL 10 area will only be shown to users Level 10 or Higher.. </textarea></p>
<p class=\"heading\">Locking Areas: </p><p><textarea cols=\"90\" rows=\"3\">This will come in very handy if you create a ONE OFF area for all users to take part in it could be a Halloween, Christmas, 4th July area once the period has ended you can Lock the AREA and use again at another time.</textarea></p>
<p class=\"heading\">Hints and Tips</p><p><textarea cols=\"90\" rows=\"3\">Make each Area a story so its a continuation from the previous level a bit like writing a book. Dont add too many HIGH Levels or too many LOW levelled Areas. Remember LEVEL 1 is for everyone to use.</textarea></p>

 ";
 $h->endpage();
?>