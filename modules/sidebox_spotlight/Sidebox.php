<?php

declare(strict_types=1);

namespace Modules\SideboxSpotlight;

use CodeIgniter\HTTP\ContentSecurityPolicy;
use FusionGen\Rendering\SmartyRenderer;
use FusionGen\Sideboxes\SideboxInstance;
use FusionGen\Sideboxes\SideboxProvider;
use Modules\SideboxSpotlight\Infrastructure\SpotlightImageUrl;
use Modules\SideboxSpotlight\Infrastructure\SpotlightRepository;

/** Renders cached localized spotlights without blocking on remote images. */
final class Sidebox implements SideboxProvider
{
    public function render(SideboxInstance $sidebox): string
    {
        $configuration = $this->configuration();
        $this->allowConfiguredImageOrigins($configuration['max_items']);

        return $this->renderer()->render(
            __DIR__ . DIRECTORY_SEPARATOR . 'Views',
            'sidebox.tpl',
            [
                'contentUrl' => site_url('sidebox_spotlight/content') . '?id=' . $sidebox->id,
                'loading' => (string) lang('SideboxSpotlight.loading'),
                'unavailable' => (string) lang('SideboxSpotlight.unavailable'),
            ],
        );
    }

    public function content(int $sideboxId, string $locale): string
    {
        $configuration = $this->configuration();
        $images = new SpotlightImageUrl(base_url());
        $items = [];
        foreach ($this->repository()->localized(
            $locale,
            $configuration['max_items'],
        ) as $index => $item) {
            $image = $images->normalize((string) $item['image']);
            if ($image === null) {
                $image = ['url' => '', 'origin' => ''];
            }
            $items[] = [
                'id' => (int) $item['id'],
                'image' => $image['url'],
                'title' => (string) $item['title'],
                'contents' => (string) $item['contents'],
                'active' => $index === 0,
                'buttonLabel' => sprintf(
                    (string) lang('SideboxSpotlight.showItem'),
                    $index + 1,
                ),
            ];
        }

        return $this->renderer()->render(
            __DIR__ . DIRECTORY_SEPARATOR . 'Views',
            'fragment.tpl',
            [
                'spotlightId' => 'spotlight-' . $sideboxId,
                'items' => $items,
                'hasItems' => $items !== [],
                'hasPagination' => count($items) > 1,
                'rotationSeconds' => $configuration['rotation_seconds'],
                'text' => [
                    'empty' => (string) lang('SideboxSpotlight.empty'),
                    'pagination' => (string) lang('SideboxSpotlight.pagination'),
                ],
            ],
        );
    }

    private function allowConfiguredImageOrigins(int $maximum): void
    {
        $images = new SpotlightImageUrl(base_url());
        foreach ($this->repository()->localized(service('request')->getLocale(), $maximum) as $item) {
            $image = $images->normalize((string) $item['image']);
            if ($image !== null && $image['origin'] !== '') {
                $this->allowImageOrigin($image['origin']);
            }
        }
    }

    /** @return array{rotation_seconds: int, max_items: int} */
    private function configuration(): array
    {
        $configuration = require __DIR__
            . DIRECTORY_SEPARATOR
            . 'Config'
            . DIRECTORY_SEPARATOR
            . 'Spotlight.php';
        $configuration = is_array($configuration) ? $configuration : [];

        return [
            'rotation_seconds' => is_int($configuration['rotation_seconds'] ?? null)
                ? max(0, min(300, $configuration['rotation_seconds']))
                : 8,
            'max_items' => is_int($configuration['max_items'] ?? null)
                ? max(1, min(100, $configuration['max_items']))
                : 20,
        ];
    }

    private function allowImageOrigin(string $origin): void
    {
        $csp = service('csp');
        if ($csp instanceof ContentSecurityPolicy) {
            $csp->addImageSrc($origin);
        }
    }

    private function repository(): SpotlightRepository
    {
        return module_service('sidebox_spotlight', 'repository');
    }

    private function renderer(): SmartyRenderer
    {
        return service('smartyRenderer');
    }
}
