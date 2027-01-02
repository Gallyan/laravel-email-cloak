<?php

declare(strict_types=1);

use Orsal\EmailCloak\Support\MailtoToken;

it('returns 429 once the per-IP rate limit is exceeded', function () {
    config()->set('email-cloak.rate_limit', 3);

    $token = app(MailtoToken::class)->issue('foo@bar.tld', time() + 3600);
    $url = '/m?t='.rawurlencode($token);

    for ($i = 0; $i < 3; $i++) {
        $this->get($url)->assertStatus(302);
    }

    $this->get($url)->assertStatus(429);
});

it('counts invalid token requests against the rate limit too', function () {
    config()->set('email-cloak.rate_limit', 2);

    $url = '/m?t=garbage';

    $this->get($url)->assertStatus(404);
    $this->get($url)->assertStatus(404);
    $this->get($url)->assertStatus(429);
});

it('counts an IPv6 /64 network as one visitor', function () {
    config()->set('email-cloak.rate_limit', 1);
    $statusFor = fn (string $ip): int => $this->withServerVariables(['REMOTE_ADDR' => $ip])->get('/m?t=x')->status();

    expect($statusFor('2001:db8:1:2::1'))->toBe(404)
        ->and($statusFor('2001:db8:1:2:ffff::9'))->toBe(429)
        ->and($statusFor('2001:db8:1:3::1'))->toBe(404)
        ->and($statusFor('::ffff:198.51.100.7'))->toBe(404)
        ->and($statusFor('::ffff:198.51.100.8'))->toBe(404);
});
