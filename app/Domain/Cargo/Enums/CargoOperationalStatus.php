<?php

namespace App\Domain\Cargo\Enums;

enum CargoOperationalStatus: string
{
    case ASSIGNED = 'assigned';
    case GOING_TO_PICKUP = 'going_to_pickup';
    case ARRIVED_AT_PICKUP = 'arrived_at_pickup';
    case DOCUMENTS_COLLECTED = 'documents_collected';
    case LOADED = 'loaded';
    case DEPARTED = 'departed';
    case BORDER_WAITING = 'border_waiting';
    case BORDER_CONTROL = 'border_control';
    case BORDER_CROSSED = 'border_crossed';
    case ARRIVED_AT_DESTINATION = 'arrived_at_destination';
    case UNLOADING = 'unloading';
    case DELIVERED = 'delivered';
    case COMPLETED = 'completed';

    public function label(): string
    {
        return match ($this) {
            self::ASSIGNED => 'Biriktirildi',
            self::GOING_TO_PICKUP => 'Yuk olishga ketmoqda',
            self::ARRIVED_AT_PICKUP => 'Yetib keldi',
            self::DOCUMENTS_COLLECTED => 'Hujjatlarni oldim',
            self::LOADED => 'Yuklandi',
            self::DEPARTED => 'Yo‘lga chiqdi',
            self::BORDER_WAITING => 'Chegarada',
            self::BORDER_CONTROL => 'Nazoratda',
            self::BORDER_CROSSED => 'Chegaradan o‘tdi',
            self::ARRIVED_AT_DESTINATION => 'Manzilga yetdi',
            self::UNLOADING => 'Tushirilmoqda',
            self::DELIVERED => 'Yetkazildi',
            self::COMPLETED => 'Yakunlandi',
        };
    }

    /**
     * Valid next steps from this status. Driver-submitted status updates are
     * rejected by UpdateCargoOperationalStatusAction unless the target is in
     * this list for the cargo's current status.
     *
     * The border steps are optional: a domestic trip goes straight from
     * DEPARTED to ARRIVED_AT_DESTINATION, and an international one may cross
     * more than one border (BORDER_CROSSED -> BORDER_WAITING again).
     */
    public function next(): array
    {
        return match ($this) {
            self::ASSIGNED => [self::GOING_TO_PICKUP],
            self::GOING_TO_PICKUP => [self::ARRIVED_AT_PICKUP],
            self::ARRIVED_AT_PICKUP => [self::DOCUMENTS_COLLECTED],
            self::DOCUMENTS_COLLECTED => [self::LOADED],
            self::LOADED => [self::DEPARTED],
            self::DEPARTED => [self::BORDER_WAITING, self::ARRIVED_AT_DESTINATION],
            self::BORDER_WAITING => [self::BORDER_CONTROL],
            self::BORDER_CONTROL => [self::BORDER_CROSSED],
            self::BORDER_CROSSED => [self::BORDER_WAITING, self::ARRIVED_AT_DESTINATION],
            self::ARRIVED_AT_DESTINATION => [self::UNLOADING],
            self::UNLOADING => [self::DELIVERED],
            self::DELIVERED => [self::COMPLETED],
            self::COMPLETED => [],
        };
    }
}
