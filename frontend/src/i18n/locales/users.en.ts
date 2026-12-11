export default {
  "users": {
    "access": {
      "title": "Pages",
      "package": "Package",
      "follow_default": "Default package ({name})",
      "follow_default_short": "Default package",
      "all_pages": "all pages",
      "pages_count": "{n} pages",
      "added": "Added",
      "removed": "Removed",
      "reset": "Same as package",
      "save": "Save",
      "saved": "Pages saved",
      "history": "Change history",
      "no_history": "No changes yet",
      "system": "System",
      "package_changed": "Package: {from} → {to}",
      "exceptions_changed": "Per-carrier settings changed"
    },
    "tabs": {
      "drivers": "Drivers",
      "carriers": "Carriers"
    },
    "kinds": {
      "driver": "Driver",
      "carrier": "Carrier"
    },
    "driver_statuses": {
      "inprogress": "In review",
      "pending": "Documents missing",
      "incomplete": "Registration incomplete",
      "rejected": "Rejected",
      "completed": "Verified"
    },
    "account_statuses": {
      "pending": "Pending",
      "approved": "Approved",
      "rejected": "Rejected"
    },
    "doc_statuses": {
      "pending": "Pending",
      "approved": "Approved",
      "rejected": "Rejected"
    },
    "documents": {
      "passport": "Passport",
      "driving_license": "Driving licence",
      "tex_passport": "Vehicle registration",
      "company_license": "Company licence"
    },
    "languages": {
      "uz": "O'zbekcha",
      "uz_cyrillic": "Ўзбекча",
      "ru": "Русский",
      "en": "English"
    },
    "all": "All",
    "needs_decision": "Awaiting decision",
    "total": "Total: {n}",
    "unnamed": "Unnamed",
    "not_found": "Not found",
    "no_access": "You don't have access to this section",
    "registered": "Registered {date}",
    "rejected_because": "Rejection reason",
    "approved_at": "Approved {date}",
    "no_rating": "No ratings",
    "online": "Online",
    "no_location": "No location",
    "on_map": "On map",
    "pending_docs": "{n} pending",
    "search": {
      "drivers": "Name, phone, plate or ID",
      "carriers": "Company, TIN, email or city"
    },
    "columns": {
      "drivers": "Driver",
      "carriers": "Carrier",
      "documents": "Documents",
      "status": "Status",
      "updated": "Updated",
      "registered": "Registered"
    },
    "empty": {
      "title": "Nothing found",
      "filtered": "Try a different search.",
      "queue": "The queue is empty, nobody is waiting for a decision.",
      "none": "Nobody has this status."
    },
    "sections": {
      "profile": "Details",
      "documents": "Documents",
      "company": "Company",
      "account": "Account",
      "locations": "Branches",
      "contacts": "Contacts"
    },
    "fields": {
      "phone": "Phone",
      "plate": "Plate number",
      "rating": "Rating",
      "language": "App language",
      "last_login": "Last login",
      "location": "Last location",
      "tin": "TIN",
      "inn": "TIN",
      "state_incorporated": "Registered in",
      "business_started": "In business since",
      "fleet": "Fleet and staff",
      "website": "Website",
      "email": "Email",
      "username": "Username",
      "type": "Type",
      "address": "Address",
      "contact_person": "Contact person",
      "contact_phone": "Contact phone",
      "contacts": "Contacts"
    },
    "actions": {
      "approve": "Approve",
      "reject": "Reject",
      "revoke": "Revoke approval",
      "incomplete": "Mark as incomplete"
    },
    "done": {
      "approve": "Approved",
      "reject": "Rejected",
      "incomplete": "Marked"
    },
    "reject": {
      "label": "Reason",
      "placeholder": "E.g. the vehicle registration photo is blurry, please upload it again",
      "required": "Enter a reason",
      "submit": "Reject"
    },
    "driver": {
      "waiting_review": "All documents are in and waiting for your review.",
      "approve_title": "Approve driver",
      "approve_text": "The pending documents will be approved and the driver will be able to apply for services.",
      "reject_title": "Reject documents",
      "reject_text": "The pending documents will be rejected. The driver gets the reason in a push notification and uploads them again.",
      "incomplete_text": "The driver will be marked as not fully registered.",
      "no_documents": "The driver hasn't uploaded any documents yet.",
      "missing": "Missing"
    },
    "account": {
      "approve_text": "The account will be approved and get full access to the platform.",
      "reject_text": "Enter a reason. It is kept on the account's card.",
      "revoke_title": "Revoke approval"
    },
    "carrier": {
      "approve_title": "Approve carrier",
      "reject_title": "Reject carrier",
      "fleet": "{vehicles} vehicles, {employees} staff",
      "primary": "Primary",
      "no_locations": "No branches added."
    },
    "map": {
      "drivers": "drivers",
      "any_status": "Any status",
      "auto_refresh": "Refreshes every 30 seconds",
      "since": {
        "hour": "1 hour",
        "day": "24 hours",
        "week": "7 days",
        "all": "All"
      },
      "empty_title": "Nobody found",
      "empty_text": "No driver sent a location in this period. Pick a wider one.",
      "no_key_title": "Google Maps key is not set",
      "no_key_text": "To show the map, add the key to frontend/.env and restart the dev server. The list on the left works without it.",
      "load_failed": "Couldn't load Google Maps. Check the key and its restrictions.",
      "fit_all": "Show everyone",
      "seen": "Last location",
      "open_card": "Open card"
    }
  },
  "carrier_packages": {
    "title": "Carrier packages",
    "subtitle": "A package decides which pages a carrier sees in its panel. Pages can also be added or removed for one carrier on its card.",
    "add": "Add package",
    "new_title": "New package",
    "edit_title": "Edit package",
    "fields": {
      "name": "Name",
      "description": "Description",
      "features": "Pages",
      "is_default": "Default package"
    },
    "default_tag": "Default",
    "default_hint": "Every newly approved carrier gets this package. Carriers without a package see its pages too.",
    "default_locked": "The mark cannot be removed: make another package the default instead.",
    "carriers_count": "{n} carriers",
    "pages_count": "{n} of {total} pages",
    "empty": "No packages yet",
    "select_all": "All",
    "clear_all": "Clear",
    "delete_title": "Delete package",
    "delete_text": "\"{name}\" will be deleted. Its carriers move to the default package.",
    "done": {
      "created": "Package added",
      "updated": "Package saved",
      "deleted": "Package deleted",
      "access_saved": "Pages saved"
    },
    "errors": {
      "default_required": "The default package cannot lose its mark: make another package the default instead.",
      "default_delete": "The default package cannot be deleted."
    },
    "validation": {
      "name_required": "Enter the package name",
      "name_max": "At most 100 characters",
      "description_max": "At most 255 characters",
      "unknown_feature": "Unknown page",
      "package_missing": "No such package"
    }
  }
}
