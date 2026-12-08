<?php

declare(strict_types=1);

namespace FusionGen\Sideboxes;

use FusionGen\Modules\ModuleRuntimeRegistry;

/** Discovers only enabled conventional sidebox providers and renders database placements. */
final class SideboxRenderer
{
    public function __construct(
        private readonly SideboxRepository $sideboxes,
        private readonly SideboxAccessPolicy $access,
        private readonly ModuleRuntimeRegistry $runtime,
    ) {
    }

    /** @return list<RenderedSidebox> */
    public function render(string $locale): array
    {
        $enabled = $this->runtime->enabledSlugs();
        $rendered = [];
        $sideboxes = $this->sideboxes->all($locale);
        $visibility = $this->access->canViewMany($sideboxes);
        foreach ($sideboxes as $sidebox) {
            $module = 'sidebox_' . $sidebox->type;
            if (!isset($enabled[$module]) || !$this->access->canView($sidebox, $visibility)) {
                continue;
            }

            $provider = 'Modules\\' . str_replace(' ', '', ucwords(str_replace('_', ' ', $module))) . '\\Sidebox';
            if (!class_exists($provider) || !is_subclass_of($provider, SideboxProvider::class)) {
                log_message(
                    'error',
                    'Enabled sidebox module {module} has no valid Sidebox provider.',
                    ['module' => $module],
                );
                continue;
            }

            try {
                $content = (new $provider())->render($sidebox);
            } catch (\Throwable $exception) {
                log_message(
                    'error',
                    'Sidebox {id} could not be rendered: {message}',
                    ['id' => $sidebox->id, 'message' => $exception->getMessage()],
                );
                continue;
            }
            $rendered[] = new RenderedSidebox($sidebox->id, $sidebox->type, $sidebox->title, $content);
        }

        return $rendered;
    }

    public function canViewPlacement(int $id, string $type, string $locale): bool
    {
        if ($id <= 0 || preg_match('/^[a-z][a-z0-9_]{0,48}$/', $type) !== 1) {
            return false;
        }

        foreach ($this->sideboxes->all($locale) as $sidebox) {
            if ($sidebox->id === $id && $sidebox->type === $type) {
                return $this->access->canView($sidebox);
            }
        }

        return false;
    }
}
