<?PHP
include 'sglobals.php';

/* ILLUSIONS november 2026*/
// Search area image manager: upload, delete or rename the map images in images/sareas/.
// Administrator only. The folder is fixed here and never taken from the request,
// and only image files can be uploaded, deleted or renamed (keeping their extension).

if (!check_access('administrator')) {
    echo 'You cannot access this area.
    <br />&gt; <a href="staff.php">Go Back</a>';
    $h->endpage();
    exit;
}

$dir = 'images/sareas/';
$image_exts = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
// The map grid needs these two, so they can't be deleted or renamed here
$protected = ['transparent.gif', 'transparentsquare.png'];

/**
 * A plain file name in the folder with an image extension, or null.
 */
function sarea_image_name(string $name, array $exts): ?string
{
    if ($name === '' || basename($name) !== $name || !preg_match('/^[A-Za-z0-9][A-Za-z0-9._-]*$/', $name)) {
        return null;
    }
    $ext = strtolower(pathinfo($name, PATHINFO_EXTENSION));
    return in_array($ext, $exts, true) ? $name : null;
}

$message = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST'
    && (isset($_POST['delete']) || isset($_POST['submit']) || isset($_POST['rename_image']))) {
    staff_csrf_stdverify('staff_sareaimages', 'sareauploader.php');

    // 1. Delete an image
    if (isset($_POST['delete'])) {
        $file = sarea_image_name((string)($_POST['fname'] ?? ''), $image_exts);
        if ($file === null || in_array($file, $protected, true) || !is_file($dir . $file)) {
            $message = '<div class="alert alert-danger">That image can\'t be deleted.</div>';
        } else {
            unlink($dir . $file);
            stafflog_add('Deleted search area image ' . $file);
            $message = '<div class="alert alert-success" role="alert">Success, Your file has been deleted.</div>';
        }
    }

    // 2. Upload an image
    if (isset($_POST['submit'])) {
        if (isset($_FILES['file']) && is_uploaded_file($_FILES['file']['tmp_name'])) {
            $errors = [];
            $file_tmp = $_FILES['file']['tmp_name'];
            $file_ext = strtolower(pathinfo((string)$_FILES['file']['name'], PATHINFO_EXTENSION));
            $safe = preg_replace('/[^A-Za-z0-9._-]+/', '-', basename((string)$_FILES['file']['name']));
            $random1 = substr(number_format(time() * rand(), 0, '', ''), 0, 10);
            $file_name = $random1 . $safe;
            if (!in_array($file_ext, $image_exts, true) || @getimagesize($file_tmp) === false) {
                $errors[] = '<div class="alert alert-warning">Extension not allowed, please choose a valid image (jpg, jpeg, png, gif, webp).</div>';
            }
            if ($_FILES['file']['size'] > 5097152) {
                $errors[] = '<div class="alert alert-danger">File size must be under 5 MB</div>';
            }
            if (empty($errors) && sarea_image_name($file_name, $image_exts) !== null
                && move_uploaded_file($file_tmp, $dir . $file_name)) {
                stafflog_add('Uploaded search area image ' . $file_name);
                $message = '<div class="alert alert-success">Success: File Uploaded!</div>';
            } else {
                $message = implode('', $errors) ?: '<div class="alert alert-danger">Upload failed.</div>';
            }
        } else {
            $message = '<div class="alert alert-danger">No file was uploaded.</div>';
        }
    }

    // 3. Rename an image (same folder, same extension)
    if (isset($_POST['rename_image'])) {
        $old_name = sarea_image_name((string)($_POST['old_name'] ?? ''), $image_exts);
        $new_name = trim((string)($_POST['new_name'] ?? ''));
        if ($old_name !== null && $new_name !== '' && pathinfo($new_name, PATHINFO_EXTENSION) === '') {
            // If the user didn't type the extension, add the original one back
            $new_name .= '.' . pathinfo($old_name, PATHINFO_EXTENSION);
        }
        $new_name = sarea_image_name($new_name, $image_exts);
        if ($old_name === null || in_array($old_name, $protected, true) || !is_file($dir . $old_name)) {
            $message = "<p style='color:red;'>Original file not found.</p>";
        } elseif ($new_name === null) {
            $message = "<p style='color:red;'>New name must be letters, numbers, dots, dashes or underscores.</p>";
        } elseif (strtolower(pathinfo($new_name, PATHINFO_EXTENSION)) !== strtolower(pathinfo($old_name, PATHINFO_EXTENSION))) {
            $message = "<p style='color:red;'>An image keeps its extension when it is renamed.</p>";
        } elseif (file_exists($dir . $new_name)) {
            $message = "<p style='color:red;'>A file named '" . htmlspecialchars($new_name) . "' already exists.</p>";
        } elseif (rename($dir . $old_name, $dir . $new_name)) {
            stafflog_add('Renamed search area image ' . $old_name . ' to ' . $new_name);
            $message = "<p style='color:green;'>Successfully renamed to '" . htmlspecialchars($new_name) . "'</p>";
        } else {
            $message = "<p style='color:red;'>Error renaming file. Check folder permissions.</p>";
        }
    }
}

// One token for every form on this page
$csrf = request_csrf_html('staff_sareaimages');

echo "
<fieldset class='field_set'><legend class='legend'><font color='green'>Upload or Delete Images for Sareas Folder</legend>
Images in <b>{$dir}</b></font></fieldset>";
?>
<link rel="stylesheet" href="imagetest.css">
<link rel="stylesheet" href="css/game.css">

<div class="container">
<?php echo $message; ?>
<div class="row">
<?php
$files = is_dir($dir) ? array_diff(scandir($dir), ['.', '..']) : [];
foreach ($files as $newvar) {
    $name = htmlspecialchars($newvar);
    $ext = strtolower(pathinfo($newvar, PATHINFO_EXTENSION));
    if (!in_array($ext, $image_exts, true)) {
        echo '<div class="card" style="width: 12rem;">
              <div class="card-body">
                <h5 class="card-title">' . $name . '</h5>
                <h6 class="card-subtitle mb-2 text-muted">' . htmlspecialchars($ext) . ' file.</h6>
              </div>
            </div>';
        continue;
    }
    echo '<div class="card" style="width: 12rem;">
              <a href="' . htmlspecialchars($dir . rawurlencode($newvar)) . '" target="_blank"><img class="card-img-top" src="' . htmlspecialchars($dir . rawurlencode($newvar)) . '" alt="Card image cap" height="50" width="100"></a>
              <div class="card-body">
                <p class="card-text">File name: ' . $name . '</p>';
    if (!in_array($newvar, $protected, true)) {
        echo '<form method="post" action="sareauploader.php">
                ' . $csrf . '
                <input type="hidden" name="fname" value="' . $name . '">
                <input type="submit" name="delete" value="Delete" class="btn btn-danger">
                </form>';
    }
    echo '</div>
            </div>';
}
?>
</div>
</div>

<br/>
<div class="container-fluid">
    <h1><font color='white'>Upload File</h1></font>
    <form id="show" method="post" action="sareauploader.php" enctype="multipart/form-data">
        <?php echo $csrf; ?>
        <label class="form-label" for="file"><font color='white'>Upload File</font></label>
        <input type="file" class="form-control" id="file" name="file" accept=".jpg,.jpeg,.png,.gif,.webp" />
        <input id="submit" name="submit" type="submit" class="btn btn-success" value="Upload File">
    </form>
</div>
<?PHP

// 4. DISPLAY THE IMAGES AND RENAME FORMS
$images = glob($dir . "*.{jpg,jpeg,png,gif,webp}", GLOB_BRACE) ?: [];
echo "<br><br>";
echo "<h2>Sareas Images Renamer</h2>";
echo "<div style='display: flex; flex-wrap: wrap; gap: 20px;'>";

foreach ($images as $image) {
    $filename = basename($image);
    if (in_array($filename, $protected, true)) {
        continue;
    }
    ?>
    <div style="border: 1px solid #ccc; padding: 10px; width: 200px; text-align: center;">
        <!-- Display the Image -->
        <img src="<?php echo htmlspecialchars($dir . rawurlencode($filename)); ?>" style="max-width: 100%; height: 100px; object-fit: cover; display: block; margin-bottom: 10px;">

        <!-- Rename Form -->
        <form method="POST" action="sareauploader.php">
            <?php echo $csrf; ?>
            <input type="hidden" name="old_name" value="<?php echo htmlspecialchars($filename); ?>">
            <input type="text" name="new_name" value="<?php echo htmlspecialchars($filename); ?>" style="width: 90%; margin-bottom: 5px;"><br>
            <button type="submit" name="rename_image" style="cursor: pointer;">Rename</button>
        </form>
    </div>
    <?php
}

echo "</div>";
echo"<font color=red><center><h1>DO NOT REMOVE OR RENAME THE TRANSPARENT IMAGE FILES</font></h1>";
$h->endpage();
?>
