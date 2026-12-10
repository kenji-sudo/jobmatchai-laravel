<?php

namespace App\Services\Auth;

/**
 * Reads and writes password hashes in exactly the format of the C# Argon2PasswordHasher:
 *
 *   base64( 0x01 | salt[16] | Argon2id(password, salt, t=2, m=19456 KiB, p=1)[32] )
 *
 * Because new hashes use the same format, accounts migrated from the C# database keep their passwords,
 * and an account created or reset in Laravel can still sign in to the C# system during a parallel run.
 */
final class CSharpPasswordHasher
{
    private const VERSION = "\x01";
    private const SALT = 16;
    private const LENGTH = 32;
    private const ITERATIONS = 2;
    private const MEMORY_KIB = 19456;

    public function hash(string $password): string
    {
        $salt = random_bytes(self::SALT);

        return base64_encode(self::VERSION.$salt.$this->derive($password, $salt));
    }

    public function verify(string $password, ?string $stored): bool
    {
        if ($stored === null || $stored === '') {
            return false;
        }
        // Accept standard PHP hashes too (for example an account reset with password_hash()).
        if (str_starts_with($stored, '$')) {
            return password_verify($password, $stored);
        }
        $bytes = base64_decode($stored, true);
        if ($bytes === false || strlen($bytes) !== 1 + self::SALT + self::LENGTH || $bytes[0] !== self::VERSION) {
            return false;
        }
        if ($password === '') {
            return false; // libsodium refuses empty input; an empty password never matches.
        }
        $salt = substr($bytes, 1, self::SALT);

        return hash_equals(substr($bytes, 1 + self::SALT), $this->derive($password, $salt));
    }

    private function derive(string $password, string $salt): string
    {
        if (function_exists('sodium_crypto_pwhash')) {
            // libsodium always uses parallelism 1, the same as the C# hasher.
            return sodium_crypto_pwhash(self::LENGTH, $password, $salt, self::ITERATIONS,
                self::MEMORY_KIB * 1024, SODIUM_CRYPTO_PWHASH_ALG_ARGON2ID13);
        }
        throw new \RuntimeException('The sodium PHP extension is required for Argon2id password hashing.');
    }
}
