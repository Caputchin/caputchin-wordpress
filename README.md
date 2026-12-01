# Caputchin for WordPress

Privacy-first, surveillance-free bot verification for WordPress forms. This plugin adds the [Caputchin](https://caputchin.com/?ref=wp-readme&utm_source=github&utm_medium=referral&utm_campaign=2026-12-always-on) widget to your forms and verifies each submission on your server before it is accepted.

User-facing documentation lives in [`readme.txt`](readme.txt) (the WordPress.org plugin readme). This file is for people working on the plugin.

## What it does

- Renders the Caputchin widget on a form, which injects a single-use token when the visitor passes.
- On submit, the server posts that token to the Caputchin verification endpoint with the site secret and accepts the form only when verification succeeds. Verification is fail-closed: anything other than an explicit success is rejected.

## Coverage

- WordPress core comment, login, registration, and lost-password forms.
- Contact Form 7, WPForms, Fluent Forms.
- Blocks and shortcodes for anywhere else: `[caputchin]` (checkbox widget) and `[caputchin-game]` (game).

## Layout

```
caputchin.php          Plugin header, constants, autoloader, bootstrap
src/                   Namespaced source (Caputchin\WP)
  Verify/              The verification core (Verifier, VerifyResult, ErrorMessages)
  Admin/               Settings page
  Frontend/            Block + shortcode
  Integrations/        One adapter per supported form
assets/widget/         The published @caputchin/widget bundle, served by the site
bin/vendor-widget.sh   Refreshes assets/widget/ from npm (exact version)
e2e/                   Dockerized WordPress for local end-to-end testing
```

## Local development

The runtime has no Composer dependency (a small PSR-4 autoloader ships in `caputchin.php`). Composer is dev-only, for coding standards and tests:

```
composer install
composer lint     # phpcs (WordPress Coding Standards)
composer test     # phpunit
```

The widget bundle is vendored, not loaded from a CDN (WordPress.org requires plugin JavaScript to ship locally). To move to a new widget release, run `bin/vendor-widget.sh <version>` with an exact version and commit `assets/widget/`.

A full local environment that runs the widget end-to-end against a local verification backend is in [`e2e/`](e2e/) (Docker). See `e2e/README.md`.

## License

GPL-2.0-or-later. See [`LICENSE`](LICENSE).
