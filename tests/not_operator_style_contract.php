<?php

declare(strict_types=1);

$root = dirname(__DIR__);
$directories = ['app', 'modules', 'public', 'tests', 'themes'];
$files = [$root . '/.php-cs-fixer.dist.php'];

foreach ($directories as $directory) {
    $iterator = new RecursiveIteratorIterator(
        new RecursiveDirectoryIterator(
            $root . '/' . $directory,
            FilesystemIterator::SKIP_DOTS,
        ),
    );

    foreach ($iterator as $file) {
        if ($file->isFile() && $file->getExtension() === 'php') {
            $files[] = $file->getPathname();
        }
    }
}

foreach ($files as $file) {
    $source = file_get_contents($file);
    if (!is_string($source)) {
        throw new RuntimeException('PHP source could not be read: ' . $file);
    }

    $tokens = token_get_all($source);
    $count = count($tokens);
    for ($index = 0; $index < $count - 1; $index++) {
        if ($tokens[$index] !== '!') {
            continue;
        }

        $next = $tokens[$index + 1];
        if (
            is_array($next)
            && $next[0] === T_WHITESPACE
            && preg_match('/^[\t ]+$/', $next[1]) === 1
        ) {
            $relativePath = str_replace('\\', '/', substr($file, strlen($root) + 1));
            throw new RuntimeException(sprintf(
                'NOT operator must not be followed by a space in %s near token %d.',
                $relativePath,
                $index,
            ));
        }
    }
}

echo 'NOT operator style contract passed.' . PHP_EOL;
