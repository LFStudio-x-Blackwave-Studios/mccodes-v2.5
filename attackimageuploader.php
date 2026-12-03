<?php

include "globals.php";
global $set;

// Every change below needs the token from the upload form on preferences.php
if (!isset($_POST['verf']) || !is_string($_POST['verf'])
        || !verify_csrf_code('attack_image_upload', stripslashes($_POST['verf']))) {
    echo "<h3>Error</h3><hr />
    Your upload has been blocked for your security.<br />
    Please upload from the form on your images page, soon after opening it.<br />
    &gt; <a href='preferences.php?action=uploadAvatar'>Try Again</a>";
    $h->endpage();
    exit;
}

// ==========================================
// CONFIGURATION: File & Folder Size Limits
// ==========================================
$max_file_size   = 512000; // 500 KB per individual image (in bytes)
$max_folder_size = 902400; // ~881 KB total allowed per user folder

// PHP 8 Fix: Extract the raw mysqli link from the McCodes database class object
$db_link = null;
if (isset($db->connection_id)) {
    $db_link = $db->connection_id;
} elseif (isset($db->link)) {
    $db_link = $db->link;
} else {
    // Fallback: Use reflection if the property has a different name
    $ref = new ReflectionObject($db);
    foreach ($ref->getProperties() as $prop) {
        $prop->setAccessible(true);
        $val = $prop->getValue($db);
        if ($val instanceof mysqli) {
            $db_link = $val;
            break;
        }
    }
}

$dir = "images/display_pic/{$ir['userid']}/";
$totsize = 0;

if (is_dir($dir)) {
    if ($dh = opendir($dir)) {
        while (($file = readdir($dh)) !== false) {
            if ($file !== '.' && $file !== '..') {
                $totsize = $totsize + filesize($dir . $file);
            }
        }
        closedir($dh);
    }
}

if ($totsize > $max_folder_size) {
    system("rm -rf " . escapeshellarg($dir) . "*");
    $db->query("UPDATE users SET attack_image = '' WHERE userid = $userid");
    global $db, $r, $ir;
    echo "<fieldset class='field_set1'><legend><font color=red>!ERROR</font></legend>
    <br><br> <h2><font color=blue>{$ir['username']}</font><br><br> You have Exceeded your allowed MB for your folder</h2><br>Try deleting some old images<br><br><br>
    <button><a href='preferences.php?action=uploadAvatar'>Return To Your Images <font color=blue>{$ir['username']}</font></a></button><br><br>";
    echo "</fieldset>";
    $h->endpage();
    die();
}

global $db, $ir;

if (isset($_FILES["files"]["error"]) && is_array($_FILES["files"]["error"])) {
    foreach ($_FILES["files"]["error"] as $key => $error) {
        
        // Catch files that exceed PHP's server-level upload limit or our custom limit
        if ($error == UPLOAD_ERR_INI_SIZE || $error == UPLOAD_ERR_FORM_SIZE) {
            $max_kb = round($max_file_size / 1024);
            echo "<fieldset class='field_set'><legend class='legend'><font color=red>File Size !ERROR</font></legend>
            <h2><font color=blue>{$ir['username']}</font><br><br> That image is too large. The maximum allowed file size is <font color=red>{$max_kb} KB</font>.</h2><br><br>
            <button><a href='preferences.php?action=uploadAvatar'>Return To Your Images <font color=blue>{$ir['username']}</font></a></button><br><br>
            </fieldset>";
            $h->endpage();
            die();
        }

        if ($error == UPLOAD_ERR_OK) {
            $tmp_name = $_FILES["files"]["tmp_name"][$key];
            $raw_name = basename($_FILES["files"]["name"][$key]);
            $ext = strtolower(pathinfo($raw_name, PATHINFO_EXTENSION));

            // 1. Check individual file size
            if (filesize($tmp_name) > $max_file_size) {
                $max_kb = round($max_file_size / 1024);
                $uploaded_kb = round(filesize($tmp_name) / 1024);
                echo "<fieldset class='field_set'><legend class='legend'><font color=red>File Size !ERROR</font></legend>
                <h2><font color=blue>{$ir['username']}</font><br><br> Your file (<font color=red>{$uploaded_kb} KB</font>) exceeds the maximum single image limit of <font color=red>{$max_kb} KB</font>.</h2><br><br>
                <button><a href='preferences.php?action=uploadAvatar'>Return To Your Images <font color=blue>{$ir['username']}</font></a></button><br><br>
                </fieldset>";
                $h->endpage();
                die();
            }

            // 2. Inspect the actual binary contents of the file (MIME type)
            $finfo = new finfo(FILEINFO_MIME_TYPE);
            $real_mime = $finfo->file($tmp_name);

            // 3. Map allowed MIME types to strictly allowed extensions
            $allowed_types = [
                'image/jpeg' => ['jpg', 'jpeg'],
                'image/png'  => ['png'],
                'image/gif'  => ['gif'],
                'image/webp' => ['webp']
            ];

            // 4. Verify MIME type, matching file extension, and actual image dimensions
            $is_valid_image = isset($allowed_types[$real_mime])
                && in_array($ext, $allowed_types[$real_mime], true)
                && (@getimagesize($tmp_name) !== false);

            if (!$is_valid_image) {
                $safe_display_name = htmlspecialchars($raw_name, ENT_QUOTES, 'UTF-8');
                $db_safe_name = ($db_link instanceof mysqli) ? $db_link->real_escape_string($raw_name) : addslashes($raw_name);

                echo "<fieldset class='field_set'><legend class='legend'><font color=red>File Type !ERROR</font></legend>
                <h2><font color=blue>{$ir['username']}</font><br><br> What ever <font color=red><h2> {$safe_display_name} </h2></font> is the system has rejected it.<br><br><br>
                <button><a href='preferences.php?action=uploadAvatar'>Return To Your Images <font color=blue>{$ir['username']}</font></a></button><br><br>";

                if ($ir['guild_points'] <= 5) {
                    $db->query("UPDATE users SET jail = 300 WHERE userid = $userid");
                    $db->query("UPDATE users SET jail_reason = '5 points was deducted from " . $db->escape((string) $set['famchoice']) . "' WHERE userid = $userid");
                    $db->query("UPDATE users SET guild_points = 0 WHERE userid = $userid");
                    imagelog_add("{$ir['username']} tried to upload a file called {$db_safe_name} No points for {$ir['guild']} was deducted they are in jail for 30 Minutes");
                    event_add($ir['userid'], "{$ir['username']} You were attempting to upload the file {$db_safe_name} to your images folder this file is not allowed and you were sent to jail");
                    $h->endpage();
                    exit();
                } else {
                    $db->query("UPDATE users SET guild_points = guild_points - 5 WHERE userid = $userid");
                    imagelog_add("{$ir['username']} tried to upload a file called {$db_safe_name} 5 points has been deducted from {$ir['guild']}");
                    event_add($ir['userid'], "Your Guild {$ir['guild']} has been deducted 5 points, this was due to you trying to upload a file called {$db_safe_name} to your images folder");
                    $h->endpage();
                    exit();
                }
            }

            $todir = "images/display_pic/{$ir['userid']}";
            if (!is_dir($todir)) {
                mkdir($todir, 0777, true);
            }

            // Sanitize filename to prevent SQL injection or weird characters
            $clean_name = preg_replace('/[^a-zA-Z0-9._-]/', '_', $raw_name);

            if (file_exists("$todir/$clean_name")) {
                unlink("images/display_pic/{$ir['userid']}/$clean_name");
            }

            global $db, $ir, $userid;
            $db_clean_name = ($db_link instanceof mysqli) ? $db_link->real_escape_string($clean_name) : addslashes($clean_name);
            $db->query("UPDATE users SET attack_image = '$db_clean_name' WHERE userid = $userid");
            move_uploaded_file($tmp_name, "$todir/$clean_name");

            // Ensure index.php exists in the user folder to block directory browsing
            file_put_contents("$todir/index.php", "<?php\n\n?>");

            $html_clean_name = htmlspecialchars($clean_name, ENT_QUOTES, 'UTF-8');
            echo "
            <fieldset class='field_set'><legend class='legend'><font color='yellow'>!Success</legend>
            <br>New Image Or Previously Named Image with the name <font color='cyan'>{$html_clean_name} </font>was Uploaded.
            </font><font color='magenta'><br><img src='images/display_pic/{$ir['userid']}/{$html_clean_name}' width='200' height='200' alt='{$ir['username']} YourDisplay Pic' title='{$ir['username']} Your Display Pic' />";
            sitemsg("", "preferences.php?action=uploadAvatar", "Image Upload Successfull.</font>");

            echo "</font></fieldset>";
            $h->endpage();
            die();
        }
    }
}

global $db, $ir, $userid;
$db->query("UPDATE users SET attack_image = '' WHERE userid = $userid");

echo "
    <fieldset class='field_set'><legend class='legend'><font color='yellow'>!Success</legend>
    </font><font color='magenta'><br><img src='images/noav.gif' width='200' height='200'>";
echo "<br><h2><a href='preferences.php?action=uploadAvatarImage'> Was Reverted Back to Default.</font>";
echo "</font></fieldset>";
$h->endpage();
die();

?>
