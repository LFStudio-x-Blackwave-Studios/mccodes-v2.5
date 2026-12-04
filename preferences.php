<?php
declare(strict_types=1);
/**
 * MCCodes v2 by Dabomstew & ColdBlooded
 * 
 * Repository: https://github.com/davemacaulay/mccodesv2
 * License: MIT License
 */

global $h;
require_once('globals.php');
if (!isset($_GET['action']))
{
    $_GET['action'] = '';
}

/**
 * @param $goBackTo
 * @return void
 */
function csrf_error($goBackTo): void
{
    global $h;
    echo '<h3>Error</h3><hr />
    Your change has been blocked for your security.<br />
    Please make profile changes quickly after you open the form - do not leave it open in tabs.<br />
    &gt; <a href="preferences.php?action=' . $goBackTo . '">Try Again</a>';
    $h->endpage();
    exit;
}
/**
 * A display picture or forum avatar address must be one the forum's [img]
 * check would take: http(s), no quotes, spaces or angle brackets (A4).
 * The page also escapes it on output.
 * @param string $url
 * @return bool
 */
function picture_url_ok(string $url): bool
{
    require_once __DIR__ . '/class/bbcode_engine.php';
    return bbcode_engine::safe_url($url) === $url;
}
switch ($_GET['action'])
{
case 'sexchange2':
    do_sex_change();
    break;
case 'sexchange':
    conf_sex_change();
    break;
case 'passchange2':
    do_pass_change();
    break;
case 'passchange':
    pass_change();
    break;
case 'namechange2':
    do_name_change();
    break;
case 'namechange':
    name_change();
    break;
case 'picchange2':
    do_pic_change();
    break;
case 'picchange':
    pic_change();
    break;
case 'forumchange2':
    do_forum_change();
    break;
case 'forumchange':
    forum_change();
    break;
default:
    prefs_home();
    break;
case 'themechange': 
      change_theme();
      break;

case 'themechange2': 
do_change_theme();      
break;
case 'uploadAvatar': upload_avatar(); break;
case 'delete_image':
delete_image_start();
break;
}


/**
 * @return void
 */
function prefs_home(): void
{
    echo "
	<h3>Preferences</h3>
	<a href='preferences.php?action=sexchange'>Sex Change</a><br />
	<a href='preferences.php?action=passchange'>Password Change</a><br />
	<a href='preferences.php?action=namechange'>Name Change</a><br />
	<a href='preferences.php?action=picchange'>Display Pic Change</a><br />
	<a href='preferences.php?action=forumchange'>Forum Info Change</a><br />
	<a href='preferences.php?action=themechange'>Game Layout Theme</a><br />
	<a href='create_avatar.php'>Create Personal Avatar</a><br />
	<a href='preferences.php?action=uploadAvatar'>Upload Attack Pic</a><br>
   ";
}
$h->endpage();
/**
 * @return void
 */
function conf_sex_change(): void
{
    global $ir;
    $code = request_csrf_code('prefs_sexchange');
    if ($ir['gender'] == 'Male')
    {
        $g = 'Female';
    }
    else
    {
        $g = 'Male';
    }
    echo "
	Are you sure you want to become a $g?
	<br />
	<a href='preferences.php?action=sexchange2&amp;verf={$code}'>Yes</a> | <a href='preferences.php'>No</a>
   	";
}

/**
 * @return void
 */
function do_sex_change(): void
{
    global $db, $ir, $userid;
    if (!isset($_GET['verf'])
            || !verify_csrf_code('prefs_sexchange',
                    stripslashes($_GET['verf'])))
    {
        csrf_error('sexchange');
    }
    $g = ($ir['gender'] == 'Female') ? 'Male' : 'Female';
    $db->query(
            "UPDATE `users`
    		 SET `gender` = '$g'
    		 WHERE `userid` = $userid");
    echo "
	Success, you are now $g!<br />
	<a href='preferences.php'>Back</a>
   	";
}

/**
 * @return void
 */
function pass_change(): void
{
    $code = request_csrf_code('prefs_passchange');
    echo "
	<h3>Password Change</h3>
	<form action='preferences.php?action=passchange2' method='post'>
    	Current Password: <input type='password' name='oldpw' /><br />
    	New Password: <input type='password' name='newpw' /><br />
    	Confirm: <input type='password' name='newpw2' /><br />
    	<input type='hidden' name='verf' value='{$code}' />
    	<input type='submit' value='Change PW' />
	</form>
   	";
}

/**
 * @return void
 */
function do_pass_change(): void
{
    global $db, $ir;
    if (!isset($_POST['verf'])
            || !verify_csrf_code('prefs_passchange',
                    stripslashes($_POST['verf'])))
    {
        csrf_error('passchange');
    }
    $oldpw = stripslashes($_POST['oldpw']);
    $newpw = stripslashes($_POST['newpw']);
    $newpw2 = stripslashes($_POST['newpw2']);
    if (!verify_user_password($oldpw, $ir['pass_salt'], $ir['userpass']))
    {
        echo "
		The current password you entered was wrong.<br />
		<a href='preferences.php?action=passchange'>&gt; Back</a>
   		";
    }
    elseif ($newpw !== $newpw2)
    {
        echo "The new passwords you entered did not match!<br />
		<a href='preferences.php?action=passchange'>&gt; Back</a>";
    }
    else
    {
        // Re-encode password (password_hash carries its own salt)
        $new_psw = $db->escape(hash_user_password($newpw));
        $db->query(
                "UPDATE `users`
                 SET `userpass` = '{$new_psw}', `pass_salt` = ''
                 WHERE `userid` = {$ir['userid']}");
        echo "Password changed!<br />
        &gt; <a href='preferences.php'>Go Back</a>";
    }
}

/**
 * @return void
 */
function name_change(): void
{
    $code = request_csrf_code('prefs_namechange');
    echo "
	<h3>Name Change</h3>
	Please note that you still use the same name to login, this procedure simply changes the name that is displayed.
	<form action='preferences.php?action=namechange2' method='post'>
    	New Name: <input type='text' name='newname' />
    	<br />
        <input type='hidden' name='verf' value='{$code}' />
    	<input type='submit' value='Change Name' />
	</form>
   	";
}

/**
 * @return void
 */
function do_name_change(): void
{
    global $db, $userid, $h;
    if (!isset($_POST['verf'])
            || !verify_csrf_code('prefs_namechange',
                    stripslashes($_POST['verf'])))
    {
        csrf_error('namechange');
    }
    $_POST['newname'] =
            (isset($_POST['newname']) && is_string($_POST['newname']))
                    ? stripslashes($_POST['newname']) : '';
    if (empty($_POST['newname']))
    {
        echo '
		You did not enter a new username.<br />
		&gt; <a href="preferences.php?action=namechange">Back</a>
   		';
        $h->endpage();
        exit;
    }
    elseif (((strlen($_POST['newname']) > 32)
            OR (strlen($_POST['newname']) < 3)))
    {
        echo '
		Usernames can only be a max of 32 characters or a min of 3 characters.<br />
		&gt; <a href="preferences.php?action=namechange">Back</a>
   		';
        $h->endpage();
        exit;
    }
    if (!preg_match("/^[a-z0-9_]+([\\s]{1}[a-z0-9_]|[a-z0-9_])+$/i",
            $_POST['newname']))
    {
        echo '
		Your username can only consist of Numbers, Letters, underscores and spaces.<br />
		&gt; <a href="preferences.php?action=namechange">Back</a>
   		';
        $h->endpage();
        exit;
    }
    $check_ex =
            $db->query(
                    'SELECT `userid`
                     FROM `users`
                     WHERE `username` = "' . $db->escape($_POST['newname'])
                            . '"');
    if ($db->num_rows($check_ex) > 0)
    {
        echo '
		This username is already in use.<br />
		&gt; <a href="preferences.php">Back</a>
   		';
        $h->endpage();
        exit;
    }
    $_POST['newname'] =
            $db->escape(
                    htmlentities($_POST['newname'], ENT_QUOTES, 'ISO-8859-1'));
    $db->query(
            "UPDATE `users`
             SET `username` = '{$_POST['newname']}'
             WHERE `userid` = $userid");
    echo 'Username changed!';
}

/**
 * @return void
 */
function pic_change(): void
{
    global $ir;
    $code = request_csrf_code('prefs_picchange');
    $pic = htmlspecialchars($ir['display_pic'], ENT_QUOTES, 'ISO-8859-1');
    echo "
	<h3>Pic Change</h3>
	Please note that this must be externally hosted,
		<a href='https://www.photobucket.com'>Photobucket</a> is our recommendation.
	<br />
	Any images that are not 150x150 will be automatically resized
	<form action='preferences.php?action=picchange2' method='post'>
    	New Pic: <input type='text' name='newpic' value='{$pic}' />
    	<input type='hidden' name='verf' value='{$code}' />
    	<br />
    	<input type='submit' value='Change Picture' />
	</form>
   	";
}

/**
 * @return void
 */
function do_pic_change(): void
{
    global $db, $userid, $h;
    if (!isset($_POST['verf'])
            || !verify_csrf_code('prefs_picchange',
                    stripslashes($_POST['verf'])))
    {
        csrf_error('picchange');
    }
    $npic =
            (isset($_POST['newpic']) && is_string($_POST['newpic']))
                    ? stripslashes($_POST['newpic']) : '';
    if (!empty($npic))
    {
        if (!picture_url_ok($npic))
        {
            echo 'That image address is not allowed. Use a plain https:// link to the picture.<br />
        	&gt; <a href="preferences.php?action=picchange">Go Back</a>';
            $h->endpage();
            exit;
        }
        if (strlen($npic) < 8 || !str_starts_with($npic, 'https://'))
        {
            echo 'Invalid Image.<br />
        	&gt; <a href="preferences.php?action=picchange">Go Back</a>';
            $h->endpage();
            exit;
        }
        $sz = get_filesize_remote($npic);
        if ($sz <= 0 || $sz >= 1048576)
        {
            echo "Invalid new pic entered.<br />
            &gt; <a href='preferences.php?action=picchange'>Back</a>";
            $h->endpage();
            exit;
        }
        $image = remote_image_size($npic);
        if (!is_array($image))
        {
            echo 'Invalid Image.<br />
        	&gt; <a href="preferences.php?action=picchange">Go Back</a>';
            $h->endpage();
            exit;
        }
    }
    echo htmlentities($_POST['newpic'], ENT_QUOTES, 'ISO-8859-1') . '<br />';
    $db->query(
            'UPDATE `users`
             SET `display_pic` = "' . $db->escape($npic)
                    . '"
             WHERE `userid` = ' . $userid);
    echo 'Pic changed!<br />
        &gt; <a href="index.php">Go Home</a>';
}

/**
 * @return void
 */
function forum_change(): void
{
    global $ir;
    $code = request_csrf_code('prefs_forumchange');
    $avatar = htmlspecialchars($ir['forums_avatar'], ENT_QUOTES, 'ISO-8859-1');
    $signature = htmlspecialchars((string)$ir['forums_signature'], ENT_QUOTES, 'ISO-8859-1');
    echo "
	<h3>Forum Info Change</h3>
	Please note that the avatar must be externally hosted,
		<a href='https://www.photobucket.com'>Photobucket</a> is our recommendation.
		<br />
	Any avatars that are not 150x150 will be automatically resized
	<form action='preferences.php?action=forumchange2' method='post'>
    	Avatar: <input type='text' name='forums_avatar' value='{$avatar}' />
    	<br />
    	Signature (you may use BBcode):
    		<textarea rows='10' cols='50' name='forums_signature'>{$signature}</textarea>
    	<br />
        <input type='hidden' name='verf' value='{$code}' />
    	<input type='submit' value='Change Info' />
	</form>
   ";
}

/**
 * @return void
 */
function do_forum_change(): void
{
    global $db, $userid, $h;
    if (!isset($_POST['verf'])
            || !verify_csrf_code('prefs_forumchange',
                    stripslashes($_POST['verf'])))
    {
        csrf_error('forumchange');
    }
    $av =
            (isset($_POST['forums_avatar'])
                    && is_string($_POST['forums_avatar']))
                    ? stripslashes($_POST['forums_avatar']) : '';
    if (!empty($av))
    {
        if (!picture_url_ok($av))
        {
            echo 'That image address is not allowed. Use a plain https:// link to the picture.<br />
        	&gt; <a href="preferences.php?action=forumchange">Go Back</a>';
            $h->endpage();
            exit;
        }
        if (strlen($av) < 8 || !str_starts_with($av, 'https://'))
        {
            echo 'Invalid Image.<br />
        	&gt; <a href="preferences.php?action=forumchange">Go Back</a>';
            $h->endpage();
            exit;
        }
        $sz = get_filesize_remote($av);
        if ($sz <= 0 || $sz >= 1048576)
        {
            echo "Invalid new pic entered.<br />
            &gt; <a href='preferences.php?action=picchange'>Back</a>";
            $h->endpage();
            exit;
        }
        $image = remote_image_size($av);
        if (!is_array($image))
        {
            echo 'Invalid Image.<br />
        	&gt; <a href="preferences.php?action=forumchange">Go Back</a>';
            $h->endpage();
            exit;
        }
    }

    $_POST['forums_signature'] =
            $db->escape(strip_tags(stripslashes($_POST['forums_signature'])));
    if (strlen($_POST['forums_signature']) > 250)
    {
        echo 'You may only have a forums signature consisting of 250 characters or less.
        <br />&gt; <a href="preferences.php?action=forumchange">Go Back</a>';
        $h->endpage();
        exit;
    }
    $db->query(
            "UPDATE `users`
             SET `forums_avatar` = '" . $db->escape($av)
                    . "',
             `forums_signature` = '{$_POST['forums_signature']}'
             WHERE `userid` = $userid");
    echo 'Forum Info changed!<br />
    &gt; <a href="index.php">Go Home</a>';
}
function change_theme()

{

global $ir,$c,$userid,$h;

print "<center><h3>Theme Changer</h3><hr />
You can change to another theme layout from here 
<form action='preferences.php?action=themechange2' method='post'>
Theme: ".Theme_dropdown($c, "Theme")."<br />
" . request_csrf_html('prefs_themechange') . "
<input type='submit' value='Change Theme' /></form>";
}
/*}*/

function do_change_theme()

{

global $db,$ir,$c,$userid,$h;
if (!isset($_POST['verf'])
        || !verify_csrf_code('prefs_themechange', stripslashes($_POST['verf'])))
{
    csrf_error('themechange');
}
// Only a theme that is on offer (unlocked) can be picked
$theme = (isset($_POST['Theme']) && is_string($_POST['Theme'])) ? stripslashes($_POST['Theme']) : '';
$e_theme = $db->escape($theme);
$tq = $db->query("SELECT `ThemeDATA` FROM `theme` WHERE `ThemeLOCK` = 'No' AND `ThemeDATA` = '{$e_theme}' LIMIT 1");
if ($theme === '' || $db->num_rows($tq) == 0)
{
    $db->free_result($tq);
    echo "That theme is not available.<br />
    &gt; <a href='preferences.php?action=themechange'>Back</a>";
    return;
}
// Store the name exactly as the theme table has it (the match above ignores case)
$e_theme = $db->escape((string) $db->fetch_single($tq));
$db->free_result($tq);
$db->query("UPDATE `users` SET `ThemeName` = '{$e_theme}' WHERE `userid` = {$ir['userid']}");
echo"<br/><br/><center><h1>Theme has been updated</h1>";
header("Location: index.php");


}
/* LETS ADD THE UPLOAD AVATAR SECTION HERE */

function upload_avatar()
{
	/* make sure user cant upload more than suggest amount of images */
  global $userid,$h;
$target_dir = "images/display_pic/$userid/";
$max_images = 8;
$existing_images = glob($target_dir . "*.{jpg,jpeg,png,gif}", GLOB_BRACE);
$image_count = count($existing_images);





/* end the routine here */
	echo <<<EOF
<style>
.column {
  float: left;
  flex 33.33%;
  padding: 10px;
}

/* Clear floats after image containers */
.row::after {
  content: "";
  clear: both;
  display: table;
}
button {
  font-family: inherit; /* For all browsers */
  font-size: 100%; /* For all browsers */
  line-height: 1.15; /* For all browsers */
  margin: 0; /* Firefox and Safari have margin */
  overflow: visible; /* Edge hides overflow */
  text-transform: none; /* Firefox inherits text-transform */
  -webkit-appearance: button; /* Safari otherwise prevents some styles */
}

button::-moz-focus-inner {
  border-style: none;
  padding: 0;
}
</style>
EOF;



 global $db, $ir, $c, $userid, $h, $set;
  if (!$ir['jail'] > 0) {
 if ($image_count < $max_images) {
	 
	   echo "<fieldset class='field_set'><legend class='legend'><font color='red'><u><b>Upload Image Warning</b></u></font></legend>";
  echo"
  <h2><fonr color=red> Only upload (jpg, gif, jpeg, webp) extensions</font></h2><br><br> anything other than those will be classed as a violation 5 points will be deducted from <b>{$ir['guild']}</b> if this rule is broken. if you dont have any Points remaining you will be placed in to Jail for 4 hours<br><br></fieldset>";
 echo "<fieldset class='field_set'><legend class='legend'><font color='yellow'><u><b>Choose Image!</b></u></font></legend>";
  $upload_csrf = request_csrf_html('attack_image_upload');
  echo "<p style=\"text-align: center;\"><b>Note:</b> images over <b>150kB</b> in size <b>will</b> be removed.</p>
  <form action=\"attackimageuploader.php\" method=\"post\" enctype=\"multipart/form-data\">{$upload_csrf}<table style=\"margin: 0 auto 0 auto; border: solid #292929 0px;\">
  <tr><td><p style=\"text-align: right; font-weight: bold; margin: 0 0 0 0;\">User Image:</p></td><td><input type=\"file\" size=\"50\" name=\"files[]\" /></td></tr>
  <tr><td></td><td><br><input type=\"submit\" value=\"Upload\"  class=\"button\"/></p></td></tr></table></form><br><br>To Reset Your Image back to Default just click UPLOAD without choosing an image<br><br></fieldset>";

 }
  }
 else
echo "<fieldset class='field_set'><legend class='legend'><font color='yellow'><u><b>Create Own Avatar!</b></u></font></legend>
		 You can create your own Avatar if you dont wish to find one<br>Choose from a selection of Avatars that will Create your Name on the Image Once.. Created Save file to phone or computer then choose the Upload option to use as your Attack Image<br><a href='create_avatar.php'><h2>Create Own Avatar</a></h2></fieldset>";
function sizeFormat($bytes){
$kb = 1024;
$mb = $kb * 1024;
$gb = $mb * 1024;
$tb = $gb * 1024;
if (($bytes >= 0) && ($bytes < $kb)) {
return $bytes . ' B';

} elseif (($bytes >= $kb) && ($bytes < $mb)) {
return ceil($bytes / $kb) . ' KB';

} elseif (($bytes >= $mb) && ($bytes < $gb)) {
return ceil($bytes / $mb) . ' MB';

} elseif (($bytes >= $gb) && ($bytes < $tb)) {
return ceil($bytes / $gb) . ' GB';

} elseif ($bytes >= $tb) {
return ceil($bytes / $tb) . ' TB';
} else {
return $bytes . ' B';
}
}
function folderSize($dir){
$count_size = 0;
$count = 0;
$dir_array = is_dir($dir) ? scandir($dir) : [];
  foreach($dir_array as $key=>$filename){
    if($filename!=".." && $filename!="."){
       if(is_dir($dir."/".$filename)){
          $new_foldersize = foldersize($dir."/".$filename);
          $count_size = $count_size+ $new_foldersize;
        }else if(is_file($dir."/".$filename)){
          $count_size = $count_size + filesize($dir."/".$filename);
          $count++;
        }
   }
 }
return $count_size;
}

  $folder_name = "images/display_pic/$ir[userid]/";
  
echo "<fieldset class='field_set'><legend class='legend'><font color='yellow'><u><b>Current Images In Your Folder!</b></u></font></legend>
		 Your Images are Listed Below that are currently in your folder<br><br> You are currently Using <b> ";
echo sizeFormat(folderSize($folder_name));
$directory = "images/display_pic/$ir[userid]/";
$filecount = count(glob($directory . "*"));
global $bytes, $kb;

echo"</b> Of <b>1000KB</b> once this is exceeded you wont be able to upload anymore until you create space in your folder<br><br>";


 if ($image_count == $max_images)  {
echo "</b>You have Exceeded <b>{$image_count}</b>  out of <b>8</b> Images You will need to delete some images to upload more<br><br></fieldset><br><br>
";	 
 }
 else {
echo "</b>You uploaded <b>{$image_count}</b>  out of <b>8</b> Images so far once this has been exceeded you will need to remove some old images<br><br></fieldset><br><br>
";
 }


print "<fieldset class='field_set1'><legend class='legend1'>Your Options</legend><font color='lightgreen'>  <button><a href='preferences.php'>Back To Preferences</a></button><BR></div></fieldset>";


$dirname = "images/display_pic/$ir[userid]/";
$images = is_dir($dirname) ? scandir($dirname) : [];
$ignore = Array(".", "..","index.php","index.html");


foreach($images as $curimg){


    if(!in_array($curimg, $ignore)) {
		
		 
		
        echo "<div class='column'><fieldset class='field_set1'><font color='yellow'><a href='images/display_pic/$ir[userid]/$curimg' target='_blank'><img src='images/display_pic/$ir[userid]/$curimg' height=100 width=100 title='$curimg' /><br><hr>$curimg</a><br><br><a href='preferences.php?action=delete_image'>[Delete Image]</a><br>\n</div></fieldset>";
		
	
		
		
    }
	
}
}
function delete_image_start()
{
global $db,$ir,$c,$userid,$h;
echo'<fieldset class="field_set1"><font color="black"><a href="preferences.php?action=uploadAvatar">Back To Images</a></div></fieldset>';
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<link rel="stylesheet" href="imagetest.css">

<script src="https://maxcdn.bootstrapcdn.com/bootstrap/4.0.0/js/bootstrap.min.js"></script>

<script src="https://code.jquery.com/jquery-3.2.1.slim.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/popper.js/1.12.9/umd/popper.min.js"></script>

</head>
<body>

<div class="container-fluid">
<div class="row" >
<?php 

//create uploads folder
//delete the file 
global $db, $ir;
if(isset($_POST['delete'])){
  if (!isset($_POST['verf'])
          || !verify_csrf_code('prefs_delete_image_' . md5(basename(stripslashes(is_string($_POST['fname'] ?? null) ? $_POST['fname'] : ''))),
                  stripslashes((string) $_POST['verf'])))
  {
      csrf_error('delete_image');
  }
  // Only a plain file name, and only an image that is in the player's own folder
  $file = (isset($_POST['fname']) && is_string($_POST['fname'])) ? basename(stripslashes($_POST['fname'])) : '';
  $dir = getcwd().'/images/display_pic/'.$ir['userid'].'/';
  $ext = strtolower(pathinfo($file, PATHINFO_EXTENSION));
  $real = ($file !== '' && $file[0] !== '.') ? realpath($dir.$file) : false;
  if ($real === false || !in_array($ext, ['jpg', 'jpeg', 'png', 'gif', 'webp'], true)
          || !is_file($real) || dirname($real) !== realpath($dir))
  {
      echo '<div class="alert alert-danger" role="alert">
      That image was not found in your folder.
    </div>';
  }
  else
  {
  unlink($real);
  echo '<div class="alert alert-success" role="alert">
      Success, Your file has been deleted . 
    </div>';
    echo "<meta http-equiv='refresh' content='0'>";
  }
}
global $db,$userid, $ir,$h;
$path    = 'images/display_pic/'.$ir['userid'].'/';
$files = is_dir($path) ? array_diff(scandir($path), array('.', '..')) : [];
foreach($files as $newvar){
  $ext = pathinfo($newvar, PATHINFO_EXTENSION);
  if($ext=='pdf' || $ext=='zip' || $ext=='docx'|| $ext=='txt'|| $ext=='odf'|| $ext=='sql' || $ext=='html' || $ext=='php'){
       
  }else{
    echo '<div class="card" style="width: 10rem;">
  <img class="card-img-top" src="images/display_pic/'.$ir['userid'].'/'.$newvar.'">
  <div class="card-body">
    <p class="card-text">File name: '.$newvar.'</p>
  <form method="post">
    <input type="hidden" name="fname" value="'.htmlspecialchars($newvar, ENT_QUOTES).'">
    <input type="hidden" name="verf" value="'.request_csrf_code('prefs_delete_image_' . md5($newvar)).'">
    <input type="submit" name="delete" value="Delete Image" class="btn btn-danger">
    </form>
	<fieldset class="field_set1"><font color="black"><a href="preferences.php?action=uploadAvatar">Back To Images</a></div></fieldset>
</div>';

}
global $db,$ir,$file,$userid,$r;
/*if (!$ir['attack_image'] == $file){
$db->query("UPDATE `users` SET `attack_image` = '' WHERE `userid` = $ir[userid]") or die(mysql_error());
echo "$file has been deleted";
}*/
}
//$h->endpage();
}





/* END OF AVATAR SECTION */

