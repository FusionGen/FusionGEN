# Changelog

## 1.0.0 — Initial Public Release

### Released

- Initial public release of the FusionGEN Default Theme.
- Six appearances within a shared responsive design system.
- Native FusionGEN v2 integration.
- Finalized theme preview artwork.

### FusionGEN Integration

- Introduced the new Default Theme.
- Preserved the original theme as Frostbreath.
- Enabled the homepage slider by default for new installations.
- Included five standardized WebP promotional slides.

### Known Limitations

- Native authentication validation behavior remains inconsistent.
- Native permission checks may affect permission-dependent navigation.
- Existing installations may require slider configuration updates.
- Artwork redistribution rights have not been verified.

No core logic modifications, database schema changes or
additional server-side dependencies.

## 0.1.0-rc5 — Release Candidate 5

### Changed

- Restored WebP slider artwork using native numbered filenames.
- Standardized slider artwork dimensions to 2172 × 724.
- Preserved the original WotLK artwork.
- Updated slider references and documentation.
- Improved login and registration validation presentation.

### Removed

- Superseded JPEG slider assets.

### Known Limitations

- Native login and registration validation behavior remains inconsistent.
- Artwork redistribution rights have not been verified.

No core authentication changes, database schema changes or
additional server-side dependencies.

## 0.1.0-rc4 — Release Candidate 4

### Changed

- Consolidated appearance registration into theme configuration.
- Improved appearance selector accessibility.
- Separated static asset paths from application routing.
- Improved native dialog, announcement and tooltip presentation.
- Simplified news presentation and redundant typography.
- Adopted native numbered JPEG slider artwork paths for compatibility
  with the FusionGEN default theme structure.

### Fixed

- Registration validation feedback placement and input sizing.
- Authentication input colors and button contrast.
- CAPTCHA image proportions and maximum height.
- Frontend favicon path resolution.
- Currency, vote and donation point icon colors.
- Native store filter selected states.
- Server status sidebox presentation.
- Static asset path resolution using supported Smarty modifiers.
- Cross-browser branding sprite path resolution.

### Compatibility

- FusionGEN v2.
- Qualified against unmodified FusionGEN `74b142b5`.
- Qualified against FusionGEN Reforged.
- Validated with PHP 8.4.29.
- Tested across Chromium, Firefox and WebKit at desktop,
  tablet and mobile resolutions.
- No mandatory core modifications on the tested baseline.

### Known Limitations

- Native permission checks involving unavailable modules may affect
  permission-dependent navigation.
- Native slider records may reference legacy artwork.
  Configure the desired hero artwork through the ACP.
- Artwork redistribution rights have not been verified.

No database schema changes or additional server-side dependencies.


## 0.1.0-rc3 — Release Candidate 3

### Added

- SweetAlert2 styling that follows the active appearance.
- Theme-specific localization for English, French, Romanian and Spanish.

### Changed

- Unified authentication form styling across login and registration.
- Standardized authentication input and button dimensions.
- Improved responsive authentication layouts.
- Restricted theme translations to theme-owned interface elements.
- Preserved readable CSS, JavaScript, Smarty templates and JSON in distribution packages.

### Fixed

- CAPTCHA image sizing, alignment and refresh control presentation.
- Missing slider image directory in distribution packages.
- Inconsistent authentication form spacing and alignment.

### Compatibility

- FusionGEN v2.
- Requires the ACL correction introduced in FusionGEN pull request #472 or an equivalent fix.
- Validated with PHP 8.4.29.
- Tested with Chromium, Firefox and WebKit across desktop, tablet and mobile layouts.

Native FusionGEN localization limitations remain outside the scope of the theme.

No database changes or additional server-side dependencies.

## 0.1.0-rc2 — Release Candidate 2

### Changed

- Updated changelog colors to inherit the active appearance.
- Consolidated theme settings into native PHP configuration.
- Updated appearance selector access to use native FusionGEN permissions.
- Updated account navigation to respect module availability and permissions.

### Fixed

- Authentication input icon alignment.
- Remember Me toggle styling.
- Missing or invalid hero artwork handling.
- Whitespace in news article metadata.
- Theme favicon path.
- Account navigation errors when optional modules are missing or disabled.

### Compatibility

Requires the native ACL correction introduced in FusionGEN pull request #472.

No database changes or additional server-side dependencies.

## 0.1.0-rc1 — Release Candidate 1

### Added

- Modular, responsive theme architecture.
- Shared design system and CSS utilities.
- Neutral appearance and five expansion-inspired appearances.
- Configurable appearance selection and access.
- Dynamic server branding and custom logo support.
- Responsive navigation and permission-aware account controls.
- Responsive hero carousel with playback controls.
- Configurable sidebar visibility.
- Native module styling and template overrides.

Built against FusionGEN `ac4f62cc`.

No core modifications required.

---

*Just code. No bullshit.*
