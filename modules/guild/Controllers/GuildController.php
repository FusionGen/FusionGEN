<?php

namespace Modules\Guild\Controllers;

use CodeIgniter\Controller;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use FusionGen\Realms\RealmRegistry;
use FusionGen\Rendering\SmartyRenderer;
use FusionGen\Themes\ThemePageRenderer;
use FusionGen\Wow\CharacterFaction;
use FusionGen\Wow\WowCatalog;
use Modules\Guild\Infrastructure\GuildProfileReader;
use Psr\Log\LoggerInterface;
use Throwable;

final class GuildController extends Controller
{
    private RealmRegistry $realms;
    private GuildProfileReader $profiles;
    private WowCatalog $catalog;
    private SmartyRenderer $smarty;
    private ThemePageRenderer $theme;

    public function initController(RequestInterface $request, ResponseInterface $response, LoggerInterface $logger): void
    {
        parent::initController($request, $response, $logger);

        $this->realms = service('realmRegistry');
        $this->profiles = module_service('guild', 'profileReader');
        $this->catalog = service('wowCatalog');
        $this->smarty = service('smartyRenderer');
        $this->theme = service('themePageRenderer');
    }

    public function show(int $realmId, int $guildId): ResponseInterface|string
    {
        if ($realmId <= 0 || $guildId <= 0) {
            return $this->error(400, 'Guild.invalid');
        }

        $realm = $this->realms->find($realmId);
        if ($realm === null) {
            return $this->error(404, 'Guild.invalid');
        }

        try {
            $profile = $this->profiles->profile($realm, $guildId);
        } catch (Throwable) {
            return $this->error(503, 'Guild.unavailable');
        }

        if ($profile === null) {
            return $this->error(404, 'Guild.doesnt_exist');
        }

        $guild = $profile['guild'];
        $leaderId = (int) ($guild['leader_id'] ?? 0);
        $members = $this->members($profile['members'], $leaderId, $realmId);
        $content = $this->smarty->render(
            dirname(__DIR__) . DIRECTORY_SEPARATOR . 'Views',
            'show.tpl',
            [
                'guild' => [
                    'name' => (string) ($guild['name'] ?? ''),
                    'motd' => trim((string) ($guild['motd'] ?? '')),
                    'info' => trim((string) ($guild['info'] ?? '')),
                    'memberCount' => count($profile['members']),
                    'realmName' => $realm->name,
                    'leaderName' => $this->leaderName($members),
                    'createdAt' => $this->date((string) ($guild['createdate'] ?? '')),
                    'level' => is_int($guild['level'] ?? null) ? $guild['level'] : null,
                    'experience' => is_int($guild['experience'] ?? null) ? $guild['experience'] : null,
                ],
                'members' => $members,
                'text' => $this->text(),
            ],
        );

        return $this->theme->render($content, (string) ($guild['name'] ?? lang('Guild.invalid_guild')), $this->request->getLocale());
    }

    /**
     * @param list<array<string, mixed>> $rows
     * @return list<array<string, int|string|bool>>
     */
    private function members(array $rows, int $leaderId, int $realmId): array
    {
        $members = [];
        foreach ($rows as $row) {
            $guid = (int) ($row['guid'] ?? 0);
            $race = (int) ($row['race'] ?? 0);
            $members[] = [
                'name' => (string) ($row['name'] ?? ''),
                'race' => $this->catalog->race($race),
                'class' => $this->catalog->characterClass((int) ($row['class'] ?? 0)),
                'classId' => (int) ($row['class'] ?? 0),
                'faction' => $this->faction($race),
                'level' => (int) ($row['level'] ?? 0),
                'zone' => $this->catalog->zone((int) ($row['zone'] ?? 0)),
                'rank' => (string) ($row['rank_name'] ?? lang('Guild.unknown_rank')),
                'url' => $guid > 0 ? site_url('character/' . $realmId . '/' . $guid) : '',
                'isLeader' => $guid === $leaderId,
            ];
        }

        return $members;
    }

    /** @param list<array<string, mixed>> $members */
    private function leaderName(array $members): string
    {
        foreach ($members as $member) {
            if (($member['isLeader'] ?? false) === true) {
                return (string) ($member['name'] ?? '');
            }
        }

        return '';
    }

    private function date(string $value): string
    {
        $value = trim($value);
        if (ctype_digit($value) && (int) $value > 0) {
            return date('Y-m-d', (int) $value);
        }
        if (preg_match('/^\d{4}-\d{2}-\d{2}/', $value) === 1) {
            return substr($value, 0, 10);
        }

        return $value;
    }

    private function faction(int $race): string
    {
        return match (CharacterFaction::forRace($race)) {
            1 => (string) lang('Guild.alliance'),
            2 => (string) lang('Guild.horde'),
            default => (string) lang('Guild.unknown_faction'),
        };
    }

    /** @return array<string, string> */
    private function text(): array
    {
        $keys = [
            'motd',
            'no_motd',
            'members',
            'leader',
            'realm',
            'founded',
            'guildLevel',
            'experience',
            'information',
            'race',
            'class',
            'faction',
            'level',
            'zone',
            'rank',
        ];

        return array_combine(
            $keys,
            array_map(static fn (string $key): string => (string) lang('Guild.' . $key), $keys),
        );
    }

    private function error(int $status, string $key): ResponseInterface
    {
        return $this->response->setStatusCode($status)->setContentType('text/plain', 'UTF-8')->setBody((string) lang($key));
    }
}
