<?php

namespace Modules\News\Infrastructure;

use CodeIgniter\HTTP\Files\UploadedFile;
use RuntimeException;

/** Validates and publishes article thumbnails without accepting executable file types. */
final class NewsImageStorage
{
    private const MAX_FILES = 4;
    private const MAX_BYTES = 10485760;
    private const MAX_WIDTH = 1920;
    private const MAX_HEIGHT = 1080;

    /** @var array<string, string> */
    private const MIME_EXTENSIONS = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/gif' => 'gif',
        'image/webp' => 'webp',
    ];

    public function __construct(
        private readonly string $publicDirectory,
        private readonly string $legacyDirectory,
    ) {
    }

    /** @param list<UploadedFile> $files
     *  @return list<string>
     */
    public function storeUploads(array $files, bool $required = true): array
    {
        $files = array_values(array_filter($files, static fn (mixed $file): bool => $file instanceof UploadedFile && $file->getError() !== UPLOAD_ERR_NO_FILE));
        if ($files === [] && !$required) {
            return [];
        }
        if ($files === [] || count($files) > self::MAX_FILES) {
            throw new RuntimeException($this->text('betweenOneAndFourImages'));
        }

        $saved = [];
        try {
            foreach ($files as $file) {
                if (!$file->isValid() || $file->hasMoved()) {
                    throw new RuntimeException($this->text('imageRules'));
                }
                $saved[] = $this->storePath($file->getTempName(), static function (string $directory, string $name) use ($file): void {
                    $file->move($directory, $name);
                });
            }
        } catch (\Throwable $exception) {
            $this->deletePublished($saved);
            throw $exception;
        }

        return $saved;
    }

    /** @param list<string> $legacyNames
     *  @return list<string>
     */
    public function importLegacy(array $legacyNames): array
    {
        $imported = [];
        try {
            foreach ($legacyNames as $name) {
                if (!$this->isSafeLegacyName($name)) {
                    throw new RuntimeException($this->text('imageStorageFailed'));
                }
                $source = $this->legacySource($name);
                $imported[] = $this->storePath($source, static function (string $directory, string $target) use ($source): void {
                    if (!copy($source, $directory . DIRECTORY_SEPARATOR . $target)) {
                        throw new RuntimeException((string) lang('News.imageStorageFailed'));
                    }
                });
            }
        } catch (\Throwable $exception) {
            $this->deletePublished($imported);
            throw $exception;
        }

        return $imported;
    }

    /** @param list<string> $names */
    public function deletePublished(array $names): void
    {
        $directory = $this->publicDirectory();
        foreach ($names as $name) {
            if (!$this->isPublishedName($name)) {
                continue;
            }
            $path = $directory . DIRECTORY_SEPARATOR . $name;
            if (is_file($path) || is_link($path)) {
                unlink($path);
            }
        }
    }

    public function isPublishedName(string $name): bool
    {
        return preg_match('/^[a-f0-9]{32}\.(?:jpg|png|gif|webp)$/', $name) === 1;
    }

    private function isSafeLegacyName(string $name): bool
    {
        return basename($name) === $name && preg_match('/^[A-Za-z0-9][A-Za-z0-9._-]{0,240}$/', $name) === 1;
    }

    /** @param callable(string, string): void $write */
    private function storePath(string $source, callable $write): string
    {
        $size = is_file($source) && !is_link($source) ? filesize($source) : false;
        if (!is_int($size) || $size < 1 || $size > self::MAX_BYTES) {
            throw new RuntimeException($this->text('imageRules'));
        }
        $details = @getimagesize($source);
        if ($details === false || !isset($details['mime'], $details[0], $details[1]) || !isset(self::MIME_EXTENSIONS[$details['mime']])) {
            throw new RuntimeException($this->text('imageRules'));
        }
        if ($details[0] > self::MAX_WIDTH || $details[1] > self::MAX_HEIGHT) {
            throw new RuntimeException($this->text('imageRules'));
        }

        $directory = $this->publicDirectory();
        $name = bin2hex(random_bytes(16)) . '.' . self::MIME_EXTENSIONS[$details['mime']];
        $write($directory, $name);
        $destination = $directory . DIRECTORY_SEPARATOR . $name;
        if (!is_file($destination) || is_link($destination)) {
            throw new RuntimeException($this->text('imageStorageFailed'));
        }
        @chmod($destination, 0644);

        return $name;
    }

    private function publicDirectory(): string
    {
        $publicRoot = realpath(FCPATH);
        if ($publicRoot === false || is_link($this->publicDirectory)) {
            throw new RuntimeException($this->text('imageStorageFailed'));
        }
        $this->ensureDirectoryWithin($this->publicDirectory, $publicRoot);

        $directory = realpath($this->publicDirectory);
        if (
            $publicRoot === false
            || $directory === false
            || !$this->isWithin($directory, $publicRoot)
        ) {
            throw new RuntimeException($this->text('imageStorageFailed'));
        }

        return $directory;
    }

    private function ensureDirectoryWithin(string $directory, string $root): void
    {
        if (!$this->isWithin($directory, $root)) {
            throw new RuntimeException($this->text('imageStorageFailed'));
        }
        $relative = ltrim(substr($directory, strlen($root)), '/\\');
        $current = $root;
        foreach (preg_split('~[\\\\/]~', $relative) ?: [] as $segment) {
            if ($segment === '') {
                continue;
            }
            $current .= DIRECTORY_SEPARATOR . $segment;
            if (is_link($current)) {
                throw new RuntimeException($this->text('imageStorageFailed'));
            }
            if (!is_dir($current) && !mkdir($current, 0755)) {
                throw new RuntimeException($this->text('imageStorageFailed'));
            }
        }
    }

    private function legacySource(string $name): string
    {
        $projectRoot = realpath(ROOTPATH);
        $root = realpath($this->legacyDirectory);
        $candidate = $this->legacyDirectory . DIRECTORY_SEPARATOR . $name;
        $source = realpath($candidate);
        if (
            $projectRoot === false
            || $root === false
            || $source === false
            || !is_file($source)
            || is_link($this->legacyDirectory)
            || is_link($candidate)
            || !$this->isWithin($root, $projectRoot)
            || !$this->isWithin($source, $root)
        ) {
            throw new RuntimeException($this->text('imageStorageFailed'));
        }

        return $source;
    }

    private function isWithin(string $path, string $root): bool
    {
        $path = str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $path);
        $root = rtrim(
            str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $root),
            DIRECTORY_SEPARATOR,
        );
        if (PHP_OS_FAMILY === 'Windows') {
            $path = strtolower($path);
            $root = strtolower($root);
        }

        return str_starts_with($path, $root . DIRECTORY_SEPARATOR);
    }

    private function text(string $key): string
    {
        return (string) lang('News.' . $key);
    }
}
