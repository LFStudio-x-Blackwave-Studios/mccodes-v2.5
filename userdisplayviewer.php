<?php
declare(strict_types=1);
require 'sglobals.php';
require_once __DIR__ . '/lib/image_viewer.php';

staff_image_viewer_render([
    'root'      => 'images/display_pic',
    'script'    => 'userdisplayviewer.php',
    'title'     => 'User Display Pics',
    'csrf_form' => 'staff_userdisplay',
]);
