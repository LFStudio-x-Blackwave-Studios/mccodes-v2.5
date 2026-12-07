<?php
declare(strict_types=1);

include 'globals.php';
global $db, $ir, $h, $set;

$userid = (int) $ir['userid'];
$safe_username = htmlspecialchars((string) $ir['username'], ENT_QUOTES, 'UTF-8');
$guild_label = (string) (($ir['guild'] ?? '') !== '' ? $ir['guild'] : ($set['famchoice'] ?? 'your guild'));
$safe_guild = htmlspecialchars($guild_label, ENT_QUOTES, 'UTF-8');

// Every change below needs the token from the upload form on preferences.php
if (
    $_SERVER['REQUEST_METHOD'] !== 'POST'
    || !isset($_POST['verf'])
    || !is_string($_POST['verf'])
    || !verify_csrf_code('attack_image_upload', $_POST['verf'])
) {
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
$max_file_size = 512000;   // 500 KB per individual image (in bytes)
$max_folder_size = 902400; // ~881 KB total allowed per user folder

$todir = "images/display_pic/{$userid}";
$dir = "{$todir}/";
$totsize = 0;

if (is_link($todir)) {
    echo "<fieldset class='field_set1'><legend><font color='red'>!ERROR</font></legend>
    <h2><font color='blue'>{$safe_username}</font></h2>
    <p>Your image folder cannot be accessed safely. Please contact staff.</p>
    <p><a href='preferences.php?action=uploadAvatar'>Return To Your Images</a></p>
    </fieldset>";
    $h->endpage();
    exit;
}

if (is_dir($dir)) {
    $dh = opendir($dir);
    if ($dh !== false) {
        while (($file = readdir($dh)) !== false) {
            if ($file === '.' || $file === '..') {
                continue;
            }
            $entry_path = $dir . $file;
            if (is_file($entry_path) && !is_link($entry_path)) {
                $entry_size = filesize($entry_path);
                if ($entry_size !== false) {
                    $totsize += $entry_size;
                }
            }
        }
        closedir($dh);
    }
}

$allowed_types = [
    'image/jpeg' => ['jpg', 'jpeg'],
    'image/png'  => ['png'],
    'image/gif'  => ['gif'],
    'image/webp' => ['webp'],
];

if (!isset($_FILES['files']['error']) || !is_array($_FILES['files']['error']) || count($_FILES['files']['error']) === 0) {
    echo "<fieldset class='field_set'><legend class='legend'><font color='red'>Upload !ERROR</font></legend>
    <h2><font color='blue'>{$safe_username}</font></h2>
    <p>No upload data was received. If your image was too large, try a smaller file.</p>
    <p><a href='preferences.php?action=uploadAvatar'>Return To Your Images</a></p>
    </fieldset>";
    $h->endpage();
    exit;
}

$saw_no_file = false;

foreach ($_FILES['files']['error'] as $key => $error) {
    $error = (int) $error;

    if ($error === UPLOAD_ERR_NO_FILE) {
        $saw_no_file = true;
        continue;
    }

    // Catch files that exceed PHP's server-level upload limit or our custom limit
    if ($error === UPLOAD_ERR_INI_SIZE || $error === UPLOAD_ERR_FORM_SIZE) {
        $max_kb = round($max_file_size / 1024);
        echo "<fieldset class='field_set'><legend class='legend'><font color='red'>File Size !ERROR</font></legend>
        <h2><font color='blue'>{$safe_username}</font></h2>
        <p>That image is too large. The maximum allowed file size is <font color='red'>{$max_kb} KB</font>.</p>
        <p><a href='preferences.php?action=uploadAvatar'>Return To Your Images</a></p>
        </fieldset>";
        $h->endpage();
        exit;
    }

    if ($error !== UPLOAD_ERR_OK) {
        echo "<fieldset class='field_set'><legend class='legend'><font color='red'>Upload !ERROR</font></legend>
        <h2><font color='blue'>{$safe_username}</font></h2>
        <p>Your image upload failed before completion. Please try again.</p>
        <p><a href='preferences.php?action=uploadAvatar'>Return To Your Images</a></p>
        </fieldset>";
        $h->endpage();
        exit;
    }

    $tmp_name = (string) ($_FILES['files']['tmp_name'][$key] ?? '');
    if ($tmp_name === '' || !is_uploaded_file($tmp_name)) {
        echo "<fieldset class='field_set'><legend class='legend'><font color='red'>Upload !ERROR</font></legend>
        <h2><font color='blue'>{$safe_username}</font></h2>
        <p>The uploaded file could not be verified. Please try again.</p>
        <p><a href='preferences.php?action=uploadAvatar'>Return To Your Images</a></p>
        </fieldset>";
        $h->endpage();
        exit;
    }

    $raw_name = basename((string) ($_FILES['files']['name'][$key] ?? ''));
    $ext = strtolower(pathinfo($raw_name, PATHINFO_EXTENSION));

    // 1. Check individual file size using the actual uploaded file on disk
    $file_size = filesize($tmp_name);
    if ($file_size === false || $file_size > $max_file_size) {
        $max_kb = round($max_file_size / 1024);
        $uploaded_kb = $file_size === false ? 0 : round($file_size / 1024);
        echo "<fieldset class='field_set'><legend class='legend'><font color='red'>File Size !ERROR</font></legend>
        <h2><font color='blue'>{$safe_username}</font></h2>
        <p>Your file (<font color='red'>{$uploaded_kb} KB</font>) exceeds the maximum single image limit of <font color='red'>{$max_kb} KB</font>.</p>
        <p><a href='preferences.php?action=uploadAvatar'>Return To Your Images</a></p>
        </fieldset>";
        $h->endpage();
        exit;
    }

    // 2. Inspect the actual binary contents of the file (MIME type)
    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $real_mime = $finfo->file($tmp_name);

    // 3. Verify MIME type, matching file extension, and actual image dimensions
    $is_valid_image = is_string($real_mime)
        && isset($allowed_types[$real_mime])
        && in_array($ext, $allowed_types[$real_mime], true)
        && (@getimagesize($tmp_name) !== false);

    if (!$is_valid_image) {
        $safe_display_name = htmlspecialchars($raw_name, ENT_QUOTES, 'UTF-8');
        $raw_username = (string) $ir['username'];

        echo "<fieldset class='field_set'><legend class='legend'><font color='red'>File Type !ERROR</font></legend>
        <h2><font color='blue'>{$safe_username}</font></h2>
        <p>Whatever <font color='red'><b>{$safe_display_name}</b></font> is, the system has rejected it.</p>
        <p><a href='preferences.php?action=uploadAvatar'>Return To Your Images</a></p>
        </fieldset>";

        if ((int) $ir['guild_points'] <= 5) {
            $jail_reason = $db->escape("5 points was deducted from {$guild_label}");
            $db->query(
                "UPDATE `users`
                 SET `jail` = 300,
                     `jail_reason` = '{$jail_reason}',
                     `guild_points` = 0
                 WHERE `userid` = {$userid}"
            );
            imagelog_add("{$raw_username} tried to upload a file called {$raw_name}. No points for {$guild_label} were deducted; they are in jail for 300 Minutes");
            event_add($userid, "{$safe_username}, you attempted to upload the file {$safe_display_name} to your images folder. This file is not allowed and you were sent to jail.");
        } else {
            $db->query(
                "UPDATE `users`
                 SET `guild_points` = `guild_points` - 5
                 WHERE `userid` = {$userid}"
            );
            imagelog_add("{$raw_username} tried to upload a file called {$raw_name}. 5 points have been deducted from {$guild_label}");
            event_add($userid, "Your Guild {$safe_guild} has been deducted 5 points because you tried to upload a file called {$safe_display_name} to your images folder.");
        }

        $h->endpage();
        exit;
    }

    // 4. Sanitize and validate filename (block dotfiles, traversal sequences, and oversized names)
    $clean_name = preg_replace('/[^a-zA-Z0-9._-]/', '_', $raw_name);
    if (
        !is_string($clean_name)
        || $clean_name === ''
        || strlen($clean_name) > 100
        || $clean_name[0] === '.'
        || str_contains($clean_name, '..')
        || !preg_match('/^[A-Za-z0-9][A-Za-z0-9._-]*$/', $clean_name)
        || strtolower(pathinfo($clean_name, PATHINFO_EXTENSION)) !== $ext
    ) {
        echo "<fieldset class='field_set'><legend class='legend'><font color='red'>Filename !ERROR</font></legend>
        <h2><font color='blue'>{$safe_username}</font></h2>
        <p>That filename is not allowed. Use a plain name starting with a letter or number and no '..' sequences.</p>
        <p><a href='preferences.php?action=uploadAvatar'>Return To Your Images</a></p>
        </fieldset>";
        $h->endpage();
        exit;
    }

    $target_path = "{$todir}/{$clean_name}";
    if (is_link($target_path) || is_dir($target_path)) {
        echo "<fieldset class='field_set'><legend class='legend'><font color='red'>Upload !ERROR</font></legend>
        <h2><font color='blue'>{$safe_username}</font></h2>
        <p>That filename cannot be overwritten safely.</p>
        <p><a href='preferences.php?action=uploadAvatar'>Return To Your Images</a></p>
        </fieldset>";
        $h->endpage();
        exit;
    }

    // 5. Enforce folder size quota safely in pure PHP without shell calls or destructive wipes
    $existing_size = (is_file($target_path) && !is_link($target_path)) ? (int) filesize($target_path) : 0;
    if ($totsize > $max_folder_size || ($totsize - $existing_size + $file_size) > $max_folder_size) {
        echo "<fieldset class='field_set1'><legend><font color='red'>!ERROR</font></legend>
        <h2><font color='blue'>{$safe_username}</font></h2>
        <p>You have exceeded your allowed space for your folder. Try deleting some old images before uploading another.</p>
        <p><a href='preferences.php?action=uploadAvatar'>Return To Your Images</a></p>
        </fieldset>";
        $h->endpage();
        exit;
    }

    if (!is_dir($todir) && !mkdir($todir, 0755, true) && !is_dir($todir)) {
        echo "<fieldset class='field_set'><legend class='legend'><font color='red'>Upload !ERROR</font></legend>
        <h2><font color='blue'>{$safe_username}</font></h2>
        <p>Could not create your image folder. Please contact staff.</p>
        <p><a href='preferences.php?action=uploadAvatar'>Return To Your Images</a></p>
        </fieldset>";
        $h->endpage();
        exit;
    }

    // 6. Move uploaded file first; only update users.attack_image after the move succeeds
    if (!is_writable($todir) || !@move_uploaded_file($tmp_name, $target_path)) {
        echo "<fieldset class='field_set'><legend class='legend'><font color='red'>Upload !ERROR</font></legend>
        <h2><font color='blue'>{$safe_username}</font></h2>
        <p>Could not save your uploaded image. Please try again.</p>
        <p><a href='preferences.php?action=uploadAvatar'>Return To Your Images</a></p>
        </fieldset>";
        $h->endpage();
        exit;
    }

    // Ensure index.php exists in the user folder to block directory browsing
    $index_file = "{$todir}/index.php";
    if (!is_link($index_file) && !file_exists($index_file)) {
        @file_put_contents($index_file, "<?php\n\n?>");
    }

    $db_clean_name = $db->escape($clean_name);
    $db->query("UPDATE `users` SET `attack_image` = '{$db_clean_name}' WHERE `userid` = {$userid}");

    $html_clean_name = htmlspecialchars($clean_name, ENT_QUOTES, 'UTF-8');
    $img_src = htmlspecialchars("images/display_pic/{$userid}/" . rawurlencode($clean_name), ENT_QUOTES, 'UTF-8');
    echo "<fieldset class='field_set'><legend class='legend'><font color='yellow'>!Success</font></legend>
    <p>New image or previously named image <font color='cyan'>{$html_clean_name}</font> was uploaded.</p>
    <p><img src='{$img_src}' width='200' height='200' alt='{$safe_username} Display Pic' title='{$safe_username} Display Pic' /></p>
    <p style='text-align: center;'>Image Upload Successful.</p>
    <hr style='width: 500px;' />
    <p style='text-align: center;'>[<a href='preferences.php?action=uploadAvatar'> RETURN </a>]</p>
    </fieldset>";
    $h->endpage();
    exit;
}

if ($saw_no_file) {
    $db->query("UPDATE `users` SET `attack_image` = '' WHERE `userid` = {$userid}");

    echo "<fieldset class='field_set'><legend class='legend'><font color='yellow'>!Success</font></legend>
    <p><img src='images/noav.gif' width='200' height='200' alt='Default Avatar' /></p>
    <h2><a href='preferences.php?action=uploadAvatar'>Your image was reverted back to default.</a></h2>
    </fieldset>";
    $h->endpage();
    exit;
}

echo "<fieldset class='field_set'><legend class='legend'><font color='red'>Upload !ERROR</font></legend>
<h2><font color='blue'>{$safe_username}</font></h2>
<p>No image was uploaded.</p>
<p><a href='preferences.php?action=uploadAvatar'>Return To Your Images</a></p>
</fieldset>";
$h->endpage();
exit;
