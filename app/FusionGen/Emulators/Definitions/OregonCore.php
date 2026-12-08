<?php

namespace FusionGen\Emulators\Definitions;

use FusionGen\Emulators\CoreDefinition;
use FusionGen\Emulators\EmulatorAccountDefinition;
use FusionGen\Emulators\EmulatorConsoleDefinition;
use FusionGen\Emulators\EmulatorTotpDefinition;

/** Native mapping for the supported OregonCore database contract. */
final class OregonCore
{
    public static function definition(): CoreDefinition
    {
        return new CoreDefinition(
            slug: 'oregoncore',
            displayName: 'OregonCore',
            tables: [
                'account' => 'account',
                'account_access' => 'account_access',
                'account_banned' => 'account_banned',
                'characters' => 'characters',
                'item_template' => 'item_template',
                'character_stats' => 'character_stats',
                'guild_member' => 'guild_member',
                'guild' => 'guild',
                'gm_tickets' => 'gm_tickets',
                'arena_team' => 'arena_team',
                'arena_team_member' => 'arena_team_member',
                'arena_team_stats' => 'arena_team_member',
            ],
            columns: [
                'account' => [
                    'id' => 'id',
                    'username' => 'username',
                    'sha_pass_hash' => 'sha_pass_hash',
                    'email' => 'email',
                    'joindate' => 'joindate',
                    'last_ip' => 'last_ip',
                    'last_login' => 'last_login',
                    'expansion' => 'expansion',
                    'v' => 'v',
                    's' => 's',
                    'sessionkey' => 'sessionkey',
                ],
                'account_access' => [
                    'id' => 'id',
                    'gmlevel' => 'gmlevel',
                ],
                'account_banned' => [
                    'id' => 'id',
                    'banreason' => 'banreason',
                    'active' => 'active',
                    'bandate' => 'bandate',
                    'unbandate' => 'unbandate',
                    'bannedby' => 'bannedby',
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
                    'position_x' => 'position_x',
                    'position_y' => 'position_y',
                    'position_z' => 'position_z',
                    'orientation' => 'orientation',
                    'map' => 'map',
                    'totalKills' => 'totalKills',
                    'arenaPoints' => 'arenaPoints',
                    'totalHonorPoints' => 'totalHonorPoints',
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
                'character_stats' => [],
                'guild' => [
                    'guildid' => 'guildid',
                    'name' => 'name',
                    'leaderguid' => 'leaderguid',
                ],
                'guild_member' => [
                    'guildid' => 'guildid',
                    'guid' => 'guid',
                ],
                'gm_tickets' => [
                    'ticketId' => 'guid',
                    'guid' => 'playerGuid',
                    'message' => 'message',
                    'createTime' => 'createtime',
                    'completed' => 'closed',
                ],
                'arena_team' => [
                    'arenaTeamId' => 'arenateamid',
                    'teamName' => 'name',
                    'captainGuid' => 'captainguid',
                    'teamType' => 'type',
                ],
                'arena_team_member' => [
                    'arenaTeamId' => 'arenateamid',
                    'guid' => 'guid',
                    'rating' => 'personal_rating',
                    'games' => 'played_season',
                    'wins' => 'wons_season',
                    'weekGames' => 'played_week',
                    'weekWins' => 'wons_week',
                    'teamType' => 'type',
                ],
                'arena_team_stats' => [
                    'arenaTeamId' => 'arenateamid',
                    'teamRating' => 'rating',
                    'teamRank' => 'rank',
                    'seasonGames' => 'games',
                    'seasonWins' => 'wins',
                ],
            ],
            queries: [
                'unstuck_homebind' => 'SELECT map AS map, position_x AS x, position_y AS y, position_z AS z'
                    . ' FROM character_homebind WHERE guid = ?',
                'get_ip_banned' => 'SELECT ip, bandate, bannedby, banreason, unbandate FROM ip_banned WHERE ip=? AND unbandate > ?',
                'pvp_character' => 'SELECT * FROM characters WHERE totalKills > 0 ORDER BY totalKills DESC LIMIT ',
                'get_character' => 'SELECT * FROM characters WHERE guid=?',
                'get_item' => 'SELECT entry, Flags, name, displayid, Quality, bonding, InventoryType, MaxDurability, armor, RequiredLevel, ItemLevel, class, subclass, dmg_min1, dmg_max1, dmg_type1, holy_res, fire_res, nature_res, frost_res, shadow_res, arcane_res, delay, socketColor_1, socketColor_2, socketColor_3, spellid_1, spellid_2, spellid_3, spellid_4, spellid_5, spelltrigger_1, spelltrigger_2, spelltrigger_3, spelltrigger_4, spelltrigger_5, displayid, stat_type1, stat_value1, stat_type2, stat_value2, stat_type3, stat_value3, stat_type4, stat_value4, stat_type5, stat_value5, stat_type6, stat_value6, stat_type7, stat_value7, stat_type8, stat_value8, stat_type9, stat_value9, stat_type10, stat_value10, stackable, socketBonus, AllowableClass, AllowableRace FROM item_template WHERE entry=?',
                'get_rank' => 'SELECT id id, gmlevel gmlevel FROM account_access WHERE id=?',
                'get_banned' => 'SELECT id id, bandate bandate, bannedby bannedby, banreason banreason, active active FROM account_banned WHERE id=? AND active=1',
                'get_charactername_by_guid' => 'SELECT name name FROM characters WHERE guid = ?',
                'find_guilds' => 'SELECT g.guildid guildid, g.name name, COUNT(g_m.guid) GuildMemberCount, g.leaderguid leaderguid, c.name leaderName FROM guild g, guild_member g_m, characters c WHERE g.leaderguid = c.guid AND g_m.guildid = g.guildid AND g.name LIKE ? GROUP BY g.guildid',
                'get_inventory_item' => 'SELECT slot slot, item item, item_template itemEntry, enchantments enchantments FROM character_inventory, item_instance WHERE character_inventory.item = item_instance.guid AND character_inventory.slot >= 0 AND character_inventory.slot <= 18 AND character_inventory.guid=? AND character_inventory.bag=0',
                'get_guild_members' => 'SELECT m.guildid guildid, m.guid guid, c.name name, c.race race, c.class class, c.gender gender, c.level level, m.rank member_rank, r.rname rname, r.rights rights FROM guild_member m, guild_rank r, characters c WHERE m.guildid = r.guildid AND m.rank = r.rid AND c.guid = m.guid AND m.guildid = ? ORDER BY r.rights DESC',
                'get_guild' => 'SELECT guildid guildid, name guildName, leaderguid leaderguid, motd motd, info info, createdate createdate FROM guild WHERE guildid = ?',
                'get_arena_team' => 'SELECT `arena_team_member`.`arenateamid`, `arena_team`.`name` AS teamName, `arena_team_stats`.`rating` AS teamRating, `arena_team_stats`.`rank` AS teamRank FROM `arena_team_member`, `arena_team`, `arena_team_stats` WHERE `arena_team_member`.`guid` = ? AND `arena_team`.`arenateamid` = `arena_team_member`.`arenateamid` AND `arena_team`.`arenateamid` = `arena_team_stats`.`arenateamid` AND `arena_team`.`type` = ? LIMIT 1',
                'get_arena_team_member' => 'SELECT `arena_team_member`.`guid`, `arena_team_member`.`personal_rating` AS rating, `arena_team_member`.`played_season` AS games, `arena_team_member`.`wons_season` AS wins, `characters`.`name`, `characters`.`class`, `characters`.`race`, `characters`.`level` FROM `arena_team_member` RIGHT JOIN `characters` ON `characters`.`guid` = `arena_team_member`.`guid` WHERE `arena_team_member`.`arenateamid` = ? ORDER BY guid ASC',
                'get_account_id' => 'SELECT id AS id, username AS username, email AS email, joindate AS joindate, last_ip AS last_ip, last_login AS last_login, expansion AS expansion, sha_pass_hash AS password FROM account WHERE id = ?',
                'account_by_id' => 'SELECT id AS id, username AS username, email AS email, joindate AS joindate, last_ip AS last_ip, last_login AS last_login, expansion AS expansion, sha_pass_hash AS password FROM account WHERE id = ?',
                'get_account' => 'SELECT id AS id, username AS username, email AS email, joindate AS joindate, last_ip AS last_ip, last_login AS last_login, expansion AS expansion, sha_pass_hash AS password FROM account WHERE username = ?',
                'pvp_team_members' => 'SELECT `arena_team_member`.`guid`, `arena_team_member`.`personal_rating` AS rating, `arena_team_member`.`played_season` AS games, `arena_team_member`.`wons_season` AS wins, `characters`.`name`, `characters`.`class`, `characters`.`race`, `characters`.`level` FROM `arena_team_member` RIGHT JOIN `characters` ON `characters`.`guid` = `arena_team_member`.`guid` WHERE `arena_team_member`.`arenateamid` = ? ORDER BY guid ASC',
                'pvp_honorable_kills' => 'SELECT guid AS guid, name AS name, level AS level, race AS race, class AS class, gender AS gender, totalKills AS kills FROM characters WHERE totalKills > 0 ORDER BY totalKills DESC LIMIT ?',
                'sidebox_online_population' => 'SELECT COUNT(*) AS total, SUM(CASE WHEN race IN (1, 3, 4, 7, 11, 22, 25, 29, 30, 32, 34, 37, 52, 85) THEN 1 ELSE 0 END) AS alliance, SUM(CASE WHEN race IN (2, 5, 6, 8, 9, 10, 26, 27, 28, 31, 35, 36, 70, 84) THEN 1 ELSE 0 END) AS horde FROM characters WHERE online = 1',
                'sidebox_server_uptime' => 'SELECT uptime AS uptime FROM uptime WHERE realmid = ? ORDER BY starttime DESC LIMIT 1',
            ],
            accountCredentials: EmulatorAccountDefinition::shaPassHash('oregoncore', 'sha_pass_hash'),
            console: new EmulatorConsoleDefinition(
                transport: 'soap',
                uri: 'urn:Oregon',
                healthCheckCommand: '.server info',
                itemDeliveryCommand: 'send items',
                mailDeliveryCommand: 'send mail',
                characterLevelCommand: '.character level',
                characterLevelUsesDelta: false,
                characterDeleteCommand: '.character deleted delete',
            ),
            accountTotp: EmulatorTotpDefinition::tokenKey(),
        );
    }
}
