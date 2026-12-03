<?php
declare(strict_types=1);
/**
 * MCCodes v2 by Dabomstew & ColdBlooded
 *
 * Repository: https://github.com/davemacaulay/mccodesv2
 * License: MIT License
 */

/** @noinspection SpellCheckingInspection */
if (!defined('JDSF45TJI'))
{
    echo 'This file cannot be accessed directly.';
    die;
}
global $db, $c, $ir, $set;
?>

<html>
<style>
.button {

  border: none;
  transition-duration: 0.4s;
  border-radius: 7px;
  text-align: center;
  text-decoration: none;
  display: inline-block;
  font-size: 12px;
  cursor: pointer;
}
.button:hover {
  <!-- background: linear-gradient(170deg, rgb(255, 0, 144), rgb(255, 0, 144) 55%, rgb(0, 222, 255), rgb(0, 222, 255) 45%);-->
    margin: 10px;
  padding: 15px 45px;
  text-align: center;
  text-transform: uppercase;
  transition: 0.25s;
  background-size: 100% auto;
  color: white;
  box-shadow: 0 0 20px #000;
  border-radius: 10px;
  display: block;
  outline: none;
  border: none;
  background-position: right center;
  color: #fff;
  text-decoration: none;
}

.button_odd {width: 250px; 
background-image: linear-gradient(to right, #F9D423 0%, #ff4e50 51%, #F9D423 100%);
 background-color: #cdecde;
 
 }
.button_even {width: 250px;
background-image: linear-gradient(to left, #1234 0%, #567fef 51%, #4321 100%);
 background-color: #cdecde;
}
.button_light {width: 100%;
background-image: linear-gradient(to right, #ff6b6b 0%, #ff6b6b 51%, #ff6b6b 100%);
 background-color: #ff000;
}
.button_safe {width: 100%;
background-image: linear-gradient(to right, #39e000 0%, #39e75f 51%, #39e000 100%);
 background-color: #ff000;
}



</style>




</html>
<?PHP
$odd="<button class='button button_odd'>";
$even="<button class='button button_even'>";
$light="<button class='button button_light'>";
$end="</button>";
$fs="<fieldset class='field_set'>";
$fe="</fieldset>";
$buttonsafe="<button class='button button_safe'>";


echo " {$buttonsafe}<a href='index.php'>Return To Game Screen</a>{$end}<hr />
<b>General</b>{$fe}
	 {$odd} <a href='staff.php'>Staff Home Screen</a>{$end}<br><br>";
if (check_access('administrator')) {
    echo "
	<hr>{$fs}<b>Upgrade/install SQLS</b>{$fe}
	 {$light}<a href='upgrader.php'>Install/Upgrade SQLS</a>{$end}<br>
	 {$even} <a href='staff_users.php?action=edituser'>Edit User</a>{$end}<br />
	 {$odd} <a href='staff.php?action=cron_view'>Check Running CronJobs</a>{$end}<br />
 <hr>{$fs}<b>Admin Management</b>{$fe}<br></hr>
		<div>  {$even} <a href='staff.php?action=basicset'>Basic Settings</a>{$end}<br />
			 {$odd} <a href='staff.php?action=announce'>Add Announcement</a>{$end}<br />
		  {$even} <a href='staff.php?action=fire-cron'>Fire Cron</a>{$end}<br />
	      {$odd} <a href='staff_fileviewer.php'>View All Files</a>{$end}<br /></div>
		 
		 <hr>{$fs}<b>Theme Setup</b>{$fe}<br>
		  {$even} <a href='staff_themecreator.php?action=newtheme'>Create New Theme Folder</a>{$end}<br />
	      {$odd} <a href='staff_themecreator.php?action=edittheme'> Edit A Theme Name</a>{$end}<br />
		<hr>{$fs}<b>Search Area Setup</b>{$fe}</b>{$fe}<br>
         {$even} <a href='searcharealist.php'>View Created Areas</a>{$end}<br>
         {$odd} <a href='searchoutcomelist.php'>View Created Outcomes</a>{$end}<br>
         {$even} <a href='addsareas.php'>Add Areas</a><br>
         {$odd} <a href='editsearching.php'>Edit Areas</a>{$end}<br>
         {$even} <a href='addsoutcomes.php'>Add Outcome</a>{$end}<br>
         {$odd} <a href='editsearches.php'>Edit Outcome</a>{$end}</hr><br>
 <hr>{$fs}<b>Game Images Uploader</b>{$fe}<br>
  {$even} <a href='testviewer.php'>Add/Upload/Delete Folder Images</a>{$end}</hr><br>
		";
}
if (check_access(['manage_roles', 'manage_staff'])) {
    if (check_access('manage_roles')) {
        echo "
            <hr>
            {$fs}<b>Staff Roles</b>{$fe}<br>
              {$odd} <a href='staff_roles.php'>View Staff Roles</a>{$end}<br>
              {$even} <a href='staff_roles.php?action=add'>Create Staff Role</a>{$end}<br>
              {$odd} <a href='staff_roles.php?action=edit'>Edit Staff Role</a>{$end}<br>
              {$even} <a href='staff_roles.php?action=remove'>Delete Staff Role</a>{$end}<br>
        ";
    }
    if (check_access('manage_roles')) {
        echo "
              {$odd} <a href='staff_roles.php?action=grant'>Grant Staff Role</a>{$end}<br>
              {$even} <a href='staff_roles.php?action=revoke'>Revoke Staff Role</a>{$end}<br>
        ";
    }
}
if (check_access(['manage_users', 'view_user_inventory', 'credit_user', 'manage_player_reports', 'credit_all_users', 'manage_items', 'credit_item']))
{
    echo " <hr />
	{$fs}<b>Users</b>{$fe}<br />";
    if (check_access(['manage_users']))
    {
        echo "  {$odd} <a href='staff_users.php?action=newuser'>Create New User</a>{$end}<br />
			 {$even} <a href='staff_users.php?action=edituser'>Edit User</a>{$end}<br />
				 {$odd} <a href='staff_users.php?action=deluser'>Delete User</a>{$end}<br />";
    }
    if (check_access('view_user_inventory')) {
        echo "  {$even} <a href='staff_users.php?action=invbeg'>View User Inventory</a>{$end}<br />";
    }
    if (check_access('credit_user')) {
        echo "  {$odd} <a href='staff_users.php?action=creditform'>Credit User</a>{$end}<br />";
    }
    if (check_access('credit_all_users')) {
        echo "  {$even} <a href='staff_users.php?action=masscredit'>Mass Payment</a>{$end}<br />";
    }
    if (check_access('manage_users')) {
        echo "  {$odd} <a href='staff_users.php?action=forcelogout'>Force User Logout</a>{$end}<br />";
    }
    if (check_access('manage_player_reports')) {
        echo "
	  {$even} <a href='staff_users.php?action=reportsview'>Player Reports</a>{$end}<br />";
    }
    if (check_access(['manage_items', 'credit_item'])) {
        echo "<hr />
        {$fs}<b>Items</b>{$fe}<br />";
        if (check_access('manage_items')) {
            echo "
              {$odd} <a href='staff_items.php?action=newitem'>Create New Item</a>{$end}<br />
              {$even} <a href='staff_items.php?action=edititem'>Edit Item</a>{$end}<br />
              {$odd} <a href='staff_items.php?action=killitem'>Delete An Item</a>{$end}<br />
              {$even} <a href='staff_items.php?action=newitemtype'>Add Item Type</a>{$end}<br />";
        }
        echo "  {$odd} <a href='staff_items.php?action=giveitem'>Give Item To User</a>{$end}<br />";
    }
}
if (check_access('view_logs')) {
    echo "<hr />{$fs}<b>Logs</b>{$fe}<br />
      {$even} <a href='staff_logs.php?action=atklogs'>Attack Logs</a>{$end}<br />
      {$odd} <a href='staff_logs.php?action=cashlogs'>Cash Xfer Logs</a>{$end}<br />
      {$even} <a href='staff_logs.php?action=cryslogs'>Crystal Xfer Logs</a>{$end}<br />
      {$odd} <a href='staff_logs.php?action=banklogs'>Bank Xfer Logs</a>{$end}<br />
      {$even} <a href='staff_logs.php?action=itmlogs'>Item Xfer Logs</a>{$end}<br />
      {$odd} <a href='staff_logs.php?action=maillogs'>Mail Logs</a>{$end}<br />
      {$even} <a href='staff_logs.php?action=cron-fails'>Cron Fail Logs</a>{$end}<br />
    ";
}
if (check_access('manage_gangs'))
{
    echo " <hr />
    {$fs}<b>Gangs</b>{$fe}<br />
      {$odd} <a href='staff_gangs.php?action=grecord'>Gang Record</a>{$end}<br />
      {$even} <a href='staff_gangs.php?action=gcredit'>Credit Gang</a>{$end}<br />
      {$odd} <a href='staff_gangs.php?action=gwar'>Manage Gang Wars</a>{$end}<br />
      {$even} <a href='staff_gangs.php?action=gedit'>Edit Gang</a>{$end}<br />";
}
if (check_access('manage_shops')) {

    echo " <hr />
    {$fs}<b>Shops</b>{$fe}<br />
      {$odd} <a href='staff_shops.php?action=newshop'>Create New Shop</a>{$end}<br />
      {$even} <a href='staff_shops.php?action=newstock'>Add Item To Shop</a>{$end}<br />
      {$odd} <a href='staff_shops.php?action=delshop'>Delete Shop</a>{$end}<br />";
}
if (check_access('manage_polls')) {
    echo "<hr />{$fs}<b>Polls</b>{$fe}<br />
      {$even} <a href='staff_polls.php?action=spoll'>Start Poll</a>{$end}<br />
      {$odd} <a href='staff_polls.php?action=endpoll'>End A Poll</a>{$end}<br />";
}
if (check_access('manage_jobs')) {
    echo "<hr />{$fs}<b>Jobs</b>{$fe}<br />
      {$even} <a href='staff_jobs.php?action=newjob'>Make a new Job</a>{$end}<br />
      {$odd} <a href='staff_jobs.php?action=jobedit'>Edit a Job</a>{$end}<br />
      {$even} <a href='staff_jobs.php?action=jobdele'>Delete a Job</a>{$end}<br />
      {$odd} <a href='staff_jobs.php?action=newjobrank'>Make a new Job Rank</a>{$end}<br />
      {$even} <a href='staff_jobs.php?action=jobrankedit'>Edit a Job Rank</a>{$end}<br />
      {$odd} <a href='staff_jobs.php?action=jobrankdele'>Delete a Job Rank</a>{$end}<br />";
}
if (check_access('manage_houses')) {
    echo "<hr />{$fs}<b>Houses</b>{$fe}<br />
      {$even} <a href='staff_houses.php?action=addhouse'>Add House</a>{$end}<br />
      {$odd} <a href='staff_houses.php?action=edithouse'>Edit House</a>{$end}<br />
      {$even} <a href='staff_houses.php?action=delhouse'>Delete House</a>{$end}<br />";
}
if (check_access('manage_cities')) {
    echo "<hr />{$fs}<b>Cities</b>{$fe}<br />
      {$odd} <a href='staff_cities.php?action=addcity'>Add City</a>{$end}<br />
      {$even} <a href='staff_cities.php?action=editcity'>Edit City</a>{$end}<br />
      {$odd} <a href='staff_cities.php?action=delcity'>Delete City</a>{$end}<br />";
}
if (check_access('manage_forums')) {
    echo "<hr />{$fs}<b>Forums</b>{$fe}<br />
      {$even} <a href='staff_forums.php?action=addforum'>Add Forum</a>{$end}<br />
      {$odd} <a href='staff_forums.php?action=editforum'>Edit Forum</a>{$end}<br />
      {$even} <a href='staff_forums.php?action=delforum'>Delete Forum</a>{$end}<br />";
}
if (check_access('manage_courses')) {
    echo "<hr />{$fs}<b>Courses</b>{$fe}<br />
      {$odd} <a href='staff_courses.php?action=addcourse'>Add Course</a>{$end}<br />
      {$even} <a href='staff_courses.php?action=editcourse'>Edit Course</a>{$end}<br />
      {$odd} <a href='staff_courses.php?action=delcourse'>Delete Course</a>{$end}<br />";
}
if (check_access('manage_crimes')) {
    echo "<hr />{$fs}<b>Crimes</b>{$fe}<br />
      {$even} <a href='staff_crimes.php?action=newcrime'>Create New Crime</a>{$end}<br />
      {$odd} <a href='staff_crimes.php?action=editcrime'>Edit Crime</a>{$end}<br />
      {$even} <a href='staff_crimes.php?action=delcrime'>Delete Crime</a>{$end}<br />
      {$odd} <a href='staff_crimes.php?action=newcrimegroup'>Create New Crime Group</a>{$end}<br />
      {$even} <a href='staff_crimes.php?action=editcrimegroup'>Edit Crime Group</a>{$end}<br />
      {$odd} <a href='staff_crimes.php?action=delcrimegroup'>Delete Crime Group</a>{$end}<br />
      {$even} <a href='staff_crimes.php?action=reorder'>Reorder Crime Groups</a>{$end}<br />";
}
if (check_access('manage_challenge_bots')) {
    echo "<hr />{$fs}<b>Battle Tent</b>{$fe}<br />
      {$odd} <a href='staff_battletent.php?action=addbot'>Add Challenge Bot</a>{$end}<br />
      {$even} <a href='staff_battletent.php?action=editbot'>Edit Challenge Bot</a>{$end}<br />
      {$odd} <a href='staff_battletent.php?action=delbot'>Remove Challenge Bot</a>{$end}<br />";
}
if (check_access('manage_punishments')) {
    echo "<hr />
    {$fs}<b>Punishments</b>{$fe}<br />
      {$even} <a href='staff_punit.php?action=mailform'>Mail Ban User</a>{$end}<br />
      {$odd} <a href='staff_punit.php?action=unmailform'>Un-Mailban User</a>{$end}<br />
      {$even} <a href='staff_punit.php?action=forumform'>Forum Ban User</a>{$end}<br />
      {$odd} <a href='staff_punit.php?action=unforumform'>Un-Forumban User</a>{$end}<br />
      {$even} <a href='staff_punit.php?action=fedform'>Jail User</a>{$end}<br />
      {$odd} <a href='staff_punit.php?action=fedeform'>Edit Fedjail Sentence</a>{$end}<br />
      {$even} <a href='staff_punit.php?action=unfedform'>Unjail User</a>{$end}<br />
      {$odd} <a href='staff_punit.php?action=ipform'>Ip Search</a>{$end}<br />";
}
if (check_access(['edit_newspaper', 'mass_mail', 'manage_staff', 'manage_donator_packs'])) {
    echo "<hr />{$fs}<b>Special</b>{$fe}<br />";
    if (check_access('edit_newspaper')) {
        echo "  {$even} <a href='staff_special.php?action=editnews'>Edit Newspaper</a>{$end}<br />";
    }
    if (check_access('mass_mail')) {
        echo "  {$odd} <a href='staff_special.php?action=massmailer'>Mass mailer</a>{$end}<br />";
    }
    if (check_access('manage_donator_packs')) {
        echo "  {$even} <a href='staff_special.php?action=givedpform'>Give User Donator Pack</a>{$end}<br />";
    }
}
echo "<hr />{$fs}<b>Staff Online:</b>{$fe}<br />";
$online_staff = get_online_staff();
foreach ($online_staff as $r)
{
    echo ' <a href="viewuser.php?u=' . $r['userid'] . '">' . $r['username']
        . '</a> (' . datetime_parse($r['laston']) . ')<br />';
}
echo "<hr />
  {$odd} <a href='logout.php'>Logout</a>{$end}<br /><br />
Time is now<br />
";
echo date('F j, Y') . '<br />' . date('g:i:s a');
