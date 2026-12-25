# Changelog

What changed for the people who use the project. Versions follow [SemVer](https://semver.org).

## Unreleased

### Added
- `deploy/`: a public demo in one small container with SQLite, reset to the sample data every night.
- Demo mode: a one-click sample account, no registration, no card data, and no visitor's text or file is stored.
- Sign-in is limited to five tries a minute for one account.

### Changed
- Chart.js and noUiSlider are served from the project instead of a CDN, and films play from youtube-nocookie.com.
- With SQLite, search ignores the case of Polish letters, as it does with MySQL.
- Corrected genres and descriptions of six sample films.

### Fixed
- The menu button was invisible on a phone with the dark theme.
- Notices about old syntax in the hoa packages no longer fill the log in production.

### Removed
- Old log files that had been committed to `storage/logs`.

## 3.1 (2026-12-07)

RentalVOD gets a cinema-themed redesign, admin pages, one consistent promotion price and Laravel 12.

### Highlights
- New design system around a cinema identity: marquee home page, header and footer.
- Redesigned catalogue filters, film page, account, cart, player and admin views.
- Admin dashboard with user edit, user orders and film edit pages.
- One promotion price on cards, the film page, the cart and the order.
- Self-hosted fonts and icons, and genre tiles cut from 17.6 MB to 1.3 MB.

### Added
- Admin dashboard, user edit, user orders and film edit pages.
- Shared accessibility panel.
- Tests for the admin pages, price agreement and profile query count.

### Changed
- Design system rebuilt around a cinema identity with Big Shoulders Display and Instrument Sans.
- Solid sticky header instead of a blur.
- Bootstrap Icons subset with the 27 icons in use; genre tiles resized to 640 px WebP.
- Polish locale, full sitemap URL in robots.txt and honest movie data.
- Commercial fonts and film artwork replaced with free assets.
- README rewritten in the shared format, with a demo; code comments in English.

### Fixed
- One promotion price everywhere; the super promotion is admin-only; one logout route.
- No database queries per table row on the profile page.
- Focus rings restored on buttons; larger slider handles and checkboxes.
- Stacked tables and settings forms fit 390 px screens; running time stays on one line.
- Assets served and dependencies installed correctly in Docker; ranking carousel stylesheet loads.
- Vulnerable dependencies updated and the app moved to Laravel 12.

**Live demo:** https://www.youtube.com/watch?v=uPIp8MLDDec (video)

**Full changelog:** https://github.com/dawidolko/RentalVOD-Project-Laravel/compare/ver3.0...ver3.1

## 3.0 (2026-02-15)

Docker and documentation release for the VOD rental platform.

### Highlights
- Docker setup for running the project.
- Documentation with a project description and a demo video.
- Recommendations and friendships between users.

### Added
- Docker setup for deployment.
- Recommendations and friendships.
- Documentation in `/docs`, a demo video and a licence.

### Changed
- README improved and its header formatting fixed.

**Live demo:** https://www.youtube.com/watch?v=uPIp8MLDDec (video)

**Full changelog:** https://github.com/dawidolko/RentalVOD-Project-Laravel/compare/v2.0...ver3.0

## 2.0 (2024-05-23)

version 2.0
