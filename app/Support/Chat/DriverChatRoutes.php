<?php

namespace App\Support\Chat;

use Illuminate\Routing\Route;

/**
 * The /api/chat endpoints as the driver chat gateway splits them
 * (internal-api.md §3.2). Path parameters are written as {}.
 */
final class DriverChatRoutes
{
    public const PREFIX = 'api/chat/';

    /** Answered by IziDriver alone: the driver's support chat with the admins. */
    public const LOCAL = ['POST api/chat/support'];

    /** Both projects answer; IziDriver merges the two lists. */
    public const MERGED = [
        'GET api/chat/conversations',
        'GET api/chat/unread-stats',
        'GET api/chat/search',
    ];

    /** A new conversation goes where its participants say (ChatOwnership::forParticipants). */
    public const CREATE_PRIVATE = 'POST api/chat/conversations/private';

    public const CREATE_GROUP = 'POST api/chat/conversations/group';

    public static function key(Route $route, string $method): string
    {
        return strtoupper($method).' '.preg_replace('/\{[^}]*\}/', '{}', trim($route->uri(), '/'));
    }

    public static function isChat(Route $route): bool
    {
        return str_starts_with($route->uri(), self::PREFIX);
    }

    /** Served by IziCarrier too (everything but the driver's support chat). */
    public static function servedByCarrier(Route $route): bool
    {
        if (! self::isChat($route)) {
            return false;
        }

        foreach ($route->methods() as $method) {
            if (in_array(self::key($route, $method), self::LOCAL, true)) {
                return false;
            }
        }

        return true;
    }
}
