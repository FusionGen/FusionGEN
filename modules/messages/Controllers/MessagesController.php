<?php

declare(strict_types=1);

namespace Modules\Messages\Controllers;

use CodeIgniter\Controller;
use CodeIgniter\Exceptions\PageNotFoundException;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use FusionGen\Identity\IdentityService;
use FusionGen\Identity\Principal;
use Modules\Messages\Domain\Mailbox;
use Modules\Messages\Domain\MessageRateLimitException;
use Modules\Messages\Infrastructure\MessagesConfiguration;
use Modules\Messages\Infrastructure\PrivateMessageRepository;
use Modules\Messages\Services\MessagesPageRenderer;
use Psr\Log\LoggerInterface;
use Throwable;

final class MessagesController extends Controller
{
    private IdentityService $identity;
    private PrivateMessageRepository $messages;
    private MessagesConfiguration $configuration;
    private MessagesPageRenderer $renderer;

    public function initController(
        RequestInterface $request,
        ResponseInterface $response,
        LoggerInterface $logger,
    ): void {
        parent::initController($request, $response, $logger);
        $this->identity = service('identity');
        $this->messages = module_service('messages', 'messages');
        $this->configuration = module_service('messages', 'configuration');
        $this->renderer = module_service('messages', 'renderer');
        $this->response
            ->setHeader('Cache-Control', 'private, no-store, max-age=0')
            ->setHeader('Pragma', 'no-cache');
    }

    public function index(): ResponseInterface|string
    {
        $box = (string) ($this->request->getGet('box') ?: Mailbox::Inbox->value);
        $mailbox = Mailbox::tryFrom($box);
        if ($mailbox === null) {
            throw PageNotFoundException::forPageNotFound();
        }

        return $this->mailbox($mailbox);
    }

    public function inbox(): ResponseInterface|string
    {
        return $this->mailbox(Mailbox::Inbox);
    }

    public function sent(): ResponseInterface|string
    {
        return $this->mailbox(Mailbox::Sent);
    }

    public function compose(string $recipient = ''): ResponseInterface|string
    {
        $principal = $this->principal();
        if ($principal instanceof ResponseInterface) {
            return $principal;
        }

        $recipient = trim(rawurldecode($recipient));
        if ($recipient === '') {
            $recipient = trim((string) $this->request->getGet('recipient'));
        }
        if (mb_strlen($recipient) > 32) {
            $recipient = '';
        }

        return $this->renderer->compose(
            [
                'recipient' => $recipient,
                'title' => '',
                'message' => '',
            ],
            [],
            $this->request->getLocale(),
        );
    }

    public function send(): ResponseInterface
    {
        $principal = $this->principal();
        if ($principal instanceof ResponseInterface) {
            return $principal;
        }

        $input = $this->messageInput();
        $errors = $this->validateMessage($input);
        $recipient = $errors === []
            ? $this->messages->recipient($principal->accountId, $input['recipient'])
            : null;
        if ($errors === [] && $recipient === null) {
            $errors['recipient'] = $this->text('recipientInvalid');
        }
        if ($errors !== []) {
            return $this->invalidCompose($input, $errors);
        }

        try {
            $id = $this->messages->send(
                $principal->accountId,
                (int) $recipient['id'],
                $input['title'],
                $input['message'],
                $this->configuration->minimumSendIntervalSeconds,
            );
        } catch (MessageRateLimitException) {
            return $this->invalidCompose($input, [
                'message' => $this->text('sendTooFast'),
            ]);
        } catch (Throwable $exception) {
            log_message('error', 'Private message could not be sent: {message}', [
                'message' => $exception->getMessage(),
            ]);

            return $this->invalidCompose($input, [
                'message' => $this->text('sendFailed'),
            ]);
        }

        service('session')->setFlashdata('messages.notice', $this->text('messageSent'));

        return $this->response->redirect(site_url('messages/read/' . $id));
    }

    public function recipients(): ResponseInterface
    {
        $principal = $this->principal();
        if ($principal instanceof ResponseInterface) {
            return $principal;
        }

        $input = ['query' => trim((string) $this->request->getGet('query'))];
        if (!$this->validateData($input, [
            'query' => 'required|min_length[2]|max_length[32]',
        ])) {
            return $this->response
                ->setStatusCode(422)
                ->setHeader('Cache-Control', 'no-store, private')
                ->setJSON(['recipients' => []]);
        }

        $recipients = array_map(
            static fn (array $account): array => [
                'id' => (int) $account['id'],
                'nickname' => (string) $account['nickname'],
            ],
            $this->messages->recipientSuggestions(
                $principal->accountId,
                $input['query'],
                $this->configuration->recipientSuggestionLimit,
            ),
        );

        return $this->response
            ->setHeader('Cache-Control', 'no-store, private')
            ->setJSON(['recipients' => $recipients]);
    }

    public function read(int $id): ResponseInterface|string
    {
        $principal = $this->principal();
        if ($principal instanceof ResponseInterface) {
            return $principal;
        }
        if ($id <= 0) {
            throw PageNotFoundException::forPageNotFound();
        }

        $conversation = $this->messages->conversation(
            $principal->accountId,
            $id,
            $this->configuration->conversationLimit,
        );
        if ($conversation === null) {
            throw PageNotFoundException::forPageNotFound();
        }

        return $this->renderer->conversation(
            $principal,
            $conversation,
            $id,
            $this->request->getLocale(),
            (string) service('session')->getFlashdata('messages.notice'),
        );
    }

    public function reply(int $id): ResponseInterface
    {
        $principal = $this->principal();
        if ($principal instanceof ResponseInterface) {
            return $principal;
        }
        $conversation = $id > 0
            ? $this->messages->conversation(
                $principal->accountId,
                $id,
                $this->configuration->conversationLimit,
            )
            : null;
        if ($conversation === null) {
            throw PageNotFoundException::forPageNotFound();
        }

        $input = ['message' => trim((string) $this->request->getPost('message'))];
        if (!$this->validateData($input, [
            'message' => 'required|max_length[' . $this->configuration->messageMaxLength . ']',
        ])) {
            return $this->invalidConversation(
                $principal,
                $conversation,
                $id,
                $this->validator->getErrors(),
                $input['message'],
            );
        }

        $title = $this->replyTitle((string) $conversation['anchor']['title']);
        try {
            $messageId = $this->messages->send(
                $principal->accountId,
                (int) $conversation['correspondent']['id'],
                $title,
                $input['message'],
                $this->configuration->minimumSendIntervalSeconds,
            );
        } catch (MessageRateLimitException) {
            return $this->invalidConversation(
                $principal,
                $conversation,
                $id,
                ['message' => $this->text('sendTooFast')],
                $input['message'],
            );
        } catch (Throwable $exception) {
            log_message('error', 'Private-message reply could not be sent: {message}', [
                'message' => $exception->getMessage(),
            ]);

            return $this->invalidConversation(
                $principal,
                $conversation,
                $id,
                ['message' => $this->text('sendFailed')],
                $input['message'],
            );
        }

        service('session')->setFlashdata('messages.notice', $this->text('replySent'));

        return $this->response->redirect(site_url('messages/read/' . $messageId));
    }

    public function delete(int $id): ResponseInterface
    {
        $principal = $this->principal();
        if ($principal instanceof ResponseInterface) {
            return $principal;
        }

        $input = [
            'box' => (string) $this->request->getPost('box'),
            'confirm' => (string) $this->request->getPost('confirm'),
        ];
        if (!$this->validateData($input, [
            'box' => 'required|in_list[inbox,sent]',
            'confirm' => 'required|in_list[delete]',
        ]) || $id <= 0) {
            throw PageNotFoundException::forPageNotFound();
        }

        $mailbox = Mailbox::from($input['box']);
        if (!$this->messages->delete($principal->accountId, $id, $mailbox)) {
            throw PageNotFoundException::forPageNotFound();
        }

        service('session')->setFlashdata('messages.notice', $this->text('messageDeleted'));

        return $this->response->redirect($this->mailboxUrl($mailbox));
    }

    public function clear(): ResponseInterface
    {
        $principal = $this->principal();
        if ($principal instanceof ResponseInterface) {
            return $principal;
        }

        $input = [
            'box' => (string) $this->request->getPost('box'),
            'confirm' => (string) $this->request->getPost('confirm'),
        ];
        if (!$this->validateData($input, [
            'box' => 'required|in_list[inbox,sent]',
            'confirm' => 'required|in_list[clear]',
        ])) {
            throw PageNotFoundException::forPageNotFound();
        }

        $mailbox = Mailbox::from($input['box']);
        $this->messages->clear($principal->accountId, $mailbox);
        service('session')->setFlashdata('messages.notice', $this->text('mailboxCleared'));

        return $this->response->redirect($this->mailboxUrl($mailbox));
    }

    private function mailbox(Mailbox $mailbox): ResponseInterface|string
    {
        $principal = $this->principal();
        if ($principal instanceof ResponseInterface) {
            return $principal;
        }

        $input = ['page' => (string) ($this->request->getGet('page') ?: '1')];
        if (!$this->validateData($input, [
            'page' => 'required|is_natural_no_zero|max_length[8]',
        ])) {
            throw PageNotFoundException::forPageNotFound();
        }

        $perPage = $this->configuration->messagesPerPage;
        $counts = $this->messages->counts($principal->accountId);
        $total = $counts[$mailbox->value];
        $lastPage = max(1, (int) ceil($total / $perPage));
        $page = min((int) $input['page'], $lastPage);

        return $this->renderer->mailbox(
            $principal,
            $mailbox,
            $this->messages->page(
                $principal->accountId,
                $mailbox,
                $perPage,
                ($page - 1) * $perPage,
            ),
            $page,
            $lastPage,
            $counts,
            $this->request->getLocale(),
            (string) service('session')->getFlashdata('messages.notice'),
        );
    }

    /** @return array{recipient: string, title: string, message: string} */
    private function messageInput(): array
    {
        return [
            'recipient' => trim((string) $this->request->getPost('recipient')),
            'title' => trim((string) $this->request->getPost('title')),
            'message' => trim((string) $this->request->getPost('message')),
        ];
    }

    /**
     * @param array{recipient: string, title: string, message: string} $input
     * @return array<string, string>
     */
    private function validateMessage(array $input): array
    {
        if (!$this->validateData($input, [
            'recipient' => 'required|max_length[32]',
            'title' => 'required|max_length[' . $this->configuration->titleMaxLength . ']',
            'message' => 'required|max_length[' . $this->configuration->messageMaxLength . ']',
        ])) {
            return $this->validator->getErrors();
        }

        return [];
    }

    /**
     * @param array{recipient: string, title: string, message: string} $input
     * @param array<string, string> $errors
     */
    private function invalidCompose(array $input, array $errors): ResponseInterface
    {
        return $this->response
            ->setStatusCode(422)
            ->setBody($this->renderer->compose(
                $input,
                $errors,
                $this->request->getLocale(),
            ));
    }

    /**
     * @param array<string, mixed> $conversation
     * @param array<string, string> $errors
     */
    private function invalidConversation(
        Principal $principal,
        array $conversation,
        int $id,
        array $errors,
        string $reply,
    ): ResponseInterface {
        return $this->response
            ->setStatusCode(422)
            ->setBody($this->renderer->conversation(
                $principal,
                $conversation,
                $id,
                $this->request->getLocale(),
                '',
                $errors,
                $reply,
            ));
    }

    private function mailboxUrl(Mailbox $mailbox): string
    {
        return site_url('messages/' . $mailbox->value);
    }

    private function replyTitle(string $title): string
    {
        if (preg_match('/^re\s*:/iu', $title) !== 1) {
            $title = 'Re: ' . $title;
        }

        return mb_substr($title, 0, $this->configuration->titleMaxLength);
    }

    private function principal(): Principal|ResponseInterface
    {
        return $this->identity->current()
            ?? $this->response->redirect(site_url('login'));
    }

    private function text(string $key): string
    {
        return (string) lang('Messages.' . $key);
    }
}
