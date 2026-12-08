<?php

declare(strict_types=1);

namespace FusionGen\Installation;

/** Canonical ownership map for the installed FusionGEN CMS schema. */
final class CmsSchemaDefinition
{
    /** @var list<string> */
    private const CORE_TABLES = [
        'account_data',
        'acl_account_groups',
        'acl_group_permissions',
        'acl_groups',
        'avatars',
        'email_log',
        'email_templates',
        'fg_admin_pin_attempts',
        'fg_admin_pins',
        'fg_asset_registry',
        'fg_daily_visitors',
        'fg_mail_queue',
        'fg_package_installations',
        'fg_visitor_presence',
        'image_slider',
        'item_icons',
        'item_template',
        'logs',
        'menu',
        'ranks',
        'realms',
        'sideboxes',
        'spelltext_en',
    ];

    /** @var array<string, list<string>> */
    private const MODULE_TABLES = [
        'admin' => [
            'backup',
        ],
        'auth' => [
            'fg_login_attempts',
            'fg_remember_tokens',
            'password_recovery_attempts',
            'password_recovery_key',
        ],
        'changelog' => [
            'changelog',
            'changelog_type',
        ],
        'donate' => [
            'donations',
            'monthly_income',
            'paypal_donate',
        ],
        'gm' => [
            'mod_logs',
        ],
        'messages' => [
            'private_message',
        ],
        'news' => [
            'articles',
            'comments',
        ],
        'page' => [
            'pages',
        ],
        'register' => [
            'daily_signups',
            'fg_pending_registrations',
            'fg_registration_attempts',
        ],
        'sidebox_custom' => [
            'sideboxes_custom',
        ],
        'sidebox_poll' => [
            'sideboxes_poll_answers',
            'sideboxes_poll_questions',
            'sideboxes_poll_votes',
        ],
        'sidebox_shoutbox' => [
            'shouts',
        ],
        'sidebox_spotlight' => [
            'sideboxes_spotlight',
        ],
        'store' => [
            'store_groups',
            'store_items',
            'store_orders',
        ],
        'teleport' => [
            'teleport_locations',
        ],
        'ucp' => [
            'fg_account_security',
            'fg_account_sessions',
            'fg_security_notification_throttles',
            'fg_totp_recovery_codes',
            'menu_ucp',
        ],
        'vote' => [
            'monthly_votes',
            'vote_log',
            'vote_sites',
        ],
    ];

    /** @var list<string> */
    private const OBSOLETE_TABLES = [
        'acl_account_permissions',
        'acl_account_roles',
        'acl_group_roles',
        'acl_roles',
        'acl_roles_permissions',
        'ci_sessions',
        'failed_logins',
        'fg_page_account_access',
        'fg_security_notifications',
        'fg_sessions',
        'order_log',
        'paypal_logs',
        'visitor_log',
    ];

    /** @var array<string, list<string>> */
    private const REQUIRED_COLUMNS = [
        'account_data' => ['id', 'vp', 'dp', 'total_votes', 'location', 'nickname', 'language', 'avatar'],
        'acl_account_groups' => ['account_id', 'group_id'],
        'acl_group_permissions' => ['group_id', 'permission_name', 'module', 'value'],
        'acl_groups' => ['id', 'name', 'color', 'description'],
        'articles' => ['id', 'timestamp', 'author_id', 'comments', 'type', 'type_content', 'headline', 'content'],
        'avatars' => ['id', 'avatar', 'staff'],
        'backup' => ['id', 'backup_name', 'created_date'],
        'changelog' => ['change_id', 'changelog', 'author', 'type', 'time'],
        'changelog_type' => ['id', 'typeName'],
        'comments' => ['id', 'article_id', 'author_id', 'timestamp', 'content', 'is_gm'],
        'daily_signups' => ['date', 'amount'],
        'donations' => [
            'id',
            'reference',
            'gateway',
            'gateway_order_id',
            'gateway_transaction_id',
            'package_id',
            'account_id',
            'amount_minor',
            'currency',
            'points',
            'status',
            'payer_email',
            'failure_reason',
            'confirmation_source',
            'completed_by',
            'confirmed_at',
            'created_at',
            'updated_at',
        ],
        'email_log' => ['id', 'uid', 'email', 'subject', 'message', 'timestamp'],
        'email_templates' => ['id', 'template_name'],
        'fg_account_security' => ['realm_id', 'account_id', 'security_version', 'updated_at'],
        'fg_account_sessions' => [
            'session_hash',
            'realm_id',
            'account_id',
            'security_version',
            'remember_selector_hash',
            'user_agent',
            'ip_address',
            'created_at',
            'last_seen_at',
            'expires_at',
            'revoked_at',
        ],
        'fg_admin_pin_attempts' => [
            'realm_id',
            'account_id',
            'ip_hash',
            'attempts',
            'locked_until',
            'updated_at',
        ],
        'fg_admin_pins' => ['realm_id', 'account_id', 'pin_hash', 'pin_version', 'created_at', 'updated_at'],
        'fg_asset_registry' => [
            'id',
            'package_type',
            'package_slug',
            'source_path',
            'public_path',
            'mtime',
            'size',
            'content_hash',
            'version',
            'status',
            'published_at',
            'created_at',
            'updated_at',
        ],
        'fg_daily_visitors' => ['visit_date', 'visitor_key', 'first_seen'],
        'fg_login_attempts' => ['ip_hash', 'attempts', 'blocked_until', 'created_at', 'updated_at'],
        'fg_mail_queue' => [
            'id',
            'type',
            'payload',
            'attempts',
            'available_at',
            'lease_token',
            'lease_expires_at',
            'created_at',
            'failed_at',
        ],
        'fg_package_installations' => [
            'id',
            'package_type',
            'package_slug',
            'manifest_hash',
            'state',
            'discovered_at',
            'enabled_at',
            'disabled_at',
            'orphaned_at',
            'created_at',
            'updated_at',
        ],
        'fg_pending_registrations' => [
            'id',
            'token_hash',
            'ip_hash',
            'payload',
            'expires_at',
            'claimed_at',
            'created_at',
        ],
        'fg_registration_attempts' => ['ip_hash', 'attempts', 'window_started', 'blocked_until', 'updated_at'],
        'fg_remember_tokens' => [
            'selector_hash',
            'validator_hash',
            'realm_id',
            'account_id',
            'security_version',
            'expires_at',
            'created_at',
            'last_used_at',
        ],
        'fg_security_notification_throttles' => ['realm_id', 'account_id', 'event', 'last_notified_at'],
        'fg_totp_recovery_codes' => ['realm_id', 'account_id', 'code_hash', 'created_at', 'used_at'],
        'fg_visitor_presence' => ['session_key', 'account_id', 'last_seen'],
        'image_slider' => ['id', 'image', 'link', 'text', 'order', 'header', 'body', 'footer'],
        'item_icons' => ['item_id', 'icon'],
        'item_template' => [
            'entry',
            'expansion',
            'name',
            'displayid',
            'icon',
            'Quality',
            'class',
            'subclass',
            'ItemLevel',
            'InventoryType',
            'stackable',
            'htmlTooltip',
        ],
        'logs' => ['id', 'module', 'user_id', 'type', 'event', 'message', 'status', 'custom', 'ip', 'time'],
        'menu' => [
            'id',
            'name',
            'icon',
            'link',
            'side',
            'rank',
            'specific_rank',
            'order',
            'permission',
            'lrd',
            'dropdown_id',
        ],
        'menu_ucp' => [
            'id',
            'name',
            'description',
            'link',
            'icon',
            'order',
            'group',
            'permission',
            'permissionModule',
            'enabled',
        ],
        'mod_logs' => ['id', 'action', 'mod', 'affected', 'ip', 'time', 'isAcc', 'realm'],
        'monthly_income' => ['month', 'amount'],
        'monthly_votes' => ['month', 'amount'],
        'pages' => ['id', 'identifier', 'name', 'content', 'permission', 'rank_needed'],
        'password_recovery_attempts' => ['ip_hash', 'attempts', 'expires_at'],
        'password_recovery_key' => ['recoverykey', 'username', 'email', 'ip', 'time'],
        'paypal_donate' => ['id', 'price', 'tax', 'points'],
        'private_message' => [
            'id',
            'user_id',
            'sender_id',
            'title',
            'message',
            'time',
            'read',
            'deleted_user',
            'deleted_sender',
        ],
        'ranks' => ['id', 'rank_name', 'access_id', 'is_gm', 'is_dev', 'is_admin', 'is_owner'],
        'realms' => [
            'id',
            'hostname',
            'username',
            'password',
            'char_database',
            'world_database',
            'cap',
            'expansion',
            'realmName',
            'console_username',
            'console_password',
            'console_port',
            'emulator',
            'realm_port',
            'override_port_world',
            'override_username_world',
            'override_password_world',
            'override_hostname_world',
            'override_port_char',
            'override_username_char',
            'override_password_char',
            'override_hostname_char',
        ],
        'shouts' => ['id', 'author', 'content', 'date', 'is_gm'],
        'sideboxes' => ['id', 'type', 'displayName', 'rank_needed', 'order', 'permission'],
        'sideboxes_custom' => ['sidebox_id', 'content'],
        'sideboxes_poll_answers' => ['answerid', 'questionid', 'answer'],
        'sideboxes_poll_questions' => ['questionid', 'question', 'status', 'starts_at', 'ends_at'],
        'sideboxes_poll_votes' => ['vote_id', 'questionid', 'answerid', 'userid', 'time'],
        'sideboxes_spotlight' => ['id', 'image', 'title', 'contents', 'order'],
        'spelltext_en' => ['spellId', 'spellText'],
        'store_groups' => ['id', 'parent_id', 'title', 'icon', 'orderNumber'],
        'store_items' => [
            'id',
            'itemid',
            'name',
            'quality',
            'vp_price',
            'dp_price',
            'realm',
            'description',
            'icon',
            'group',
            'query',
            'query_database',
            'query_need_character',
            'command',
            'command_need_character',
            'require_character_offline',
            'tooltip',
        ],
        'store_orders' => [
            'id',
            'request_key',
            'account_id',
            'account_name',
            'vp_cost',
            'dp_cost',
            'cart',
            'delivery_log',
            'status',
            'failure_reason',
            'refunded_by',
            'created_at',
            'completed_at',
            'refunded_at',
        ],
        'teleport_locations' => [
            'id',
            'name',
            'description',
            'section',
            'x',
            'y',
            'z',
            'orientation',
            'mapId',
            'vpCost',
            'dpCost',
            'goldCost',
            'realm',
            'required_faction',
            'required_level',
        ],
        'vote_log' => ['id', 'vote_site_id', 'user_id', 'ip', 'time'],
        'vote_sites' => [
            'id',
            'vote_sitename',
            'vote_url',
            'vote_image',
            'hour_interval',
            'points_per_vote',
            'callback_enabled',
        ],
    ];

    /** @return list<string> */
    public static function coreTables(): array
    {
        return self::CORE_TABLES;
    }

    /** @return list<string> */
    public static function requiredTables(): array
    {
        $tables = self::CORE_TABLES;
        foreach (self::MODULE_TABLES as $moduleTables) {
            array_push($tables, ...$moduleTables);
        }
        sort($tables);

        return $tables;
    }

    /** @return array<string, list<string>> */
    public static function moduleTables(): array
    {
        return self::MODULE_TABLES;
    }

    /** @return array<string, list<string>> */
    public static function coreColumns(): array
    {
        return array_intersect_key(
            self::REQUIRED_COLUMNS,
            array_fill_keys(self::CORE_TABLES, true),
        );
    }

    /** @return array<string, list<string>> */
    public static function requiredColumns(): array
    {
        return self::REQUIRED_COLUMNS;
    }

    /** @return list<string> */
    public static function obsoleteTables(): array
    {
        return self::OBSOLETE_TABLES;
    }
}
