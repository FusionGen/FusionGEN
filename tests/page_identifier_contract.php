<?php

declare(strict_types=1);

require __DIR__ . '/../modules/page/Domain/PageIdentifier.php';

use Modules\Page\Domain\PageIdentifier;

foreach (['Information' => 'information', 'INFORMATION' => 'information', 'information' => 'information', 'Page123' => 'page123'] as $input => $expected) {
    if (PageIdentifier::normalize($input) !== $expected) {
        throw new RuntimeException('Legacy page URL must resolve case-insensitively: ' . $input);
    }
}
if (PageIdentifier::normalize(str_repeat('A', 50)) !== str_repeat('a', 50)) {
    throw new RuntimeException('Maximum-length page identifier must remain supported.');
}
foreach (['', str_repeat('a', 51), '../information', 'information/extra', ' information', 'information ', "information\n", 'info_test', 'info-test', 'información', '<script>'] as $invalid) {
    if (PageIdentifier::normalize($invalid) !== null) {
        throw new RuntimeException('Malformed page identifiers must remain rejected.');
    }
}
$controller = file_get_contents(__DIR__ . '/../modules/page/Controllers/PageController.php');
if (!str_contains($controller, '$identifier = PageIdentifier::normalize($identifier);')
    || strpos($controller, 'PageIdentifier::normalize') > strpos($controller, '$this->pages->findByIdentifier')) {
    throw new RuntimeException('Page URL normalization must precede the repository lookup and permission checks.');
}

echo "Legacy page identifiers passed: mixed case, canonical lookup, length boundaries and malformed URL rejection.\n";
