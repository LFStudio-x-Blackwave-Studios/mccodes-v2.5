<?php
declare(strict_types=1);
/**
 * MCCodes v2 by Dabomstew & ColdBlooded
 *
 * Repository: https://github.com/davemacaulay/mccodesv2
 * License: MIT License
 */

/** @noinspection SpellCheckingInspection */
if (!defined('JDSF45TJI')) {
    echo 'This file cannot be accessed directly.';
    die;
}
global $db, $c, $ir, $set;
?>
<style>
.button {
  border: none;
  padding: 4px 8px;
  box-sizing: border-box;
  transition-duration: 0.4s;
  border-radius: 7px;
  text-align: center;
  text-decoration: none;
  display: inline-block;
  font-size: 12px;
  cursor: pointer;
}
.button:hover {
  margin: 10px;
  padding: 15px 45px;
  text-align: center;
  text-transform: uppercase;
  transition: 0.25s;
  background-size: 100% auto;
  box-shadow: 0 0 20px #000;
  border-radius: 10px;
  display: block;
  outline: none;
  border: none;
  background-position: right center;
  color: #fff;
  text-decoration: none;
}
.button_odd {
  width: 250px;
  background-image: linear-gradient(to right, #F9D423 0%, #ff4e50 51%, #F9D423 100%);
  background-color: #cdecde;
}
.button_even {
  width: 250px;
  background-image: linear-gradient(to left, #1234 0%, #567fef 51%, #4321 100%);
  background-color: #cdecde;
}
.button_light {
  width: 100%;
  background-image: linear-gradient(to right, #ff6b6b 0%, #ff6b6b 51%, #ff6b6b 100%);
  background-color: #ff0000;
}
.button_safe {
  width: 100%;
  background-image: linear-gradient(to right, #39e000 0%, #39e75f 51%, #39e000 100%);
  background-color: #39e000;
}
</style>
<?php
$fs = "<fieldset class='field_set'>";
$fe = "</fieldset>";

$smenu_link = static function (string $variant, string $href, string $label): string {
    $safe_variant = htmlspecialchars($variant, ENT_QUOTES, 'UTF-8');
    $safe_href = htmlspecialchars($href, ENT_QUOTES, 'UTF-8');
    $safe_label = htmlspecialchars($label, ENT_QUOTES, 'UTF-8');
    return "<a class='button button_{$safe_variant}' href='{$safe_href}'>{$safe_label}</a>";
};

echo $smenu_link('safe', 'index.php', 'Return To Game Screen') . "<hr />
{$fs}<b>General</b>{$fe}
  " . $smenu_link('odd', 'staff.php', 'Staff Home Screen') . "<br /><br />";

if (check_access('administrator')) {
    echo "
<hr />{$fs}<b>Upgrade/install SQLS</b>{$fe}<br />
  " . $smenu_link('light', 'upgrader.php', 'Install/Upgrade SQLS') . "<br />
  " . $smenu_link('odd', 'staff.php?action=cron_view', 'Check Running CronJobs') . "<br />
<hr />{$fs}<b>Admin Management</b>{$fe}<br />
  <div>
    " . $smenu_link('even', 'staff.php?action=basicset', 'Basic Settings') . "<br />
    " . $smenu_link('odd', 'staff.php?action=announce', 'Add Announcement') . "<br />
    " . $smenu_link('even', 'staff.php?action=fire-cron', 'Fire Cron') . "<br />
    " . $smenu_link('odd', 'staff_fileviewer.php', 'View All Files') . "<br />
  </div>
<hr />{$fs}<b>Theme Setup</b>{$fe}<br />
  " . $smenu_link('even', 'staff_themecreator.php?action=newtheme', 'Create New Theme Folder') . "<br />
  " . $smenu_link('odd', 'staff_themecreator.php?action=edittheme', 'Edit A Theme Name') . "<br />
<hr />{$fs}<b>Search Area Setup</b>{$fe}<br />
  " . $smenu_link('even', 'searcharealist.php', 'View Created Areas') . "<br />
  " . $smenu_link('odd', 'searchoutcomelist.php', 'View Created Outcomes') . "<br />
  " . $smenu_link('even', 'addsareas.php', 'Add Areas') . "<br />
  " . $smenu_link('odd', 'editsearching.php', 'Edit Areas') . "<br />
  " . $smenu_link('even', 'addsoutcomes.php', 'Add Outcome') . "<br />
  " . $smenu_link('odd', 'editsearches.php', 'Edit Outcome') . "<br />
<hr />{$fs}<b>Game Images Uploader</b>{$fe}<br />
  " . $smenu_link('even', 'testviewer.php', 'Add/Upload/Delete Images') . "<br />
  " . $smenu_link('odd', 'avatarviewer.php', 'Add/Upload/Delete Avatars') . "<br />
  " . $smenu_link('even', 'themeviewer.php', 'Add/Upload/Delete Themes') . "<br />
  " . $smenu_link('odd', 'userdisplayviewer.php', 'Add/Upload/Delete User Display Pics') . "<br />";
}

if (check_access('manage_roles')) {
    echo "
<hr />{$fs}<b>Staff Roles</b>{$fe}<br />
  " . $smenu_link('odd', 'staff_roles.php', 'View Staff Roles') . "<br />
  " . $smenu_link('even', 'staff_roles.php?action=add', 'Create Staff Role') . "<br />
  " . $smenu_link('odd', 'staff_roles.php?action=edit', 'Edit Staff Role') . "<br />
  " . $smenu_link('even', 'staff_roles.php?action=remove', 'Delete Staff Role') . "<br />
  " . $smenu_link('odd', 'staff_roles.php?action=grant', 'Grant Staff Role') . "<br />
  " . $smenu_link('even', 'staff_roles.php?action=revoke', 'Revoke Staff Role') . "<br />";
}

if (check_access(['manage_users', 'view_user_inventory', 'credit_user', 'manage_player_reports', 'credit_all_users'])) {
    echo "<hr />{$fs}<b>Users</b>{$fe}<br />";
    if (check_access('manage_users')) {
        echo "  " . $smenu_link('odd', 'staff_users.php?action=newuser', 'Create New User') . "<br />
  " . $smenu_link('even', 'staff_users.php?action=edituser', 'Edit User') . "<br />
  " . $smenu_link('odd', 'staff_users.php?action=deluser', 'Delete User') . "<br />";
    }
    if (check_access('view_user_inventory')) {
        echo "  " . $smenu_link('even', 'staff_users.php?action=invbeg', 'View User Inventory') . "<br />";
    }
    if (check_access('credit_user')) {
        echo "  " . $smenu_link('odd', 'staff_users.php?action=creditform', 'Credit User') . "<br />";
    }
    if (check_access('credit_all_users')) {
        echo "  " . $smenu_link('even', 'staff_users.php?action=masscredit', 'Mass Payment') . "<br />";
    }
    if (check_access('manage_users')) {
        echo "  " . $smenu_link('odd', 'staff_users.php?action=forcelogout', 'Force User Logout') . "<br />";
    }
    if (check_access('manage_player_reports')) {
        echo "  " . $smenu_link('even', 'staff_users.php?action=reportsview', 'Player Reports') . "<br />";
    }
}

if (check_access(['manage_items', 'credit_item'])) {
    echo "<hr />{$fs}<b>Items</b>{$fe}<br />";
    if (check_access('manage_items')) {
        echo "  " . $smenu_link('odd', 'staff_items.php?action=newitem', 'Create New Item') . "<br />
  " . $smenu_link('even', 'staff_items.php?action=edititem', 'Edit Item') . "<br />
  " . $smenu_link('odd', 'staff_items.php?action=killitem', 'Delete An Item') . "<br />
  " . $smenu_link('even', 'staff_items.php?action=newitemtype', 'Add Item Type') . "<br />";
    }
    echo "  " . $smenu_link('odd', 'staff_items.php?action=giveitem', 'Give Item To User') . "<br />";
}

if (check_access('view_logs')) {
    echo "<hr />{$fs}<b>Logs</b>{$fe}<br />
  " . $smenu_link('even', 'staff_logs.php?action=atklogs', 'Attack Logs') . "<br />
  " . $smenu_link('odd', 'staff_logs.php?action=cashlogs', 'Cash Xfer Logs') . "<br />
  " . $smenu_link('even', 'staff_logs.php?action=cryslogs', 'Crystal Xfer Logs') . "<br />
  " . $smenu_link('odd', 'staff_logs.php?action=banklogs', 'Bank Xfer Logs') . "<br />
  " . $smenu_link('even', 'staff_logs.php?action=itmlogs', 'Item Xfer Logs') . "<br />
  " . $smenu_link('odd', 'staff_logs.php?action=maillogs', 'Mail Logs') . "<br />
  " . $smenu_link('even', 'staff_logs.php?action=cron-fails', 'Cron Fail Logs') . "<br />";
}

if (check_access('manage_gangs')) {
    echo "<hr />{$fs}<b>Gangs</b>{$fe}<br />
  " . $smenu_link('odd', 'staff_gangs.php?action=grecord', 'Gang Record') . "<br />
  " . $smenu_link('even', 'staff_gangs.php?action=gcredit', 'Credit Gang') . "<br />
  " . $smenu_link('odd', 'staff_gangs.php?action=gwar', 'Manage Gang Wars') . "<br />
  " . $smenu_link('even', 'staff_gangs.php?action=gedit', 'Edit Gang') . "<br />";
}

if (check_access('manage_shops')) {
    echo "<hr />{$fs}<b>Shops</b>{$fe}<br />
  " . $smenu_link('odd', 'staff_shops.php?action=newshop', 'Create New Shop') . "<br />
  " . $smenu_link('even', 'staff_shops.php?action=newstock', 'Add Item To Shop') . "<br />
  " . $smenu_link('odd', 'staff_shops.php?action=delshop', 'Delete Shop') . "<br />";
}

if (check_access('manage_polls')) {
    echo "<hr />{$fs}<b>Polls</b>{$fe}<br />
  " . $smenu_link('even', 'staff_polls.php?action=spoll', 'Start Poll') . "<br />
  " . $smenu_link('odd', 'staff_polls.php?action=endpoll', 'End A Poll') . "<br />";
}

if (check_access('manage_jobs')) {
    echo "<hr />{$fs}<b>Jobs</b>{$fe}<br />
  " . $smenu_link('even', 'staff_jobs.php?action=newjob', 'Make a new Job') . "<br />
  " . $smenu_link('odd', 'staff_jobs.php?action=jobedit', 'Edit a Job') . "<br />
  " . $smenu_link('even', 'staff_jobs.php?action=jobdele', 'Delete a Job') . "<br />
  " . $smenu_link('odd', 'staff_jobs.php?action=newjobrank', 'Make a new Job Rank') . "<br />
  " . $smenu_link('even', 'staff_jobs.php?action=jobrankedit', 'Edit a Job Rank') . "<br />
  " . $smenu_link('odd', 'staff_jobs.php?action=jobrankdele', 'Delete a Job Rank') . "<br />";
}

if (check_access('manage_houses')) {
    echo "<hr />{$fs}<b>Houses</b>{$fe}<br />
  " . $smenu_link('even', 'staff_houses.php?action=addhouse', 'Add House') . "<br />
  " . $smenu_link('odd', 'staff_houses.php?action=edithouse', 'Edit House') . "<br />
  " . $smenu_link('even', 'staff_houses.php?action=delhouse', 'Delete House') . "<br />";
}

if (check_access('manage_cities')) {
    echo "<hr />{$fs}<b>Cities</b>{$fe}<br />
  " . $smenu_link('odd', 'staff_cities.php?action=addcity', 'Add City') . "<br />
  " . $smenu_link('even', 'staff_cities.php?action=editcity', 'Edit City') . "<br />
  " . $smenu_link('odd', 'staff_cities.php?action=delcity', 'Delete City') . "<br />";
}

if (check_access('manage_forums')) {
    echo "<hr />{$fs}<b>Forums</b>{$fe}<br />
  " . $smenu_link('even', 'staff_forums.php?action=addforum', 'Add Forum') . "<br />
  " . $smenu_link('odd', 'staff_forums.php?action=editforum', 'Edit Forum') . "<br />
  " . $smenu_link('even', 'staff_forums.php?action=delforum', 'Delete Forum') . "<br />";
}

if (check_access('manage_courses')) {
    echo "<hr />{$fs}<b>Courses</b>{$fe}<br />
  " . $smenu_link('odd', 'staff_courses.php?action=addcourse', 'Add Course') . "<br />
  " . $smenu_link('even', 'staff_courses.php?action=editcourse', 'Edit Course') . "<br />
  " . $smenu_link('odd', 'staff_courses.php?action=delcourse', 'Delete Course') . "<br />";
}

if (check_access('manage_crimes')) {
    echo "<hr />{$fs}<b>Crimes</b>{$fe}<br />
  " . $smenu_link('even', 'staff_crimes.php?action=newcrime', 'Create New Crime') . "<br />
  " . $smenu_link('odd', 'staff_crimes.php?action=editcrime', 'Edit Crime') . "<br />
  " . $smenu_link('even', 'staff_crimes.php?action=delcrime', 'Delete Crime') . "<br />
  " . $smenu_link('odd', 'staff_crimes.php?action=newcrimegroup', 'Create New Crime Group') . "<br />
  " . $smenu_link('even', 'staff_crimes.php?action=editcrimegroup', 'Edit Crime Group') . "<br />
  " . $smenu_link('odd', 'staff_crimes.php?action=delcrimegroup', 'Delete Crime Group') . "<br />
  " . $smenu_link('even', 'staff_crimes.php?action=reorder', 'Reorder Crime Groups') . "<br />";
}

if (check_access('manage_challenge_bots')) {
    echo "<hr />{$fs}<b>Battle Tent</b>{$fe}<br />
  " . $smenu_link('odd', 'staff_battletent.php?action=addbot', 'Add Challenge Bot') . "<br />
  " . $smenu_link('even', 'staff_battletent.php?action=editbot', 'Edit Challenge Bot') . "<br />
  " . $smenu_link('odd', 'staff_battletent.php?action=delbot', 'Remove Challenge Bot') . "<br />";
}

if (check_access('manage_punishments')) {
    echo "<hr />{$fs}<b>Punishments</b>{$fe}<br />
  " . $smenu_link('even', 'staff_punit.php?action=mailform', 'Mail Ban User') . "<br />
  " . $smenu_link('odd', 'staff_punit.php?action=unmailform', 'Un-Mailban User') . "<br />
  " . $smenu_link('even', 'staff_punit.php?action=forumform', 'Forum Ban User') . "<br />
  " . $smenu_link('odd', 'staff_punit.php?action=unforumform', 'Un-Forumban User') . "<br />
  " . $smenu_link('even', 'staff_punit.php?action=fedform', 'Jail User') . "<br />
  " . $smenu_link('odd', 'staff_punit.php?action=fedeform', 'Edit Fedjail Sentence') . "<br />
  " . $smenu_link('even', 'staff_punit.php?action=unfedform', 'Unjail User') . "<br />
  " . $smenu_link('odd', 'staff_punit.php?action=ipform', 'Ip Search') . "<br />";
}

if (check_access(['edit_newspaper', 'mass_mail', 'manage_donator_packs'])) {
    echo "<hr />{$fs}<b>Special</b>{$fe}<br />";
    if (check_access('edit_newspaper')) {
        echo "  " . $smenu_link('even', 'staff_special.php?action=editnews', 'Edit Newspaper') . "<br />";
    }
    if (check_access('mass_mail')) {
        echo "  " . $smenu_link('odd', 'staff_special.php?action=massmailer', 'Mass mailer') . "<br />";
    }
    if (check_access('manage_donator_packs')) {
        echo "  " . $smenu_link('even', 'staff_special.php?action=givedpform', 'Give User Donator Pack') . "<br />";
    }
}

echo "<hr />{$fs}<b>Staff Online:</b>{$fe}<br />";
$online_staff = get_online_staff();
foreach ($online_staff as $r) {
    $staff_id = (int) $r['userid'];
    $staff_name = htmlspecialchars((string) $r['username'], ENT_QUOTES, 'UTF-8');
    echo ' <a href="viewuser.php?u=' . $staff_id . '">' . $staff_name
        . '</a> (' . datetime_parse($r['laston']) . ')<br />';
}

echo "<hr />
  " . $smenu_link('odd', 'logout.php', 'Logout') . "<br /><br />
Time is now<br />
";
echo date('F j, Y') . '<br />' . date('g:i:s a');
