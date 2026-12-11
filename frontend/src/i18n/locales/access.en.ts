export default {
  "access": {
    "no_access": "You do not have access to this section.",
    "role_names": {
      "super_admin": "Super admin",
      "admin": "Admin",
      "user": "User"
    },
    "rules": {
      "password_min": "Password must be at least 8 characters"
    },
    "admins": {
      "count": "admins",
      "search": "Name or email",
      "search_hint": "Search only covers the admins on this page.",
      "add": "Add admin",
      "create": "Add",
      "edit": "Edit",
      "delete": "Delete",
      "you": "You",
      "no_role": "No role",
      "telegram_linked": "Linked",
      "telegram_none": "Not linked",
      "empty": "No admins yet",
      "columns": {
        "admin": "Admin",
        "role": "Role",
        "telegram": "Telegram",
        "created": "Added"
      },
      "fields": {
        "name": "Name",
        "email": "Email",
        "role": "Role",
        "password": "Password",
        "password_confirmation": "Repeat password"
      },
      "new_title": "New admin",
      "edit_title": "Edit admin",
      "change_password": "Change password",
      "change_password_hint": "Leave off to keep the current password.",
      "cannot_delete_self": "You cannot delete yourself",
      "cannot_delete_last": "The last super admin cannot be deleted",
      "delete_title": "Delete admin",
      "delete_text": "{name} will no longer be able to sign in. This cannot be undone.",
      "save_failed": "Could not save. Check that the chosen role exists.",
      "done": {
        "created": "Admin added",
        "updated": "Admin saved",
        "deleted": "Admin deleted"
      }
    },
    "guards": {
      "admin": "Admin",
      "carrier": "Carrier"
    },
    "sections": {
      "system": "System",
      "users": "Users",
      "services": "Services",
      "other": "Other"
    },
    "resources": {
      "admin": "Admins",
      "admin_profile": "Admin profile",
      "profile": "Profile",
      "role": "Roles",
      "role_permissions": "Role permissions",
      "permission": "Permissions",
      "driver": "Drivers",
      "driver_pinfl": "Driver PINFL",
      "driver_location": "Driver locations",
      "driver-verify": "Driver verification",
      "carrier": "Carriers",
      "carrier-package": "Carrier packages",
      "chat": "Chat",
      "service": "Service requests",
      "service-pricing": "Service prices",
      "service_price": "Service prices (legacy)",
      "queue": "Queue",
      "kazepi": "KazEPI",
      "uzepi": "UzEPI",
      "russia-queue": "Russia queue",
      "insurance": "Insurance",
      "guarantee": "Guarantee",
      "bakat-kazavajuli": "Bakat / Kazavtajuli"
    },
    "actions": {
      "view": "View",
      "create": "Create",
      "update": "Edit",
      "delete": "Delete",
      "approve": "Approve",
      "reject": "Reject",
      "verify": "Verify",
      "assign": "Assign",
      "read": "Read",
      "send": "Send"
    },
    "roles": {
      "add": "Add role",
      "create": "Add",
      "rename": "Rename",
      "delete": "Delete",
      "perm_count": "{n} permissions",
      "empty": "No roles for this guard",
      "empty_hint": "Create one with \"Add role\".",
      "pick": "Pick a role on the left",
      "search": "Search permissions",
      "granted": "granted",
      "select_all": "Select all",
      "clear_all": "Clear all",
      "no_match": "No permission matches",
      "no_permissions": "No permissions for this guard",
      "no_permissions_hint": "Permissions are added on the backend through seeders.",
      "no_permission_view": "You cannot list permissions (permission.view); only the role's own permissions are shown.",
      "unsaved": "Unsaved changes:",
      "discard": "Discard",
      "discard_title": "Unsaved changes",
      "discard_text": "Your unsaved changes will be lost. Continue?",
      "protected": "This role is protected",
      "protected_note": "The super admin must hold every permission, so its permissions cannot be edited by hand. When new permissions appear you can grant them here.",
      "grant_all": "Grant all permissions",
      "grant_all_text": "The super admin gets every permission of this guard.",
      "new_title": "New role",
      "rename_title": "Rename role",
      "fields": {
        "name": "Role name",
        "guard": "For"
      },
      "name_hint": "Code name: lowercase Latin letters, digits, _ or -. For example: operator, moderator.",
      "guard_hint": "Admin — panel admins; Carrier — roles for company staff.",
      "guard_locked": "The guard of an existing role cannot change.",
      "delete_title": "Delete role",
      "delete_text": "The «{name}» role will be deleted and its users lose these permissions.",
      "rules": {
        "name_format": "Start with a lowercase letter; only a–z, 0–9, _ and -",
        "name_taken": "A role with this name already exists"
      },
      "done": {
        "created": "Role added",
        "renamed": "Role renamed",
        "deleted": "Role deleted",
        "saved": "Permissions saved"
      }
    }
  },
  "response": {
    "admin": {
      "cannot_delete_self": "You cannot delete yourself",
      "last_super_admin": "The panel must keep at least one super admin"
    },
    "role": {
      "protected": "The super admin role cannot be changed or deleted"
    }
  }
}
