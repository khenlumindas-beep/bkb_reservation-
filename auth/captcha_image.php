<?php
/**
 * CAPTCHA image endpoint.
 *
 * Section 07 of the handout: 5-6 random characters with noise lines and
 * per-character distortion, answer stored in the session, compared
 * case-insensitively, and a new image on every request.
 *
 * The page only ever points an <img> tag here, so the code is never in the
 * HTML - a script has to actually look at the picture.
 */

require_once __DIR__ . '/../includes/security.php';

app_session_start();

$code = captcha_new_code();

header('Content-Type: image/png');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');

if (!function_exists('imagecreatetruecolor')) {
    header('Content-Type: text/plain');
    http_response_code(500);
    exit('The GD extension is not enabled in php.ini.');
}

$width  = 190;
$height = 62;

$image = imagecreatetruecolor($width, $height);

// Same palette as the rest of the site
$background = imagecolorallocate($image, 16, 21, 27);
$noise      = imagecolorallocatealpha($image, 125, 145, 170, 100);
$inks = [
    imagecolorallocate($image, 242, 88, 95),
    imagecolorallocate($image, 236, 242, 248),
    imagecolorallocate($image, 255, 158, 158),
];

imagefilledrectangle($image, 0, 0, $width, $height, $background);

// Noise lines behind the characters
for ($i = 0; $i < 6; $i++) {
    imageline(
        $image,
        random_int(0, $width),
        random_int(0, $height),
        random_int(0, $width),
        random_int(0, $height),
        $noise
    );
}

// One scaled, rotated character at a time, centred as a block so a sixth
// character never crowds the right edge of the image.
$characters = str_split($code);
$cell       = 24;
$glyph_span = 40;
$block      = $glyph_span + (count($characters) - 1) * $cell;
$x          = (int) max(8, ($width - $block) / 2);

foreach ($characters as $character) {
    $glyph = imagecreatetruecolor(20, 28);
    imagefilledrectangle($glyph, 0, 0, 20, 28, $background);
    imagestring($glyph, 5, 5, 6, $character, $inks[array_rand($inks)]);

    $glyph = imagescale($glyph, 26, 38, IMG_BILINEAR_FIXED);
    $glyph = imagerotate($glyph, random_int(-20, 20), $background);

    imagecopy($image, $glyph, $x, random_int(8, 14), 0, 0, imagesx($glyph), imagesy($glyph));
    imagedestroy($glyph);

    $x += $cell;
}

// Specks on top, so the rotated corners blend into the noise
for ($i = 0; $i < 140; $i++) {
    imagesetpixel($image, random_int(0, $width), random_int(0, $height), $noise);
}

imagepng($image);
imagedestroy($image);
