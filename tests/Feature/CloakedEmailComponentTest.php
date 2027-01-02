<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Blade;

it('renders the x-email-cloak::cloaked-email component without exposing the address', function () {
    $email = 'contact@example.com';

    $html = Blade::render(
        '<x-email-cloak::cloaked-email :email="$email" />',
        ['email' => $email]
    );

    expect($html)
        ->not->toContain($email)
        ->not->toContain('mailto:')
        ->toContain('aria-label="contact at example dot com"');
});

it('forwards the level prop to the underlying renderer', function () {
    $html = Blade::render(
        '<x-email-cloak::cloaked-email email="foo@bar.tld" level="paranoid" />'
    );

    expect($html)
        ->toContain('email-cloak--scrambled')
        ->toMatch('/<span style="order:\d+">/');
});

it('forwards the label prop to the underlying renderer', function () {
    $html = Blade::render(
        '<x-email-cloak::cloaked-email email="foo@bar.tld" label="Write to us" />'
    );

    expect($html)
        ->toContain('>Write to us</a>')
        ->not->toContain('foo@bar.tld');
});

it('stays separated from the text on the next line', function () {
    $html = Blade::render("<x-email-cloak::cloaked-email email=\"foo@bar.tld\" />\nor call us");

    expect($html)->toMatch('#</a>\s+or call us$#');
});

it('renders nothing when the email attribute is missing', function () {
    expect(trim(Blade::render('<x-email-cloak::cloaked-email />')))->toBe('');
});

it('uses its content as the label', function (?string $email) {
    $html = Blade::render(
        '<x-email-cloak::cloaked-email :email="$email"><b>{{ $text }}</b></x-email-cloak::cloaked-email>',
        ['email' => $email, 'text' => 'Sales & <support>']
    );

    expect($html)
        ->toContain('Sales &amp; &lt;support&gt;')
        ->not->toContain('<b>')
        ->not->toContain('aria-label')
        ->not->toContain('&#64;');
})->with(['foo@bar.tld', null]);

it('prefers the label attribute to its content', function () {
    $html = Blade::render('<x-email-cloak::cloaked-email email="foo@bar.tld" label="Write">Call</x-email-cloak::cloaked-email>');

    expect($html)->toContain('>Write</a>')->not->toContain('Call');
});

it('adds its class to the configured one', function () {
    $html = Blade::render('<x-email-cloak::cloaked-email email="foo@bar.tld" class="btn btn-primary" />');

    expect($html)->toContain('class="email-cloak btn btn-primary"');
});

it('escapes its class only once', function (string $attribute) {
    $html = Blade::render("<x-email-cloak::cloaked-email email=\"foo@bar.tld\" {$attribute} />", ['class' => '[&>svg]:w-4']);

    expect($html)->toContain('class="email-cloak [&amp;&gt;svg]:w-4"');
})->with(['class="[&>svg]:w-4"', ':class="$class"', 'class="{{ $class }}"']);

it('leaves the indentation of its content out of the link', function () {
    $html = Blade::render("<x-email-cloak::cloaked-email email=\"foo@bar.tld\">\n    Write\n</x-email-cloak::cloaked-email>");

    expect($html)->toContain('>Write</a>');
});
