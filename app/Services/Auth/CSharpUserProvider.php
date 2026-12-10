<?php

namespace App\Services\Auth;

use Illuminate\Auth\EloquentUserProvider;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Contracts\Hashing\Hasher;

/** Signs people in against the C#-format password hashes and active flag in "users". */
class CSharpUserProvider extends EloquentUserProvider
{
    public function __construct(Hasher $hasher, string $model, private readonly CSharpPasswordHasher $passwords)
    {
        parent::__construct($hasher, $model);
    }

    public function retrieveByCredentials(array $credentials)
    {
        if (! isset($credentials['email'])) {
            return null;
        }

        return $this->createModel()->newQuery()->where('email', strtolower(trim($credentials['email'])))->first();
    }

    public function validateCredentials(Authenticatable $user, array $credentials): bool
    {
        return $this->passwords->verify((string) ($credentials['password'] ?? ''), $user->getAuthPassword());
    }

    /** Hashes stay in the C# format so both systems can verify them; nothing to rehash. */
    public function rehashPasswordIfRequired(Authenticatable $user, array $credentials, bool $force = false): void
    {
    }

    public function retrieveByToken($identifier, #[\SensitiveParameter] $token) { return null; }
    public function updateRememberToken(Authenticatable $user, #[\SensitiveParameter] $token): void {}
}
