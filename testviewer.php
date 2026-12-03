<?PHP
include 'sglobals.php';

/* ILLUSIONS november 2026*/
// Game image manager: view, upload, delete or rename images in images/ and its subfolders.
// Administrator only. The root folder is fixed here; a subfolder can only be one that the
// server finds inside images/ (picked from a list), never a path typed by the user.
// Only image files can be uploaded, deleted or renamed, and a rename keeps the extension.

if (!check_access('administrator')) {
    echo 'You cannot access this area.
    <br />&gt; <a href="staff.php">Go Back</a>';
    $h->endpage();
    exit;
}

$root = 'images';
$image_exts = ['jpg', 'jpeg', 'png', 'gif', 'webp'];

/**
 * Every folder under images/ (relative names, '' for images/ itself), found on the server.
 */
function gameimg_folders(string $root): array
{
    $folders = [''];
    $it = new RecursiveIteratorIterator(
        new RecursiveDirectoryIterator($root, FilesystemIterator::SKIP_DOTS),
        RecursiveIteratorIterator::SELF_FIRST
    );
    foreach ($it as $f) {
        if ($f->isDir() && !$f->isLink()) {
            $folders[] = substr(str_replace('\\', '/', $f->getPathname()), strlen($root) + 1);
        }
    }
    sort($folders);
    return $folders;
}

/**
 * A plain file name with an image extension, or null.
 */
function gameimg_name(string $name, array $exts): ?string
{
    if ($name === '' || basename($name) !== $name || !preg_match('/^[A-Za-z0-9][A-Za-z0-9._-]*$/', $name)) {
        return null;
    }
    $ext = strtolower(pathinfo($name, PATHINFO_EXTENSION));
    return in_array($ext, $exts, true) ? $name : null;
}

$folders = gameimg_folders($root);
$want = (string)($_POST['folder'] ?? $_GET['folder'] ?? '');
$folder = in_array($want, $folders, true) ? $want : '';
$dir = $root . '/' . ($folder === '' ? '' : $folder . '/');
$self = 'testviewer.php?folder=' . rawurlencode($folder);

$message = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST'
    && (isset($_POST['delete']) || isset($_POST['submit']) || isset($_POST['rename_image']))) {
    staff_csrf_stdverify('staff_gameimages', $self);
    if ($want !== $folder) {
        $message = '<div class="alert alert-danger">Unknown folder.</div>';
    } else {
        // 1. Delete an image
        if (isset($_POST['delete'])) {
            $file = gameimg_name((string)($_POST['fname'] ?? ''), $image_exts);
            if ($file === null || !is_file($dir . $file)) {
                $message = '<div class="alert alert-danger">That image can\'t be deleted.</div>';
            } else {
                unlink($dir . $file);
                stafflog_add('Deleted game image ' . $dir . $file);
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
                if (empty($errors) && gameimg_name($file_name, $image_exts) !== null
                    && move_uploaded_file($file_tmp, $dir . $file_name)) {
                    stafflog_add('Uploaded game image ' . $dir . $file_name);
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
            $old_name = gameimg_name((string)($_POST['old_name'] ?? ''), $image_exts);
            $new_name = trim((string)($_POST['new_name'] ?? ''));
            if ($old_name !== null && $new_name !== '' && pathinfo($new_name, PATHINFO_EXTENSION) === '') {
                // Append original extension if user omitted it
                $new_name .= '.' . pathinfo($old_name, PATHINFO_EXTENSION);
            }
            $new_name = gameimg_name($new_name, $image_exts);
            if ($old_name === null || !is_file($dir . $old_name)) {
                $message = "<p style='color:red;'>Original file not found.</p>";
            } elseif ($new_name === null) {
                $message = "<p style='color:red;'>New name must be letters, numbers, dots, dashes or underscores.</p>";
            } elseif (strtolower(pathinfo($new_name, PATHINFO_EXTENSION)) !== strtolower(pathinfo($old_name, PATHINFO_EXTENSION))) {
                $message = "<p style='color:red;'>An image keeps its extension when it is renamed.</p>";
            } elseif (file_exists($dir . $new_name)) {
                $message = "<p style='color:red;'>A file named '" . htmlspecialchars($new_name) . "' already exists in that folder.</p>";
            } elseif (rename($dir . $old_name, $dir . $new_name)) {
                stafflog_add('Renamed game image ' . $dir . $old_name . ' to ' . $new_name);
                $message = "<p style='color:green;'>Successfully renamed to '" . htmlspecialchars($new_name) . "'</p>";
            } else {
                $message = "<p style='color:red;'>Error renaming file. Check folder permissions.</p>";
            }
        }
    }
}

// One token for every form on this page
$csrf = request_csrf_html('staff_gameimages');
$hidden_folder = "<input type='hidden' name='folder' value='" . htmlspecialchars($folder, ENT_QUOTES) . "' />";

$options = '';
foreach ($folders as $f) {
    $label = htmlspecialchars($root . '/' . $f, ENT_QUOTES);
    $options .= "<option value='" . htmlspecialchars($f, ENT_QUOTES) . "'" . ($f === $folder ? " selected='selected'" : '') . ">{$label}</option>";
}
echo "
<fieldset class='field_set'><legend class='legend'><font color='green'>Search for Media to View or Delete</legend>
<form action='testviewer.php' method='get'>
Folder: <select name='folder'>{$options}</select><br />
<input type='submit' value='Find Images' /></form></font></fieldset><br><br><fieldset class='field_set'><legend class='legend'><font color='blue'>Extra Info</legend>Inside this folder there could be other folders, for example ITEMS, so you can continue with images/items to see more images. If a folder is visible it will be shown as FOLDER and its name<br><br></fieldset></font>";
?>
<link rel="stylesheet" href="imagetest.css">
<link rel="stylesheet" href="css/game.css">

<div class="container">
<?php echo $message; ?>
<div class="row">
<?php

// 4. List the folder: subfolders link to themselves, images get a delete button
$files = is_dir($dir) ? array_diff(scandir($dir), ['.', '..']) : [];
foreach ($files as $newvar) {
    $name = htmlspecialchars($newvar);
    $ext = strtolower(pathinfo($newvar, PATHINFO_EXTENSION));
    $sub = ($folder === '' ? '' : $folder . '/') . $newvar;
    if (is_dir($dir . $newvar)) {
        echo '<div class="card" style="width: 12rem;">
              <div class="card-body">
                <h5 class="card-title"><a href="testviewer.php?folder=' . htmlspecialchars(rawurlencode($sub)) . '">' . $name . '</a></h5>
                <h6 class="card-subtitle mb-2 text-muted">Folder.</h6>
              </div>
            </div>';
    } elseif (!in_array($ext, $image_exts, true)) {
        echo '<div class="card" style="width: 12rem;">
              <div class="card-body">
                <h5 class="card-title">' . $name . '</h5>
                <h6 class="card-subtitle mb-2 text-muted">' . htmlspecialchars($ext) . ' file.</h6>
              </div>
            </div>';
    } else {
        $url = htmlspecialchars($dir . rawurlencode($newvar));
        echo '<div class="card" style="width: 12rem;">
              <a href="' . $url . '" target="_blank"><img class="card-img-top" src="' . $url . '" alt="Card image cap" height="50" width="100"></a>
              <div class="card-body">
                <p class="card-text">File name: ' . $name . '</p>
              <form method="post" action="testviewer.php">
                ' . $csrf . $hidden_folder . '
                <input type="hidden" name="fname" value="' . $name . '">
                <input type="submit" name="delete" value="Delete" class="btn btn-danger">
                </form>
              </div>
            </div>';
    }
}
?>
</div>
</div>

<br/>
<div class="container-fluid">
    <h1><font color='white'>Upload File</h1></font>
    <form id="show" method="post" action="testviewer.php" enctype="multipart/form-data">
        <?php echo $csrf . $hidden_folder; ?>
        <label class="form-label" for="file"><font color='white'>Upload File to <?php echo htmlspecialchars($dir); ?></font></label>
        <input type="file" class="form-control" id="file" name="file" accept=".jpg,.jpeg,.png,.gif,.webp" />
        <input id="submit" name="submit" type="submit" class="btn btn-success" value="Upload File">
    </form>
</div>
<?PHP

// 5. DISPLAY THE IMAGES AND RENAME FORMS
echo"<hr></hr><br><br>";
$image_list = [];
foreach ($files as $newvar) {
    if (is_file($dir . $newvar) && in_array(strtolower(pathinfo($newvar, PATHINFO_EXTENSION)), $image_exts, true)) {
        $image_list[] = $newvar;
    }
}

echo "<h2>Images File Renamer</h2>";
echo "<div style='display: flex; flex-wrap: wrap; gap: 20px;'>";

if (empty($image_list)) {
    echo "<p align='center'><h2>Images will appear here when you pick a folder that has some.</h2>";
}

foreach ($image_list as $filename) {
    ?>
    <div style="border: 1px solid #ccc; padding: 10px; width: 120px; text-align: center; background: #f9f9f9;">
        <!-- Display the Image -->
        <img src="<?php echo htmlspecialchars($dir . rawurlencode($filename)); ?>" style="max-width: 100px; height: 150px; object-fit: cover; display: block; margin-bottom: 5px;">

        <!-- Subfolder Badge -->
        <div style="font-size: 11px; color: #666; margin-bottom: 10px; word-break: break-all;">
            📁 <?php echo htmlspecialchars(rtrim($dir, '/')); ?>
        </div>

        <!-- Rename Form -->
        <form method="POST" action="testviewer.php">
            <?php echo $csrf . $hidden_folder; ?>
            <input type="hidden" name="old_name" value="<?php echo htmlspecialchars($filename); ?>">
            <input type="text" name="new_name" value="<?php echo htmlspecialchars($filename); ?>" style="width: 90%; margin-bottom: 5px;"><br>
            <button type="submit" name="rename_image" style="cursor: pointer; width: 94%;">Rename</button>
        </form>
    </div>
    <?php
}

echo "</div>";
$h->endpage();
?>
