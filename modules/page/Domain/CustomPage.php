<?php

namespace Modules\Page\Domain;

final class CustomPage
{
    public function __construct(
        public readonly int $id,
        public readonly string $identifier,
        public readonly string $title,
        public readonly string $content,
        public readonly bool $restricted,
        public readonly string $accessPermission,
    ) {
    }
}
