<?php

namespace Modules\News\Infrastructure;

/** Converts allowlisted HTTPS video URLs into safe embed URLs. */
final class NewsVideoUrl
{
    public function embed(string $url): ?string
    {
        $parts = parse_url(trim($url));
        if (
            !is_array($parts)
            || strtolower((string) ($parts['scheme'] ?? '')) !== 'https'
            || !is_string($parts['host'] ?? null)
            || isset($parts['user'])
            || isset($parts['pass'])
            || isset($parts['port'])
        ) {
            return null;
        }

        $host = strtolower($parts['host']);
        $path = (string) ($parts['path'] ?? '');
        if (in_array($host, ['youtube.com', 'www.youtube.com', 'youtube-nocookie.com', 'www.youtube-nocookie.com'], true)) {
            $id = $this->youtubeId($path, (string) ($parts['query'] ?? ''));

            return $id === null ? null : 'https://www.youtube-nocookie.com/embed/' . $id;
        }
        if ($host === 'youtu.be') {
            $id = $this->videoId(ltrim($path, '/'));

            return $id === null ? null : 'https://www.youtube-nocookie.com/embed/' . $id;
        }
        if (in_array($host, ['vimeo.com', 'www.vimeo.com', 'player.vimeo.com'], true)) {
            $segments = array_values(array_filter(explode('/', trim($path, '/'))));
            $id = end($segments);

            return is_string($id) && preg_match('/^[1-9][0-9]{0,11}$/', $id) === 1
                ? 'https://player.vimeo.com/video/' . $id
                : null;
        }

        return null;
    }

    private function youtubeId(string $path, string $query): ?string
    {
        if (preg_match('#^/(?:embed|shorts)/([^/]+)#', $path, $match) === 1) {
            return $this->videoId($match[1]);
        }
        parse_str($query, $parameters);

        return $this->videoId(is_string($parameters['v'] ?? null) ? $parameters['v'] : '');
    }

    private function videoId(string $id): ?string
    {
        return preg_match('/^[A-Za-z0-9_-]{6,20}$/', $id) === 1 ? $id : null;
    }
}
