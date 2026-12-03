<?php
//*              V2 Theme Creator
//* Illusions 2008 this notice must stay intact
//* Free for to those Members of Criminal Existance Forums
//* All we ask is that you keep this Notice intact
//*  ADD THE   BELOW CODES to smenu.php
//* > <a href='staff_themecreator.php?action=newtheme'Add A New Theme </a>
//* > <a href='staff_themecreator.php?action=edittheme' Edit A Theme</a>

include "sglobals.php";
//This contains user stuffs
switch($_GET['action'] ?? '')
{
case 'newtheme': new_theme_form(); break;
case 'newthemesub': new_theme_submit(); break;
case 'edittheme': edit_theme_begin(); break;
case 'editthemeform': edit_theme_form(); break;
case 'editthemesub': edit_theme_sub(); break;
default: print "Error: This script requires an action."; break;
}
function htmlspcl($in)
{
return str_replace("'", "'", htmlspecialchars($in));
}
function new_theme_form()
{
global $db,$ir,$c,$ThemeID;
if($ir['user_level'] != 2)
{
die("403");
}
//$rm=$db->fetch_row($oq);
print "<fieldset class='field_set'><legend class='legend'><font color='red'><u><b>Create New Theme Folder</b></u></font></legend>


<form action='staff_themecreator.php?action=newthemesub' method='post'>

Theme Title: <input type='text' name='ThemeTITLE' /><br>

Theme CSS: <input type='text' name='ThemeDATA' /> <br><small>You dont need to add the .css part</small><br>

Theme Locked:<select name='ThemeLOCK' type='dropdown'>
<option value='Yes'>YES
<option value='No'>NO
</select><br />
Folder Name: <input type='text' name='FolderName' /><br>
<input type='hidden' name='PrevName' /><br>






<input type='submit' value='Create New Theme' />


</form></fieldset>";
}
function new_theme_submit()
{
global $db,$ir,$c,$ThemeID;
if($ir['user_level'] != 2)
{                                            
die("403");
}
if(!isset($_POST['ThemeTITLE']) || !isset($_POST['ThemeDATA']) || !isset($_POST['ThemeLOCK']) || !isset($_POST['FolderName']) || !isset($_POST['PrevName']))
{
print "You missed one or more of the required fields. Please go back and try again.

<a href='staff_themecreator.php?action=newtheme'> Back </a>";

$h->endpage();
exit;
}
$db->query("INSERT INTO theme (ThemeID, ThemeTITLE, ThemeDATA, ThemeLOCK, FolderName, PrevName) VALUES( '', '{$_POST['ThemeTITLE']}', '{$_POST['ThemeDATA']}','{$_POST['ThemeLOCK']}','{$_POST['FolderName']}','{$_POST['PrevName']}')");
//$i=mysql_insert_Themeid($c);
print "
<fieldset class='field_set'><legend class='legend'><font color='red'><u><b>{$_POST['ThemeTITLE']} Created Successfully</b></u></font></legend>
<br><br><a href='staff_themecreator.php?action=edittheme'>Edit A Theme</a><br><br>OR<br><br><a href='staff_themecreator.php?action=newtheme'> Create New Theme</a></fieldset>";
stafflog_add("Created Theme {$_POST['FolderName']} ");
/* lets add a folder for the newly created theme */

$structure = "themes/{$_POST['FolderName']}";
if (!file_exists($structure)) {
    mkdir($structure);
}
$structure = "themes/{$_POST['FolderName']}/images";
if (!file_exists($structure)) {
    mkdir($structure);
}
$structure = "themes/{$_POST['FolderName']}/images/layout";
if (!file_exists($structure)) {
    mkdir($structure);
}
$structure = "themes/{$_POST['FolderName']}/images/logos";
if (!file_exists($structure)) {
    mkdir($structure);
}
/* Add the css part to the script */

if ( file_exists("themes/{$_POST['FolderName']}/{$_POST['ThemeDATA']}.css") ) {
		//unlink("images/display_pic/index.php");
     }
		$omit = fopen("themes/{$_POST['FolderName']}/{$_POST['ThemeDATA']}.css", "w");
				fwrite($omit, '@CHARSET "ISO-8859-1";
/**
 * MCCodes Version 2.0.5b
 * Copyright (C) 2005-2012 Dabomstew
 * All rights reserved.
 *
 * Redistribution of this code in any form is prohibited, except in
 * the specific cases set out in the MCCodes Customer License.
 *
 * This code license may be used to run one (1) game.
 * A game is defined as the set of users and other game database data,
 * so you are permitted to create alternative clients for your game.
 *
 * If you did not obtain this code from MCCodes.com, you are in all likelihood
 * using it illegally. Please contact MCCodes to discuss licensing options
 * in this case.
 *
 * File: css/game.css
 * Signature: cbae5999fc5ee7f66abb1dfeb0c0db49
 * Date: Fri, 20 Apr 12 08:50:30 +0000
 */

body { 
	background-image: url("images/layout/dblue109.jpg");
	background-size: cover;
	background-repeat: no-repeat;
  background-attachment: fixed;
  	border-radius: 15px;
  padding: 20px; 
  width: auto;
  height: auto;
	font-family: Arial, Helvetica, sans-serif;	font-size: 12px; margin: 0px; margin-right: 0px; #cdecde}
td { font-family: Arial, Helvetica, sans-serif; font-size: 12px; }
th { font-family: Arial, Helvetica, sans-serif;	font-size: 12px; }

a:visited,a:active,a:hover,a:link {
	color: black;
	text-decoration: none;
}

table,tr,td {
	font-family: helvetica, arial, geneva, sans-serif;
	font-size: 12px;
}

.field_set{
 border-color:#F00;
}
.field_set1{
 border-color:#000;
}
legend {
     display: table; 
     min-width: 0px;
     max-width: 70%;
     position: relative;
     margin: auto;
     padding: 5px 20px;
     color: #eee8aa;
     font-size: 20px;
     text-align: center;
}
.tablecellheader{
background-color:#330000; 	
} 
fieldset
{ 
border: solid 1px #080808;
background-color:#aeaeae !important;

}
.field_set1{
 border-color:#00FF40;
}

table,tr,td {
	font-family: helvetica, arial, geneva, sans-serif;
	font-size: 12px;
}

img {
	border: none;
}

textarea {
	font-family: helvetica, arial, geneva, sans-serif;
	font-size: 12px;
	color: black;
}

.table2 {
    	font-family: helvetica, arial, geneva, sans-serif;
	font-size: 12px;
	color: black;

}

.lgrad {
	background-image: url("images/layout/middle_left.png");
	background-repeat: repeat-y;
	width: 40px;
}

.linegrad {
	background-image: url(images/layou/linegrad.PNG);
	background-repeat: repeat-y;
	background-position: center;
	width: 2px;
}

.rgrad {
	background-image: url(images/layout/middle_right.png);
	background-repeat: repeat-y;
	width: 40px;
}

.dgrad {
	background-image: url(images/layout/bottom_middle.png);
	background-repeat: repeat-x;
	height: 40px;
}

.dgradl {
	background-image: url(images/layout/bottom_left.png);
	background-repeat: no-repeat;
	height: 40px;
	width: 38px;
}

.dgradr {
	background-image: url(images/layout/bottom_right.png);
	background-repeat: no-repeat;
	height: 38px;
	width: 38px;
}

.center {
	width: 932px;
	background-color: #FFFFFF;
	vertical-align: top;
	text-align: center;
}

.table {
	background-color: #000000;
}

.table td {
	background-color: #DEDEDE;
	height: 22px;
}

.table3 td {
	background-color: #CCCCCC;
}

td .alt {
	background-color: #EEEEEE;
	height: 22px;
}

td .h {
	background-image: url(images/layout/tablehgrad.png);
	background-repeat: repeat-x;
	font-weight: bold;
	background-color: #D6D6D6;
}

.table th {
	background-image: url(images/layout/tablehgrad.png);
	background-repeat: repeat-x;
	font-weight: bold;
	background-color: #D6D6D6;
}


/* Width of the scroll bar */
::-webkit-scrollbar {
  width: 12px;
}

/* Background of the scroll bar track */
::-webkit-scrollbar-track {
  background: #d1e5ff;
  border-radius: 10px;
}

/* The draggable scroll bar thumb */
::-webkit-scrollbar-thumb {
  background: linear-gradient(#62bfff, #ff2222);
  border-radius: 10px;
}

/* Hover effect for the thumb */
::-webkit-scrollbar-thumb:hover {
  background: linear-gradient(#ff2222, #62bfff);
}
');
		fclose($omit);

/* end css part */
if ( file_exists("themes/{$_POST['FolderName']}/index.php") ) {
		//unlink("images/display_pic/index.php");
     }
		$omit = fopen("themes/{$_POST['FolderName']}/index.php", "w");
				fwrite($omit, "<?php
		
?>");
		fclose($omit);
/* Add an index file to each folder*/

if ( file_exists("themes/{$_POST['FolderName']}/images/index.php") ) {
		//unlink("images/display_pic/index.php");
     }
		$omit = fopen("themes/{$_POST['FolderName']}/images/index.php", "w");
				fwrite($omit, "<?php
				echo 'nothing to see here';
		
?>");
		fclose($omit);
		
if ( file_exists("themes/{$_POST['FolderName']}/images/layout/index.php") ) {
		//unlink("images/display_pic/index.php");
     }
		$omit = fopen("themes/{$_POST['FolderName']}/images/layout/index.php", "w");
				fwrite($omit, "<?php
				echo 'nothing to see here';
		
?>");
		fclose($omit);
if ( file_exists("themes/{$_POST['FolderName']}/images/logos/index.php") ) {
		//unlink("images/display_pic/index.php");
     }
		$omit = fopen("themes/{$_POST['FolderName']}/images/logos/index.php", "w");
				fwrite($omit, "<?php
				echo 'nothing to see here';
		
?>");
		fclose($omit);

}
function edit_theme_begin()
{
global $ir,$c,$h,$userid;
print "<fieldset class='field_set'><legend class='legend'><font color='red'><u><b>Choose Theme To Edit</b></u></font></legend>


<form action='staff_themecreator.php?action=editthemeform' method='post'>
Theme Name: ".Theme_admin_dropdown($c,'ThemeAdmin')."<BR>

<input type='submit' value='Edit Theme' /></form>
OR enter a Theme ID to edit:
<form action='staff_themecreator.php?action=editthemeform' method='post'>
Theme: <input type='text' name='ThemeAdmin'/><BR>
<input type='submit' value='Edit Theme' /></form></fieldset>";
}
function edit_theme_form()
{
global $db,$ir,$c,$h,$userid;
$sql = $db->query("SELECT * FROM theme WHERE ThemeID={$_POST['ThemeAdmin']}");
$r = $db->fetch_row($sql);
print "<fieldset class='field_set'><legend class='legend'><font color='red'><u><b>Editing Theme </font><font color=blue>{$r['ThemeTITLE']}</font></b></u></font></legend>
<form action='staff_themecreator.php?action=editthemesub' method='post'>

<input type='hidden' name='ThemeTITLE' value='{$r['ThemeTITLE']}' />

<input type='hidden' name='ThemeDATA' value='{$r['ThemeDATA']}' />

<input type='hidden' name='FolderName' value='{$r['FolderName']}' />

<input type='hidden' name='PrevName' value='{$r['PrevName']}' readonly/><br>

Theme Locked:<select name='ThemeLOCK' type='dropdown'>
<option value='{$r['ThemeLOCK']}' selected=selected'>{$r['ThemeLOCK']} (your original choice)
<option value='Yes'>YES
<option value='No'>NO</select><br />
<input type='hidden' name='ThemeID' value='{$r['ThemeID']}' /><br>
<input type='submit' value='Edit Theme' /></form>";
$q =
        $db->query(
                "SELECT COUNT(`userid`) AS `c_users`,
                 SUM(IF(`ThemeName` = 'Dark', 1, 0)) AS `c_Dark`,
                 SUM(IF(`ThemeName` = 'Default', 1, 0)) AS `c_Default`
                 FROM `users`");
$mem_info = $db->fetch_row($q);

$Dark = $mem_info['c_Dark'];
    $Default = $mem_info['c_Default'];
	echo "<br><h2>How Many Are Using Each Theme</h2><br>
	{$Dark} Using the <font color=blue>Dark</font> Theme  <br>{$Default} Using the <font color=blue>Default</font> Theme.";
echo"</fieldset><br><button><a href='staff_themecreator.php?action=edittheme' class='button2'>  Edit Another Theme</a>   </button> OR <button><a href='staff_themecreator.php?action=newtheme' class='button2'> Create A New Theme</a></button>";
}
function edit_theme_sub()
{

global $db,$ir,$c,$h,$userid;
if($ir['user_level'] != 2)
{
die("403");
}
rename ("themes/{$_POST['PrevName']}", "themes/{$_POST['FolderName']}");
$db->query("UPDATE theme SET ThemeTITLE='{$_POST['ThemeTITLE']}', ThemeDATA='{$_POST['ThemeDATA']}', ThemeLOCK='{$_POST['ThemeLOCK']}', FolderName='{$_POST['FolderName']}', PrevName='{$_POST['FolderName']}' WHERE ThemeID={$_POST['ThemeID']}");

stafflog_add("Edited Theme {$_POST['ThemeTITLE']} [{$_POST['ThemeID']}]");
print "
<fieldset class='field_set'><legend class='legend'><font color='red'><u><b>{$_POST['ThemeTITLE']} Edited Successfully</b></u></font></legend>
<br><br><a href='staff_themecreator.php?action=edittheme'>Edit Another Theme</a><br><br>OR<br><br><a href='staff_themecreator.php?action=newtheme'> Create New Theme Folder</a></fieldset>";
global $db;

} 

$h->endpage();
?>

