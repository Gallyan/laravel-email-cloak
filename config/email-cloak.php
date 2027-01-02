<?php

declare(strict_types=1);

return [

    /*
    |--------------------------------------------------------------------------
    | Default obfuscation level
    |--------------------------------------------------------------------------
    |
    | May be overridden per call: @cloakedEmail($email, 'paranoid').
    |
    | - light     : decimal HTML entities + proxy route + verbalised aria-label
    | - balanced  : light + display:none decoy spans around the @
    | - paranoid  : light + DOM order scrambled via flex `order` (copy KO)
    |
    | An unknown level renders as `light`, which needs no stylesheet.
    |
    */
    'level' => env('EMAIL_CLOAK_LEVEL', 'balanced'),

    /*
    |--------------------------------------------------------------------------
    | Mailto proxy route
    |--------------------------------------------------------------------------
    |
    | URI exposing the redirect endpoint. The encrypted token is passed in the
    | `?t=` query string.
    |
    | `route_middleware` is the full middleware list of the route. Add yours
    | but keep `throttle:email-cloak`: without it, the per-IP rate limit no
    | longer applies. The route is outside the `web` group and has no session,
    | so a session guard needs ['web', 'auth', 'throttle:email-cloak'].
    |
    */
    'route_prefix' => env('EMAIL_CLOAK_ROUTE', '/m'),

    'route_middleware' => ['throttle:email-cloak'],

    /*
    |--------------------------------------------------------------------------
    | Encrypted token TTL (seconds)
    |--------------------------------------------------------------------------
    |
    | After this duration, the proxy returns 410 Gone. It must exceed the
    | longest time a page is cached, plus the time a visitor may keep it open.
    |
    */
    'ttl' => (int) env('EMAIL_CLOAK_TTL', 86400),

    /*
    |--------------------------------------------------------------------------
    | Per-IP rate limit (requests / minute)
    |--------------------------------------------------------------------------
    |
    | A real user rarely resolves more than a handful of mailto: links per
    | minute (page with several team contacts, accidental clicks, NAT). Bots
    | doing mass harvesting want orders of magnitude more. A low default
    | catches the latter without inconveniencing the former.
    |
    */
    'rate_limit' => (int) env('EMAIL_CLOAK_RATE_LIMIT', 10),

    /*
    |--------------------------------------------------------------------------
    | Special character verbalisation for aria-label
    |--------------------------------------------------------------------------
    |
    | Read by screen readers. Avoids exposing the literal address to bots
    | parsing the aria-label attribute. Override these for non-English
    | speaking sites (e.g. " arobase ", " point " for French).
    |
    */
    'aria' => [
        '@' => ' at ',
        '.' => ' dot ',
        '-' => ' dash ',
        '_' => ' underscore ',
        '+' => ' plus ',
    ],

    /*
    |--------------------------------------------------------------------------
    | Poison text injected in decoy spans (balanced level)
    |--------------------------------------------------------------------------
    |
    | Inserted around the @ in <span data-cloak-decoy> nodes, which the package
    | stylesheet hides. Change it: a bot can learn the default one.
    | Included by scrapers doing raw strip_tags, ignored by browsers at render
    | time and at copy-paste.
    |
    */
    'decoy' => 'NOSPAM-REMOVE-THIS',

];
