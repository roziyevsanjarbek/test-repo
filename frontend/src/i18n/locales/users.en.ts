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
      "drivers_pinfl": "Name, phone, plate, ID or PINFL",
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
    "modal": {
      "prev": "Previous (←)",
      "next": "Next (→)",
      "keys": "through the queue",
      "open_profile": "Full profile",
      "approve_next": "Approve and next →",
      "app_data": "What they entered in the app",
      "app_data_hint": "Check it against the document"
    },
    "pinfl": {
      "title": "PINFL",
      "column": "PINFL",
      "statuses": {
        "ocr_found": "Needs review",
        "ocr_failed": "Not read",
        "duplicate": "Duplicate",
        "confirmed": "Confirmed",
        "none": "Not set"
      },
      "sources": {
        "ocr": "Read off the passport (OCR)",
        "admin": "Typed in by an admin"
      },
      "confidence": {
        "high": "high confidence",
        "medium": "medium confidence",
        "low": "low confidence"
      },
      "masked_hint": "Seeing the whole number needs the “Driver PINFL — View” permission",
      "check_digit": "The check digit does not match — compare it with the passport",
      "duplicate": "Another driver already has this PINFL:",
      "confirmed_at": "Confirmed: {date}",
      "open_passport": "Show passport",
      "confirm": "Confirm",
      "enter": "Enter",
      "edit": "Edit",
      "save": "Save",
      "cancel": "Cancel",
      "placeholder": "14 digits",
      "empty": "No PINFL yet. Type it in from the passport.",
      "empty_readonly": "No PINFL yet.",
      "ocr_failed_hint": "The PINFL could not be read off the passport — type it in.",
      "review_hint": "Compare it with the passport and confirm.",
      "saved": "PINFL saved and confirmed",
      "confirmed": "PINFL confirmed"
    },
    "scan": {
      "title": "Passport scanner",
      "open": "Scan passport",
      "button": "Scan",
      "rescan": "Scan again",
      "scanning": "Reading the passport…",
      "scanning_hint": "OCR usually takes 5–15 seconds",
      "not_found": "No MRZ (the 2 bottom lines) was found on the passport. A sharper, complete picture is needed.",
      "as_read": "Read from the passport's MRZ (the bottom lines) — compare with the picture.",
      "meta": "{format} · {seconds} s · {ok}/{total} checks passed",
      "rotated": "read turned {deg}°",
      "fields": {
        "surname": "Surname",
        "given_names": "Given names",
        "document_type": "Document type",
        "document_number": "Passport number",
        "issuing_country": "Issued by",
        "nationality": "Nationality",
        "birth_date": "Date of birth",
        "sex": "Sex",
        "expiry_date": "Valid until",
        "personal_number": "PINFL"
      },
      "sexes": {
        "M": "Male",
        "F": "Female"
      },
      "expired": "Expired",
      "valid": "Valid",
      "checks_title": "Check digits",
      "checks": {
        "document_number": "Passport number",
        "birth_date": "Date of birth",
        "expiry_date": "Expiry",
        "personal_number": "Personal number",
        "composite": "Composite",
        "pinfl_birth_date": "PINFL ↔ date of birth",
        "pinfl_sex": "PINFL ↔ sex",
        "pinfl_check_digit": "PINFL last digit"
      },
      "app_fio": "Name in the app",
      "matches": "Same as the driver's PINFL",
      "differs": "Differs from the driver's PINFL",
      "none": "The driver has no PINFL yet",
      "apply": "Save and confirm the PINFL",
      "confirm_existing": "Confirm the PINFL",
      "masked_apply": "Saving needs the permission to see the whole PINFL",
      "mrz": "MRZ lines",
      "pinfl_title": "PINFL"
    },
    "sheet": {
      "sections": {
        "overview": "Overview",
        "documents": "Documents",
        "pinfl": "PINFL",
        "location": "Location",
        "drivers": "Drivers",
        "access": "Package and pages",
        "employments": "Companies",
        "trips": "Trips",
        "applications": "Applications",
        "history": "History",
        "vehicles": "Trucks"
      },
      "approved": "approved",
      "pending_n": "{n} awaiting review",
      "reviews_n": "{n} ratings",
      "location_known": "last known position",
      "updated": "Updated",
      "coordinates": "Coordinates",
      "on_live_map": "On the live map",
      "empty": {
        "employments": "The driver has not worked for any company yet.",
        "trips": "No trips yet.",
        "applications": "No applications yet.",
        "history": "Nothing has happened yet.",
        "employees": "The company has no drivers yet.",
        "vehicles": "No trucks added yet."
      },
      "length": {
        "less_month": "under a month",
        "years": "{n} yr",
        "months": "{n} mo"
      },
      "until_now": "present",
      "employment_statuses": {
        "active": "Working",
        "paused": "Paused",
        "ended": "Ended",
        "terminated": "Terminated"
      },
      "employment_types": {
        "full_time": "Full time",
        "part_time": "Part time",
        "contract": "Contract",
        "temporary": "Temporary"
      },
      "termination_types": {
        "resigned": "Resigned",
        "fired": "Dismissed",
        "contract_expired": "Contract expired",
        "mutual_agreement": "Mutual agreement",
        "other": "Other reason"
      },
      "trip_statuses": {
        "assigned": "Assigned",
        "accepted": "Accepted",
        "started": "On the road",
        "completed": "Completed",
        "cancelled": "Cancelled"
      },
      "trip": {
        "cargo": "Cargo",
        "loading": "Loading",
        "pay": "Pay"
      },
      "application_kinds": {
        "vacancy": "Vacancy",
        "trip": "Trip"
      },
      "application_statuses": {
        "pending": "New",
        "screening": "Screening",
        "interview": "Interview",
        "documents": "Documents",
        "trial": "Trial",
        "offer": "Offer",
        "hired": "Hired",
        "rejected": "Rejected",
        "withdrawn": "Withdrawn",
        "reserve": "Reserve",
        "accepted": "Accepted"
      },
      "history": {
        "registered": "Signed up",
        "document_uploaded": "{document} uploaded",
        "document_approved": "{document} approved",
        "document_rejected": "{document} rejected",
        "pinfl_confirmed": "PINFL confirmed",
        "employment_started": "Started working at {carrier}",
        "employment_ended": "Left {carrier}",
        "application_step": "Application «{title}»: {status}",
        "trip_assigned": "Trip assigned: {title}",
        "trip_completed": "Trip completed: {title}",
        "trip_cancelled": "Trip cancelled: {title}",
        "by": "by {name}"
      },
      "employees": {
        "working": "Working",
        "gone": "Left"
      },
      "vehicles": {
        "driven": "With a driver",
        "free": "Free",
        "no_driver": "No driver assigned",
        "in_fleet": "in the fleet"
      },
      "vehicle_statuses": {
        "active": "Active",
        "inactive": "Inactive",
        "repair": "In repair",
        "sold": "Sold"
      },
      "carrier_history": {
        "registered": "Signed up",
        "approved": "Approved",
        "access_changed": "Pages changed",
        "package_set": "Package «{package}» given",
        "employee_hired": "{driver} hired",
        "employee_left": "{driver} left",
        "vehicle_added": "Truck added: {plate}"
      }
    },
    "page": {
      "vehicle": "Vehicle",
      "offline": "Offline",
      "now": "Now",
      "doc_state": "Documents status",
      "vehicles": "Vehicles",
      "employees": "Employees",
      "verified": "Verified"
    },
    "fields": {
      "fio": "Full name",
      "registered_at": "Registered",
      "company": "Company",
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
      "open_card": "Open card",
      "live": {
        "title": "Live map",
        "subtitle": "Trucks that reported a position in the last 7 days",
        "updated": "updated {time}",
        "online": "online",
        "today": "active today",
        "total": "total",
        "fullscreen": "Full screen",
        "exit_fullscreen": "Exit",
        "open_map": "Open map",
        "profile": "Open profile",
        "empty": "No truck reported a position in the last 7 days",
        "failed": "Couldn't load positions, retrying shortly"
      }
    },
    "route": {
      "title": "Day route",
      "open": "Route",
      "pick_driver": "Another driver: name, plate or phone",
      "weekdays": "Mo,Tu,We,Th,Fr,Sa,Su",
      "prev_month": "Previous month",
      "next_month": "Next month",
      "prev_day": "Previous day",
      "next_day": "Next day",
      "today": "today",
      "legend_days": "Dot — positions that day",
      "points_n": "{n} points",
      "distance": "Distance",
      "km": "{n} km",
      "active": "First – last signal",
      "stops": "Stops",
      "points": "Points",
      "stops_title": "Stops",
      "no_stops": "No stop longer than 15 minutes this day",
      "empty_title": "No data for this day",
      "empty_text": "The driver sent no positions this day. Pick a day marked with a dot.",
      "go_nearest": "Go to {date}",
      "start": "Start",
      "end": "Last point",
      "stop": "Stop",
      "play": "Play",
      "pause": "Pause",
      "speed": "Speed",
      "min": "{m} min",
      "h_min": "{h} h {m} min"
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
  },
  "response": {
    "driver": {
      "pinfl": {
        "invalid": "Invalid PINFL: 14 digits with a real birth date",
        "taken": "Another driver already has this PINFL",
        "nothing_to_confirm": "There is no PINFL to confirm",
        "scan_failed": "The passport could not be read (OCR error). The file may be damaged."
      }
    }
  }
}
