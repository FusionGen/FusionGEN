<?php

declare(strict_types=1);

namespace Modules\SideboxPoll\Controllers;

use CodeIgniter\Controller;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use FusionGen\Authorization\Permission;
use FusionGen\Identity\IdentityService;
use FusionGen\Sideboxes\SideboxRenderer;
use Modules\SideboxPoll\Domain\PollVoteResult;
use Modules\SideboxPoll\Infrastructure\PollRepository;
use Psr\Log\LoggerInterface;
use RuntimeException;
use Throwable;

/** Serves the asynchronous poll state and atomic vote endpoint. */
final class PollController extends Controller
{
    private PollRepository $polls;
    private IdentityService $identity;

    public function initController(
        RequestInterface $request,
        ResponseInterface $response,
        LoggerInterface $logger,
    ): void {
        parent::initController($request, $response, $logger);
        $polls = module_service('sidebox_poll', 'polls');
        if (!$polls instanceof PollRepository) {
            throw new RuntimeException('Poll repository service is invalid.');
        }
        $this->polls = $polls;
        $this->identity = service('identity');
    }

    public function state(): ResponseInterface
    {
        $placementProblem = $this->placementProblem();
        if ($placementProblem !== null) {
            return $placementProblem;
        }

        try {
            return $this->json(200, ['status' => 'success'] + $this->stateData());
        } catch (Throwable $exception) {
            log_message('error', 'Poll state could not be loaded: {type}', [
                'type' => $exception::class,
            ]);

            return $this->error(503, 'unavailable');
        }
    }

    public function vote(): ResponseInterface
    {
        $placementProblem = $this->placementProblem();
        if ($placementProblem !== null) {
            return $placementProblem;
        }

        $input = [
            'question' => (string) $this->request->getPost('question'),
            'answer' => (string) $this->request->getPost('answer'),
        ];
        if (!$this->validateData($input, [
            'question' => 'required|max_length[10]|is_natural_no_zero',
            'answer' => 'required|max_length[10]|is_natural_no_zero',
        ])) {
            return $this->error(422, 'invalidVote');
        }

        $questionId = $this->positiveId($input['question']);
        $answerId = $this->positiveId($input['answer']);
        if ($questionId === null || $answerId === null) {
            return $this->error(422, 'invalidVote');
        }

        $principal = $this->identity->current();
        if ($principal === null) {
            return $this->error(401, 'loginToVote');
        }

        $result = $this->polls->vote(
            $questionId,
            $answerId,
            $principal->accountId,
        );
        if ($result === PollVoteResult::Invalid) {
            return $this->error(422, 'invalidVote');
        }
        if ($result === PollVoteResult::Unavailable) {
            return $this->error(503, 'voteFailed');
        }

        try {
            $state = $this->stateData();
        } catch (Throwable $exception) {
            log_message('error', 'Poll state refresh failed after voting: {type}', [
                'type' => $exception::class,
            ]);

            return $this->error(503, 'unavailable');
        }

        $statusCode = $result === PollVoteResult::Success ? 200 : 409;
        $messageKey = $result === PollVoteResult::Success
            ? 'voteSaved'
            : 'alreadyVoted';

        return $this->json($statusCode, [
            'status' => $result->value,
            'message' => (string) lang('SideboxPoll.' . $messageKey),
        ] + $state);
    }

    /** @return array<string, mixed> */
    private function stateData(): array
    {
        $polls = $this->polls->active($this->request->getLocale());
        $principal = $this->identity->current();
        $questionIds = array_map(
            static fn (array $poll): int => (int) $poll['questionId'],
            $polls,
        );
        $votes = $principal !== null
            ? $this->polls->votesFor(
                $questionIds,
                $principal->accountId,
            )
            : [];
        $hasVotePermission = $principal !== null
            && service('authorization')->isGranted(
                new Permission('sidebox_poll', 'vote'),
            );
        $responsePolls = [];
        foreach ($polls as $poll) {
            $questionId = (int) $poll['questionId'];
            $votedAnswer = $votes[$questionId] ?? null;
            $responsePolls[] = [
                'questionId' => $questionId,
                'question' => $poll['question'],
                'answers' => $poll['answers'],
                'total' => $poll['total'],
                'canVote' => $hasVotePermission && $votedAnswer === null,
                'votedAnswer' => $votedAnswer,
            ];
        }

        return [
            'polls' => $responsePolls,
            'authenticated' => $principal !== null,
        ];
    }

    private function error(int $statusCode, string $key): ResponseInterface
    {
        return $this->json($statusCode, [
            'status' => 'error',
            'message' => (string) lang('SideboxPoll.' . $key),
        ]);
    }

    /** @param array<string, mixed> $payload */
    private function json(int $statusCode, array $payload): ResponseInterface
    {
        return $this->response
            ->setStatusCode($statusCode)
            ->setHeader('Cache-Control', 'private, no-store, max-age=0')
            ->setHeader('X-Content-Type-Options', 'nosniff')
            ->setJSON($payload + [
                'csrfName' => csrf_token(),
                'csrfHash' => csrf_hash(),
            ]);
    }

    private function positiveId(string $value): ?int
    {
        if ($value === '' || strlen($value) > 10 || !ctype_digit($value)) {
            return null;
        }
        $value = (int) $value;

        return $value > 0 && $value <= 2_147_483_647 ? $value : null;
    }

    private function placementProblem(): ?ResponseInterface
    {
        $input = ['placement' => (string) $this->request->getGet('placement')];
        if (!$this->validateData($input, [
            'placement' => 'required|is_natural_no_zero|less_than_equal_to[2147483647]',
        ])) {
            return $this->error(400, 'unavailable');
        }
        $sideboxes = service('sideboxRenderer');
        if (
            !$sideboxes instanceof SideboxRenderer
            || !$sideboxes->canViewPlacement(
                (int) $input['placement'],
                'poll',
                $this->request->getLocale(),
            )
        ) {
            return $this->error(404, 'unavailable');
        }

        return null;
    }
}
