# laravel-email-cloak

[![GitHub Workflow Status (main)](https://img.shields.io/github/actions/workflow/status/Gallyan/laravel-email-cloak/ci.yml?branch=main&style=flat-square)](https://github.com/Gallyan/laravel-email-cloak/actions/workflows/ci.yml)
[![Total Downloads](https://img.shields.io/packagist/dt/orsal/laravel-email-cloak.svg?style=flat-square)](https://packagist.org/packages/orsal/laravel-email-cloak)
[![Latest Version](https://img.shields.io/packagist/v/orsal/laravel-email-cloak.svg?style=flat-square)](https://packagist.org/packages/orsal/laravel-email-cloak)
[![License](https://img.shields.io/packagist/l/orsal/laravel-email-cloak.svg?style=flat-square)](LICENSE)

Email address obfuscation for Laravel, with **zero JavaScript** and an encrypted `mailto:` proxy.

Your visitors can read, select and click the address. Bots that scan the HTML for addresses or `mailto:` links find neither.

## Why

You sometimes have to display an email address in clear text, in a legal notice or a GDPR contact page. The usual ways to protect it have a cost:

- **Image**: visitors cannot select it, and an `alt` text that helps screen readers also gives the address to bots.
- **JavaScript**: adds weight to the page and shows nothing when scripts are disabled.
- **Output-parsing middleware**: rewrites the HTML of each response, which slows it down and can break the markup.

`laravel-email-cloak` encodes the address on the server, where you print it. By default the address stays **readable, selectable and copyable**, which limits how well it can resist bots (see [Limits](#limits)).

## Installation

```bash
composer require orsal/laravel-email-cloak
```

Laravel discovers the service provider on its own.

Publish the configuration and the CSS:

```bash
php artisan vendor:publish --tag=email-cloak-config
php artisan vendor:publish --tag=email-cloak-assets
```

Then include the stylesheet in your layout:

```blade
<link rel="stylesheet" href="{{ asset('vendor/email-cloak/email-cloak.css') }}">
```

> **⚠ The CSS is required for the `balanced` (default) and `paranoid` levels.**
> Without it, `balanced` shows the `NOSPAM-REMOVE-THIS` decoys on screen and `paranoid` shows the characters in random order.
> If you only use `light`, you can skip the stylesheet and `--tag=email-cloak-assets`.

## Usage

### Blade directive

```blade
@cloakedEmail('contact@example.com')
```

With a custom label (the address never appears in the rendered HTML, not even verbalised):

```blade
@cloakedEmail('contact@example.com', 'light', 'Contact us')
```

### Blade component

```blade
<x-email-cloak::cloaked-email email="contact@example.com" />

<x-email-cloak::cloaked-email :email="$user->email" level="light" label="Contact us" />
```

### Injectable service

```php
use Orsal\EmailCloak\EmailCloak;

public function show(EmailCloak $cloak)
{
    return view('contact', [
        'mail' => $cloak->render('contact@example.com'),
    ]);
}
```

`render()` throws an `InvalidArgumentException` when the address is not valid. The directive and the component show it as encoded text without a link instead, so one bad stored value cannot break a whole page. Call `renderOrText()` to get the same behaviour from the service.

Laravel's default `email` rule accepts addresses that this package refuses, such as `user@localhost`. Validate with `email:filter` to apply the same check.

## How it works

| Layer | Effect |
|---|---|
| **Decimal HTML entities** | `contact@example.com` becomes `&#99;&#111;&#110;…` in the source. A regex such as `/[\w.]+@[\w.]+/` finds nothing in it, and the browser displays the text as usual. |
| **Encrypted proxy route** | `href` points to `/m?t={token}` instead of `mailto:`. The token is encrypted with your application key, expires after 24 hours by default and needs no database. It carries a purpose marker that the proxy checks. |
| **Rate limit** | Laravel's RateLimiter caps the proxy route at 10 requests per minute and per IP by default. Raise it if many of your visitors share one IP. |
| **Verbalised `aria-label`** | Screen readers announce "contact at example dot com". A bot that looks for this wording can rebuild the address. Pass a label to leave it out. |
| **`X-Robots-Tag: noindex, nofollow`** | Asks search engines not to index the proxy route. |
| **Server-side validation** | The proxy checks the address with `FILTER_VALIDATE_EMAIL` and the expiry date before it redirects. It percent-encodes the address, which therefore cannot add recipients, a subject or a body. |

## Obfuscation levels

Set the default level in `config/email-cloak.php`, or pass one per call.

| Level | Selection | Copy | Bot resistance |
|---|---|---|---|
| `light` | ✅ | ✅ clean | Low: entities and proxy |
| `balanced` *(default)* | ✅ | ✅ most browsers leave the decoys out | Medium: `light`, plus `display:none` decoys around the `@` |
| `paranoid` | ✅ | ❌ scrambled | Higher: `light`, plus characters shuffled in the HTML and put back in order by CSS |

Per-call override:

```blade
@cloakedEmail('contact@example.com', 'paranoid')
```

## Configuration

Environment variables and their defaults:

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

Set `EMAIL_CLOAK_ROUTE_ENABLED=false` if your application registers the proxy
itself (custom controller, authenticated guard, etc.). The published
`config/email-cloak.php` also exposes `route_middleware`, the full middleware
list of the route. Add yours (auth, custom guards) but keep
`throttle:email-cloak`: without it, the per-IP rate limit no longer applies.

For non-English sites, override the `aria` map in the published
`config/email-cloak.php` (e.g. `' arobase '`, `' point '` for French).

## Limits

A bot that renders the page like a browser (headless Chromium, for example) can read the address, because your visitors can. So can a bot written to decode HTML entities or the `aria-label` wording.

The package targets the simpler scrapers, which search raw HTML for addresses and `mailto:` links. To keep the address out of the HTML altogether, pass a label: a bot then has to follow the rate-limited link to get it.

## Testing

```bash
composer install
composer test
```

The suite checks that the address does not appear in clear text in the rendered HTML.

## License

The MIT License (MIT). See [LICENSE](LICENSE) for details.
