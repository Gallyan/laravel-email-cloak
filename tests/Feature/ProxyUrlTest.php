<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\URL;
use Orsal\EmailCloak\EmailCloak;

function proxyHref(): string
{
    preg_match('/href="([^"?]*)\?t=/', app(EmailCloak::class)->render('foo@bar.tld')->toHtml(), $matches);

    return $matches[1] ?? '';
}

beforeEach(function () {
    Route::get('/page', fn (): string => proxyHref());
});

it('keeps the host of the request out of the link', function () {
    expect($this->get('http://evil.example/page')->getContent())->toBe('/m');
});

it('keeps the base path of an application installed in a subdirectory', function () {
    $response = $this->call('GET', 'http://localhost/app/page', server: [
        'SCRIPT_NAME' => '/app/index.php',
        'SCRIPT_FILENAME' => '/var/www/app/index.php',
    ]);

    expect($response->getContent())->toBe('/app/m');
});

it('keeps the path of a forced root url', function () {
    URL::forceRootUrl('https://example.com/app');

    expect(proxyHref())->toBe('/app/m');
});

it('links to the root, not to the current page, when the route is the root', function () {
    config()->set('email-cloak.route_prefix', '/');

    expect(proxyHref())->toBe('/');
});

it('keeps a route configured as a full url', function () {
    config()->set('email-cloak.route_prefix', 'https://links.example.com/m');

    expect(proxyHref())->toBe('https://links.example.com/m');
});
