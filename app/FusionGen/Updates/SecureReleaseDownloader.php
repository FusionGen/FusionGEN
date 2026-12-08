<?php

declare(strict_types=1);

namespace FusionGen\Updates;

use CurlHandle;
use RuntimeException;

/** Streams bounded release assets through explicitly validated GitHub redirects. */
final class SecureReleaseDownloader
{
    private const MAX_REDIRECTS = 3;

    public function __construct(
        private readonly string $repository,
        private readonly string $userAgent,
    ) {
    }

    public function download(
        string $sourceUrl,
        string $destination,
        int $expectedSize,
        string $expectedDigest,
    ): void {
        if (
            $expectedSize < 1
            || $expectedSize > 536_870_912
            || preg_match('/^sha256:[a-f0-9]{64}$/D', $expectedDigest) !== 1
            || is_link($destination)
            || file_exists($destination)
        ) {
            throw new RuntimeException('The release download request is invalid.');
        }
        $directory = dirname($destination);
        if (
            (!is_dir($directory) && !mkdir($directory, 0700, true) && !is_dir($directory))
            || is_link($directory)
            || !is_writable($directory)
        ) {
            throw new RuntimeException('The release download directory is unavailable.');
        }

        $url = $this->githubUrl($sourceUrl);
        for ($redirects = 0; $redirects < self::MAX_REDIRECTS; $redirects++) {
            $redirect = $this->redirect($url);
            if ($redirect === null) {
                break;
            }
            $url = $this->downloadUrl($redirect);
        }

        $handle = fopen($destination, 'xb');
        if ($handle === false) {
            throw new RuntimeException('The release download could not be created.');
        }
        @chmod($destination, 0600);
        try {
            $this->stream($url, $handle, $expectedSize);
        } catch (\Throwable $exception) {
            fclose($handle);
            @unlink($destination);
            throw $exception;
        }
        fclose($handle);

        $actualSize = filesize($destination);
        $digest = hash_file('sha256', $destination);
        if (
            $actualSize !== $expectedSize
            || !is_string($digest)
            || !hash_equals(substr($expectedDigest, 7), $digest)
        ) {
            @unlink($destination);
            throw new RuntimeException('The downloaded release asset failed integrity validation.');
        }
    }

    private function redirect(string $url): ?string
    {
        $location = '';
        $curl = $this->curl($url);
        curl_setopt_array($curl, [
            CURLOPT_NOBODY => true,
            CURLOPT_HEADERFUNCTION => static function (
                CurlHandle $handle,
                string $header,
            ) use (&$location): int {
                if (stripos($header, 'Location:') === 0) {
                    $location = trim(substr($header, 9));
                }

                return strlen($header);
            },
        ]);
        try {
            if (curl_exec($curl) !== true) {
                throw new RuntimeException('The GitHub release redirect could not be resolved.');
            }
            $status = (int) curl_getinfo($curl, CURLINFO_RESPONSE_CODE);
        } finally {
            curl_close($curl);
        }
        if ($status === 200) {
            return null;
        }
        if (!in_array($status, [301, 302, 303, 307, 308], true) || $location === '') {
            throw new RuntimeException('GitHub returned an invalid release redirect.');
        }

        return $location;
    }

    /** @param resource $destination */
    private function stream(string $url, $destination, int $expectedSize): void
    {
        $written = 0;
        $curl = $this->curl($url);
        curl_setopt(
            $curl,
            CURLOPT_WRITEFUNCTION,
            static function (
                CurlHandle $handle,
                string $chunk,
            ) use ($destination, $expectedSize, &$written): int {
                $length = strlen($chunk);
                if ($written + $length > $expectedSize) {
                    return 0;
                }
                $result = fwrite($destination, $chunk);
                if ($result !== $length) {
                    return 0;
                }
                $written += $result;

                return $result;
            },
        );
        try {
            if (curl_exec($curl) !== true) {
                throw new RuntimeException('The release asset download failed.');
            }
            if ((int) curl_getinfo($curl, CURLINFO_RESPONSE_CODE) !== 200) {
                throw new RuntimeException('The release asset download returned an invalid response.');
            }
        } finally {
            curl_close($curl);
        }
    }

    private function curl(string $url): CurlHandle
    {
        $curl = curl_init($url);
        if (!$curl instanceof CurlHandle) {
            throw new RuntimeException('The release HTTP client could not be initialized.');
        }
        curl_setopt_array($curl, [
            CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_PROTOCOLS => CURLPROTO_HTTPS,
            CURLOPT_REDIR_PROTOCOLS => CURLPROTO_HTTPS,
            CURLOPT_CONNECTTIMEOUT => 5,
            CURLOPT_TIMEOUT => 300,
            CURLOPT_LOW_SPEED_LIMIT => 1_024,
            CURLOPT_LOW_SPEED_TIME => 30,
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_SSL_VERIFYHOST => 2,
            CURLOPT_USERAGENT => $this->userAgent,
            CURLOPT_HTTPHEADER => ['Accept: application/octet-stream'],
        ]);

        return $curl;
    }

    private function githubUrl(string $url): string
    {
        $parts = parse_url($url);
        $prefix = '/' . strtolower($this->repository) . '/releases/download/';
        if (
            !is_array($parts)
            || ($parts['scheme'] ?? null) !== 'https'
            || strtolower((string) ($parts['host'] ?? '')) !== 'github.com'
            || !str_starts_with(strtolower((string) ($parts['path'] ?? '')), $prefix)
            || isset($parts['port'])
            || isset($parts['user'])
            || isset($parts['pass'])
            || isset($parts['query'])
            || isset($parts['fragment'])
        ) {
            throw new RuntimeException('The GitHub release URL is invalid.');
        }

        return $url;
    }

    private function downloadUrl(string $url): string
    {
        if (strlen($url) > 8_192 || preg_match('/[\x00-\x20\x7F]/D', $url) === 1) {
            throw new RuntimeException('The GitHub download redirect is invalid.');
        }
        $parts = parse_url($url);
        $host = strtolower((string) ($parts['host'] ?? ''));
        if (
            !is_array($parts)
            || ($parts['scheme'] ?? null) !== 'https'
            || !in_array(
                $host,
                ['objects.githubusercontent.com', 'release-assets.githubusercontent.com'],
                true,
            )
            || isset($parts['port'])
            || isset($parts['user'])
            || isset($parts['pass'])
            || isset($parts['fragment'])
        ) {
            throw new RuntimeException('The GitHub download redirect is not trusted.');
        }

        return $url;
    }
}
