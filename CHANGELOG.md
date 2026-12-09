# Changelog

## [3.53.1] - 2026-12-09

### Changed

- Author identity and contact details (name Mihai-Călin SIMION, smcstylus@gmail.com, www.smcstylus.com); single author.

## [3.53.0] - 2026-11-11

### Changed

- URL keys of posts, categories, tags, topics and authors come from SMCstylus Main Core's URL key generator, the same as the other SMCstylus modules: every special letter is transliterated (ș → s, Vietnamese, Cyrillic…) where the module's own list used to stop, and no letter becomes a dash.
- A key already used in the same store views now gets `-1`, `-2` (was `1`, `2` without a dash). Existing keys do not change.
- A name without any letter or digit gives a clear error instead of a key.
- Requires SMCstylus Main Core 1.27.0 or later.

### Removed

- The module's own transliteration list (`Helper\Data::transliterate()`) and the `TranslitUrl` dependency of `Helper\Data`.

## [3.52.0] - 2026-11-04

### Added

- **Carousel Library** setting (Display, per store view): Owl Carousel (default) or SMCstylus Slider when the SMCstylus Slider module is installed and enabled. Recent, popular and related posts and the products of a post then show as many cards as fit the width (card width in the Slider module's settings), no autoplay, free scrolling, loop, with the title on the left and the dots and arrows on its right. Owl stays, unchanged, when the module is absent or the setting says Owl.
- The "Articles about this product" carousel runs on SMCstylus Slider when that module's own switch is on (library card markup, no autoplay).
- SMCstylus Slider's blog cards: all the same size (same image area, name on two lines, price on one), links keep their colour on hover and once visited, only the name is underlined.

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
