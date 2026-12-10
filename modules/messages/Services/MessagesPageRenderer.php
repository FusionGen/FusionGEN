<?php

declare(strict_types=1);

namespace Modules\Messages\Services;

use FusionGen\Authorization\AuthorizationService;
use FusionGen\Authorization\Permission;
use FusionGen\Identity\Principal;
use Modules\Messages\Domain\Mailbox;
use Modules\Messages\Infrastructure\MessagesConfiguration;
use Modules\Ucp\Services\UcpPageRenderer;

/** Maps message data to escaped Smarty view models inside the shared UCP shell. */
final class MessagesPageRenderer
{
    public function __construct(
        private readonly UcpPageRenderer $pages,
        private readonly AuthorizationService $authorization,
        private readonly MessagesConfiguration $configuration,
    ) {
    }

    /**
     * @param list<array<string, mixed>> $records
     * @param array{inbox: int, sent: int} $counts
     */
    public function mailbox(
        Principal $principal,
        Mailbox $mailbox,
        array $records,
        int $page,
        int $lastPage,
        array $counts,
        string $locale,
        string $notice,
    ): string {
        $messages = array_map(
            fn (array $message): array => $this->presentMailboxMessage(
                $principal,
                $message,
                $mailbox,
            ),
            $records,
        );

        return $this->pages->renderModule(
            dirname(__DIR__) . DIRECTORY_SEPARATOR . 'Views',
            'index.tpl',
            $this->text($mailbox === Mailbox::Inbox ? 'inbox' : 'sent'),
            'messages',
            $locale,
            [
                'messages' => $messages,
                'hasMessages' => $messages !== [],
                'mailbox' => $mailbox->value,
                'isInbox' => $mailbox === Mailbox::Inbox,
                'inboxCount' => $counts['inbox'],
                'sentCount' => $counts['sent'],
                'canCompose' => $this->can('compose'),
                'canDelete' => $this->can('delete'),
                'inboxUrl' => $this->mailboxUrl(Mailbox::Inbox),
                'sentUrl' => $this->mailboxUrl(Mailbox::Sent),
                'composeUrl' => site_url('messages/create'),
                'clearUrl' => site_url('messages/clear'),
                'pagination' => $this->pagination($mailbox, $page, $lastPage),
                'hasPagination' => $lastPage > 1,
                'previousUrl' => $page > 1 ? $this->pageUrl($mailbox, $page - 1) : '',
                'nextUrl' => $page < $lastPage ? $this->pageUrl($mailbox, $page + 1) : '',
                'notice' => $notice,
                'csrfName' => csrf_token(),
                'csrfHash' => csrf_hash(),
                'text' => $this->texts(),
            ],
            ['css/messages.css'],
            'js/messages.js',
        );
    }

    /**
     * @param array{recipient: string, title: string, message: string} $form
     * @param array<string, string> $errors
     */
    public function compose(array $form, array $errors, string $locale): string
    {
        return $this->pages->renderModule(
            dirname(__DIR__) . DIRECTORY_SEPARATOR . 'Views',
            'compose.tpl',
            $this->text('compose'),
            'messages',
            $locale,
            [
                'form' => $form,
                'errors' => $errors,
                'hasErrors' => $errors !== [],
                'sendUrl' => site_url('messages'),
                'recipientsUrl' => site_url('messages/recipients'),
                'backUrl' => $this->mailboxUrl(Mailbox::Inbox),
                'csrfName' => csrf_token(),
                'csrfHash' => csrf_hash(),
                'titleMaxLength' => $this->configuration->titleMaxLength,
                'messageMaxLength' => $this->configuration->messageMaxLength,
                'text' => $this->texts(),
            ],
            ['css/messages.css'],
            'js/messages.js',
        );
    }

    /**
     * @param array<string, mixed> $conversation
     * @param array<string, string> $errors
     */
    public function conversation(
        Principal $principal,
        array $conversation,
        int $anchorId,
        string $locale,
        string $notice,
        array $errors = [],
        string $reply = '',
    ): string {
        $messages = array_map(
            fn (array $message): array => $this->presentConversationMessage(
                $principal,
                $message,
            ),
            $conversation['messages'],
        );

        return $this->pages->renderModule(
            dirname(__DIR__) . DIRECTORY_SEPARATOR . 'Views',
            'read.tpl',
            (string) $conversation['anchor']['title'],
            'messages',
            $locale,
            [
                'correspondent' => (string) $conversation['correspondent']['nickname'],
                'messages' => $messages,
                'conversationCount' => (string) lang(
                    'Messages.conversationCount',
                    [count($messages)],
                ),
                'reply' => $reply,
                'errors' => $errors,
                'hasErrors' => $errors !== [],
                'canReply' => $this->can('reply'),
                'canDelete' => $this->can('delete'),
                'replyUrl' => site_url('messages/read/' . $anchorId . '/reply'),
                'backUrl' => $this->mailboxUrl(Mailbox::Inbox),
                'csrfName' => csrf_token(),
                'csrfHash' => csrf_hash(),
                'messageMaxLength' => $this->configuration->messageMaxLength,
                'notice' => $notice,
                'text' => $this->texts(),
            ],
            ['css/messages.css'],
            'js/messages.js',
        );
    }

    /** @param array<string, mixed> $message */
    private function presentMailboxMessage(
        Principal $principal,
        array $message,
        Mailbox $mailbox,
    ): array {
        return [
            'id' => (int) $message['id'],
            'title' => (string) $message['title'],
            'correspondent' => (string) $message['correspondentNickname'],
            'profileUrl' => site_url('profile/' . ($mailbox === Mailbox::Inbox
                ? (int) $message['sender_id']
                : (int) $message['user_id'])),
            'createdAt' => gmdate('Y-m-d H:i', (int) $message['time']),
            'createdAtIso' => gmdate('c', (int) $message['time']),
            'unread' => $mailbox === Mailbox::Inbox && (int) $message['read'] === 0,
            'readUrl' => site_url('messages/read/' . (int) $message['id']),
            'deleteUrl' => site_url('messages/' . (int) $message['id'] . '/delete'),
            'box' => $mailbox->value,
            'own' => (int) $message['sender_id'] === $principal->accountId,
        ];
    }

    /** @param array<string, mixed> $message */
    private function presentConversationMessage(Principal $principal, array $message): array
    {
        $own = (int) $message['sender_id'] === $principal->accountId;

        return [
            'id' => (int) $message['id'],
            'title' => (string) $message['title'],
            'message' => (string) $message['message'],
            'author' => (string) $message['senderNickname'],
            'authorUrl' => site_url('profile/' . (int) $message['sender_id']),
            'avatarUrl' => $this->pages->avatarUrl(
                (string) ($message['senderAvatarName'] ?? ''),
            ),
            'createdAt' => gmdate('Y-m-d H:i', (int) $message['time']),
            'createdAtIso' => gmdate('c', (int) $message['time']),
            'own' => $own,
            'box' => $own ? Mailbox::Sent->value : Mailbox::Inbox->value,
            'deleteUrl' => site_url('messages/' . (int) $message['id'] . '/delete'),
        ];
    }

    /** @return list<array{page: int, url: string, current: bool}> */
    private function pagination(Mailbox $mailbox, int $page, int $lastPage): array
    {
        $start = max(1, $page - 2);
        $end = min($lastPage, $page + 2);
        if ($end - $start < 4) {
            $start = max(1, $end - 4);
            $end = min($lastPage, $start + 4);
        }

        $links = [];
        for ($number = $start; $number <= $end; $number++) {
            $links[] = [
                'page' => $number,
                'url' => $this->pageUrl($mailbox, $number),
                'current' => $number === $page,
            ];
        }

        return $links;
    }

    private function pageUrl(Mailbox $mailbox, int $page): string
    {
        $url = $this->mailboxUrl($mailbox);

        return $page <= 1 ? $url : $url . '?page=' . $page;
    }

    private function mailboxUrl(Mailbox $mailbox): string
    {
        return site_url('messages/' . $mailbox->value);
    }

    private function can(string $permission): bool
    {
        return $this->authorization->isGranted(new Permission('messages', $permission));
    }

    private function text(string $key): string
    {
        return (string) lang('Messages.' . $key);
    }

    /** @return array<string, string> */
    private function texts(): array
    {
        $keys = [
            'title',
            'inbox',
            'sent',
            'compose',
            'recipient',
            'subject',
            'message',
            'send',
            'reply',
            'backToInbox',
            'from',
            'to',
            'date',
            'actions',
            'open',
            'delete',
            'clearMailbox',
            'confirmDelete',
            'confirmClear',
            'noInboxMessages',
            'noSentMessages',
            'previous',
            'next',
            'recipientSearchHint',
            'recipientSearchFailed',
            'recipientSuggestions',
            'noRecipientSuggestions',
        ];

        return array_combine(
            $keys,
            array_map(fn (string $key): string => $this->text($key), $keys),
        );
    }
}
