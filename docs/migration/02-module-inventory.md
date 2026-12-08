# Bundled native modules

This distribution contains 41 native CI4 module packages under `modules/`.
Each package has its own `manifest.json`; inclusion does not mean activation or
permission to access every feature. The ACP module registry and group grants
determine runtime availability.

| Module | Purpose |
| --- | --- |
| `admin` | Administration, package management, diagnostics, backups, and updates |
| `armory` | Public character search |
| `auth` | Login, logout, recovery, CAPTCHA, and authentication security |
| `changelog` | Public changelog and its administration |
| `character` | Native character profile and equipment presentation |
| `donate` | Donation packages, payment gateways, and verified point crediting |
| `errors` | Theme-rendered error pages |
| `gm` | Permission-protected game moderation tools |
| `guild` | Guild profiles and members |
| `icon` | Item icon delivery |
| `item` | Item information |
| `levelup` | Configured character level-up service |
| `messages` | Private account conversations |
| `news` | Articles, comments, and news administration |
| `online` | Online player lists |
| `page` | Custom content pages and access control |
| `profile` | Public account profile |
| `pvp_statistics` | Realm PvP rankings |
| `recruitafriend` | Referral links and overview; reward work remains open |
| `register` | Account registration and activation |
| `sidebox_countdown` | Configurable countdown |
| `sidebox_custom` | Operator-authored sidebox content |
| `sidebox_discord` | Discord community widget |
| `sidebox_donation_goal` | Donation goal progress |
| `sidebox_info_login` | Visitor login and account summary |
| `sidebox_language_picker` | Language selection |
| `sidebox_online_players_extended` | Extended online population summary |
| `sidebox_poll` | Community polls |
| `sidebox_shoutbox` | Community shoutbox |
| `sidebox_spotlight` | Featured community content |
| `sidebox_status` | Realm status |
| `sidebox_top` | Character rankings |
| `sidebox_toppvp` | PvP rankings widget |
| `sidebox_topvoters` | Voting rankings widget |
| `sidebox_visitors` | Visitor statistics |
| `store` | Hierarchical catalog, cart, and checkout |
| `teleport` | Configured character teleport service |
| `tooltip` | Item tooltips |
| `ucp` | Account settings, avatar, security, and device management |
| `unstuck` | Character unstuck service |
| `vote` | Vote providers, callbacks, and rewards |

## Package boundaries

The protected `admin` and `errors` packages remain available for recovery.
Other packages are discovered, enabled, disabled, and reconciled through the
native lifecycle. Deleting source directories is not an instruction to delete
account, payment, or other historical database records.

Theme-specific templates, CSS, and JavaScript belong to the selected theme's
module overrides, not to the standard module's business logic. Optional links
must use the runtime module-availability and permission checks.

See [module development](../development/module-development.md),
[theme overrides](03-theme-system.md), and
[the open development work](../development/todo.md) for the corresponding
contracts and remaining limitations. The installer database-upgrade mode is
documented separately in [v2 database upgrades](../installation/v2-upgrade.md).
