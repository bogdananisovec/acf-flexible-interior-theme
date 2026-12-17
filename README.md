# Interior Design — Custom WordPress Theme

An editor-controlled interior-design website with reusable page sections and scroll-driven visual storytelling.

[Deutsch](README.de.md) · [Developer portfolio](https://bohdan-anisovets.com/) · [View project](https://bohdan-anisovets.com/projects/interior/)

![Project preview](docs/preview-1.webp)

![Project preview](docs/preview-2.webp)

## My contribution

I implemented the WordPress theme, ACF architecture, responsive frontend, animations and lead routing. A designer supplied approximately 80% of the visual design.

## Features

- ACF Flexible Content and shared site settings.
- Reusable templates for services, projects, reviews and content pages.
- Canvas/image-sequence scroll animation and alternative hero layouts.
- Editor-managed content and configurable enquiry routing.

## Stack and structure

WordPress, PHP, ACF Pro, JavaScript, CSS

`acf/` holds field exports; `inc/` holds rendering/integration logic; `assets/` contains frontend media and styles.

## Local setup

1. Install WordPress and your own licensed copy of ACF Pro.
2. Place the theme under `wp-content/themes/acf-flexible-interior-theme` and activate it.
3. Sync/import the JSON field groups from `acf/`.
4. Create demo pages, assign templates, set menus and populate the ACF content. No database or customer uploads are included.

## Validation

Run `php tests/sections.php` to check the ACF layout callbacks in `inc/sections/` and the Telegram delivery labels. The admin column reads the CRM manager card ID when available and preserves legacy delivery records.

PHP syntax and ACF JSON parsing were checked. Reconstructing a complete site requires editor content and a WordPress runtime.

## Scope of this public copy

The repo contains the theme source, not a one-click clone of the production database. The standalone [CRM plugin](https://github.com/bogdananisovec/wp-lead-crm-messenger) is presented separately. Legacy relay URLs use reserved example domains.

This is a standalone portfolio source copy. Production databases, credentials, customer records and local runtime data are excluded. Third-party packages and assets retain their respective rights; their inclusion does not imply authorship.
