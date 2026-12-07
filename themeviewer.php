<?php
declare(strict_types=1);
require 'sglobals.php';
require_once __DIR__ . '/lib/image_viewer.php';

staff_image_viewer_render([
    'root'      => 'themes',
    'script'    => 'themeviewer.php',
    'title'     => 'Theme Images',
    'csrf_form' => 'staff_themes',
]);
