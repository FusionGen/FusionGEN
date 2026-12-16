# Emulator definitions

## Source and isolation

Each supported core has one independent native CI4 class in `app/FusionGen/Emulators/Definitions`. Its tables,
columns and queries belong to that class; there is no shared schema, inherited
fallback or runtime access to the former CI3 emulator directory.

The VMaNGOS definition maps its PvP columns explicitly: `honor_stored_hk` is the honorable-kill value and
`honor_rank_points` is the honor-points value. Its inventory query also uses
the current `item_guid` and `item_id` columns explicitly. All other
table, column and query mappings also belong to their per-core definitions.

The registry caches the immutable definitions for the request lifetime. Realm
records store the canonical emulator slug. Migration `000008` translates
only the provisional CI4 slugs created during this migration to the exact
current slugs.

## Current definitions and capabilities

| Emulator slug | World-DB `get_item` | Arena teams | Honorable kills |
| --- | --- | --- | --- |
| `azerothcore` | yes | yes | yes |
| `azerothcore_old` | yes | yes | yes |
| `cmangos` | yes | no | yes |
| `mangos_one_two` | yes | no | yes |
| `mangos_three` | yes | no | yes |
| `mangos_zero` | yes | no | yes |
| `oregoncore` | yes | no | yes |
| `skyfire` | yes | no | yes |
| `skyfire_old` | yes | no | yes |
| `trinity` | yes | yes | yes |
| `trinity_bfa` | no | no | yes |
| `trinity_cata` | yes | yes | yes |
| `trinity_cata_preservation` | yes | yes | yes |
| `trinity_cataclassic` | yes | yes | yes |
| `trinity_df` | no | no | yes |
| `trinity_forever` | no | no | yes |
| `trinity_legion` | yes | no | yes |
| `trinity_mid` | no | no | yes |
| `trinity_old` | yes | yes | yes |
| `trinity_sl` | no | no | yes |
| `trinity_tww` | no | no | yes |
| `trinity_wotlkclassic` | yes | yes | yes |
| `vmangos` | yes | no | yes |

Capabilities are derived from the concrete definition. A missing query is an
explicit unsupported feature: callers fail closed or render the module's
translated unsupported state. They never borrow SQL from another core.

The native CI4 item reader does not use a World-DB `get_item` query for
expansion IDs above `4`: each realm has
an `expansion` value, older realms use their concrete World-DB query, and modern
realms use the CMS-side `item_template` cache before the configured Wowhead XML
source. Expansion IDs `0` through `4` map to Classic, TBC, Wrath, Cataclysm,
and Mists of Pandaria Classic; IDs `5` through `11` map explicitly to the
Retail catalogue. The remote client allows only these HTTPS Wowhead variants,
does not follow redirects, verifies TLS, aborts oversized transfers, validates
the XML MIME type and returned item identity, rejects DTD/entity payloads, and
stores only validated fields plus plain tooltip text. Item metadata and icon
caches include the expansion, so equal IDs cannot leak across realms. No modern
realm receives guessed World-DB SQL.

The War Within and Midnight catalogues include Earthen race IDs `84` (Horde)
and `85` (Alliance). Their localized names, faction population mapping and
native character portraits are shipped with the corresponding renderer data.

## Contract checks

`tests/emulator_definition_contract.php` fixes the supported slug set and
checks required per-core tables, columns, queries and selected known schema
differences. `tests/emulator_account_contract.php` verifies the credential
scheme assigned by each definition and the native SRP-6 test vector.
