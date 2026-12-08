<?php

namespace Modules\Vote\Infrastructure;

final class CallbackProvider
{
    public function __construct(
        public readonly string $slug,
        public readonly string $siteHost,
        public readonly string $callbackHost,
        public readonly string $method,
        public readonly string $accountSource,
        public readonly string $accountParameter,
        public readonly string $linkMode,
        public readonly string $linkParameter,
    ) {
    }

    public function voteUrl(string $url, int $accountId): string
    {
        if (str_contains($url, '{user_id}')) {
            return str_replace('{user_id}', (string) $accountId, $url);
        }

        return match ($this->linkMode) {
            'query' => $this->appendQuery($url, $accountId),
            'path_segment' => $this->appendPath($url, '/' . $accountId),
            'path_suffix' => $this->appendPath($url, '-' . $accountId),
        };
    }

    private function appendQuery(string $url, int $accountId): string
    {
        [$base, $fragment] = $this->withoutFragment($url);
        $separator = str_contains($base, '?') ? '&' : '?';
        if (str_ends_with($base, '?') || str_ends_with($base, '&')) {
            $separator = '';
        }

        return $base
            . $separator
            . rawurlencode($this->linkParameter)
            . '='
            . rawurlencode((string) $accountId)
            . $fragment;
    }

    private function appendPath(string $url, string $suffix): string
    {
        $position = strcspn($url, '?#');
        $base = substr($url, 0, $position);
        $tail = substr($url, $position);

        return rtrim($base, '/') . $suffix . $tail;
    }

    /** @return array{0: string, 1: string} */
    private function withoutFragment(string $url): array
    {
        $position = strpos($url, '#');
        if ($position === false) {
            return [$url, ''];
        }

        return [substr($url, 0, $position), substr($url, $position)];
    }
}
