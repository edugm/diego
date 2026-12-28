<?php

require_once dirname(__DIR__) . "/includes/newsletter-images.php";

function check(bool $condition, string $message): void
{
    if (!$condition) {
        throw new RuntimeException($message);
    }
}

$source = imagecreatetruecolor(900, 300);
$red = imagecolorallocate($source, 255, 0, 0);
$green = imagecolorallocate($source, 0, 255, 0);
imagefill($source, 0, 0, $red);
imagefilledrectangle($source, 100, 0, 799, 299, $green);

foreach (["imagepng", "imagejpeg", "imagewebp"] as $encode) {
    ob_start();
    $encode($source);
    $data = ob_get_clean();
    $thumbnail = newsletterThumbnail($data);
    check($thumbnail !== null, "$encode: thumbnail generation failed");
    $dimensions = getimagesizefromstring($thumbnail);
    check($dimensions[0] === 433 && $dimensions[1] === 244, "$encode: wrong dimensions");
    check($dimensions["mime"] === "image/jpeg", "$encode: wrong format");
    $result = imagecreatefromstring($thumbnail);
    foreach ([0, 216, 432] as $x) {
        $color = imagecolorsforindex($result, imagecolorat($result, $x, 122));
        check($color["green"] > 200 && $color["red"] < 50, "$encode: crop is not centered");
    }
}

$transparent = imagecreatetruecolor(10, 10);
imagealphablending($transparent, false);
imagesavealpha($transparent, true);
imagefill($transparent, 0, 0, imagecolorallocatealpha($transparent, 0, 0, 0, 127));
ob_start();
imagepng($transparent);
$thumbnail = newsletterThumbnail(ob_get_clean());
$result = imagecreatefromstring($thumbnail);
$color = imagecolorsforindex($result, imagecolorat($result, 216, 122));
check($color["red"] > 245 && $color["green"] > 245 && $color["blue"] > 245, "Transparent background is not white");
check(newsletterThumbnail("not an image") === null, "Invalid images must be rejected");

echo "Thumbnail checks passed.\n";
