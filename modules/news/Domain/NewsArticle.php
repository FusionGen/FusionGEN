<?php

namespace Modules\News\Domain;

final class NewsArticle
{
    public function __construct(
        public readonly int $id,
        public readonly int $publishedAt,
        public readonly int $commentCount,
        public readonly string $headline,
        public readonly string $content,
        public readonly int $authorId,
        public readonly string $author,
        public readonly int $type,
        public readonly string $typeContent,
    ) {
    }
}
