# Changelog

What changed for the people who use the project. Versions follow [SemVer](https://semver.org).

## Unreleased

### Added
- `deploy/`: a public demo in one small container with SQLite, reset to the sample data every night.
- Demo mode: a one-click sample account, no registration, no card data, and no visitor's text or file is stored.
- Sign-in is limited to five tries a minute for one account.
- Film covers and genre tiles drawn in code: every genre has its own colours and figure, every title its own layout. An uploaded picture still wins.
- Shared links show a picture of the site above a band with the logo, the name and the address, instead of the plain logo.
- One avatar everywhere: your own picture, or your initials on a colour that comes from your name.
- `SecurityHeaders`: the content security policy and the other security headers also without the demo's web server.

### Changed
- Chart.js and noUiSlider are served from the project instead of a CDN, and films play from youtube-nocookie.com.
- With SQLite, search ignores the case of Polish letters, as it does with MySQL.
- Corrected genres and descriptions of six sample films.
- Visitors who are not signed in see a plain "Zaloguj się" link instead of a drawn face.
- On phones and tablets, tables become short blocks: title, facts in two columns, actions.
- The catalogue shows full rows of two or three films, the film page keeps its facts next to the price, and friends are lists with names.
- The cart starts with today's date, allows at most 14 days and asks you to save changed dates before paying.
- Laravel, Symfony, axios and Vite updated to versions without known vulnerabilities.

### Fixed
- After an update, a browser that had visited before showed an empty frame with an X over the page, because it kept the old stylesheet. The addresses of styles and scripts now change with their content.
- The page of an unknown address keeps the avatar of a signed-in person. Expired forms and too many tries show a page of the site instead of a bare message.
- The menu button was invisible on a phone with the dark theme.
- Notices about old syntax in the hoa packages no longer fill the log in production.
- The arrows of the header menus and the code on error pages were not visible.

### Security
- Only the person who was invited can accept or decline a friend invitation.
- The friend form no longer suggests addresses and gives one answer to every address, so nobody can check who has an account. The name and the picture show only after the invitation is accepted.
- A film plays only for the person who rented it, on the days of the rental, and points for premium quality are taken once.
- Signing out is a POST with a CSRF token.
- A new password signs out every other device; signing up, changing a password, invitations and the search have limits.
- Uploads: JPG, PNG or WEBP, 2 MB, 4000 pixels, no SVG; replacing a picture deletes the previous upload.
- Card numbers typed into the simulated payment form stay in the browser.
- Names and titles are no longer placed inside inline scripts.
- An administrator cannot delete or demote their own account by mistake.
- The Docker setup for development listens on this computer only.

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
