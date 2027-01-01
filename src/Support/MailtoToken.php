<?php

declare(strict_types=1);

namespace Orsal\EmailCloak\Support;

use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Contracts\Encryption\Encrypter;

class MailtoToken
{
    /**
     * Keeps this public token from being mistaken for another payload
     * encrypted with the same application key, and the other way round.
     */
    public const string PURPOSE = 'email-cloak:mailto:';

    public function __construct(private readonly Encrypter $encrypter) {}

    public function issue(string $email, int $expiresAt): string
    {
        $payload = json_encode(['email' => $email, 'exp' => $expiresAt], JSON_THROW_ON_ERROR);

        return $this->encrypter->encrypt(self::PURPOSE.$payload, false);
    }

    /**
     * @return array{
     *     email: string,
     *     exp: int
     * }|null
     */
    public function read(string $token): ?array
    {
        try {
            $decrypted = $this->encrypter->decrypt($token, false);
        } catch (DecryptException) {
            return null;
        }

        if (! is_string($decrypted) || ! str_starts_with($decrypted, self::PURPOSE)) {
            return null;
        }

        $payload = json_decode(substr($decrypted, strlen(self::PURPOSE)), true);

        if (! is_array($payload)) {
            return null;
        }

        $email = $payload['email'] ?? null;
        $exp = $payload['exp'] ?? null;

        if (! is_string($email) || ! is_int($exp)) {
            return null;
        }

        return ['email' => $email, 'exp' => $exp];
    }
}
