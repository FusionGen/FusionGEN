<?php

declare(strict_types=1);

namespace Modules\SideboxPoll\Controllers;

use CodeIgniter\Controller;
use CodeIgniter\Exceptions\PageNotFoundException;
use CodeIgniter\HTTP\ResponseInterface;
use DateTimeImmutable;
use DateTimeZone;
use FusionGen\Audit\CmsAuditLogger;
use FusionGen\Authorization\Permission;
use FusionGen\Identity\Principal;
use FusionGen\Localization\JsonTranslations;
use Modules\Admin\Services\AdminPageRenderer;
use Modules\SideboxPoll\Domain\PollStatus;
use Modules\SideboxPoll\Infrastructure\PollRepository;
use RuntimeException;
use Throwable;

/** Permission-separated native CI4 poll administration. */
final class PollAdminController extends Controller
{
    private const MIN_ANSWERS = 2;
    private const MAX_ANSWERS = 10;
    private const LOCALES = ['en', 'fr', 'es', 'ro', 'de'];

    public function index(): string
    {
        return $this->render(mode: 'list');
    }

    public function createForm(): string
    {
        return $this->render(mode: 'create');
    }

    public function editForm(string $questionId): ResponseInterface|string
    {
        $id = $this->positiveId($questionId);
        if ($id === null || !$this->polls()->exists($id)) {
            throw PageNotFoundException::forPageNotFound();
        }

        return $this->render(mode: 'edit', editId: $id);
    }

    public function create(): ResponseInterface|string
    {
        $questionValues = $this->translationPost('question');
        $answers = $this->answers();
        $statusValue = $this->scalarPost('status');
        $startsValue = $this->scalarPost('starts_at');
        $endsValue = $this->scalarPost('ends_at');
        $lifecycle = $this->lifecycle($statusValue, $startsValue, $endsValue);
        if (
            !$this->validateData(
                $questionValues,
                $this->translationRules(),
            )
            || count($answers) < self::MIN_ANSWERS
            || count($answers) > self::MAX_ANSWERS
            || !$this->validAnswers($answers)
        ) {
            return $this->invalid(
                'invalidPoll',
                $questionValues,
                $answers,
                $statusValue,
                $startsValue,
                $endsValue,
            );
        }
        if ($lifecycle === null) {
            return $this->invalid(
                'invalidSchedule',
                $questionValues,
                $answers,
                $statusValue,
                $startsValue,
                $endsValue,
            );
        }
        if (!$this->polls()->create(
            JsonTranslations::encode($questionValues),
            array_map(
                static fn (array $answer): string => JsonTranslations::encode($answer),
                $answers,
            ),
            $lifecycle['status'],
            $lifecycle['startsAt'],
            $lifecycle['endsAt'],
        )) {
            return $this->failure(
                'saveFailed',
                $questionValues,
                $answers,
                $statusValue,
                $startsValue,
                $endsValue,
            );
        }

        $this->audit('create', 'Created poll', ['question' => $questionValues['en']]);

        return $this->success('pollCreated');
    }

    public function updateLifecycle(string $questionId): ResponseInterface|string
    {
        $id = $this->positiveId($questionId);
        $statusValue = $this->scalarPost('status');
        $startsValue = $this->scalarPost('starts_at');
        $endsValue = $this->scalarPost('ends_at');
        $lifecycle = $this->lifecycle($statusValue, $startsValue, $endsValue);
        if ($id === null || $lifecycle === null) {
            return $this->invalid('invalidSchedule', mode: 'edit', editId: $id ?? 0);
        }
        if (!$this->polls()->updateLifecycle(
            $id,
            $lifecycle['status'],
            $lifecycle['startsAt'],
            $lifecycle['endsAt'],
        )) {
            return $this->failure('updateFailed', mode: 'edit', editId: $id);
        }

        $this->audit('update', 'Updated poll lifecycle', [
            'question_id' => $id,
            'status' => $lifecycle['status']->value,
            'starts_at' => $lifecycle['startsAt'] ?? 0,
            'ends_at' => $lifecycle['endsAt'] ?? 0,
        ]);

        return $this->success('pollUpdated');
    }

    public function delete(string $questionId): ResponseInterface|string
    {
        $id = $this->positiveId($questionId);
        if (
            $id === null
            || !$this->validateData(
                ['confirm' => $this->request->getPost('confirm')],
                ['confirm' => 'required|in_list[delete]'],
            )
        ) {
            return $this->invalid('invalidDeletion', mode: 'list');
        }
        if (!$this->polls()->delete($id)) {
            return $this->failure('deleteFailed', mode: 'list');
        }

        $this->audit('delete', 'Deleted poll', ['question_id' => $id]);

        return $this->success('pollDeleted');
    }

    /** @param list<array<string, string>> $answers */
    private function validAnswers(array $answers): bool
    {
        $normalized = array_fill_keys(self::LOCALES, []);
        foreach ($answers as $index => $answer) {
            if (!$this->validateData(
                $answer,
                $this->translationRules(),
            )) {
                return false;
            }
            foreach (self::LOCALES as $locale) {
                $value = $answer[$locale];
                if ($value === '') {
                    continue;
                }
                $key = mb_strtolower($value, 'UTF-8');
                if (isset($normalized[$locale][$key])) {
                    return false;
                }
                $normalized[$locale][$key] = $index;
            }
        }

        return true;
    }

    /** @return list<array<string, string>> */
    private function answers(): array
    {
        $posted = $this->request->getPost('answers');
        if (!is_array($posted)) {
            return [];
        }
        $localeAnswers = [];
        $answerCount = 0;
        foreach (self::LOCALES as $locale) {
            $values = $posted[$locale] ?? [];
            if (!is_array($values) || count($values) > self::MAX_ANSWERS) {
                return [];
            }
            $localeAnswers[$locale] = array_values($values);
            $answerCount = max($answerCount, count($values));
        }
        if ($answerCount > self::MAX_ANSWERS) {
            return [];
        }
        $answers = [];
        for ($index = 0; $index < $answerCount; $index++) {
            $answer = [];
            foreach (self::LOCALES as $locale) {
                $value = $localeAnswers[$locale][$index] ?? '';
                if (!is_string($value)) {
                    return [];
                }
                $answer[$locale] = trim($value);
            }
            if (array_filter($answer, static fn (string $value): bool => $value !== '') !== []) {
                $answers[] = $answer;
            }
        }

        return $answers;
    }

    /** @return array<string, string> */
    private function translationPost(string $field): array
    {
        $translations = [];
        foreach (self::LOCALES as $locale) {
            $translations[$locale] = $this->scalarPost($field . '_' . $locale);
        }

        return $translations;
    }

    /** @return array<string, string> */
    private function translationRules(): array
    {
        $rules = [];
        foreach (self::LOCALES as $locale) {
            $rules[$locale] = $locale === 'en'
                ? 'required|max_length[50]'
                : 'permit_empty|max_length[50]';
        }

        return $rules;
    }

    /** @param array<string, string> $translations @return array<string, string> */
    private function completeTranslations(array $translations): array
    {
        $complete = [];
        foreach (self::LOCALES as $locale) {
            $complete[$locale] = (string) ($translations[$locale] ?? '');
        }

        return $complete;
    }

    private function scalarPost(string $key): string
    {
        $value = $this->request->getPost($key);

        return is_string($value) ? trim($value) : '';
    }

    /**
     * @param array<string, string> $question
     * @param list<array<string, string>> $answers
     */
    private function invalid(
        string $key,
        array $question = [],
        array $answers = [],
        string $status = 'active',
        string $startsAt = '',
        string $endsAt = '',
        string $mode = 'create',
        int $editId = 0,
    ): ResponseInterface|string {
        return $this->problem(
            422,
            $key,
            $question,
            $answers,
            $status,
            $startsAt,
            $endsAt,
            $mode,
            $editId,
        );
    }

    /**
     * @param array<string, string> $question
     * @param list<array<string, string>> $answers
     */
    private function failure(
        string $key,
        array $question = [],
        array $answers = [],
        string $status = 'active',
        string $startsAt = '',
        string $endsAt = '',
        string $mode = 'create',
        int $editId = 0,
    ): ResponseInterface|string {
        return $this->problem(
            500,
            $key,
            $question,
            $answers,
            $status,
            $startsAt,
            $endsAt,
            $mode,
            $editId,
        );
    }

    /**
     * @param array<string, string> $question
     * @param list<array<string, string>> $answers
     */
    private function problem(
        int $statusCode,
        string $key,
        array $question,
        array $answers,
        string $status,
        string $startsAt,
        string $endsAt,
        string $mode,
        int $editId,
    ): ResponseInterface|string {
        $message = (string) lang('SideboxPoll.' . $key);
        if ($this->request->isAJAX()) {
            return $this->response
                ->setStatusCode($statusCode)
                ->setHeader('Cache-Control', 'private, no-store, max-age=0')
                ->setHeader('X-Content-Type-Options', 'nosniff')
                ->setJSON([
                    'status' => 'error',
                    'message' => $message,
                    'csrfName' => csrf_token(),
                    'csrfHash' => csrf_hash(),
                ]);
        }

        return $this->response
            ->setStatusCode($statusCode)
            ->setBody($this->render(
                ['poll' => $message],
                $question,
                $answers,
                $status,
                $startsAt,
                $endsAt,
                $mode,
                $editId,
            ));
    }

    private function success(string $key): ResponseInterface
    {
        if ($this->request->isAJAX()) {
            return $this->response
                ->setHeader('Cache-Control', 'private, no-store, max-age=0')
                ->setHeader('X-Content-Type-Options', 'nosniff')
                ->setJSON([
                    'status' => 'success',
                    'message' => (string) lang('SideboxPoll.' . $key),
                    'redirect' => site_url('admin/polls'),
                    'csrfName' => csrf_token(),
                    'csrfHash' => csrf_hash(),
                ]);
        }

        return $this->response->redirect(site_url('admin/polls'));
    }

    /**
     * @param array<string, string> $errors
     * @param array<string, string> $question
     * @param list<array<string, string>> $answers
     */
    private function render(
        array $errors = [],
        array $question = [],
        array $answers = [],
        string $status = 'active',
        string $startsAt = '',
        string $endsAt = '',
        string $mode = 'create',
        int $editId = 0,
    ): string {
        $polls = [];
        if ($mode !== 'create') {
            try {
                $polls = $this->polls()->all($this->request->getLocale());
            } catch (Throwable $exception) {
                log_message('error', 'Poll administration could not be loaded: {type}', [
                    'type' => $exception::class,
                ]);
                $errors['polls'] = (string) lang('SideboxPoll.unavailable');
            }
        }
        $question = $this->completeTranslations($question);
        while (count($answers) < self::MIN_ANSWERS) {
            $answers[] = $this->completeTranslations([]);
        }
        $answers = array_map(fn (array $answer): array => $this->completeTranslations($answer), $answers);
        $polls = array_map(fn (array $poll): array => $this->adminPoll($poll), $polls);
        if ($mode === 'edit') {
            $polls = array_values(array_filter(
                $polls,
                static fn (array $poll): bool => (int) $poll['questionId'] === $editId,
            ));
            if ($polls !== []) {
                $status = (string) $polls[0]['status'];
                $startsAt = (string) $polls[0]['startsInput'];
                $endsAt = (string) $polls[0]['endsInput'];
            }
        }

        /** @var AdminPageRenderer $renderer */
        $renderer = module_service('admin', 'pageRenderer');

        return $renderer->render(
            dirname(__DIR__) . DIRECTORY_SEPARATOR . 'Views',
            'admin.tpl',
            [
                'polls' => $polls,
                'pollCount' => count($polls),
                'hasPolls' => $polls !== [],
                'action' => site_url('admin/polls'),
                'indexUrl' => site_url('admin/polls'),
                'createUrl' => site_url('admin/polls/new'),
                'deleteBaseUrl' => site_url('admin/polls'),
                'csrfName' => csrf_token(),
                'csrfHash' => csrf_hash(),
                'errors' => $errors,
                'hasErrors' => $errors !== [],
                'questionValues' => $question,
                'answerValues' => array_slice($answers, 0, self::MAX_ANSWERS),
                'locales' => self::LOCALES,
                'localesCsv' => implode(',', self::LOCALES),
                'statusValue' => PollStatus::tryFrom($status)?->value
                    ?? PollStatus::Active->value,
                'statusOptions' => $this->statusOptions(),
                'startsValue' => $startsAt,
                'endsValue' => $endsAt,
                'canCreate' => $this->can('create'),
                'canEdit' => $this->can('edit'),
                'canDelete' => $this->can('delete'),
                'showList' => $mode === 'list',
                'showCreate' => $mode === 'create',
                'showEdit' => $mode === 'edit',
                'text' => $this->text(),
            ],
            title: (string) lang('SideboxPoll.adminTitle'),
            locale: $this->request->getLocale(),
        );
    }

    /** @param array<string, int|string> $context */
    private function audit(string $event, string $message, array $context): void
    {
        try {
            /** @var CmsAuditLogger $audit */
            $audit = service('cmsAuditLogger');
            $principal = service('identity')->current();
            $audit->record(
                'sidebox_poll',
                'admin',
                $event,
                $message,
                $context,
                userId: $principal instanceof Principal
                    ? $principal->accountId
                    : 0,
                ip: $this->request->getIPAddress(),
            );
        } catch (Throwable $exception) {
            log_message('warning', 'Poll audit event could not be stored: {type}', [
                'type' => $exception::class,
            ]);
        }
    }

    /** @return array<string, string> */
    private function text(): array
    {
        $keys = [
            'adminTitle',
            'pollCount',
            'question',
            'answer',
            'addAnswer',
            'removeAnswer',
            'createPoll',
            'deletePoll',
            'confirmDelete',
            'totalVotes',
            'status',
            'statusDraft',
            'statusActive',
            'statusClosed',
            'startsAt',
            'endsAt',
            'saveLifecycle',
            'editPoll',
            'backToPolls',
            'noPoll',
            'unavailable',
        ];

        return array_combine(
            $keys,
            array_map(
                static fn (string $key): string => (string) lang(
                    'SideboxPoll.' . $key,
                ),
                $keys,
            ),
        );
    }

    private function polls(): PollRepository
    {
        $polls = module_service('sidebox_poll', 'polls');
        if (!$polls instanceof PollRepository) {
            throw new RuntimeException('Poll repository service is invalid.');
        }

        return $polls;
    }

    private function can(string $permission): bool
    {
        return service('authorization')->isGranted(
            new Permission('sidebox_poll', $permission),
        );
    }

    private function positiveId(string $value): ?int
    {
        if ($value === '' || strlen($value) > 10 || !ctype_digit($value)) {
            return null;
        }
        $value = (int) $value;

        return $value > 0 && $value <= 2_147_483_647 ? $value : null;
    }

    /**
     * @return array{status: PollStatus, startsAt: int|null, endsAt: int|null}|null
     */
    private function lifecycle(
        string $status,
        string $startsAt,
        string $endsAt,
    ): ?array {
        if (!$this->validateData(
            [
                'status' => $status,
                'starts_at' => $startsAt,
                'ends_at' => $endsAt,
            ],
            [
                'status' => 'required|in_list[draft,active,closed]',
                'starts_at' => 'permit_empty|exact_length[16]|regex_match[/^\\d{4}-\\d{2}-\\d{2}T\\d{2}:\\d{2}$/]',
                'ends_at' => 'permit_empty|exact_length[16]|regex_match[/^\\d{4}-\\d{2}-\\d{2}T\\d{2}:\\d{2}$/]',
            ],
        )) {
            return null;
        }

        $pollStatus = PollStatus::tryFrom($status);
        $startsTimestamp = $this->dateTime($startsAt);
        $endsTimestamp = $this->dateTime($endsAt);
        if (
            $pollStatus === null
            || ($startsAt !== '' && $startsTimestamp === null)
            || ($endsAt !== '' && $endsTimestamp === null)
            || (
                $startsTimestamp !== null
                && $endsTimestamp !== null
                && $endsTimestamp <= $startsTimestamp
            )
        ) {
            return null;
        }

        return [
            'status' => $pollStatus,
            'startsAt' => $startsTimestamp,
            'endsAt' => $endsTimestamp,
        ];
    }

    private function dateTime(string $value): ?int
    {
        if ($value === '') {
            return null;
        }
        $date = DateTimeImmutable::createFromFormat(
            '!Y-m-d\\TH:i',
            $value,
            new DateTimeZone(date_default_timezone_get()),
        );
        $errors = DateTimeImmutable::getLastErrors();
        if (
            !$date instanceof DateTimeImmutable
            || (is_array($errors) && ($errors['warning_count'] > 0 || $errors['error_count'] > 0))
            || $date->format('Y-m-d\\TH:i') !== $value
        ) {
            return null;
        }
        $timestamp = $date->getTimestamp();

        return $timestamp >= 0 && $timestamp <= 2_147_483_647
            ? $timestamp
            : null;
    }

    /**
     * @param array<string, mixed> $poll
     * @return array<string, mixed>
     */
    private function adminPoll(array $poll): array
    {
        $status = PollStatus::tryFrom((string) ($poll['status'] ?? ''))
            ?? PollStatus::Closed;
        $poll['status'] = $status->value;
        $poll['statusLabel'] = (string) lang(
            'SideboxPoll.status' . ucfirst($status->value),
        );
        $poll['startsInput'] = $this->dateTimeInput($poll['startsAt'] ?? null);
        $poll['endsInput'] = $this->dateTimeInput($poll['endsAt'] ?? null);
        $poll['lifecycleUrl'] = site_url(
            'admin/polls/' . (int) ($poll['questionId'] ?? 0) . '/lifecycle',
        );
        $poll['editUrl'] = site_url(
            'admin/polls/' . (int) ($poll['questionId'] ?? 0) . '/edit',
        );

        return $poll;
    }

    private function dateTimeInput(mixed $value): string
    {
        if (!is_int($value) || $value < 0 || $value > 2_147_483_647) {
            return '';
        }

        return (new DateTimeImmutable('@' . $value))
            ->setTimezone(new DateTimeZone(date_default_timezone_get()))
            ->format('Y-m-d\\TH:i');
    }

    /** @return list<array{value: string, label: string}> */
    private function statusOptions(): array
    {
        return array_map(
            static fn (PollStatus $status): array => [
                'value' => $status->value,
                'label' => (string) lang(
                    'SideboxPoll.status' . ucfirst($status->value),
                ),
            ],
            PollStatus::cases(),
        );
    }
}
