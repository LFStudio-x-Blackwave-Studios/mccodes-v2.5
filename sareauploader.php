<?PHP
include 'sglobals.php';

/* ILLUSIONS november 2026*/
// Start a session to safely remember the folder path between deletions/uploads

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// 1. Handle the folder tracking safely
if (isset($_POST['find'])) {
    $_SESSION['current_path'] = trim($_POST['find']);
}
$path = $_SESSION['current_path'] ?? '';

// Check if we should render the media viewer section
$start_param = $_GET['start'] ?? '';

echo "
<fieldset class='field_set'><legend class='legend'><font color='green'>Upload or Delete Images for Sareas Folder</legend>
<form action='sareauploader.php?start=finding' method='post'>
<input type='hidden' name='find' value='images/sareas/' /><br />
<input type='submit' value='Go To Search Area Folder' /></form></font></fieldset>";

// Only run if the start flag is active and we have a path stored
if ($start_param === 'finding' && !empty($path)) { ?> 
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link rel="stylesheet" href="imagetest.css">
	<link rel="stylesheet" href="css/game.css">
    <script src="https://jquery.com"></script>
    <script src="https://cloudflare.com"></script>
    <script src="https://bootstrapcdn.com"></script>
</head>
<body>

<div class="container">
<div class="row">
<?php 

// 2. Process File Deletion (Order fixed to ensure $path is known first)
if (isset($_POST['delete']) && !empty($path)) {
    $file = $_POST['fname'] ?? '';
    $pathtodir = getcwd();
    $dir = $pathtodir . '/' . $path . '/';
    $target_file = $dir . $file;
    
    // Prevent directory traversal exploits
    if (!empty($file) && basename($file) === $file && file_exists($target_file)) {
        unlink($target_file);
        echo '<div class="alert alert-success" role="alert">Success, Your file has been deleted.</div>';
        echo "<meta http-equiv='refresh' content='0'>";
    }
}

// 3. Scan and Render Files Safely (PHP 8 Directory Check)
if (is_dir($path)) {
    $files = array_diff(scandir($path), array('.', '..'));
    foreach ($files as $newvar) {
        $ext = strtolower(pathinfo($newvar, PATHINFO_EXTENSION));
        $restricted_exts = ['pdf', 'zip', 'docx', 'txt', 'odf', 'sql', 'html', 'php', 'ttf', 'css', ''];
        
        if (in_array($ext, $restricted_exts, true)) {
           echo '<div class="card" style="width: 12rem;">
              <div class="card-body">
                <h5 class="card-title">' . htmlspecialchars($newvar) . '</h5>
                <h6 class="card-subtitle mb-2 text-muted">' . htmlspecialchars($ext) . ' Folder.</h6>
                
              </div>
            </div>';
        } else {
            echo '<div class="card" style="width: 12rem;">
              <a href="' . htmlspecialchars($path . '/' . $newvar) . '" target="_blank"><img class="card-img-top" src="' . htmlspecialchars($path . '/' . $newvar) . '" alt="Card image cap" height="50" width="100"></a>
              <div class="card-body">
                <p class="card-text">File name: ' . htmlspecialchars($newvar) . '</p>
              <form method="post">
                <input type="hidden" name="fname" value="' . htmlspecialchars($newvar) . '">
                <input type="submit" name="delete" value="Delete" class="btn btn-danger">
                </form>
              </div>
            </div>';
        }
    }
} else {
    echo '<div class="alert alert-danger"><h2><i><center>Directory "' . htmlspecialchars($path) . '" does not exist or is unavailable .</div>';
}
?>
</div>
</div>

<?php
// 4. Process File Upload Action
if (isset($_POST['submit']) && !empty($path)) {
    if (isset($_FILES['file']) && file_exists($_FILES['file']['tmp_name'])) {
        $errors = array();
        $file_name = $_FILES['file']['name'];
        $file_size = $_FILES['file']['size'];
        $file_tmp = $_FILES['file']['tmp_name'];
        
        $fileend = explode('.', $file_name);
        $file_ext = strtolower(end($fileend));

        $random1 = substr(number_format(time() * rand(), 0, '', ''), 0, 10); 
        $file_name = $random1 . $_FILES['file']['name']; 
        $extensions = array("jpeg", "jpg", "png", "jfif", "pdf", "zip", "txt", "odf", "docx", "sql", "ttf");

        if (in_array($file_ext, $extensions, true) === false) {
            $errors[] = '<div class="alert alert-warning">Extension not allowed, please choose a valid format.</div>';
        }

        if ($file_size > 5097152) {
            $errors[] = '<div class="alert alert-danger">File size must be under 5 MB</div>';
        }

        $file_name = str_replace(' ', '-', $file_name);

        if (empty($errors)) {
            if (is_dir($path)) {
                move_uploaded_file($file_tmp, $path . "/" . $file_name);
                echo '<div class="alert alert-success">Success: File Uploaded!</div>';
                echo "<meta http-equiv='refresh' content='0'>";
            } else {
                echo '<div class="alert alert-danger">Upload directory missing.</div>';
            }
        } else {
            foreach ($errors as $error) {
                echo $error;
            }
        }
    }
}
?>

<br/>
<div class="container-fluid">
    <h1><font color='white'>Upload File</h1></font>
    <form id="show" method="post" action="" enctype="multipart/form-data">
        <label class="form-label" for="file"><font color='white'>Upload File</font></label>
        <input type="file" class="form-control" id="file" name="file" />
        <input id="submit" name="submit" type="submit" class="btn btn-success" value="Upload File">
    </form>
</div>
</body>
</html>
<?PHP	
}
// 1. PROCESS THE RENAME REQUEST FIRST
$message = "";
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['rename_image'])) {
    $dir = 'images/sareas/'; // Make sure this matches your images folder
    $old_name = basename($_POST['old_name']); // basename() prevents directory traversal attacks
    $new_name = basename($_POST['new_name']);
    
    // Clean up the new name and ensure it keeps an extension
    $old_ext = pathinfo($old_name, PATHINFO_EXTENSION);
    $new_ext = pathinfo($new_name, PATHINFO_EXTENSION);
    
    // If the user didn't type the extension, add the original one back
    if (empty($new_ext)) {
        $new_name .= '.' . $old_ext;
    }

    $old_path = $dir . $old_name;
    $new_path = $dir . $new_name;

    // Validate and rename
    if (empty($_POST['new_name'])) {
        $message = "<p style='color:red;'>New name cannot be empty.</p>";
    } elseif (!file_exists($old_path)) {
        $message = "<p style='color:red;'>Original file not found.</p>";
    } elseif (file_exists($new_path)) {
        $message = "<p style='color:red;'>A file named '$new_name' already exists.</p>";
    } else {
        if (rename($old_path, $new_path)) {
            $message = "<p style='color:green;'>Successfully renamed to '$new_name'</p>";
        } else {
            $message = "<p style='color:red;'>Error renaming file. Check folder permissions.</p>";
        }
    }
}

// 2. DISPLAY THE IMAGES AND FORMS
$dir = 'images/sareas/';
$images = glob($dir . "*.{jpg,jpeg,png,gif,webp}", GLOB_BRACE);
echo "<br><br>";
echo "<h2>Sareas Images Renamer</h2>";
echo $message; // Show success or error message
echo "<div style='display: flex; flex-wrap: wrap; gap: 20px;'>";

foreach ($images as $image) {
    $filename = basename($image);
    ?>
    <div style="border: 1px solid #ccc; padding: 10px; width: 200px; text-align: center;">
        <!-- Display the Image -->
        <img src="<?php echo $image; ?>" style="max-width: 100%; height: 100px; object-fit: cover; display: block; margin-bottom: 10px;">
        
        <!-- Rename Form -->
        <form method="POST" action="">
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
