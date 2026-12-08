<?php

namespace FusionGen\Http;

use CodeIgniter\HTTP\CURLRequest;
use CodeIgniter\HTTP\Exceptions\HTTPException;

/** CI4 HTTP client that aborts responses before they can exhaust application memory. */
final class BoundedCURLRequest extends CURLRequest
{
    private const MAX_TRANSFER_BYTES = 2_100_000;

    /** @param array<int, mixed> $curlOptions */
    protected function sendRequest(array $curlOptions = []): string
    {
        $handle = curl_init();
        if ($handle === false) {
            throw HTTPException::forCurlError('0', 'cURL could not be initialized.');
        }

        $output = '';
        $curlOptions[CURLOPT_FOLLOWLOCATION] = false;
        $curlOptions[CURLOPT_RETURNTRANSFER] = false;
        $curlOptions[CURLOPT_PROTOCOLS] = CURLPROTO_HTTPS;
        $curlOptions[CURLOPT_REDIR_PROTOCOLS] = CURLPROTO_HTTPS;
        $curlOptions[CURLOPT_MAXFILESIZE_LARGE] = self::MAX_TRANSFER_BYTES;
        $curlOptions[CURLOPT_WRITEFUNCTION] = static function ($handle, string $chunk) use (&$output): int {
            $length = strlen($chunk);
            if ($length > self::MAX_TRANSFER_BYTES - strlen($output)) {
                return 0;
            }

            $output .= $chunk;

            return $length;
        };
        curl_setopt_array($handle, $curlOptions);

        if (curl_exec($handle) === false) {
            $number = (string) curl_errno($handle);
            $message = curl_error($handle);
            curl_close($handle);

            throw HTTPException::forCurlError($number, $message);
        }
        curl_close($handle);

        return $output;
    }
}
