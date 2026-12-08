<?php

declare(strict_types=1);

namespace Modules\Gm\Controllers;

use CodeIgniter\Controller;
use CodeIgniter\Events\Events;
use CodeIgniter\Exceptions\PageNotFoundException;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use FusionGen\Authorization\Permission;
use FusionGen\Identity\IdentityService;
use FusionGen\Realms\RealmConsoleClient;
use FusionGen\Realms\RealmDescriptor;
use FusionGen\Realms\RealmRegistry;
use FusionGen\Wow\WowCatalog;
use Modules\Admin\Services\AdminPageRenderer;
use Modules\Gm\Infrastructure\GmLogRepository;
use Modules\Gm\Infrastructure\TicketRepository;
use Psr\Log\LoggerInterface;
use RuntimeException;
use Throwable;

final class TicketController extends Controller
{
    private RealmConsoleClient $console;
    private IdentityService $identity;
    private GmLogRepository $logs;
    private RealmRegistry $realms;
    private AdminPageRenderer $renderer;
    private TicketRepository $tickets;
    private WowCatalog $wow;

    public function initController(
        RequestInterface $request,
        ResponseInterface $response,
        LoggerInterface $logger,
    ): void {
        parent::initController($request, $response, $logger);
        $this->tickets = module_service('gm', 'tickets');
        $this->logs = module_service('gm', 'logs');
        $this->realms = service('realmRegistry');
        $this->console = service('realmConsoleClient');
        $this->identity = service('identity');
        $this->wow = service('wowCatalog');
        $this->renderer = module_service('admin', 'pageRenderer');
    }

    public function index(): string
    {
        $settings = $this->settings();
        $ticketListLimit = max(10, min((int) ($settings['ticket_list_limit'] ?? 500), 5000));
        $groups = [];
        foreach ($this->realms->all() as $realm) {
            $supported = $this->tickets->supported($realm);
            $rows = [];
            $error = '';
            if ($supported) {
                try {
                    $rows = $this->decorateTickets($realm, $this->tickets->open($realm, $ticketListLimit));
                } catch (Throwable $exception) {
                    log_message('warning', 'Moderator tickets could not read realm {realm}: {message}', [
                        'realm' => $realm->id,
                        'message' => $exception->getMessage(),
                    ]);
                    $error = (string) lang('Gm.realmUnavailable');
                }
            }
            $groups[] = [
                'realm' => $this->realmView($realm),
                'supported' => $supported,
                'tickets' => $rows,
                'hasTickets' => $rows !== [],
                'error' => $error,
                'canKick' => $this->canManage() && $this->console->isConfigured($realm),
                'kickUrl' => site_url('gm/tickets/' . $realm->id . '/kick'),
            ];
        }

        return $this->renderer->render(dirname(__DIR__) . DIRECTORY_SEPARATOR . 'Views', 'tickets.tpl', [
            'groups' => $groups,
            'csrfName' => csrf_token(),
            'csrfHash' => csrf_hash(),
            'text' => $this->text(),
        ], title: (string) lang('Gm.tickets'), locale: $this->request->getLocale());
    }

    public function view(int $realmId, int $ticketId): string
    {
        $realm = $this->realm($realmId);
        $ticket = $this->ticket($realm, $ticketId);
        $character = $this->tickets->character($realm, (int) $ticket['guid']);
        if ($character === null) {
            throw PageNotFoundException::forPageNotFound((string) lang('Gm.characterMissing'));
        }
        $ticket['name'] = (string) ($character['name'] ?? ($ticket['name'] ?? ''));
        $ticket['displayTime'] = gmdate('Y-m-d H:i:s', (int) $ticket['createTime']) . ' UTC';

        return $this->renderer->render(dirname(__DIR__) . DIRECTORY_SEPARATOR . 'Views', 'ticket_view.tpl', [
            'realm' => $this->realmView($realm),
            'ticket' => $ticket,
            'character' => $character + [
                'raceName' => $this->wow->race((int) ($character['race'] ?? 0)),
                'className' => $this->wow->characterClass((int) ($character['class'] ?? 0)),
                'classId' => (int) ($character['class'] ?? 0),
            ],
            'characterUrl' => site_url('character/' . $realm->id . '/' . (int) $ticket['guid']),
            'profileUrl' => site_url('profile/' . (int) ($character['account'] ?? 0)),
            'answerUrl' => site_url('gm/tickets/' . $realm->id . '/' . $ticketId . '/answer'),
            'closeUrl' => site_url('gm/tickets/' . $realm->id . '/' . $ticketId . '/close'),
            'unstuckUrl' => site_url('gm/tickets/' . $realm->id . '/' . $ticketId . '/unstuck'),
            'ticketsUrl' => site_url('gm/tickets'),
            'canManage' => $this->canManage(),
            'canAnswer' => $this->canManage() && $this->console->isConfigured($realm),
            'csrfName' => csrf_token(),
            'csrfHash' => csrf_hash(),
            'text' => $this->text(),
        ], title: (string) lang('Gm.ticketNumber', [$ticketId]), locale: $this->request->getLocale());
    }

    public function answer(int $realmId, int $ticketId): ResponseInterface
    {
        $input = ['message' => trim((string) $this->request->getPost('message'))];
        if (!$this->validateData($input, ['message' => 'required|max_length[7800]'])) {
            return $this->invalid('invalidMessage');
        }
        try {
            $realm = $this->realm($realmId);
            $ticket = $this->ticket($realm, $ticketId);
            $character = $this->tickets->character($realm, (int) $ticket['guid']);
            if ($character === null) {
                return $this->invalid('characterMissing');
            }
            $settings = $this->settings();
            $message = preg_replace('/\s+/u', ' ', $input['message']);
            if (!is_string($message)) {
                return $this->invalid('invalidMessage');
            }
            $this->console->sendMail($realm, (string) $character['name'], $settings['answer_title'], $message);
            Events::trigger('gm.ticketAnswered', $realm->id, $ticketId, $ticket, $message);
            $this->log(
                (string) lang('Gm.logTicketAnswered', [$ticketId]),
                (int) $ticket['guid'],
                false,
                $realm->id,
            );

            return $this->success('mailSent');
        } catch (Throwable $exception) {
            return $this->failure($exception);
        }
    }

    public function close(int $realmId, int $ticketId): ResponseInterface
    {
        $input = ['confirm' => $this->request->getPost('confirm')];
        if (!$this->validateData($input, ['confirm' => 'required|in_list[close]'])) {
            return $this->invalid('confirmationRequired');
        }
        try {
            $realm = $this->realm($realmId);
            $ticket = $this->ticket($realm, $ticketId);
            $this->tickets->close($realm, $ticketId, (int) $ticket['guid']);
            Events::trigger('gm.ticketClosed', $realm->id, $ticketId, $ticket);
            $this->log((string) lang('Gm.logTicketClosed', [$ticketId]), (int) $ticket['guid'], false, $realm->id);

            return $this->success('ticketClosed');
        } catch (Throwable $exception) {
            return $this->failure($exception);
        }
    }

    public function unstuck(int $realmId, int $ticketId): ResponseInterface
    {
        try {
            $realm = $this->realm($realmId);
            $ticket = $this->ticket($realm, $ticketId);
            $character = $this->tickets->character($realm, (int) $ticket['guid']);
            if ($character === null) {
                return $this->invalid('characterMissing');
            }
            if ((int) ($character['online'] ?? 0) !== 0) {
                return $this->invalid('mustBeOffline');
            }
            $location = $this->location();
            $this->tickets->teleport($realm, $ticketId, (int) $ticket['guid'], $location);
            Events::trigger('gm.characterUnstuck', $realm->id, (int) $ticket['guid'], $location);
            $this->log((string) lang('Gm.logCharacterUnstuck'), (int) $ticket['guid'], false, $realm->id);

            return $this->success('teleported');
        } catch (Throwable $exception) {
            return $this->failure($exception);
        }
    }

    public function kick(int $realmId): ResponseInterface
    {
        $input = ['character' => trim((string) $this->request->getPost('character'))];
        $rules = ['character' => 'required|max_length[24]|regex_match[/^[\p{L}\'-]{2,24}$/u]'];
        if (!$this->validateData($input, $rules)) {
            return $this->invalid('invalidCharacter');
        }
        try {
            $realm = $this->realm($realmId);
            $settings = $this->settings();
            if (
                preg_match('/^\.[a-z]{2,}(?: [a-z]+)*$/D', $settings['kick_command']) !== 1
                || strlen($settings['kick_command']) > 60
            ) {
                throw new RuntimeException('The configured kick command is invalid.');
            }
            $character = $this->tickets->characterByName($realm, $input['character']);
            if ($character === null) {
                return $this->invalid('invalidCharacter');
            }
            $this->console->sendCommand($realm, $settings['kick_command'] . ' ' . $character['name']);
            Events::trigger('gm.characterKicked', $realm->id, $character);
            $this->log((string) lang('Gm.logCharacterKicked'), (int) $character['guid'], false, $realm->id);

            return $this->success('characterKicked');
        } catch (Throwable $exception) {
            return $this->failure($exception);
        }
    }

    /** @param list<array<string, mixed>> $tickets @return list<array<string, mixed>> */
    private function decorateTickets(RealmDescriptor $realm, array $tickets): array
    {
        $guids = array_map(
            static fn (array $ticket): int => (int) $ticket['guid'],
            $tickets,
        );
        $names = $this->tickets->characterNames($realm, $guids);

        return array_map(static function (array $ticket) use ($realm, $names): array {
            $message = trim((string) ($ticket['message'] ?? ''));

            return $ticket + [
                'name' => (string) ($ticket['name'] ?? ($names[(int) $ticket['guid']] ?? '')),
                'displayTime' => gmdate('Y-m-d H:i:s', (int) $ticket['createTime']) . ' UTC',
                'messageShort' => mb_strimwidth($message, 0, 100, '…'),
                'viewUrl' => site_url('gm/tickets/' . $realm->id . '/' . (int) $ticket['ticketId']),
            ];
        }, $tickets);
    }

    private function realm(int $realmId): RealmDescriptor
    {
        $realm = $this->realms->find($realmId);
        if ($realm === null) {
            throw PageNotFoundException::forPageNotFound();
        }

        return $realm;
    }

    /** @return array{id: int, name: string, emulator: string, expansion: int} */
    private function realmView(RealmDescriptor $realm): array
    {
        return [
            'id' => $realm->id,
            'name' => $realm->name,
            'emulator' => $realm->emulator,
            'expansion' => $realm->expansion,
        ];
    }

    /** @return array<string, mixed> */
    private function ticket(RealmDescriptor $realm, int $ticketId): array
    {
        $ticket = $ticketId > 0 ? $this->tickets->find($realm, $ticketId) : null;
        if ($ticket === null) {
            throw PageNotFoundException::forPageNotFound((string) lang('Gm.ticketMissing'));
        }

        return $ticket;
    }

    /** @return array<string, mixed> */
    private function settings(): array
    {
        $settings = require dirname(__DIR__)
            . DIRECTORY_SEPARATOR . 'Config'
            . DIRECTORY_SEPARATOR . 'Settings.php';
        if (!is_array($settings)) {
            throw new RuntimeException('The moderation configuration is invalid.');
        }

        return $settings;
    }

    /** @return array{x: float, y: float, z: float, orientation: float, map: int} */
    private function location(): array
    {
        $settings = $this->settings();
        $coordinateKeys = [
            'unstuck_position_x',
            'unstuck_position_y',
            'unstuck_position_z',
            'unstuck_orientation',
        ];
        foreach ($coordinateKeys as $key) {
            if (
                !is_numeric($settings[$key] ?? null)
                || !is_finite((float) $settings[$key])
            ) {
                throw new RuntimeException('The configured unstuck location is invalid.');
            }
        }
        $map = filter_var(
            $settings['unstuck_map'] ?? null,
            FILTER_VALIDATE_INT,
            ['options' => ['min_range' => 0, 'max_range' => 100000]],
        );
        if ($map === false) {
            throw new RuntimeException('The configured unstuck map is invalid.');
        }

        return [
            'x' => (float) $settings['unstuck_position_x'],
            'y' => (float) $settings['unstuck_position_y'],
            'z' => (float) $settings['unstuck_position_z'],
            'orientation' => (float) $settings['unstuck_orientation'],
            'map' => $map,
        ];
    }

    private function canManage(): bool
    {
        return service('authorization')->isGranted(new Permission('gm', 'manage_tickets'));
    }

    private function log(string $action, int|string $affected, bool $account, int $realmId): void
    {
        $principal = $this->identity->current();
        if ($principal === null) {
            return;
        }
        $this->logs->record(
            $action,
            $affected,
            $account,
            $realmId,
            $principal->accountId,
            $this->request->getIPAddress(),
        );
    }

    private function success(string $key): ResponseInterface
    {
        return $this->response->setJSON([
            'ok' => true,
            'message' => (string) lang('Gm.' . $key),
            'csrf' => csrf_hash(),
        ]);
    }

    private function invalid(string $key): ResponseInterface
    {
        return $this->response->setStatusCode(422)->setJSON([
            'ok' => false,
            'message' => (string) lang('Gm.' . $key),
            'csrf' => csrf_hash(),
        ]);
    }

    private function failure(Throwable $exception): ResponseInterface
    {
        log_message('error', 'Moderation ticket action failed: {message}', [
            'message' => $exception->getMessage(),
        ]);

        return $this->response->setStatusCode(503)->setJSON([
            'ok' => false,
            'message' => (string) lang('Gm.actionFailed'),
            'csrf' => csrf_hash(),
        ]);
    }

    /** @return array<string, string> */
    private function text(): array
    {
        $keys = [
            'tickets', 'realm', 'ticket', 'from', 'time', 'message', 'action', 'view', 'noTickets',
            'ticketsUnsupported', 'realmUnavailable', 'kick', 'characterName', 'account', 'name', 'level',
            'status', 'online', 'offline', 'answer', 'close', 'unstuck', 'send', 'confirmClose',
            'actionFailed',
        ];

        return array_combine(
            $keys,
            array_map(static fn (string $key): string => (string) lang('Gm.' . $key), $keys),
        );
    }
}
