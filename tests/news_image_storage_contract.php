<?php

declare(strict_types=1);

use Modules\News\Infrastructure\NewsImageStorage;

require __DIR__ . '/../modules/news/Infrastructure/NewsImageStorage.php';

function lang(string $key): string { return $key; }

$root = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'fusiongen-news-images-' . bin2hex(random_bytes(8));
$legacy = $root . DIRECTORY_SEPARATOR . 'legacy';
$public = $root . DIRECTORY_SEPARATOR . 'public';
mkdir($legacy, 0775, true);
define('FCPATH', $root . DIRECTORY_SEPARATOR);
define('ROOTPATH', $root . DIRECTORY_SEPARATOR);

try {
    $image = imagecreatetruecolor(2, 2);
    imagepng($image, $legacy . DIRECTORY_SEPARATOR . 'old-image.png');
    imagedestroy($image);
    $storage = new NewsImageStorage($public, $legacy);
    $names = $storage->importLegacy(['old-image.png']);
    if (count($names) !== 1 || !$storage->isPublishedName($names[0]) || !is_file($public . DIRECTORY_SEPARATOR . $names[0])) {
        throw new RuntimeException('Legacy images must be validated and re-published under randomized safe names.');
    }
    try {
        $storage->importLegacy(['../old-image.png']);
        throw new RuntimeException('Image storage must reject traversal references.');
    } catch (RuntimeException) {
    }
    $storage->deletePublished($names);
    if (is_file($public . DIRECTORY_SEPARATOR . $names[0])) {
        throw new RuntimeException('Only published native image names should be removable.');
    }

    echo "News image storage contract passed.\n";
} finally {
    foreach (glob($public . DIRECTORY_SEPARATOR . '*') ?: [] as $file) {
        unlink($file);
    }
    if (is_dir($public)) {
        rmdir($public);
    }
    if (is_file($legacy . DIRECTORY_SEPARATOR . 'old-image.png')) {
        unlink($legacy . DIRECTORY_SEPARATOR . 'old-image.png');
    }
    if (is_dir($legacy)) {
        rmdir($legacy);
    }
    if (is_dir($root)) {
        rmdir($root);
    }
}
