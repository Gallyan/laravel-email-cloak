# Changelog

All notable changes to `laravel-email-cloak` will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [Unreleased]

## [0.7.0] - 2027-01-02

### Removed

- The `high` level. Its `aria-label` gave bots "contact at example dot com" in clear text, and visitors could not copy the address. It now renders as `low`, with a warning in the logs. Use `medium`, or a label for more protection.
- The `aria` option, which only `high` used. The package ignores it if your published config file still has it.
- The `.email-cloak--scrambled` rule of the stylesheet. You can keep the one you published.

## [0.6.0] - 2027-01-02

### Added

- An unknown level, such as a typo or a name from before 0.5.0, logs a warning. It still renders as `low`.

### Changed

- The `low` and `medium` levels no longer have an `aria-label`. Screen readers get the address itself, as on screen, and bots no longer find "contact at example dot com" in the HTML. The `aria` option applies to the `high` level only.

## [0.5.0] - 2027-01-02

### Changed

- The levels are now `low`, `medium` (default) and `high`, instead of `light`, `balanced` and `paranoid`. Rename them in your calls, your `.env` and your published config file: the package renders an old name as `low`, without warning.

### Removed

- `route_middleware`: the route has the rate limit as its only middleware. The package ignores this option if your published config file still has it. If you had added `auth` to it, the route no longer requires a login.

## [0.4.0] - 2027-01-02

### Removed

- `route_enabled` (`EMAIL_CLOAK_ROUTE_ENABLED`): the package registers its route in all cases. Use `route_prefix` and `route_middleware` to change it. `route_prefix` no longer accepts a full URL.
- `route_name` (`EMAIL_CLOAK_ROUTE_NAME`): the name is `email-cloak.mailto`.
- `css_class` (`EMAIL_CLOAK_CSS_CLASS`): links have the `email-cloak` class. Add yours in each call, or style `.email-cloak`.
- `EMAIL_CLOAK_DECOY`: set `decoy` in the published config file.

The package ignores these options if your published config file still has them.

### Documentation

- Shorter README, with a table of the options.

## [0.3.1] - 2027-01-02

### Security

- Links stay on the current site even if the base path of the request is forged with a backslash or a control character. This needed a trusted proxy that forwards `X-Forwarded-Prefix` from visitors, and a Symfony version that does not check this header.

## [0.3.0] - 2027-01-02

### Security

- Links no longer contain the host of the request. If a page was cached without regard to the host, a forged `Host` header could make its links point to another site.

### Changed

- Links are relative to the current site (`/m?t=…`). HTML shown on another domain needs `EMAIL_CLOAK_ROUTE` set to a full URL, which is kept as is, and `EMAIL_CLOAK_ROUTE_ENABLED=false` with your own route.

## [0.2.0] - 2027-01-02

If you published the views, compare them with the new component.

### Added

- The component uses its content as the label. It used to ignore it and show the address.
- The component accepts a `class` attribute, added to the configured class. `render()`, `renderOrText()` and the directive take it as an optional fourth argument.

### Changed

- The rate limit counts an IPv6 /64 network as one visitor, instead of each of its addresses.

### Fixed

- An `aria` replacement is no longer altered by the next ones, for example `-` inside ` at-sign `.

### Documentation

- Voice control and the accessible name, commands for the code checks and the browser tests.

## [0.1.3] - 2027-01-02

After updating, run `php artisan vendor:publish --tag=email-cloak-assets --force`: the stylesheet changed. If you published the views, compare them with the new component.

### Fixed

- A null address no longer breaks the page in the directive, the component and `renderOrText()`.
- Address links read left to right on right-to-left pages: `paranoid` showed them reversed.
- An `aria` map without `@` no longer leaves the literal address in the `aria-label`.
- A blank label shows the address instead of a link without text.
- Labels wrap between words on narrow screens instead of inside them.
- Invalid UTF-8 bytes in a refused address no longer swallow the characters around them.

### Changed

- The level is case-insensitive, and an empty one means `balanced`, the documented default.
- Link expiry follows Laravel's clock, so you can test it with `travel()`.

### Documentation

- Component and punctuation, session guards on the proxy route, custom proxy route, trusted proxies, page caching, strict CSP, emails, upgrades, PHP 8.6.
- Security policy in `SECURITY.md`.

## [0.1.2] - 2027-01-01

### Changed

- Tests, CI and development tooling files are no longer shipped in the installed package.

## [0.1.1] - 2027-01-01

### Changed

- Composer package renamed to `orsal/laravel-email-cloak`, repository moved to `Gallyan/laravel-email-cloak`.

## 0.1.0 - 2027-01-01

### Added

- Blade directive `@cloakedEmail($email, ?$level, ?$label)`.
- Anonymous Blade component `<x-email-cloak::cloaked-email :email :level :label />`.
- Three obfuscation levels: `light` (decimal HTML entities + proxy), `balanced` (default — adds `display:none` decoy spans around the `@`), `paranoid` (characters scrambled in DOM order, reordered visually via flex `order`).
- Encrypted, stateless mailto proxy route (`/m?t={token}`) with TTL, per-IP rate limit (default 10/min), `X-Robots-Tag: noindex, nofollow` and server-side `FILTER_VALIDATE_EMAIL` check before redirect. The token carries its purpose and is never unserialized; the address is percent-encoded in the `mailto:` URI.
- Verbalised `aria-label` (configurable map; defaults to English `at` / `dot` / `dash` / `underscore` / `plus`), left out when a label is provided.
- `renderOrText()`, used by the directive and the component: a refused address is shown as encoded text without a link instead of breaking the page.
- Configurable proxy route: `route_enabled`, `route_prefix`, `route_name`, `route_middleware` — host application can disable the auto-registered route or set its middleware list (auth, custom guards).
- Publishable config (`email-cloak-config`), CSS (`email-cloak-assets`) and views (`email-cloak-views`).
- Test suite (Pest 4 / 5 + Orchestra Testbench): unit, feature and integration tests asserting that no literal email or `@` character is leaked at any level.
- CI matrix: PHP 8.4 / 8.5 × Laravel 12 / 13 and PHP 8.6 × Laravel 13, plus Pint and PHPStan (Larastan, level 8) jobs.

[Unreleased]: https://github.com/Gallyan/laravel-email-cloak/compare/v0.7.0...HEAD
[0.7.0]: https://github.com/Gallyan/laravel-email-cloak/compare/v0.6.0...v0.7.0
[0.6.0]: https://github.com/Gallyan/laravel-email-cloak/compare/v0.5.0...v0.6.0
[0.5.0]: https://github.com/Gallyan/laravel-email-cloak/compare/v0.4.0...v0.5.0
[0.4.0]: https://github.com/Gallyan/laravel-email-cloak/compare/v0.3.1...v0.4.0
[0.3.1]: https://github.com/Gallyan/laravel-email-cloak/compare/v0.3.0...v0.3.1
[0.3.0]: https://github.com/Gallyan/laravel-email-cloak/compare/v0.2.0...v0.3.0
[0.2.0]: https://github.com/Gallyan/laravel-email-cloak/compare/v0.1.3...v0.2.0
[0.1.3]: https://github.com/Gallyan/laravel-email-cloak/compare/v0.1.2...v0.1.3
[0.1.2]: https://github.com/Gallyan/laravel-email-cloak/compare/v0.1.1...v0.1.2
[0.1.1]: https://github.com/Gallyan/laravel-email-cloak/releases/tag/v0.1.1
