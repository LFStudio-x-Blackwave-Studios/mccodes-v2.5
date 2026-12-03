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
return htmlspecialchars((string)$in, ENT_QUOTES);
}
/* Theme creation and editing is for administrators only */
function theme_admin_only()
{
global $h;
if (!check_access('administrator'))
{
print 'You cannot access this area.
    <br />&gt; <a href="staff.php">Go Back</a>';
$h->endpage();
exit;
}
}
/* Folder and CSS names: letters, numbers, dash and underscore only, so they stay inside themes/ */
function theme_name_ok($name, $max)
{
return is_string($name) && preg_match('/^[A-Za-z0-9_-]{1,' . (int)$max . '}$/', $name) === 1;
}
function theme_fail($msg, $back)
{
global $h;
print htmlspcl($msg) . "<br /><a href='staff_themecreator.php?action={$back}'> Back </a>";
$h->endpage();
exit;
}
function new_theme_form()
{
global $db,$ir,$c,$ThemeID;
theme_admin_only();
//$rm=$db->fetch_row($oq);
print "<fieldset class='field_set'><legend class='legend'><font color='red'><u><b>Create New Theme Folder</b></u></font></legend>


<form action='staff_themecreator.php?action=newthemesub' method='post'>
" . request_csrf_html('staff_newtheme') . "
Theme Title: <input type='text' name='ThemeTITLE' /><br>

Theme CSS: <input type='text' name='ThemeDATA' /> <br><small>You dont need to add the .css part. Use the same name as the folder: the game loads themes/Folder/Folder.css. Letters, numbers, - and _ only.</small><br>

Theme Locked:<select name='ThemeLOCK' type='dropdown'>
<option value='Yes'>YES
<option value='No'>NO
</select><br />
Folder Name: <input type='text' name='FolderName' /><br><small>Up to 20 letters, numbers, - and _. The new theme starts as a copy of the Default theme's logo files.</small><br>
<input type='hidden' name='PrevName' /><br>






<input type='submit' value='Create New Theme' />


</form></fieldset>";
}
function new_theme_submit()
{
global $db,$ir,$c,$h,$ThemeID;
theme_admin_only();
staff_csrf_stdverify('staff_newtheme', 'staff_themecreator.php?action=newtheme');
if(!isset($_POST['ThemeTITLE']) || !isset($_POST['ThemeDATA']) || !isset($_POST['ThemeLOCK']) || !isset($_POST['FolderName']))
{
print "You missed one or more of the required fields. Please go back and try again.

<a href='staff_themecreator.php?action=newtheme'> Back </a>";

$h->endpage();
exit;
}
$folder = trim((string)$_POST['FolderName']);
$css = trim((string)$_POST['ThemeDATA']);
if ($css === '') { $css = $folder; }
$title = trim((string)$_POST['ThemeTITLE']);
$lock = in_array($_POST['ThemeLOCK'], ['Yes', 'No'], true) ? $_POST['ThemeLOCK'] : 'Yes';
if (!theme_name_ok($folder, 20)) { theme_fail('The folder name can only use letters, numbers, - and _ (up to 20).', 'newtheme'); }
if (!theme_name_ok($css, 50)) { theme_fail('The CSS name can only use letters, numbers, - and _ (up to 50).', 'newtheme'); }
if ($css !== $folder) { theme_fail('The CSS name must be the same as the folder name, because the game loads themes/Folder/Folder.css.', 'newtheme'); }
if ($title === '' || strlen($title) > 255) { theme_fail('Give the theme a title (up to 255 characters).', 'newtheme'); }
$e_folder = $db->escape($folder);
if (file_exists("themes/{$folder}") || $db->num_rows($db->query("SELECT ThemeID FROM theme WHERE FolderName = '{$e_folder}' OR ThemeDATA = '{$e_folder}'")))
{
theme_fail('A theme with that folder name already exists.', 'newtheme');
}
$e_title = $db->escape($title);
$e_css = $db->escape($css);
// ThemeID is AUTO_INCREMENT, so leave it out (strict SQL mode refuses '')
$db->query("INSERT INTO theme (ThemeTITLE, ThemeDATA, ThemeLOCK, FolderName, PrevName) VALUES('{$e_title}', '{$e_css}', '{$lock}', '{$e_folder}', '{$e_folder}')");
//$i=mysql_insert_Themeid($c);
print "
<fieldset class='field_set'><legend class='legend'><font color='red'><u><b>" . htmlspcl($title) . " Created Successfully</b></u></font></legend>
<br><br><a href='staff_themecreator.php?action=edittheme'>Edit A Theme</a><br><br>OR<br><br><a href='staff_themecreator.php?action=newtheme'> Create New Theme</a></fieldset>";
stafflog_add("Created Theme {$folder} ");
/* lets add a folder for the newly created theme */
$_POST['FolderName'] = $folder;
$_POST['ThemeDATA'] = $css;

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

/* header.php includes logo.php from the player's theme on every page, and logo.php reads
   logos.txt and backdrop.txt, so start the new theme with working copies from themes/Default
   (and the Default logo and layout images those files point at). */
foreach (['logo.php', 'logos.txt', 'backdrop.txt'] as $part) {
    if (is_file("themes/Default/{$part}") && !file_exists("themes/{$_POST['FolderName']}/{$part}")) {
        copy("themes/Default/{$part}", "themes/{$_POST['FolderName']}/{$part}");
    }
}
foreach (['logos', 'layout'] as $sub) {
    foreach (glob("themes/Default/images/{$sub}/*.{jpg,jpeg,png,gif,webp,PNG,JPG}", GLOB_BRACE) ?: [] as $img) {
        $dest = "themes/{$_POST['FolderName']}/images/{$sub}/" . basename($img);
        if (!file_exists($dest)) {
            copy($img, $dest);
        }
    }
}

}
function edit_theme_begin()
{
global $ir,$c,$h,$userid;
theme_admin_only();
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
theme_admin_only();
$theme_id = (int)($_POST['ThemeAdmin'] ?? 0);
$sql = $db->query("SELECT * FROM theme WHERE ThemeID={$theme_id}");
$r = $db->fetch_row($sql);
if (!$r)
{
theme_fail('That theme does not exist.', 'edittheme');
}
$r = array_map('htmlspcl', $r);
print "<fieldset class='field_set'><legend class='legend'><font color='red'><u><b>Editing Theme </font><font color=blue>{$r['ThemeTITLE']}</font></b></u></font></legend>
<form action='staff_themecreator.php?action=editthemesub' method='post'>
" . request_csrf_html('staff_edittheme') . "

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
theme_admin_only();
staff_csrf_stdverify('staff_edittheme', 'staff_themecreator.php?action=edittheme');
$theme_id = (int)($_POST['ThemeID'] ?? 0);
$r = $db->fetch_row($db->query("SELECT * FROM theme WHERE ThemeID={$theme_id}"));
if (!$r)
{
theme_fail('That theme does not exist.', 'edittheme');
}
$title = trim((string)($_POST['ThemeTITLE'] ?? $r['ThemeTITLE']));
$css = trim((string)($_POST['ThemeDATA'] ?? $r['ThemeDATA']));
$folder = trim((string)($_POST['FolderName'] ?? $r['FolderName']));
$lock = in_array($_POST['ThemeLOCK'] ?? '', ['Yes', 'No'], true) ? $_POST['ThemeLOCK'] : $r['ThemeLOCK'];
if (!theme_name_ok($folder, 20) || !theme_name_ok($css, 50))
{
theme_fail('Folder and CSS names can only use letters, numbers, - and _.', 'edittheme');
}
if ($title === '' || strlen($title) > 255)
{
theme_fail('Give the theme a title (up to 255 characters).', 'edittheme');
}
// The folder being renamed is the one this theme row already has, never a name from the form
$old = (string)$r['FolderName'];
if ($folder !== $old)
{
if (!theme_name_ok($old, 20) || !is_dir("themes/{$old}") || file_exists("themes/{$folder}"))
{
theme_fail('The theme folder can not be renamed to that name.', 'edittheme');
}
rename("themes/{$old}", "themes/{$folder}");
}
$e_title = $db->escape($title);
$e_css = $db->escape($css);
$e_folder = $db->escape($folder);
$db->query("UPDATE theme SET ThemeTITLE='{$e_title}', ThemeDATA='{$e_css}', ThemeLOCK='{$lock}', FolderName='{$e_folder}', PrevName='{$e_folder}' WHERE ThemeID={$theme_id}");

stafflog_add("Edited Theme {$title} [{$theme_id}]");
print "
<fieldset class='field_set'><legend class='legend'><font color='red'><u><b>" . htmlspcl($title) . " Edited Successfully</b></u></font></legend>
<br><br><a href='staff_themecreator.php?action=edittheme'>Edit Another Theme</a><br><br>OR<br><br><a href='staff_themecreator.php?action=newtheme'> Create New Theme Folder</a></fieldset>";
global $db;

}

$h->endpage();
?>

