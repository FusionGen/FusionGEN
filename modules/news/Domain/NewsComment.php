<?php

namespace Modules\News\Domain;

/** Immutable, plain-text news comment prepared for safe Smarty output. */
final class NewsComment
{
    public function __construct(
        public readonly int $id,
        public readonly int $articleId,
        public readonly int $authorId,
        public readonly string $author,
        public readonly int $createdAt,
        public readonly string $content,
        public readonly bool $isStaff,
    ) {
    }
}
