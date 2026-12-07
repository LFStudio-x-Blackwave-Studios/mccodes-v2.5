<?php
declare(strict_types=1);
require 'sglobals.php';
require_once __DIR__ . '/lib/image_viewer.php';

staff_image_viewer_render([
    'root'      => 'avatars',
    'script'    => 'avatarviewer.php',
    'title'     => 'Avatars',
    'csrf_form' => 'staff_avatars',
]);
