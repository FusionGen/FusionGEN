<?php

declare(strict_types=1);

namespace Modules\SideboxShoutbox\Infrastructure;

use CodeIgniter\Database\BaseConnection;
use CodeIgniter\Database\BaseResult;
use RuntimeException;
use Throwable;

/** Stores plain-text shouts and reads them with indexed keyset pagination. */
final class ShoutboxRepository
{
    public const MAX_MESSAGE_LENGTH = 255;

    public function __construct(private readonly BaseConnection $database)
    {
    }

    /**
     * @return array{
     *     messages: list<array{id: int, author: int, nickname: string, content: string, date: int, isStaff: bool}>,
     *     hasOlder: bool,
     *     nextBefore: int|null
     * }
     */
    public function page(int $limit, ?int $beforeId = null): array
    {
        $limit = max(1, min($limit, 20));
        $builder = $this->database->table('shouts')
            ->select('*');
        if ($beforeId !== null) {
            $builder->where('id <', $beforeId);
        }

        $rows = $this->rows(
            $builder
                ->orderBy('id', 'DESC')
                ->limit($limit + 1)
                ->get(),
        );
        $hasOlder = count($rows) > $limit;
        $rows = array_slice($rows, 0, $limit);
        $names = $this->namesFor(array_map(
            static fn (array $row): int => (int) ($row['author'] ?? 0),
            $rows,
        ));
        $messages = [];
        foreach ($rows as $row) {
            $message = $this->message($row, $names);
            if ($message !== null) {
                $messages[] = $message;
            }
        }

        return [
            'messages' => $messages,
            'hasOlder' => $hasOlder,
            'nextBefore' => $messages !== []
                ? $messages[array_key_last($messages)]['id']
                : null,
        ];
    }

    public function insert(int $author, string $content, bool $isStaff): int
    {
        $content = $this->content($content);
        if ($author <= 0 || $content === '') {
            throw new RuntimeException('The shout is invalid.');
        }

        $inserted = $this->database->table('shouts')->insert([
            'author' => $author,
            'content' => $content,
            'date' => time(),
            'is_gm' => $isStaff ? 1 : 0,
        ]);
        $id = $inserted === true ? (int) $this->database->insertID() : 0;
        if ($id <= 0) {
            throw new RuntimeException('The shout could not be stored.');
        }

        return $id;
    }

    /** @return array<string, mixed>|null */
    public function remove(int $id): ?array
    {
        if ($id <= 0) {
            return null;
        }

        $started = false;
        try {
            $started = $this->database->transBegin();
            if (!$started) {
                throw new RuntimeException('The shout transaction could not start.');
            }
            $row = $this->row($this->database->query(
                'SELECT * FROM '
                . $this->database->protectIdentifiers('shouts')
                . ' WHERE id = ? LIMIT 1 FOR UPDATE',
                [$id],
            ));
            if ($row === null) {
                $this->database->transRollback();

                return null;
            }
            if (
                $this->database->table('shouts')->where('id', $id)->delete() !== true
                || !$this->database->transCommit()
            ) {
                $this->database->transRollback();
                throw new RuntimeException('The shout could not be deleted.');
            }

            return $row;
        } catch (Throwable $exception) {
            if ($started) {
                $this->database->transRollback();
            }
            if ($exception instanceof RuntimeException) {
                throw $exception;
            }

            throw new RuntimeException('The shout could not be deleted.', 0, $exception);
        }
    }

    /** @param list<int> $authors @return array<int, string> */
    private function namesFor(array $authors): array
    {
        $authors = array_values(array_unique(array_filter(
            $authors,
            static fn (int $author): bool => $author > 0,
        )));
        if ($authors === []) {
            return [];
        }

        $rows = $this->rows(
            $this->database->table('account_data')
                ->select('*')
                ->whereIn('id', $authors)
                ->limit(count($authors))
                ->get(),
        );
        $names = [];
        foreach ($rows as $row) {
            $id = $this->positiveId($row['id'] ?? null);
            $nickname = $this->text($row['nickname'] ?? null, 32);
            if ($id > 0 && $nickname !== '') {
                $names[$id] = $nickname;
            }
        }

        return $names;
    }

    /**
     * @param array<string, mixed> $row
     * @param array<int, string> $names
     * @return array{id: int, author: int, nickname: string, content: string, date: int, isStaff: bool}|null
     */
    private function message(array $row, array $names): ?array
    {
        $id = $this->positiveId($row['id'] ?? null);
        $author = $this->positiveId($row['author'] ?? null);
        $content = $this->content($row['content'] ?? null);
        $date = $this->timestamp($row['date'] ?? null);
        if ($id <= 0 || $author <= 0 || $content === '' || $date <= 0) {
            return null;
        }

        return [
            'id' => $id,
            'author' => $author,
            'nickname' => $names[$author] ?? ('#' . $author),
            'content' => $content,
            'date' => $date,
            'isStaff' => (int) ($row['is_gm'] ?? 0) === 1,
        ];
    }

    private function content(mixed $value): string
    {
        if (!is_string($value) || !mb_check_encoding($value, 'UTF-8')) {
            return '';
        }
        $value = str_replace(["\r\n", "\r"], "\n", trim($value));
        $value = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', '', $value) ?? '';

        return mb_strlen($value, 'UTF-8') <= self::MAX_MESSAGE_LENGTH
            ? $value
            : '';
    }

    private function text(mixed $value, int $maximum): string
    {
        if (!is_string($value) || !mb_check_encoding($value, 'UTF-8')) {
            return '';
        }
        $value = preg_replace('/[\x00-\x1F\x7F]/u', '', trim($value)) ?? '';

        return mb_strlen($value, 'UTF-8') <= $maximum ? $value : '';
    }

    private function positiveId(mixed $value): int
    {
        if (
            !is_int($value)
            && !(is_string($value) && preg_match('/^[1-9][0-9]{0,9}$/', $value) === 1)
        ) {
            return 0;
        }
        $value = (int) $value;

        return $value > 0 && $value <= 2_147_483_647 ? $value : 0;
    }

    private function timestamp(mixed $value): int
    {
        if (
            !is_int($value)
            && !(is_string($value) && preg_match('/^[0-9]{1,10}$/', $value) === 1)
        ) {
            return 0;
        }
        $value = (int) $value;

        return $value >= 0 && $value <= 4_294_967_295 ? $value : 0;
    }

    /** @return list<array<string, mixed>> */
    private function rows(BaseResult|bool $result): array
    {
        if (!$result instanceof BaseResult) {
            throw new RuntimeException('The shoutbox database query failed.');
        }

        return $result->getResultArray();
    }

    /** @return array<string, mixed>|null */
    private function row(BaseResult|bool $result): ?array
    {
        if (!$result instanceof BaseResult) {
            throw new RuntimeException('The shoutbox database query failed.');
        }
        $row = $result->getRowArray();

        return is_array($row) ? $row : null;
    }
}
