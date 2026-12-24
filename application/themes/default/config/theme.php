<?php
/**
 * Default Theme Series
 * Configuration / Theme Settings
 * Author: Jiinx
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

defined('BASEPATH') or exit('No direct script access allowed');

/*
* Default Appearance
*   neutral, vanilla, tbc, wotlk, cata, mop
*/

$config['appearance_default'] = 'neutral';

/*
* Appearance Selector
*   disabled - Hide the selector
*   staff    - Administrators and moderators
*   public   - Everyone
*/

$config['appearance_access'] = 'staff';

/*
* Supported Appearances
*/

$config['appearances'] = [
    'neutral' => 'Neutral',
    'vanilla' => 'Vanilla',
    'tbc'     => 'The Burning Crusade',
    'wotlk'   => 'Wrath of the Lich King',
    'cata'    => 'Cataclysm',
    'mop'     => 'Mists of Pandaria'
];

/*
* Site Branding
* Theme-relative logo path. Leave empty for default branding.
*/

$config['custom_logo'] = '';

/*
* Sideboxes
* Modules that display native FusionGEN sideboxes.
*/

$config['sidebox_modules'] = ['news'];

/*
* Hero Artwork
* Appearances with bundled hero artwork.
*/

$config['hero_appearances'] = [
    'vanilla',
    'tbc',
    'wotlk',
    'cata',
    'mop'
];
