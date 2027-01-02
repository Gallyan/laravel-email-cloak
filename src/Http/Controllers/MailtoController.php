<?php

declare(strict_types=1);

namespace Orsal\EmailCloak\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Orsal\EmailCloak\Support\MailtoToken;

class MailtoController
{
    public function __construct(private readonly MailtoToken $tokens) {}

    public function __invoke(Request $request): RedirectResponse
    {
        $token = $request->query('t');

        if (! is_string($token) || $token === '') {
            abort(404);
        }

        $payload = $this->tokens->read($token);

        if ($payload === null) {
            abort(404);
        }

        if ($payload['exp'] < now()->getTimestamp()) {
            abort(410);
        }

        if (! filter_var($payload['email'], FILTER_VALIDATE_EMAIL)) {
            abort(404);
        }

        return redirect()
            ->away($this->mailtoUri($payload['email']), 302)
            ->withHeaders(['X-Robots-Tag' => 'noindex, nofollow']);
    }

    /**
     * A valid address may hold `?`, `&` or `%`: encoded, they cannot add
     * recipients or fields to the visitor's message.
     */
    private function mailtoUri(string $email): string
    {
        $at = (int) strrpos($email, '@');

        return 'mailto:'.rawurlencode(substr($email, 0, $at)).'@'.rawurlencode(substr($email, $at + 1));
    }
}
