<?php
declare(strict_types=1);
/**
 * Shared staff image manager used by testviewer.php (images/),
 * avatarviewer.php (avatars/), userdisplayviewer.php (images/display_pic/),
 * and themeviewer.php (themes/).
 *
 * Administrator only. The root folder is fixed by the entrypoint; subfolders
 * are discovered from real non-symlink directories under the root. Only real
 * image files (verified by finfo MIME type, matching extension, and
 * getimagesize) can be uploaded, deleted, or renamed, and symlinks are never
 * listed, overwritten, renamed, or deleted.
 */

const GAMEIMG_MAX_UPLOAD_BYTES = 5097152; // ~5 MB

/**
 * Allowed MIME types mapped strictly to their permitted file extensions.
 *
 * @return array<string, list<string>>
 */
function gameimg_allowed_types(): array
{
    return [
        'image/jpeg' => ['jpg', 'jpeg'],
        'image/png'  => ['png'],
        'image/gif'  => ['gif'],
        'image/webp' => ['webp'],
    ];
}

/**
 * Flat list of allowed image file extensions.
 *
 * @return list<string>
 */
function gameimg_allowed_extensions(): array
{
    return ['jpg', 'jpeg', 'png', 'gif', 'webp'];
}

/**
 * Escape text for safe HTML output.
 */
function gameimg_e(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
}

/**
 * Every real (non-symlink) subfolder under $root as relative names
 * ('' represents $root itself). Returns [''] safely if $root is missing
 * or is a symlink.
 *
 * @return list<string>
 */
function gameimg_folders(string $root): array
{
    $root = rtrim(str_replace('\\', '/', $root), '/');
    $folders = [''];
    if ($root === '' || is_link($root) || !is_dir($root)) {
        return $folders;
    }

    try {
        $it = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($root, FilesystemIterator::SKIP_DOTS),
            RecursiveIteratorIterator::SELF_FIRST
        );
        $prefix_len = strlen($root) + 1;
        foreach ($it as $entry) {
            if ($entry->isDir() && !$entry->isLink()) {
                $rel = substr(str_replace('\\', '/', $entry->getPathname()), $prefix_len);
                if ($rel !== '' && !str_contains($rel, '..')) {
                    $folders[] = $rel;
                }
            }
        }
    } catch (UnexpectedValueException $e) {
        error_log("Image viewer failed scanning {$root}: " . $e->getMessage());
    }

    sort($folders);
    return $folders;
}

/**
 * Validate a plain image filename (no directories, dotfiles, '..' sequences,
 * or non-image extensions).
 *
 * @param list<string> $exts
 */
function gameimg_name(string $name, array $exts): ?string
{
    if (
        $name === ''
        || strlen($name) > 180
        || basename($name) !== $name
        || str_contains($name, '..')
        || !preg_match('/^[A-Za-z0-9][A-Za-z0-9._-]*$/', $name)
    ) {
        return null;
    }
    $ext = strtolower(pathinfo($name, PATHINFO_EXTENSION));
    return in_array($ext, $exts, true) ? $name : null;
}

/**
 * Build a URL-encoded relative path for an image inside $root/$folder.
 */
function gameimg_url(string $root, string $folder, string $filename): string
{
    $segments = array_values(array_filter(explode('/', trim($root, '/')), static fn(string $s): bool => $s !== ''));
    if ($folder !== '') {
        foreach (explode('/', trim($folder, '/')) as $part) {
            if ($part !== '') {
                $segments[] = $part;
            }
        }
    }
    $segments[] = $filename;
    return implode('/', array_map('rawurlencode', $segments));
}

/**
 * Check that $dir/$filename is an existing regular, non-symlink file located
 * directly inside the real directory $dir.
 */
function gameimg_is_safe_file(string $dir, string $filename): bool
{
    $dir_clean = rtrim($dir, '/');
    if (is_link($dir_clean) || !is_dir($dir_clean)) {
        return false;
    }
    $target = $dir_clean . '/' . $filename;
    if (is_link($target) || !is_file($target)) {
        return false;
    }
    $real_dir = realpath($dir_clean);
    $real_target = realpath($target);
    return $real_dir !== false
        && $real_target !== false
        && dirname($real_target) === $real_dir;
}

/**
 * Validate an uploaded image entry from $_FILES and generate a safe, random-prefixed filename.
 *
 * @param array<string, mixed> $file
 * @return array{ok: bool, error: ?string, filename: ?string}
 */
function gameimg_validate_upload(
    array $file,
    int $max_bytes = GAMEIMG_MAX_UPLOAD_BYTES,
    bool $require_uploaded_file = true
): array {
    $error = isset($file['error']) ? (int) $file['error'] : UPLOAD_ERR_NO_FILE;
    if ($error === UPLOAD_ERR_NO_FILE) {
        return ['ok' => false, 'error' => 'No file was uploaded.', 'filename' => null];
    }
    if ($error === UPLOAD_ERR_INI_SIZE || $error === UPLOAD_ERR_FORM_SIZE) {
        return ['ok' => false, 'error' => 'File size must be under 5 MB.', 'filename' => null];
    }
    if ($error !== UPLOAD_ERR_OK) {
        return ['ok' => false, 'error' => 'Upload failed.', 'filename' => null];
    }

    $tmp_name = isset($file['tmp_name']) && is_string($file['tmp_name']) ? $file['tmp_name'] : '';
    if ($tmp_name === '' || !is_file($tmp_name) || ($require_uploaded_file && !is_uploaded_file($tmp_name))) {
        return ['ok' => false, 'error' => 'No file was uploaded.', 'filename' => null];
    }

    $real_size = filesize($tmp_name);
    if ($real_size === false || $real_size <= 0 || $real_size > $max_bytes) {
        return ['ok' => false, 'error' => 'File size must be under 5 MB.', 'filename' => null];
    }

    $orig_name = basename(isset($file['name']) && is_string($file['name']) ? $file['name'] : '');
    $ext = strtolower(pathinfo($orig_name, PATHINFO_EXTENSION));
    $allowed_types = gameimg_allowed_types();
    $allowed_exts = gameimg_allowed_extensions();

    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $real_mime = $finfo->file($tmp_name);

    $is_valid_image = is_string($real_mime)
        && isset($allowed_types[$real_mime])
        && in_array($ext, $allowed_types[$real_mime], true)
        && (@getimagesize($tmp_name) !== false);

    if (!$is_valid_image) {
        return [
            'ok' => false,
            'error' => 'File type not allowed. Please choose a valid image (jpg, jpeg, png, gif, webp).',
            'filename' => null,
        ];
    }

    $safe = preg_replace('/[^A-Za-z0-9._-]+/', '-', $orig_name);
    $safe = preg_replace('/\.{2,}/', '.', (string) $safe);
    $safe = ltrim((string) $safe, '.-_');
    if ($safe === '' || strtolower(pathinfo($safe, PATHINFO_EXTENSION)) !== $ext) {
        $safe = 'image.' . $ext;
    }

    $stem = pathinfo($safe, PATHINFO_FILENAME);
    if (strlen($stem) > 80) {
        $stem = substr($stem, 0, 80);
    }
    $stem = trim($stem, '.-_');
    if ($stem === '') {
        $stem = 'image';
    }

    $prefix = bin2hex(random_bytes(5));
    $candidate = "{$prefix}_{$stem}.{$ext}";
    $validated = gameimg_name($candidate, $allowed_exts);
    if ($validated === null) {
        return ['ok' => false, 'error' => 'Upload failed.', 'filename' => null];
    }

    return ['ok' => true, 'error' => null, 'filename' => $validated];
}

/**
 * Render and handle a staff image manager page for a fixed root folder.
 *
 * @param array{root: string, script: string, title?: string, csrf_form?: string} $config
 */
function staff_image_viewer_render(array $config): void
{
    global $h;

    if (!check_access('administrator')) {
        echo 'You cannot access this area.
        <br />&gt; <a href="staff.php">Go Back</a>';
        $h->endpage();
        exit;
    }

    $root = rtrim(str_replace('\\', '/', $config['root']), '/');
    $script = $config['script'];
    $title = $config['title'] ?? 'Game Images';
    $csrf_form = $config['csrf_form'] ?? 'staff_gameimages';
    $image_exts = gameimg_allowed_extensions();

    $root_exists = is_dir($root) && !is_link($root);
    $folders = gameimg_folders($root);
    $want = (string) ($_POST['folder'] ?? $_GET['folder'] ?? '');
    $folder = in_array($want, $folders, true) ? $want : '';
    $dir = $root . '/' . ($folder === '' ? '' : $folder . '/');
    $self = $script . '?folder=' . rawurlencode($folder);

    $message = '';
    if (!$root_exists) {
        $message = '<div class="alert alert-warning">The root folder <code>'
            . gameimg_e($root . '/')
            . '</code> does not exist on the server yet.</div>';
    }

    if (
        $_SERVER['REQUEST_METHOD'] === 'POST'
        && (isset($_POST['delete']) || isset($_POST['submit']) || isset($_POST['rename_image']))
    ) {
        staff_csrf_stdverify($csrf_form, $self);

        if (!$root_exists || is_link(rtrim($dir, '/')) || !is_dir($dir)) {
            $message = '<div class="alert alert-danger">Target folder is unavailable.</div>';
        } elseif ($want !== $folder) {
            $message = '<div class="alert alert-danger">Unknown folder.</div>';
        } else {
            // 1. Delete an image
            if (isset($_POST['delete'])) {
                $file = gameimg_name((string) ($_POST['fname'] ?? ''), $image_exts);
                if ($file === null || !gameimg_is_safe_file($dir, $file)) {
                    $message = '<div class="alert alert-danger">That image can\'t be deleted.</div>';
                } elseif (is_writable($dir) && @unlink($dir . $file)) {
                    stafflog_add('Deleted game image ' . $dir . $file);
                    $message = '<div class="alert alert-success" role="alert">Success, your file has been deleted.</div>';
                } else {
                    $message = '<div class="alert alert-danger">Could not delete that image.</div>';
                }
            }

            // 2. Upload an image
            if (isset($_POST['submit'])) {
                if (isset($_FILES['file']) && is_array($_FILES['file'])) {
                    $check = gameimg_validate_upload($_FILES['file']);
                    if (!$check['ok'] || $check['filename'] === null) {
                        $message = '<div class="alert alert-danger">'
                            . gameimg_e((string) ($check['error'] ?? 'Upload failed.'))
                            . '</div>';
                    } else {
                        $target = $dir . $check['filename'];
                        if (is_link($target) || file_exists($target)) {
                            $message = '<div class="alert alert-danger">A file with that name already exists.</div>';
                        } elseif (is_writable($dir) && @move_uploaded_file((string) $_FILES['file']['tmp_name'], $target)) {
                            stafflog_add('Uploaded game image ' . $target);
                            $message = '<div class="alert alert-success">Success: File uploaded!</div>';
                        } else {
                            $message = '<div class="alert alert-danger">Upload failed.</div>';
                        }
                    }
                } else {
                    $message = '<div class="alert alert-danger">No file was uploaded.</div>';
                }
            }

            // 3. Rename an image (same folder, same extension)
            if (isset($_POST['rename_image'])) {
                $old_name = gameimg_name((string) ($_POST['old_name'] ?? ''), $image_exts);
                $new_name = trim((string) ($_POST['new_name'] ?? ''));
                if ($old_name !== null && $new_name !== '' && pathinfo($new_name, PATHINFO_EXTENSION) === '') {
                    // Append original extension if user omitted it
                    $new_name .= '.' . pathinfo($old_name, PATHINFO_EXTENSION);
                }
                $new_name = gameimg_name($new_name, $image_exts);

                if ($old_name === null || !gameimg_is_safe_file($dir, $old_name)) {
                    $message = "<p style='color:red;'>Original file not found.</p>";
                } elseif ($new_name === null) {
                    $message = "<p style='color:red;'>New name must start with a letter or number and use only letters, numbers, dots, dashes, or underscores (no '..').</p>";
                } elseif (strtolower(pathinfo($new_name, PATHINFO_EXTENSION)) !== strtolower(pathinfo($old_name, PATHINFO_EXTENSION))) {
                    $message = "<p style='color:red;'>An image keeps its extension when it is renamed.</p>";
                } elseif (is_link($dir . $new_name) || file_exists($dir . $new_name)) {
                    $message = "<p style='color:red;'>A file named '" . gameimg_e($new_name) . "' already exists in that folder.</p>";
                } elseif (is_writable($dir) && @rename($dir . $old_name, $dir . $new_name)) {
                    stafflog_add('Renamed game image ' . $dir . $old_name . ' to ' . $new_name);
                    $message = "<p style='color:green;'>Successfully renamed to '" . gameimg_e($new_name) . "'</p>";
                } else {
                    $message = "<p style='color:red;'>Error renaming file. Check folder permissions.</p>";
                }
            }
        }
    }

    // One token for every form on this page
    $csrf = request_csrf_html($csrf_form);
    $hidden_folder = "<input type='hidden' name='folder' value='" . gameimg_e($folder) . "' />";
    $safe_script = gameimg_e($script);
    $safe_title = gameimg_e($title);
    $safe_root = gameimg_e($root . '/');
    $safe_dir = gameimg_e($dir);

    $options = '';
    foreach ($folders as $f) {
        $label = gameimg_e($root . '/' . $f);
        $selected = ($f === $folder) ? " selected='selected'" : '';
        $options .= "<option value='" . gameimg_e($f) . "'{$selected}>{$label}</option>";
    }

    echo "
<fieldset class='field_set'>
    <legend class='legend'><span style='color:green;'>{$safe_title} &mdash; Search for Media to View or Delete</span></legend>
    <form action='{$safe_script}' method='get'>
        Folder: <select name='folder'>{$options}</select><br />
        <input type='submit' value='Find Images' />
    </form>
</fieldset>
<br /><br />
<fieldset class='field_set'>
    <legend class='legend'><span style='color:blue;'>Extra Info</span></legend>
    Subfolders under <b>{$safe_root}</b> appear in the folder list above and as Folder cards below. Pick any folder to browse, upload, rename, or delete its images.<br /><br />
</fieldset>
<link rel='stylesheet' href='imagetest.css' />
<link rel='stylesheet' href='css/game.css' />
<div class='container'>
{$message}
<div class='row'>";

    // 4. List the folder: subfolders link to themselves, real image files get a delete button
    $entries = [];
    if ($root_exists && is_dir($dir) && !is_link(rtrim($dir, '/'))) {
        $scanned = scandir($dir);
        if (is_array($scanned)) {
            $entries = array_values(array_diff($scanned, ['.', '..']));
        }
    }

    $image_list = [];
    foreach ($entries as $entry) {
        $entry_path = $dir . $entry;
        if (is_link($entry_path)) {
            continue;
        }
        $name = gameimg_e($entry);
        $ext = strtolower(pathinfo($entry, PATHINFO_EXTENSION));
        $sub = ($folder === '' ? '' : $folder . '/') . $entry;

        if (is_dir($entry_path)) {
            if (!in_array($sub, $folders, true)) {
                continue;
            }
            $folder_href = gameimg_e($script . '?folder=' . rawurlencode($sub));
            echo '<div class="card" style="width: 12rem;">
              <div class="card-body">
                <h5 class="card-title"><a href="' . $folder_href . '">' . $name . '</a></h5>
                <h6 class="card-subtitle mb-2 text-muted">Folder.</h6>
              </div>
            </div>';
        } elseif (!is_file($entry_path) || !in_array($ext, $image_exts, true)) {
            echo '<div class="card" style="width: 12rem;">
              <div class="card-body">
                <h5 class="card-title">' . $name . '</h5>
                <h6 class="card-subtitle mb-2 text-muted">' . gameimg_e($ext) . ' file.</h6>
              </div>
            </div>';
        } else {
            $image_list[] = $entry;
            $url = gameimg_e(gameimg_url($root, $folder, $entry));
            echo '<div class="card" style="width: 12rem;">
              <a href="' . $url . '" target="_blank"><img class="card-img-top" src="' . $url . '" alt="' . $name . '" height="50" width="100" /></a>
              <div class="card-body">
                <p class="card-text">File name: ' . $name . '</p>
                <form method="post" action="' . $safe_script . '">
                  ' . $csrf . $hidden_folder . '
                  <input type="hidden" name="fname" value="' . $name . '" />
                  <input type="submit" name="delete" value="Delete" class="btn btn-danger" />
                </form>
              </div>
            </div>';
        }
    }

    echo "
</div>
</div>
<br />
<div class='container-fluid'>
    <h1 style='color:white;'>Upload File</h1>
    <form id='show' method='post' action='{$safe_script}' enctype='multipart/form-data'>
        {$csrf}{$hidden_folder}
        <label class='form-label' for='file' style='color:white;'>Upload File to {$safe_dir}</label>
        <input type='file' class='form-control' id='file' name='file' accept='.jpg,.jpeg,.png,.gif,.webp' />
        <input id='submit' name='submit' type='submit' class='btn btn-success' value='Upload File' />
    </form>
</div>
<hr /><br /><br />
<h2>Images File Renamer</h2>
<div style='display: flex; flex-wrap: wrap; gap: 20px;'>";

    if (empty($image_list)) {
        echo "<p style='text-align: center; width: 100%;'>Images will appear here when you pick a folder that has some.</p>";
    }

    $badge_dir = gameimg_e(rtrim($dir, '/'));
    foreach ($image_list as $filename) {
        $safe_filename = gameimg_e($filename);
        $img_url = gameimg_e(gameimg_url($root, $folder, $filename));
        echo "
    <div style='border: 1px solid #ccc; padding: 10px; width: 120px; text-align: center; background: #f9f9f9;'>
        <img src='{$img_url}' alt='{$safe_filename}' style='max-width: 100px; height: 150px; object-fit: cover; display: block; margin-bottom: 5px;' />
        <div style='font-size: 11px; color: #666; margin-bottom: 10px; word-break: break-all;'>
            {$badge_dir}
        </div>
        <form method='post' action='{$safe_script}'>
            {$csrf}{$hidden_folder}
            <input type='hidden' name='old_name' value='{$safe_filename}' />
            <input type='text' name='new_name' value='{$safe_filename}' style='width: 90%; margin-bottom: 5px;' /><br />
            <button type='submit' name='rename_image' style='cursor: pointer; width: 94%;'>Rename</button>
        </form>
    </div>";
    }

    echo '</div>';
    $h->endpage();
}
