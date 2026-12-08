<?php

namespace FusionGen\Emulators\Definitions;

use FusionGen\Emulators\CoreDefinition;
use FusionGen\Emulators\EmulatorAccountDefinition;
use FusionGen\Emulators\EmulatorConsoleDefinition;
use FusionGen\Emulators\EmulatorTotpDefinition;

/** Native mapping for the supported TrinityCore Cataclysm Classic database contract. */
final class TrinityCataClassic
{
    public static function definition(): CoreDefinition
    {
        return new CoreDefinition(
            slug: 'trinity_cataclassic',
            displayName: 'TrinityCore Cataclysm Classic',
            tables: [
                'account' => 'account',
                'account_access' => 'account_access',
                'account_banned' => 'account_banned',
                'ip_banned' => 'ip_banned',
                'battlenet_accounts' => 'battlenet_accounts',
                'characters' => 'characters',
                'item_template' => 'item_template',
                'item_instance_transmog' => 'item_instance_transmog',
                'character_stats' => 'character_stats',
                'guild_member' => 'guild_member',
                'guild' => 'guild',
                'character_achievement' => 'character_achievement',
                'gm_tickets' => 'gm_bug',
                'arena_team' => 'arena_team',
                'arena_team_member' => 'arena_team_member',
            ],
            columns: [
                'account' => [
                    'id' => 'id',
                    'username' => 'username',
                    'salt' => 'salt',
                    'verifier' => 'verifier',
                    'email' => 'email',
                    'joindate' => 'joindate',
                    'last_ip' => 'last_ip',
                    'last_login' => 'last_login',
                    'expansion' => 'expansion',
                    'battlenet_account' => 'battlenet_account',
                    'battlenet_index' => 'battlenet_index',
                ],
                'account_access' => [
                    'id' => 'AccountId',
                    'gmlevel' => 'SecurityLevel',
                ],
                'account_banned' => [
                    'id' => 'id',
                    'banreason' => 'banreason',
                    'active' => 'active',
                    'bandate' => 'bandate',
                    'unbandate' => 'unbandate',
                    'bannedby' => 'bannedby',
                ],
                'battlenet_accounts' => [
                    'id' => 'id',
                    'email' => 'email',
                    'salt' => 'salt',
                    'verifier' => 'verifier',
                    'sha_pass_hash' => 'sha_pass_hash',
                    'joindate' => 'joindate',
                    'last_ip' => 'last_ip',
                    'last_login' => 'last_login',
                    'srp_version' => 'srp_version',
                ],
                'ip_banned' => [
                    'ip' => 'ip',
                    'bandate' => 'bandate',
                    'unbandate' => 'unbandate',
                    'bannedby' => 'bannedby',
                    'banreason' => 'banreason',
                ],
                'characters' => [
                    'guid' => 'guid',
                    'account' => 'account',
                    'name' => 'name',
                    'race' => 'race',
                    'class' => 'class',
                    'gender' => 'gender',
                    'level' => 'level',
                    'zone' => 'zone',
                    'online' => 'online',
                    'deletedAccount' => 'deleteInfos_Account',
                    'deletedName' => 'deleteInfos_Name',
                    'deletedAt' => 'deleteDate',
                    'money' => 'money',
                    'totalKills' => 'totalKills',
                    'todayKills' => 'todayKills',
                    'yesterdayKills' => 'yesterdayKills',
                    'arenaPoints' => 'arenaPoints',
                    'totalHonorPoints' => 'totalHonorPoints',
                    'position_x' => 'position_x',
                    'position_y' => 'position_y',
                    'position_z' => 'position_z',
                    'orientation' => 'orientation',
                    'map' => 'map',
                ],
                'item_template' => [
                    'entry' => 'entry',
                    'name' => 'name',
                    'Quality' => 'Quality',
                    'InventoryType' => 'InventoryType',
                    'RequiredLevel' => 'RequiredLevel',
                    'ItemLevel' => 'ItemLevel',
                    'class' => 'class',
                    'subclass' => 'subclass',
                ],
                'character_stats' => [
                    'guid' => 'guid',
                    'maxhealth' => 'maxhealth',
                    'maxpower1' => 'maxpower1',
                    'maxpower2' => 'maxpower2',
                    'maxpower3' => 'maxpower3',
                    'maxpower4' => 'maxpower4',
                    'maxpower5' => 'maxpower5',
                    'maxpower6' => 'maxpower6',
                    'maxpower7' => 'maxpower7',
                    'strength' => 'strength',
                    'agility' => 'agility',
                    'stamina' => 'stamina',
                    'intellect' => 'intellect',
                    'armor' => 'armor',
                    'blockPct' => 'blockPct',
                    'dodgePct' => 'dodgePct',
                    'parryPct' => 'parryPct',
                    'critPct' => 'critPct',
                    'rangedCritPct' => 'rangedCritPct',
                    'spellCritPct' => 'spellCritPct',
                    'attackPower' => 'attackPower',
                    'spellPower' => 'spellPower',
                    'resilience' => 'resilience',
                ],
                'item_instance_transmog' => [
                    'itemGuid' => 'itemGuid',
                    'transmogrifyId' => 'itemModifiedAppearanceAllSpecs',
                ],
                'guild' => [
                    'guildid' => 'guildid',
                    'name' => 'name',
                    'leaderguid' => 'leaderguid',
                ],
                'guild_member' => [
                    'guildid' => 'guildid',
                    'guid' => 'guid',
                ],
                'character_achievement' => [
                    'guid' => 'guid',
                    'achievement' => 'achievement',
                ],
                'gm_tickets' => [],
                'arena_team' => [
                    'arenaTeamId' => 'arenaTeamId',
                    'teamName' => 'name',
                    'captainGuid' => 'captainGuid',
                    'teamRating' => 'rating',
                    'teamRank' => 'rank',
                    'teamType' => 'type',
                    'seasonGames' => 'seasonGames',
                    'seasonWins' => 'seasonWins',
                    'weekGames' => 'weekGames',
                    'weekWins' => 'weekWins',
                ],
                'arena_team_member' => [
                    'arenaTeamId' => 'arenaTeamId',
                    'guid' => 'guid',
                    'rating' => 'personalRating',
                    'seasonGames' => 'seasonGames',
                    'seasonWins' => 'seasonWins',
                    'weekGames' => 'weekGames',
                    'weekWins' => 'weekWins',
                    'teamType' => 'type',
                ],
            ],
            queries: [
                'unstuck_homebind' => 'SELECT mapId AS map, posX AS x, posY AS y, posZ AS z'
                    . ' FROM character_homebind WHERE guid = ?',
                'get_ip_banned' => 'SELECT ip, bandate, bannedby, banreason, unbandate FROM ip_banned WHERE ip=? AND unbandate > ?',
                'get_character' => 'SELECT * FROM characters WHERE guid=?',
                'get_item' => 'SELECT entry, Flags, name, displayid, Quality, bonding, InventoryType, MaxDurability, armor, RequiredLevel, ItemLevel, class, subclass, dmg_min1, dmg_max1, dmg_type1, holy_res, fire_res, nature_res, frost_res, shadow_res, arcane_res, delay, socketColor_1, socketColor_2, socketColor_3, spellid_1, spellid_2, spellid_3, spellid_4, spellid_5, spelltrigger_1, spelltrigger_2, spelltrigger_3, spelltrigger_4, spelltrigger_5, displayid, stat_type1, stat_value1, stat_type2, stat_value2, stat_type3, stat_value3, stat_type4, stat_value4, stat_type5, stat_value5, stat_type6, stat_value6, stat_type7, stat_value7, stat_type8, stat_value8, stat_type9, stat_value9, stat_type10, stat_value10, stackable FROM item_template WHERE entry=?',
                'get_rank' => 'SELECT AccountId id, SecurityLevel gmlevel, RealmID RealmID FROM account_access WHERE AccountId=?',
                'get_banned' => 'SELECT id id, bandate bandate, bannedby bannedby, banreason banreason, active active FROM account_banned WHERE id=? AND active=1',
                'get_charactername_by_guid' => 'SELECT name name FROM characters WHERE guid = ?',
                'find_guilds' => 'SELECT g.guildid guildid, g.name name, COUNT(g_m.guid) GuildMemberCount, g.leaderguid leaderguid, c.name leaderName FROM guild g, guild_member g_m, characters c WHERE g.leaderguid = c.guid AND g_m.guildid = g.guildid AND g.name LIKE ? GROUP BY g.guildid',
                'get_inventory_item' => 'SELECT slot slot, item item, itemEntry itemEntry, enchantments enchantments FROM character_inventory, item_instance WHERE character_inventory.item = item_instance.guid AND character_inventory.slot >= 0 AND character_inventory.slot <= 18 AND character_inventory.guid=? AND character_inventory.bag=0',
                'get_guild_members' => 'SELECT m.guildid guildid, m.guid guid, c.name name, c.race race, c.class class, c.gender gender, c.level level, m.rank member_rank, r.rname rname, r.rights rights FROM guild_member m JOIN guild_rank r ON m.guildid = r.guildid AND m.rank = r.rid JOIN characters c ON c.guid = m.guid WHERE m.guildid = ? ORDER BY r.rights DESC',
                'get_guild' => 'SELECT guildid guildid, name guildName, leaderguid leaderguid, motd motd, info info, createdate createdate FROM guild WHERE guildid = ?',
                'get_arena_team' => 'SELECT `arena_team_member`.`arenaTeamId` AS arenateamid, `arena_team`.`name` AS teamName, `arena_team`.`rating` AS teamRating, `arena_team`.`rank` AS teamRank FROM `arena_team_member`, `arena_team` WHERE `arena_team_member`.`guid` = ? AND `arena_team`.`arenaTeamId` = `arena_team_member`.`arenaTeamId` AND `arena_team`.`type` = ? LIMIT 1',
                'get_arena_team_member' => 'SELECT `arena_team_member`.`guid`, `arena_team_member`.`personalRating` AS rating, `arena_team_member`.`seasonGames` AS games, `arena_team_member`.`seasonWins` AS wins, `characters`.`name`, `characters`.`class`, `characters`.`race`, `characters`.`level` FROM `arena_team_member` RIGHT JOIN `characters` ON `characters`.`guid` = `arena_team_member`.`guid` WHERE `arena_team_member`.`arenateamid` = ? ORDER BY guid ASC',
                'get_account_id' => 'SELECT id AS id, username AS username, email AS email, joindate AS joindate, last_ip AS last_ip, last_login AS last_login, expansion AS expansion, verifier AS password FROM account WHERE id = ?',
                'account_by_id' => 'SELECT id AS id, username AS username, email AS email, joindate AS joindate, last_ip AS last_ip, last_login AS last_login, expansion AS expansion, verifier AS password FROM account WHERE id = ?',
                'get_account' => 'SELECT id AS id, username AS username, email AS email, joindate AS joindate, last_ip AS last_ip, last_login AS last_login, expansion AS expansion, verifier AS password FROM account WHERE username = ?',
                'pvp_team_members' => 'SELECT member.arenaTeamId AS arenateamid, member.guid AS guid, member.personalRating AS rating, member.seasonGames AS games, member.seasonWins AS wins, characters.name AS name, characters.class AS class, characters.level AS level FROM arena_team_member AS member INNER JOIN characters AS characters ON characters.guid = member.guid WHERE member.arenaTeamId = ? ORDER BY member.guid ASC',
                'pvp_arena_teams' => 'SELECT team.arenaTeamId AS arenateamid,'
                    . ' team.rating AS rating,'
                    . ' team.rank AS rank,'
                    . ' team.name AS name,'
                    . ' team.captainGuid AS captain,'
                    . ' team.type AS type,'
                    . ' team.seasonWins AS seasonWins,'
                    . ' captain.race AS captainRace'
                    . ' FROM arena_team AS team'
                    . ' LEFT JOIN characters AS captain ON captain.guid = team.captainGuid'
                    . ' WHERE team.type = ?'
                    . ' ORDER BY team.rating DESC'
                    . ' LIMIT ?',
                'pvp_honorable_kills' => 'SELECT guid AS guid, name AS name, level AS level, race AS race, class AS class, gender AS gender, totalKills AS kills FROM characters WHERE totalKills > 0 ORDER BY totalKills DESC LIMIT ?',
                'sidebox_online_population' => 'SELECT COUNT(*) AS total, SUM(CASE WHEN race IN (1, 3, 4, 7, 11, 22, 25, 29, 30, 32, 34, 37, 52, 85) THEN 1 ELSE 0 END) AS alliance, SUM(CASE WHEN race IN (2, 5, 6, 8, 9, 10, 26, 27, 28, 31, 35, 36, 70, 84) THEN 1 ELSE 0 END) AS horde FROM characters WHERE online = 1',
                'sidebox_server_uptime' => 'SELECT uptime AS uptime FROM uptime WHERE realmid = ? ORDER BY starttime DESC LIMIT 1',
            ],
            accountCredentials: EmulatorAccountDefinition::srp6('trinity_cataclassic', 'verifier', 'salt'),
            console: new EmulatorConsoleDefinition(
                transport: 'soap',
                uri: 'urn:TC',
                healthCheckCommand: '.server info',
                itemDeliveryCommand: 'send items',
                mailDeliveryCommand: 'send mail',
                characterLevelCommand: '.character level',
                characterLevelUsesDelta: false,
                characterDeleteCommand: '.character deleted delete',
            ),
            accountTotp: EmulatorTotpDefinition::binary(),
        );
    }
}
