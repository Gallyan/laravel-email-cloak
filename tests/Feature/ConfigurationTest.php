<?php

declare(strict_types=1);

use Illuminate\Routing\RouteCollection;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;
use Orsal\EmailCloak\EmailCloak;
use Orsal\EmailCloak\EmailCloakServiceProvider;
use Orsal\EmailCloak\Support\MailtoToken;

function cloak(string $email = 'foo@bar.tld', ?string $level = null, ?string $label = null): string
{
    return app(EmailCloak::class)->render($email, $level, $label)->toHtml();
}

/** @param array<string, mixed> $options */
function rebootWith(array $options): void
{
    config()->set($options);
    Route::setRoutes(new RouteCollection);
    (new EmailCloakServiceProvider(app()))->boot();
    Route::getRoutes()->refreshNameLookups();
}

it('ships the documented defaults', function () {
    expect(config('email-cloak'))->toMatchArray([
        'level' => 'medium',
        'route_prefix' => '/m',
        'ttl' => 86400,
        'rate_limit' => 10,
        'decoy' => 'NOSPAM-REMOVE-THIS',
    ])->toHaveCount(6);
});

it('reads every documented environment variable', function (string $variable, string $value, string $key, mixed $expected) {
    $_SERVER[$variable] = $value;

    try {
        $config = require __DIR__.'/../../config/email-cloak.php';
    } finally {
        unset($_SERVER[$variable]);
    }

    expect($config[$key])->toBe($expected);
})->with([
    ['EMAIL_CLOAK_LEVEL', 'high', 'level', 'high'],
    ['EMAIL_CLOAK_ROUTE', '/contact', 'route_prefix', '/contact'],
    ['EMAIL_CLOAK_TTL', '60', 'ttl', 60],
    ['EMAIL_CLOAK_RATE_LIMIT', '3', 'rate_limit', 3],
]);

it('uses the configured level unless the call overrides it', function () {
    config()->set('email-cloak.level', 'high');

    expect(cloak())->toContain('email-cloak--scrambled')
        ->and(cloak(level: 'low'))->not->toContain('email-cloak--scrambled');
});

it('makes the link expire after the configured ttl', function () {
    config()->set('email-cloak.ttl', 60);
    preg_match('/href="([^"]+)"/', cloak(), $matches);

    $this->travel(59)->seconds();
    $this->get($matches[1])->assertStatus(302);

    $this->travel(2)->seconds();
    $this->get($matches[1])->assertStatus(410);
});

it('serves the proxy on the configured route', function () {
    rebootWith(['email-cloak.route_prefix' => '/contact-link']);
    $route = Route::getRoutes()->getByName('email-cloak.mailto');

    expect($route?->uri())->toBe('contact-link')
        ->and($route?->gatherMiddleware())->toBe(['throttle:email-cloak'])
        ->and(cloak())->toContain('/contact-link?t=');
});

it('ignores the removed options', function () {
    rebootWith([
        'email-cloak.route_enabled' => false,
        'email-cloak.route_name' => 'proxy',
        'email-cloak.route_middleware' => [],
        'email-cloak.css_class' => 'old-class',
    ]);

    expect(Route::getRoutes()->getByName('email-cloak.mailto')?->gatherMiddleware())->toBe(['throttle:email-cloak'])
        ->and(cloak())->toContain('class="email-cloak"');
});

it('counts the rate limit per ip', function () {
    config()->set('email-cloak.rate_limit', 1);

    $this->get('/m?t=x')->assertStatus(404);
    $this->get('/m?t=x')->assertStatus(429);
    $this->withServerVariables(['REMOTE_ADDR' => '203.0.113.9'])->get('/m?t=x')->assertStatus(404);
});

it('escapes the label of a valid address', function () {
    expect(cloak(label: '<b>Write</b>'))->toContain('>&lt;b&gt;Write&lt;/b&gt;</a>');
});

it('escapes a valid address holding HTML at every level', function (string $level) {
    $html = cloak('"><script>alert(1)</script>"@example.com', $level);

    expect($html)->not->toContain('<script')->not->toContain('""');
})->with(['low', 'medium', 'high']);

it('surrounds the @ with two decoys', function () {
    $text = html_entity_decode(strip_tags(cloak(level: 'medium')));

    expect($text)->toBe('fooNOSPAM-REMOVE-THIS@NOSPAM-REMOVE-THISbar.tld');
});

it('rebuilds the address from the css order only at high level', function () {
    $email = 'a.rather.long.address@example.com';
    $html = cloak($email, 'high');
    preg_match_all('/<span style="order:(\d+)">(&#\d+;)<\/span>/', $html, $matches);
    $characters = array_map(html_entity_decode(...), $matches[2]);
    $ordered = array_combine($matches[1], $characters);
    ksort($ordered);

    expect(implode('', $ordered))->toBe($email)
        ->and(implode('', $characters))->not->toBe($email)
        ->and($html)->not->toContain('@');
});

it('refuses a well-formed payload carrying another purpose of the same length', function () {
    $json = (string) json_encode(['email' => 'foo@bar.tld', 'exp' => time() + 3600]);
    $token = Crypt::encryptString(str_repeat('x', strlen(MailtoToken::PURPOSE)).$json);

    $this->get('/m?t='.rawurlencode($token))->assertStatus(404);
});

it('publishes the config, the stylesheet and the views', function (string $tag, string $target) {
    $paths = ServiceProvider::pathsToPublish(EmailCloakServiceProvider::class, $tag);

    expect(array_values($paths))->toBe([base_path($target)])
        ->and(file_exists((string) array_key_first($paths)))->toBeTrue();
})->with([
    ['email-cloak-config', 'config/email-cloak.php'],
    ['email-cloak-assets', 'public/vendor/email-cloak/email-cloak.css'],
    ['email-cloak-views', 'resources/views/vendor/email-cloak'],
]);

it('ignores the case of the level', function () {
    expect(cloak(level: 'High'))->toContain('email-cloak--scrambled');
});

it('falls back to medium when no level is set', function (?string $level) {
    config()->set('email-cloak.level', $level);

    expect(cloak())->toContain('data-cloak-decoy');
})->with([null, '']);

it('falls back to low, which needs no stylesheet, for an unknown level', function () {
    expect(cloak(level: 'typo'))
        ->not->toContain('data-cloak-decoy')
        ->not->toContain('email-cloak--scrambled');
});

it('never leaves the @ in the aria-label', function (array $map) {
    config()->set('email-cloak.aria', $map);

    expect(cloak())->not->toContain('@');
})->with([
    'empty map' => [[]],
    'map without the @' => [['.' => ' point ']],
]);

it('exposes neither the address nor the @ at any level', function (string $level) {
    expect(cloak(level: $level))
        ->not->toContain('foo@bar.tld')
        ->not->toContain('mailto:')
        ->not->toContain('@');
})->with(['low', 'medium', 'high']);

it('keeps the address left to right, but not the label', function () {
    expect(cloak())->toContain(' dir="ltr"')
        ->and(cloak(label: 'Contact'))->not->toContain('dir=');
});

it('shows the address when the label is blank', function (string $label) {
    expect(cloak(level: 'low', label: $label))
        ->toContain('aria-label="foo at bar dot tld"')
        ->toContain('&#64;');
})->with(['', ' ']);

it('counts the ttl from the moment the link is rendered', function () {
    $this->travel(10)->days();
    preg_match('/href="([^"]+)"/', cloak(), $matches);

    $this->get($matches[1])->assertStatus(302);
});

it('uses the configured level when the call passes an empty one', function () {
    config()->set('email-cloak.level', 'high');

    expect(cloak(level: ''))->toContain('email-cloak--scrambled');
});

it('adds the class of the call to the configured one', function () {
    $html = app(EmailCloak::class)->render('foo@bar.tld', 'high', class: 'x" onclick="y')->toHtml();

    expect($html)->toContain('class="email-cloak x&quot; onclick=&quot;y email-cloak--scrambled"')
        ->and(app(EmailCloak::class)->renderOrText('foo@bar.tld', class: 'btn')->toHtml())
        ->toContain('class="email-cloak btn"');
});

it('does not replace characters inside an aria replacement', function () {
    config()->set('email-cloak.aria', ['@' => ' at-sign ', '-' => ' dash ']);

    expect(cloak('a-b@bar.tld'))->toContain('aria-label="a dash b at-sign bar.tld"');
});

it('logs an unknown level once, without the address', function () {
    Log::spy();

    cloak(level: 'balanced');
    cloak(level: 'balanced');

    Log::shouldHaveReceived('warning')
        ->once()
        ->withArgs(fn (string $message): bool => str_contains($message, 'balanced') && ! str_contains($message, 'foo'));
});

it('logs nothing when the level is known or unused', function () {
    Log::spy();

    cloak(level: 'low');
    cloak(level: 'Medium');
    cloak(level: 'high');
    cloak(level: 'typo', label: 'Contact');

    Log::shouldNotHaveReceived('warning');
});
