<?php

namespace App\Domain\Carrier\Access;

use Illuminate\Contracts\Auth\Authenticatable;

/**
 * The admin behind a change to a carrier. Only an id and a name: the admin may
 * be an IziDriver admin calling the admin API or one of IziCarrier's own admins
 * (standalone mode), so carrier code never holds an admin model.
 */
final readonly class AdminActor
{
    public function __construct(
        public int $id,
        public ?string $name,
    ) {}

    public static function of(?Authenticatable $user): ?self
    {
        if ($user === null) {
            return null;
        }

        return new self((int) $user->getAuthIdentifier(), $user->name ?? null);
    }
}
