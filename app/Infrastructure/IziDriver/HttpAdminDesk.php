<?php

namespace App\Infrastructure\IziDriver;

use App\Contracts\Admins\AdminDesk;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

/**
 * AdminDesk over IziDriver's internal API: IziDriver's admins answer carrier
 * support (project-split-plan §3). The staff list is cached for a minute; when
 * IziDriver is down the last known list is used.
 */
class HttpAdminDesk implements AdminDesk
{
    private const CACHE_KEY = 'izidriver:admin-staff';

    public function __construct(private readonly IziDriverClient $izidriver) {}

    public function staffIds(): array
    {
        if (is_array($cached = Cache::get(self::CACHE_KEY))) {
            return $cached;
        }

        try {
            $ids = array_values(array_map('intval', (array) $this->izidriver->get('admins/staff')));
        } catch (IziDriverUnavailable $e) {
            Log::warning('IziDriver admin staff unknown', ['error' => $e->getMessage()]);

            return (array) Cache::get(self::CACHE_KEY.':last', []);
        }

        Cache::put(self::CACHE_KEY, $ids, 60);
        Cache::forever(self::CACHE_KEY.':last', $ids);

        return $ids;
    }

    public function chatMessage(int $adminId, string $text): void
    {
        SendToIziDriver::dispatch("admins/{$adminId}/chat-message", ['text' => $text]);
    }
}
