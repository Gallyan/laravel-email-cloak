# laravel-email-cloak

[![GitHub Workflow Status (main)](https://img.shields.io/github/actions/workflow/status/Gallyan/laravel-email-cloak/ci.yml?branch=main&style=flat-square)](https://github.com/Gallyan/laravel-email-cloak/actions/workflows/ci.yml)
[![Total Downloads](https://img.shields.io/packagist/dt/orsal/laravel-email-cloak.svg?style=flat-square)](https://packagist.org/packages/orsal/laravel-email-cloak)
[![Latest Version](https://img.shields.io/packagist/v/orsal/laravel-email-cloak.svg?style=flat-square)](https://packagist.org/packages/orsal/laravel-email-cloak)
[![License](https://img.shields.io/packagist/l/orsal/laravel-email-cloak.svg?style=flat-square)](LICENSE)

Hide email addresses from scrapers in Laravel, without JavaScript.

Your visitors can read, copy and click the address. Bots that search the HTML for addresses or `mailto:` links find neither. Smarter bots can still get it: see [Limits](#limits).

## Installation

```bash
composer require orsal/laravel-email-cloak
php artisan vendor:publish --tag=email-cloak-assets
```

Add the stylesheet to your layout:

```blade
<link rel="stylesheet" href="{{ asset('vendor/email-cloak/email-cloak.css') }}">
```

> **⚠ Without the stylesheet, your visitors see `NOSPAM-REMOVE-THIS` around the `@`.** Only the `light` level works without it.

After an update, publish the stylesheet again with `--force` and check the [changelog](CHANGELOG.md).

With PHP 8.6, use Laravel 13: Laravel 12 does not support it yet.

## Usage

```blade
@cloakedEmail('contact@example.com')

{{-- level, label, CSS class --}}
@cloakedEmail('contact@example.com', 'light', 'Contact us', 'btn')
```

Or with the component:

```blade
<x-email-cloak::cloaked-email email="contact@example.com" />

<x-email-cloak::cloaked-email :email="$user->email" level="light" class="btn">Contact us</x-email-cloak::cloaked-email>
```

With a label, the HTML holds the address only in encrypted form. The component accepts it as content or as a `label` attribute, and keeps only its text. It leaves a space after the link, so use the directive before punctuation.

In PHP, inject `Orsal\EmailCloak\EmailCloak` and call `render()` with the same arguments.

### Invalid addresses

The directive and the component show an invalid address as encoded text, or its label, without a link. `render()` throws an `InvalidArgumentException`; `renderOrText()` does not.

Validate your addresses with `email:filter`: Laravel's default `email` rule accepts some that this package refuses, such as `user@localhost`. Write accented domains in punycode (`info@xn--mnchen-3ya.de`).

## Levels

| Level | In the HTML | Copy |
|---|---|---|
| `light` | Each character is an HTML entity | ✅ |
| `balanced` *(default)* | `light`, plus hidden decoys around the `@` | ✅ in most browsers |
| `paranoid` | `light`, plus shuffled characters that CSS puts back in order | ❌ |

An unknown level renders as `light`. `paranoid` uses inline `style` attributes: if you have a strict Content-Security-Policy, allow `style-src-attr 'unsafe-inline'`.

At each level, the link points to `/m?t={token}`. This route decrypts the token, then redirects to `mailto:`. It needs no database.

## Configuration

```dotenv
EMAIL_CLOAK_LEVEL=balanced
EMAIL_CLOAK_ROUTE=/m
EMAIL_CLOAK_ROUTE_ENABLED=true
EMAIL_CLOAK_ROUTE_NAME=email-cloak.mailto
EMAIL_CLOAK_TTL=86400
EMAIL_CLOAK_RATE_LIMIT=10
EMAIL_CLOAK_CSS_CLASS=email-cloak
EMAIL_CLOAK_DECOY=NOSPAM-REMOVE-THIS
```

For the other options, publish the config file with `php artisan vendor:publish --tag=email-cloak-config`.

**Expiry.** Links expire after `EMAIL_CLOAK_TTL` seconds and then answer 410. If you cache your pages, set it longer than the cache plus the time a visitor may keep the page open. You can add `resources/views/errors/410.blade.php` to ask visitors to reload the page.

**Rate limit.** Each IP (or IPv6 /64 network) gets 10 clicks per minute. Behind a load balancer or a CDN, configure Laravel's [trusted proxies](https://laravel.com/docs/requests#configuring-trusted-proxies), otherwise your visitors share one limit.

**Middleware.** The route has no session. To put it behind a login, set all three in the config file:

```php
'route_middleware' => ['web', 'auth', 'throttle:email-cloak'],
```

**Your own route.** Set `EMAIL_CLOAK_ROUTE_ENABLED=false` and `EMAIL_CLOAK_ROUTE=/contact-link`, then:

```php
use Orsal\EmailCloak\Http\Controllers\MailtoController;

Route::get('/contact-link', MailtoController::class)->middleware('throttle:email-cloak');
```

**Languages.** Screen readers announce "contact at example dot com". Translate these words in the `aria` option, or where you set the locale:

```php
config(['email-cloak.aria' => ['@' => ' arobase ', '.' => ' point ']]);
```

## Limits

- A bot that renders the page like a browser, or decodes HTML entities or the `aria-label`, can read the address. With a label, it has to follow the rate-limited link.
- Do not use the package in emails or feeds: the decoys show and the links do not work there. Write a plain `mailto:` link.
- Voice control may not find the link when a visitor says the address, because its accessible name differs from the text on screen ([WCAG 2.5.3](https://www.w3.org/WAI/WCAG22/Understanding/label-in-name.html)). A label avoids this.

## Testing

```bash
composer test
vendor/bin/pint --test
vendor/bin/phpstan analyse
```

The browser tests need an extra plugin and Chromium: the `browser` job of the [CI workflow](https://github.com/Gallyan/laravel-email-cloak/blob/main/.github/workflows/ci.yml) lists the commands.

## License

[MIT](LICENSE)
