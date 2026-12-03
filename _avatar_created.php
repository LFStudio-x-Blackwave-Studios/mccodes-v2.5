<?php
// Prevent any previous output from corrupting the image
if (ob_get_length()) {
    ob_clean();
}

// 1. Safely fetch and sanitise GET parameters using the Null Coalescing Operator (??)
$name   = stripslashes(is_string($_GET['name'] ?? null) ? $_GET['name'] : 'Avatar');
// Cap the text: no username is longer than this
$name   = mb_substr($name, 0, 32);
$size   = (float)(is_string($_GET['size'] ?? null) ? $_GET['size'] : 40.0); // Cast to float for PHP 8 GD compatibility
// The form offers 4-30; anything outside a sane range is clamped
$size   = max(4.0, min(60.0, $size));
// Only the fonts that ship in avatars/fonts (01, 02, ...) can be picked; anything else uses 01
$fonts = [];
foreach (glob(__DIR__ . '/avatars/fonts/*.[tT][tT][fF]') ?: [] as $fontfile) {
    $fonts[pathinfo($fontfile, PATHINFO_FILENAME)] = $fontfile;
}
$fontname = is_string($_GET['font'] ?? null) ? $_GET['font'] : '01';
$font = $fonts[$fontname] ?? ($fonts['01'] ?? '');


// Font color array with fallback defaults (Black)
$fontcolor = [
    'r' => (int)($_GET['color_r'] ?? 0),
    'g' => (int)($_GET['color_g'] ?? 0),
    'b' => (int)($_GET['color_b'] ?? 0)
];

$shadow = $_GET['shadow'] ?? 'n';
$lines  = $_GET['lines'] ?? 'n';
$color  = $_GET['color'] ?? 'random';

// 2. Select background picture safely
if ($color === 'random' || !in_array($color, array_map('strval', range(1, 16)))) {
    $num = mt_rand(1, 16);
    $bgpic = "avatars/{$num}.gif";
} else {
    $bgpic = "avatars/{$color}.gif";
}

// Ensure the background file actually exists before processing
if (!file_exists($bgpic)) {
    header("HTTP/1.1 404 Not Found");
    die('Background image not found.');
}

// In PHP 8, $im is an instance of the GdImage class instead of a resource
$im = imagecreatefromgif($bgpic);
if (!$im) {
    die('Failed to initialize image.');
}

// 3. Dynamically calculate and adjust the font size to fit the background
while (true) {
    list($image_width, $image_height) = getimagesize($bgpic);
    
    // In PHP 8, ensure the font file exists or imagettfbbox will throw a ValueError
    if (!file_exists($font)) {
        die('Font file not found.');
    }
    
    $bbox = imagettfbbox($size, 0, $font, $name);
    if (!$bbox) {
        die('Error rendering font bounding box.');
    }
    
    $text_width = $bbox[2] - $bbox[0]; // Right X minus Left X
    
    if ($image_width > $text_width + 5) {
        break;
    }
    
    $size -= 0.5;
    
    // Fixed logic: Check if size drops below or equal to 1 to prevent infinite loops
    if ($size <= 1) {
        die('Try using fewer letters; the text cannot fit the avatar.');
    }
}

$padding = ($image_width - $text_width) / 2;

// 4. Allocate colours using the safe integers
$textcolor = imagecolorresolve($im, $fontcolor['r'], $fontcolor['g'], $fontcolor['b']);
$grey      = imagecolorallocate($im, 128, 128, 128);

// 5. Draw text/shadows
if ($shadow === 'y') {
    imagettftext($im, $size, 0, (int)($padding + 1), 77, $grey, $font, $name);
}

imagettftext($im, $size, 0, (int)$padding, 75, $textcolor, $font, $name);

// 6. Send headers and output image
if (!empty($_GET['dl'])) {
    header('Content-Disposition: attachment; filename="avatar.gif"');
}

header("Content-Type: image/gif");
imagegif($im);

// Important: Stop execution so trailing HTML text does not corrupt the GIF data stream
exit;
