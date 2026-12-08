<?php

declare(strict_types=1);

namespace Modules\SideboxPoll\Infrastructure;

use CodeIgniter\Cache\CacheInterface;
use CodeIgniter\Database\BaseConnection;
use CodeIgniter\Database\BaseResult;
use FusionGen\Localization\JsonTranslations;
use Modules\SideboxPoll\Domain\PollStatus;
use Modules\SideboxPoll\Domain\PollVoteResult;
use RuntimeException;
use Throwable;

/** Native CMS poll persistence with bounded reads and atomic voting. */
final class PollRepository
{
    private const ACTIVE_CACHE_KEY = 'sidebox_poll_active_';
    private const ACTIVE_CACHE_TTL = 15;
    private const ACTIVE_LIMIT = 20;
    private const ADMIN_LIMIT = 100;
    private const MIN_ANSWERS = 2;
    private const MAX_ANSWERS = 10;
    private const MAX_QUESTION_LENGTH = 50;
    private const MAX_ANSWER_LENGTH = 50;

    public function __construct(
        private readonly BaseConnection $database,
        private readonly CacheInterface $cache,
    ) {
    }

    /** @return list<array<string, mixed>> */
    public function active(string $locale): array
    {
        $locale = $this->locale($locale);
        $cacheKey = self::ACTIVE_CACHE_KEY . $locale;
        $cached = $this->cache->get($cacheKey);
        if (is_array($cached) && is_array($cached['polls'] ?? null)) {
            return $this->normalizeCachedPolls($cached['polls']);
        }

        $now = time();
        $questions = $this->rows(
            $this->database->table('sideboxes_poll_questions')
                ->select('*')
                ->where('status', PollStatus::Active->value)
                ->groupStart()
                    ->where('starts_at', null)
                    ->orWhere('starts_at <=', $now)
                ->groupEnd()
                ->groupStart()
                    ->where('ends_at', null)
                    ->orWhere('ends_at >', $now)
                ->groupEnd()
                ->orderBy('questionid', 'DESC')
                ->limit(self::ACTIVE_LIMIT)
                ->get(),
        );
        $questionIds = [];
        foreach ($questions as $question) {
            $questionId = $this->positiveId($question['questionid'] ?? null);
            if ($questionId > 0) {
                $questionIds[] = $questionId;
            }
        }

        $answers = $this->answersFor($questionIds, $locale);
        $polls = [];
        foreach ($questions as $question) {
            $poll = $this->poll($question, $answers, $locale);
            if ($poll !== null) {
                $polls[] = $poll;
            }
        }
        $this->cache->save(
            $cacheKey,
            ['polls' => $polls],
            self::ACTIVE_CACHE_TTL,
        );

        return $polls;
    }

    public function vote(
        int $questionId,
        int $answerId,
        int $accountId,
    ): PollVoteResult {
        if ($questionId <= 0 || $answerId <= 0 || $accountId <= 0) {
            return PollVoteResult::Invalid;
        }

        $transactionStarted = false;
        try {
            $transactionStarted = $this->database->transBegin();
            if (!$transactionStarted) {
                return PollVoteResult::Unavailable;
            }

            $active = $this->queryRow(
                'SELECT * FROM '
                . $this->database->protectIdentifiers('sideboxes_poll_questions')
                . ' WHERE questionid = ? LIMIT 1 FOR UPDATE',
                [$questionId],
            );
            if (!$this->isActiveQuestion($active, time())) {
                $this->database->transRollback();

                return PollVoteResult::Invalid;
            }

            $answer = $this->queryRow(
                'SELECT * FROM '
                . $this->database->protectIdentifiers('sideboxes_poll_answers')
                . ' WHERE questionid = ? AND answerid = ? LIMIT 1 FOR UPDATE',
                [$questionId, $answerId],
            );
            if ($this->positiveId($answer['answerid'] ?? null) !== $answerId) {
                $this->database->transRollback();

                return PollVoteResult::Invalid;
            }

            $existing = $this->queryRow(
                'SELECT * FROM '
                . $this->database->protectIdentifiers('sideboxes_poll_votes')
                . ' WHERE questionid = ? AND userid = ? LIMIT 1 FOR UPDATE',
                [$questionId, $accountId],
            );
            if ($existing !== null) {
                $this->database->transRollback();

                return PollVoteResult::AlreadyVoted;
            }

            $inserted = $this->database->table('sideboxes_poll_votes')->insert([
                'questionid' => $questionId,
                'answerid' => $answerId,
                'userid' => $accountId,
                'time' => time(),
            ]);
            if ($inserted !== true || !$this->database->transCommit()) {
                $duplicate = $this->duplicateVote();
                $this->database->transRollback();

                return $duplicate
                    ? PollVoteResult::AlreadyVoted
                    : PollVoteResult::Unavailable;
            }
        } catch (Throwable $exception) {
            $duplicate = $this->duplicateVote($exception);
            if ($transactionStarted) {
                $this->database->transRollback();
            }
            log_message('error', 'Poll vote transaction failed: {type}', [
                'type' => $exception::class,
            ]);

            return $duplicate
                ? PollVoteResult::AlreadyVoted
                : PollVoteResult::Unavailable;
        }

        $this->invalidateActive();

        return PollVoteResult::Success;
    }

    /**
     * @param list<int> $questionIds
     * @return array<int, int>
     */
    public function votesFor(array $questionIds, int $accountId): array
    {
        $questionIds = array_values(array_unique(array_filter(
            $questionIds,
            static fn (int $questionId): bool => $questionId > 0,
        )));
        if ($questionIds === [] || $accountId <= 0) {
            return [];
        }

        $rows = $this->rows(
            $this->database->table('sideboxes_poll_votes')
                ->select('*')
                ->whereIn('questionid', $questionIds)
                ->where('userid', $accountId)
                ->limit(self::ACTIVE_LIMIT)
                ->get(),
        );
        $votes = [];
        foreach ($rows as $row) {
            $questionId = $this->positiveId($row['questionid'] ?? null);
            $answerId = $this->positiveId($row['answerid'] ?? null);
            if ($questionId > 0 && $answerId > 0) {
                $votes[$questionId] = $answerId;
            }
        }

        return $votes;
    }

    /**
     * @return list<array{
     *     questionId: int,
     *     question: string,
     *     answers: list<array{id: int, answer: string, votes: int, percent: int}>,
     *     total: int,
     *     status: string,
     *     startsAt: int|null,
     *     endsAt: int|null
     * }>
     */
    public function all(string $locale): array
    {
        $locale = $this->locale($locale);
        $rows = $this->rows(
            $this->database->table('sideboxes_poll_questions')
                ->select('*')
                ->orderBy('questionid', 'DESC')
                ->limit(self::ADMIN_LIMIT)
                ->get(),
        );
        $questionIds = [];
        foreach ($rows as $row) {
            $questionId = $this->positiveId($row['questionid'] ?? null);
            if ($questionId > 0) {
                $questionIds[] = $questionId;
            }
        }

        $answers = $this->answersFor($questionIds, $locale);
        $polls = [];
        foreach ($rows as $row) {
            $questionId = $this->positiveId($row['questionid'] ?? null);
            if ($questionId <= 0) {
                continue;
            }
            $poll = $this->poll($row, $answers, $locale);
            if ($poll !== null) {
                $polls[] = $poll;
            }
        }

        return $polls;
    }

    public function exists(int $questionId): bool
    {
        return $questionId > 0 && $this->database->table('sideboxes_poll_questions')
            ->where('questionid', $questionId)
            ->countAllResults() === 1;
    }

    /** @param list<string> $answers */
    public function create(
        string $question,
        array $answers,
        PollStatus $status,
        ?int $startsAt,
        ?int $endsAt,
    ): bool {
        $question = $this->translationDocument($question, self::MAX_QUESTION_LENGTH);
        $answers = $this->validAnswers($answers);
        if (
            $question === ''
            || count($answers) < self::MIN_ANSWERS
            || count($answers) > self::MAX_ANSWERS
            || !$this->validSchedule($startsAt, $endsAt)
        ) {
            return false;
        }

        $transactionStarted = false;
        try {
            $transactionStarted = $this->database->transBegin();
            if (!$transactionStarted) {
                return false;
            }
            $inserted = $this->database->table('sideboxes_poll_questions')
                ->insert([
                    'question' => $question,
                    'status' => $status->value,
                    'starts_at' => $startsAt,
                    'ends_at' => $endsAt,
                ]);
            $questionId = $inserted === true
                ? (int) $this->database->insertID()
                : 0;
            if ($questionId <= 0) {
                $this->database->transRollback();

                return false;
            }

            foreach ($answers as $answer) {
                if ($this->database->table('sideboxes_poll_answers')->insert([
                    'questionid' => $questionId,
                    'answer' => $answer,
                ]) !== true) {
                    $this->database->transRollback();

                    return false;
                }
            }
            if (!$this->database->transCommit()) {
                $this->database->transRollback();

                return false;
            }
        } catch (Throwable $exception) {
            if ($transactionStarted) {
                $this->database->transRollback();
            }
            log_message('error', 'Poll creation transaction failed: {type}', [
                'type' => $exception::class,
            ]);

            return false;
        }

        $this->invalidateActive();

        return true;
    }

    public function updateLifecycle(
        int $questionId,
        PollStatus $status,
        ?int $startsAt,
        ?int $endsAt,
    ): bool {
        if ($questionId <= 0 || !$this->validSchedule($startsAt, $endsAt)) {
            return false;
        }

        try {
            $updated = $this->database->table('sideboxes_poll_questions')
                ->where('questionid', $questionId)
                ->update([
                    'status' => $status->value,
                    'starts_at' => $startsAt,
                    'ends_at' => $endsAt,
                ]);
            if (
                $updated !== true
                || (
                    $this->database->affectedRows() < 1
                    && !$this->questionExists($questionId)
                )
            ) {
                return false;
            }
        } catch (Throwable $exception) {
            log_message('error', 'Poll lifecycle update failed: {type}', [
                'type' => $exception::class,
            ]);

            return false;
        }
        $this->invalidateActive();

        return true;
    }

    public function delete(int $questionId): bool
    {
        if ($questionId <= 0) {
            return false;
        }

        $transactionStarted = false;
        try {
            $transactionStarted = $this->database->transBegin();
            if (!$transactionStarted) {
                return false;
            }
            $question = $this->queryRow(
                'SELECT * FROM '
                . $this->database->protectIdentifiers('sideboxes_poll_questions')
                . ' WHERE questionid = ? LIMIT 1 FOR UPDATE',
                [$questionId],
            );
            if ($question === null) {
                $this->database->transRollback();

                return false;
            }

            $votesDeleted = $this->database->table('sideboxes_poll_votes')
                ->where('questionid', $questionId)
                ->delete();
            $answersDeleted = $this->database->table('sideboxes_poll_answers')
                ->where('questionid', $questionId)
                ->delete();
            $questionDeleted = $this->database->table('sideboxes_poll_questions')
                ->where('questionid', $questionId)
                ->delete();
            if (
                $votesDeleted !== true
                || $answersDeleted !== true
                || $questionDeleted !== true
                || !$this->database->transCommit()
            ) {
                $this->database->transRollback();

                return false;
            }
        } catch (Throwable $exception) {
            if ($transactionStarted) {
                $this->database->transRollback();
            }
            log_message('error', 'Poll deletion transaction failed: {type}', [
                'type' => $exception::class,
            ]);

            return false;
        }

        $this->invalidateActive();

        return true;
    }

    /**
     * @param list<int> $questionIds
     * @return array<int, list<array<string, mixed>>>
     */
    private function answersFor(array $questionIds, string $locale): array
    {
        $questionIds = array_values(array_unique(array_filter(
            $questionIds,
            static fn (int $questionId): bool => $questionId > 0,
        )));
        if ($questionIds === []) {
            return [];
        }

        $rows = $this->rows(
            $this->database->table('sideboxes_poll_answers answers')
                ->select(
                    'answers.questionid, answers.answerid, answers.answer, '
                    . 'COUNT(votes.userid) AS votes',
                    false,
                )
                ->join(
                    'sideboxes_poll_votes votes',
                    'votes.answerid = answers.answerid '
                    . 'AND votes.questionid = answers.questionid',
                    'left',
                )
                ->whereIn('answers.questionid', $questionIds)
                ->groupBy([
                    'answers.questionid',
                    'answers.answerid',
                    'answers.answer',
                ])
                ->orderBy('answers.questionid', 'DESC')
                ->orderBy('answers.answerid', 'ASC')
                ->limit(self::ADMIN_LIMIT * self::MAX_ANSWERS)
                ->get(),
        );

        $answers = [];
        foreach ($rows as $row) {
            $questionId = $this->positiveId($row['questionid'] ?? null);
            $answerId = $this->positiveId($row['answerid'] ?? null);
            $answer = $this->localizedText(
                $row['answer'] ?? null,
                $locale,
                self::MAX_ANSWER_LENGTH,
            );
            if ($questionId <= 0 || $answerId <= 0 || $answer === '') {
                continue;
            }
            if (count($answers[$questionId] ?? []) >= self::MAX_ANSWERS) {
                continue;
            }
            $answers[$questionId][] = [
                'questionid' => $questionId,
                'answerid' => $answerId,
                'answer' => $answer,
                'votes' => max(0, (int) ($row['votes'] ?? 0)),
            ];
        }

        return $answers;
    }

    /**
     * @param array<string, mixed> $question
     * @param array<int, list<array<string, mixed>>> $answersByQuestion
     * @return array{
     *     questionId: int,
     *     question: string,
     *     answers: list<array{id: int, answer: string, votes: int, percent: int}>,
     *     total: int,
     *     status: string,
     *     startsAt: int|null,
     *     endsAt: int|null
     * }|null
     */
    private function poll(array $question, array $answersByQuestion, string $locale): ?array
    {
        $questionId = $this->positiveId($question['questionid'] ?? null);
        $questionText = $this->localizedText(
            $question['question'] ?? null,
            $locale,
            self::MAX_QUESTION_LENGTH,
        );
        $status = PollStatus::tryFrom((string) ($question['status'] ?? ''));
        $startsAt = $this->timestamp($question['starts_at'] ?? null);
        $endsAt = $this->timestamp($question['ends_at'] ?? null);
        if (
            $questionId <= 0
            || $questionText === ''
            || $status === null
            || !$this->validSchedule($startsAt, $endsAt)
        ) {
            return null;
        }

        $answers = $answersByQuestion[$questionId] ?? [];
        if (
            count($answers) < self::MIN_ANSWERS
            || count($answers) > self::MAX_ANSWERS
        ) {
            return null;
        }
        $total = array_sum(array_map(
            static fn (array $answer): int => max(
                0,
                (int) ($answer['votes'] ?? 0),
            ),
            $answers,
        ));

        return [
            'questionId' => $questionId,
            'question' => $questionText,
            'answers' => array_map(
                fn (array $answer): array => $this->answer($answer, $total),
                $answers,
            ),
            'total' => $total,
            'status' => $status->value,
            'startsAt' => $startsAt,
            'endsAt' => $endsAt,
        ];
    }

    /**
     * @param array<string, mixed> $answer
     * @return array{id: int, answer: string, votes: int, percent: int}
     */
    private function answer(array $answer, int $total): array
    {
        $votes = max(0, (int) ($answer['votes'] ?? 0));

        return [
            'id' => $this->positiveId($answer['answerid'] ?? null),
            'answer' => $this->text(
                $answer['answer'] ?? null,
                self::MAX_ANSWER_LENGTH,
            ),
            'votes' => $votes,
            'percent' => $total === 0
                ? 0
                : min(100, (int) round(($votes / $total) * 100)),
        ];
    }

    /**
     * @param list<mixed> $answers
     * @return list<string>
     */
    private function validAnswers(array $answers): array
    {
        if (count($answers) > self::MAX_ANSWERS) {
            return [];
        }

        $valid = [];
        $unique = [];
        foreach ($answers as $answer) {
            $answer = $this->translationDocument($answer, self::MAX_ANSWER_LENGTH);
            if ($answer === '') {
                return [];
            }
            $key = mb_strtolower(JsonTranslations::value($answer, 'en'), 'UTF-8');
            if (isset($unique[$key])) {
                return [];
            }
            $unique[$key] = true;
            $valid[] = $answer;
        }

        return $valid;
    }

    /** @return list<array<string, mixed>> */
    private function normalizeCachedPolls(array $polls): array
    {
        $normalized = [];
        foreach (array_slice($polls, 0, self::ACTIVE_LIMIT) as $poll) {
            $poll = $this->normalizeCachedPoll($poll);
            if ($poll !== null) {
                $normalized[] = $poll;
            }
        }

        return $normalized;
    }

    /** @return array<string, mixed>|null */
    private function normalizeCachedPoll(mixed $poll): ?array
    {
        if (!is_array($poll)) {
            return null;
        }

        $questionId = $this->positiveId($poll['questionId'] ?? null);
        $question = $this->text(
            $poll['question'] ?? null,
            self::MAX_QUESTION_LENGTH,
        );
        $rawAnswers = $poll['answers'] ?? null;
        $status = PollStatus::tryFrom((string) ($poll['status'] ?? ''));
        $startsAt = $this->timestamp($poll['startsAt'] ?? null);
        $endsAt = $this->timestamp($poll['endsAt'] ?? null);
        if (
            $questionId <= 0
            || $question === ''
            || !is_array($rawAnswers)
            || $status === null
            || !$this->validSchedule($startsAt, $endsAt)
            || $status !== PollStatus::Active
            || ($startsAt !== null && $startsAt > time())
            || ($endsAt !== null && $endsAt <= time())
        ) {
            return null;
        }

        $answers = [];
        foreach (array_slice($rawAnswers, 0, self::MAX_ANSWERS) as $rawAnswer) {
            if (!is_array($rawAnswer)) {
                continue;
            }
            $answerId = $this->positiveId($rawAnswer['id'] ?? null);
            $answer = $this->text(
                $rawAnswer['answer'] ?? null,
                self::MAX_ANSWER_LENGTH,
            );
            if ($answerId <= 0 || $answer === '') {
                continue;
            }
            $answers[] = [
                'id' => $answerId,
                'answer' => $answer,
                'votes' => max(0, (int) ($rawAnswer['votes'] ?? 0)),
                'percent' => max(
                    0,
                    min(100, (int) ($rawAnswer['percent'] ?? 0)),
                ),
            ];
        }
        if (count($answers) < self::MIN_ANSWERS) {
            return null;
        }

        return [
            'questionId' => $questionId,
            'question' => $question,
            'answers' => $answers,
            'total' => max(0, (int) ($poll['total'] ?? 0)),
            'status' => $status->value,
            'startsAt' => $startsAt,
            'endsAt' => $endsAt,
        ];
    }

    /**
     * @param list<mixed> $bindings
     * @return array<string, mixed>|null
     */
    private function queryRow(string $sql, array $bindings = []): ?array
    {
        return $this->row($this->database->query($sql, $bindings));
    }

    /** @return array<string, mixed>|null */
    private function row(BaseResult|bool $result): ?array
    {
        if (!$result instanceof BaseResult) {
            throw new RuntimeException('Poll database query failed.');
        }
        $row = $result->getRowArray();

        return is_array($row) ? $row : null;
    }

    /** @return list<array<string, mixed>> */
    private function rows(BaseResult|bool $result): array
    {
        if (!$result instanceof BaseResult) {
            throw new RuntimeException('Poll database query failed.');
        }

        return $result->getResultArray();
    }

    private function positiveId(mixed $value): int
    {
        if (
            !is_int($value)
            && !(is_string($value) && preg_match('/^[1-9][0-9]{0,9}$/', $value))
        ) {
            return 0;
        }
        $value = (int) $value;

        return $value > 0 && $value <= 2_147_483_647 ? $value : 0;
    }

    private function text(mixed $value, int $length): string
    {
        if (!is_string($value) || !mb_check_encoding($value, 'UTF-8')) {
            return '';
        }
        $value = preg_replace('/[\x00-\x1F\x7F]/u', '', trim($value)) ?? '';

        return mb_strlen($value, 'UTF-8') <= $length ? $value : '';
    }

    private function localizedText(mixed $value, string $locale, int $length): string
    {
        if (!is_string($value) || strlen($value) > 8_192) {
            return '';
        }

        return $this->text(JsonTranslations::value($value, $locale), $length);
    }

    private function translationDocument(mixed $value, int $length): string
    {
        if (!is_string($value) || strlen($value) > 8_192) {
            return '';
        }
        $translations = JsonTranslations::decode($value);
        if ($translations === []) {
            return '';
        }
        foreach ($translations as $translation) {
            if ($this->text($translation, $length) !== $translation) {
                return '';
            }
        }

        return JsonTranslations::encode($translations);
    }

    private function locale(string $locale): string
    {
        $locale = strtolower(substr($locale, 0, 2));

        return preg_match('/^[a-z]{2}$/', $locale) === 1 ? $locale : 'en';
    }

    /** @param array<string, mixed>|null $question */
    private function isActiveQuestion(?array $question, int $now): bool
    {
        if (
            $this->positiveId($question['questionid'] ?? null) <= 0
            || ($question['status'] ?? null) !== PollStatus::Active->value
        ) {
            return false;
        }
        $startsAt = $this->timestamp($question['starts_at'] ?? null);
        $endsAt = $this->timestamp($question['ends_at'] ?? null);

        return $this->validSchedule($startsAt, $endsAt)
            && ($startsAt === null || $startsAt <= $now)
            && ($endsAt === null || $endsAt > $now);
    }

    private function validSchedule(?int $startsAt, ?int $endsAt): bool
    {
        return ($startsAt === null || $startsAt >= 0)
            && ($endsAt === null || $endsAt > 0)
            && ($startsAt === null || $endsAt === null || $endsAt > $startsAt);
    }

    private function timestamp(mixed $value): ?int
    {
        if ($value === null) {
            return null;
        }
        if (
            !is_int($value)
            && !(is_string($value) && preg_match('/^[0-9]{1,10}$/', $value))
        ) {
            return null;
        }
        $value = (int) $value;

        return $value >= 0 && $value <= 2_147_483_647 ? $value : null;
    }

    private function questionExists(int $questionId): bool
    {
        return $this->row(
            $this->database->table('sideboxes_poll_questions')
                ->select('*')
                ->where('questionid', $questionId)
                ->limit(1)
                ->get(),
        ) !== null;
    }

    private function duplicateVote(?Throwable $exception = null): bool
    {
        return (int) ($this->database->error()['code'] ?? 0) === 1062
            || (int) $exception?->getCode() === 1062;
    }

    private function invalidateActive(): void
    {
        foreach (['en', 'fr', 'es', 'ro', 'de'] as $locale) {
            $this->cache->delete(self::ACTIVE_CACHE_KEY . $locale);
        }
    }
}
