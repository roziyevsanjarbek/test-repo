<?php

namespace App\Domain\Notification\Enums;

/**
 * What a Driver's push notification is about — the unit the Driver turns
 * pushes on or off by in the mobile app. Only the push is affected: the
 * notification is still stored and shown in the in-app list.
 */
enum NotificationCategory: string
{
    case CARGO = 'cargo';
    case SAVED_SEARCH = 'saved_search';
    case TRANSPORT_OFFER = 'transport_offer';
    case SERVICE = 'service';
    case VACANCY = 'vacancy';
    case TRIP_DECLARATION = 'trip_declaration';
    case ACCOUNT = 'account';
    case CHAT = 'chat';

    /**
     * The category of a stored notification: by its `type` where the type
     * says more than the subject (a saved-search match is about a cargo or
     * an offer, but the Driver turns it off as "saved searches"), otherwise
     * by its `notifiable` morph. Null when nothing matches — such a push
     * follows the master switch only.
     */
    public static function forNotification(?string $notifiableType, ?string $type = null): ?self
    {
        return match ($type) {
            'saved_search_match' => self::SAVED_SEARCH,
            'driver_profile' => self::ACCOUNT,
            'chat' => self::CHAT,
            default => match ($notifiableType) {
                'cargo_assignment', 'cargo_trip_job' => self::CARGO,
                'transport_offer', 'transport_offer_request' => self::TRANSPORT_OFFER,
                'service', 'click_transaction' => self::SERVICE,
                'vacancy', 'employee' => self::VACANCY,
                'trip_declaration' => self::TRIP_DECLARATION,
                'driver' => self::ACCOUNT,
                'conversation' => self::CHAT,
                default => null,
            },
        };
    }

    /** @return list<string> */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
