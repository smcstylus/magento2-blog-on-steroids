# Changelog

## [3.51.1] - 2026-11-02

### Fixed
- Admin Content Security Policy: the staff-mark policy collector is declared globally, so the admin keeps Magento's own collectors and only gains the image hosts it needs.

## [3.51.0] - 2026-10-31

### Added

- Staff browsers stop counting as readers on their own: signing in to the admin marks that browser, on every store view, as one whose post views are not counted, with no click. Stores under the admin's parent domain are marked straight from the admin response; a store on another domain is marked through a small hidden image, signed per host and valid for ten minutes, that the admin page loads once per session. Signing out does not undo it, and the "Don't Count My Views" links keep working. A browser that blocks third-party cookies still needs the link for a store on another domain.
- New setting "Don't count views from staff browsers automatically" (Stores > Configuration > Blog > Display, default Yes), translated and described on the Help page.

## [3.50.8] - 2026-10-26

First public release, under the MIT licence.

### Changed

- Stores > Configuration: the section label no longer repeats "SMCstylus" (the SMCstylus tab already says it).
