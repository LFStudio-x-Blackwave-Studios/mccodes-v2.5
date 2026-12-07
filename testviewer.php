<?php
declare(strict_types=1);
require 'sglobals.php';
require_once __DIR__ . '/lib/image_viewer.php';

staff_image_viewer_render([
    'root'      => 'images',
    'script'    => 'testviewer.php',
    'title'     => 'Game Images',
    'csrf_form' => 'staff_gameimages',
]);
