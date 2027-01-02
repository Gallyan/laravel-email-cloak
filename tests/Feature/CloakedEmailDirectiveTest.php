<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Blade;
use Orsal\EmailCloak\EmailCloak;

it('renders without the literal email anywhere in the markup', function () {
    $email = 'contact@monsite.fr';

    $html = app(EmailCloak::class)->render($email)->toHtml();

    expect($html)->not->toContain($email);
    expect($html)->not->toContain('mailto:');
    expect($html)->not->toContain('@');
});

it('encodes every character of the email as a decimal HTML entity', function () {
    $email = 'a@b.c';

    $html = app(EmailCloak::class)->render($email)->toHtml();

    expect($html)
        ->toContain('&#97;')
        ->toContain('&#64;')
        ->toContain('&#98;')
        ->toContain('&#46;')
        ->toContain('&#99;');
});

it('lets screen readers read the address itself when its characters are in order', function (string $level) {
    $html = app(EmailCloak::class)->render('jane@example.com', $level)->toHtml();

    expect($html)->not->toContain('aria-label');
})->with(['low', 'medium', 'unknown']);

it('emits a verbalised aria-label instead of the raw address at high level', function () {
    $email = 'jane@example.com';

    $html = app(EmailCloak::class)->render($email, 'high')->toHtml();

    expect($html)
        ->toContain('aria-label="jane at example dot com"')
        ->not->toContain('aria-label="jane@example.com"');
});

it('points href to the configured proxy route with an opaque token', function () {
    config()->set('email-cloak.route_prefix', '/m');
    $email = 'foo@bar.tld';

    $html = app(EmailCloak::class)->render($email)->toHtml();

    expect($html)->toMatch('#href="/m\?t=[^"]+"#');
    expect($html)->not->toContain($email);
});

it('uses a custom label when provided and still hides the address from the link', function () {
    $email = 'support@example.com';

    $html = app(EmailCloak::class)->render($email, label: 'Contact us')->toHtml();

    expect($html)
        ->toContain('>Contact us</a>')
        ->not->toContain($email);
});

it('omits the scrambled class when high is combined with a custom label', function () {
    $html = app(EmailCloak::class)->render('foo@bar.tld', 'high', 'Contact us')->toHtml();

    expect($html)
        ->not->toContain('email-cloak--scrambled')
        ->toContain('>Contact us</a>');
});

it('throws when render() receives an invalid email', function () {
    app(EmailCloak::class)->render('not-an-email');
})->throws(InvalidArgumentException::class);

it('compiles the @cloakedEmail blade directive', function () {
    $compiled = Blade::compileString("@cloakedEmail('foo@bar.tld')");

    expect($compiled)->toContain('Orsal\\EmailCloak\\EmailCloak');
    expect($compiled)->toContain("renderOrText('foo@bar.tld')");
});

it('injects display:none decoy spans at medium level', function () {
    $html = app(EmailCloak::class)->render('foo@bar.tld', 'medium')->toHtml();

    expect($html)
        ->toContain('data-cloak-decoy')
        ->toContain('aria-hidden="true"');
});

it('scrambles characters into ordered flex spans at high level', function () {
    $html = app(EmailCloak::class)->render('foo@bar.tld', 'high')->toHtml();

    expect($html)
        ->toContain('email-cloak--scrambled')
        ->toMatch('/<span style="order:\d+">/');
});

it('does not expose the verbalised address when a label is provided', function () {
    $html = app(EmailCloak::class)->render('contact@example.com', label: 'Contact us')->toHtml();

    expect($html)
        ->not->toContain('aria-label')
        ->not->toContain('contact at example');
});

it('keeps the refused address out of the exception message', function () {
    $message = '';

    try {
        app(EmailCloak::class)->render('user@localhost');
    } catch (InvalidArgumentException $exception) {
        $message = $exception->getMessage();
    }

    expect($message)
        ->toContain('valid email address')
        ->not->toContain('user@localhost');
});

it('renders a refused address as encoded text without a link', function (string $template) {
    $html = Blade::render($template, ['email' => 'user@localhost']);

    expect($html)
        ->not->toContain('<a')
        ->not->toContain('user@localhost');
    expect(trim(html_entity_decode($html)))->toBe('user@localhost');
})->with([
    'directive' => '@cloakedEmail($email)',
    'component' => '<x-email-cloak::cloaked-email :email="$email" />',
]);

it('escapes a refused address holding HTML', function () {
    $html = Blade::render('@cloakedEmail($email)', ['email' => '<script>alert(1)</script>']);

    expect($html)->not->toContain('<');
});

it('renders only the escaped label when the address is refused', function () {
    $html = Blade::render('@cloakedEmail($email, null, $label)', [
        'email' => 'user@localhost',
        'label' => 'Write <us>',
    ]);

    expect(trim($html))->toBe('Write &lt;us&gt;');
});

it('hides decoys whatever the configured css class', function () {
    $css = (string) file_get_contents(__DIR__.'/../../resources/css/email-cloak.css');

    expect($css)->toMatch('/^\[data-cloak-decoy\] \{\s+display: none;/m');
});

it('renders nothing but the label when the address is null', function (string $template) {
    expect(trim(Blade::render($template, ['email' => null, 'label' => null])))->toBe('')
        ->and(trim(Blade::render($template, ['email' => null, 'label' => 'Write'])))->toBe('Write');
})->with([
    'directive' => '@cloakedEmail($email, null, $label)',
    'component' => '<x-email-cloak::cloaked-email :email="$email" :label="$label" />',
]);

it('shows a refused address when the label is blank', function () {
    $html = Blade::render('@cloakedEmail($email, null, "")', ['email' => 'user@localhost']);

    expect(html_entity_decode($html))->toBe('user@localhost');
});
