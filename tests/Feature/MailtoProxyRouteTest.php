<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Crypt;
use Orsal\EmailCloak\EmailCloak;
use Orsal\EmailCloak\Support\MailtoToken;

it('redirects a valid token to the mailto: URL', function () {
    $token = app(MailtoToken::class)->issue('foo@bar.tld', time() + 3600);

    $response = $this->get('/m?t='.rawurlencode($token));

    $response->assertStatus(302);
    expect($response->headers->get('Location'))->toBe('mailto:foo@bar.tld');
    expect($response->headers->get('X-Robots-Tag'))->toBe('noindex, nofollow');
});

it('returns 410 Gone when the token is expired', function () {
    $token = app(MailtoToken::class)->issue('foo@bar.tld', time() - 1);

    $this->get('/m?t='.rawurlencode($token))->assertStatus(410);
});

it('returns 404 when the token cannot be decrypted', function () {
    $this->get('/m?t='.rawurlencode('not-a-valid-token'))->assertStatus(404);
});

it('returns 404 when the token is missing', function () {
    $this->get('/m')->assertStatus(404);
});

it('returns 404 when the decrypted payload misses required keys', function () {
    $token = Crypt::encryptString(MailtoToken::PURPOSE.'{"something":"else"}');

    $this->get('/m?t='.rawurlencode($token))->assertStatus(404);
});

it('returns 404 when the decrypted email is not a valid address', function () {
    $token = app(MailtoToken::class)->issue('not-an-email', time() + 3600);

    $this->get('/m?t='.rawurlencode($token))->assertStatus(404);
});

it('follows the link rendered for an address', function () {
    $html = app(EmailCloak::class)->render('foo@bar.tld')->toHtml();
    preg_match('/href="([^"]+)"/', $html, $matches);

    $response = $this->get(html_entity_decode($matches[1]));

    expect($response->headers->get('Location'))->toBe('mailto:foo@bar.tld');
});

it('encodes URI delimiters so an address cannot add mailto fields', function () {
    $token = app(MailtoToken::class)->issue('a%40b.tld?bcc=evil&body=x@bar.tld', time() + 3600);

    $response = $this->get('/m?t='.rawurlencode($token));

    expect($response->headers->get('Location'))
        ->toBe('mailto:a%2540b.tld%3Fbcc%3Devil%26body%3Dx@bar.tld');
});

it('returns 404 for an application token issued for another purpose', function (Closure $encrypt) {
    $token = $encrypt(['email' => 'foo@bar.tld', 'exp' => time() + 3600]);

    $this->get('/m?t='.rawurlencode($token))->assertStatus(404);
})->with([
    'serialized array' => [fn (array $payload) => Crypt::encrypt($payload)],
    'plain json' => [fn (array $payload) => Crypt::encryptString((string) json_encode($payload))],
]);

it('never unserializes the decrypted payload', function () {
    UnserializeProbe::$awakened = false;
    $token = Crypt::encrypt(new UnserializeProbe);

    $this->get('/m?t='.rawurlencode($token))->assertStatus(404);

    expect(UnserializeProbe::$awakened)->toBeFalse();
});

it('marks the public token with its purpose', function () {
    $token = app(MailtoToken::class)->issue('foo@bar.tld', time() + 3600);

    expect(Crypt::decryptString($token))->toStartWith(MailtoToken::PURPOSE);
});

class UnserializeProbe
{
    public static bool $awakened = false;

    public function __wakeup(): void
    {
        self::$awakened = true;
    }
}
