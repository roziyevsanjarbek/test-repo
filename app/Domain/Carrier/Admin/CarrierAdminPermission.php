<?php

namespace App\Domain\Carrier\Admin;

/**
 * Permissions of IziCarrier's admins (`carrier_admin` guard), one or two per
 * section of the admin panel (project-split-plan.md §11).
 */
enum CarrierAdminPermission: string
{
    case CarriersView = 'carriers.view';
    case CarriersManage = 'carriers.manage';
    case PackagesManage = 'packages.manage';
    case ModerationManage = 'moderation.manage';
    case SupportAnswer = 'support.answer';
    case NotificationsSend = 'notifications.send';
    case WalletManage = 'wallet.manage';
    case ReferencesManage = 'references.manage';
    case SourcesManage = 'sources.manage';
    case SettingsManage = 'settings.manage';
    case AdminsManage = 'admins.manage';
    case AuditView = 'audit.view';

    /** @return list<string> */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }

    /**
     * The given permission names in this enum's (menu) order, so a role reads
     * the same whatever order the database returns.
     *
     * @param  list<string>  $names
     * @return list<string>
     */
    public static function ordered(array $names): array
    {
        return array_values(array_intersect(self::values(), $names));
    }
}
