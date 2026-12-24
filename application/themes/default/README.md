# Default Theme

A responsive, modular theme for FusionGEN featuring six appearances
within a shared design system.

## Appearances

- Neutral
- Vanilla
- The Burning Crusade
- Wrath of the Lich King
- Cataclysm
- Mists of Pandaria

All appearances share the same templates, components and functionality.

## Configuration

Theme settings are located in `config/theme.php`.

| Setting | Purpose |
|---|---|
| `appearance_default` | Default site appearance |
| `appearance_access` | Appearance selector access: disabled, staff or public |
| `custom_logo` | Theme-relative custom logo path |
| `sidebox_modules` | Modules displaying sideboxes |
| `appearances` | Available appearance identifiers and names |
| `hero_appearances` | Appearances with dedicated hero artwork |

The default configuration uses the Neutral appearance with
staff-only appearance selection.

## Hero Artwork

Manage slider content through the FusionGEN administration panel.

Bundled hero artwork is available at:

    slides/1.webp
    slides/2.webp
    slides/3.webp
    slides/4.webp
    slides/5.webp

These paths are relative to the theme's `assets/images/` directory.

Fresh FusionGEN installations include five promotional slides
with the slider enabled on the homepage.

For existing installations, review and update slider content
through the administration panel as needed.

A 3:1 aspect ratio is recommended for custom hero artwork.

## Upgrading

The former default theme is now available as Frostbreath.

Before upgrading:

1. Back up the existing theme, configuration, custom artwork and CMS database.
2. Replace the existing default theme directory rather than
   merging the new files into the old directory.
3. Select Default Theme or Frostbreath as desired.
4. Clear the CMS cache, including compiled Smarty templates
   in `application/cache/templates/`.
5. Review existing slider content and theme settings.

No database schema changes or additional server-side dependencies
are required.

## Development

Shared design tokens are defined in `assets/css/utility.css`.
Appearance-specific styles and artwork are located in
`assets/appearances/`.

Theme-level module overrides are located in `modules/`.

The theme uses native FusionGEN functionality, including its
permission system. Existing core limitations involving unavailable
modules may affect permission-dependent navigation.

## License and Attribution

Theme source code is licensed under AGPL-3.0-or-later.
See LICENSE.

Expansion-inspired hero backgrounds, character sprites and theme
preview artwork were created using generative AI.

Jiinx claims no copyright over the AI-generated artwork and does
not license it under the AGPL. Third-party intellectual property
rights may apply. Artwork redistribution rights have not been verified.

Fonts, libraries and third-party assets remain subject to their
respective licenses.

World of Warcraft and associated expansion names belong to their
respective rights holders. This theme is not affiliated with or
endorsed by Blizzard Entertainment.

Developed by [Jiinx](https://github.com/Jiinx).
