export default {
  "access": {
    "no_access": "Bu bo'limni ko'rish uchun huquqingiz yo'q.",
    "role_names": {
      "super_admin": "Super admin",
      "admin": "Admin",
      "user": "Foydalanuvchi"
    },
    "rules": {
      "password_min": "Parol kamida 8 ta belgidan iborat bo'lsin"
    },
    "admins": {
      "count": "ta admin",
      "search": "Ism yoki email",
      "search_hint": "Qidiruv faqat shu sahifadagi adminlar ichida ishlaydi.",
      "add": "Admin qo'shish",
      "create": "Qo'shish",
      "edit": "Tahrirlash",
      "delete": "O'chirish",
      "you": "Siz",
      "no_role": "Rol berilmagan",
      "telegram_linked": "Ulangan",
      "telegram_none": "Ulanmagan",
      "empty": "Hozircha admin yo'q",
      "columns": {
        "admin": "Admin",
        "role": "Rol",
        "telegram": "Telegram",
        "created": "Qo'shilgan"
      },
      "fields": {
        "name": "Ism",
        "email": "Email",
        "role": "Rol",
        "password": "Parol",
        "password_confirmation": "Parolni takrorlang"
      },
      "new_title": "Yangi admin",
      "edit_title": "Adminni tahrirlash",
      "change_password": "Parolni o'zgartirish",
      "change_password_hint": "O'chiq tursa, parol o'zgarmaydi.",
      "cannot_delete_self": "O'zingizni o'chira olmaysiz",
      "cannot_delete_last": "Oxirgi super adminni o'chirib bo'lmaydi",
      "delete_title": "Adminni o'chirish",
      "delete_text": "{name} tizimga kira olmay qoladi. Bu amalni qaytarib bo'lmaydi.",
      "save_failed": "Saqlab bo'lmadi. Tanlangan rol mavjudligini tekshiring.",
      "done": {
        "created": "Admin qo'shildi",
        "updated": "Admin saqlandi",
        "deleted": "Admin o'chirildi"
      }
    },
    "guards": {
      "admin": "Admin",
      "carrier": "Tashuvchi"
    },
    "sections": {
      "system": "Tizim",
      "users": "Foydalanuvchilar",
      "services": "Servislar",
      "other": "Boshqa"
    },
    "resources": {
      "admin": "Adminlar",
      "admin_profile": "Admin profili",
      "profile": "Profil",
      "role": "Rollar",
      "role_permissions": "Rol ruxsatlari",
      "permission": "Ruxsatlar",
      "driver": "Haydovchilar",
      "driver_pinfl": "Haydovchi PINFL",
      "driver_location": "Haydovchilar joylashuvi",
      "driver-verify": "Haydovchi verifikatsiyasi",
      "carrier": "Tashuvchilar",
      "carrier-package": "Tashuvchi paketlari",
      "chat": "Chat",
      "service": "Servis arizalari",
      "service-pricing": "Servis narxlari",
      "service_price": "Servis narxlari (eski)",
      "queue": "Navbat",
      "kazepi": "KazEPI",
      "uzepi": "UzEPI",
      "russia-queue": "Rossiya navbati",
      "insurance": "Sug'urta",
      "guarantee": "Kafolat",
      "bakat-kazavajuli": "Bakat / Kazavtajuli"
    },
    "actions": {
      "view": "Ko'rish",
      "create": "Yaratish",
      "update": "Tahrirlash",
      "delete": "O'chirish",
      "approve": "Tasdiqlash",
      "reject": "Rad etish",
      "verify": "Verifikatsiya",
      "assign": "Biriktirish",
      "read": "O'qish",
      "send": "Yuborish"
    },
    "roles": {
      "add": "Rol qo'shish",
      "create": "Qo'shish",
      "rename": "Nomini o'zgartirish",
      "delete": "O'chirish",
      "perm_count": "{n} ta ruxsat",
      "empty": "Bu guard uchun rol yo'q",
      "empty_hint": "\"Rol qo'shish\" orqali yarating.",
      "pick": "Chapdan rolni tanlang",
      "search": "Ruxsatni qidirish",
      "granted": "belgilangan",
      "select_all": "Hammasini belgilash",
      "clear_all": "Tozalash",
      "no_match": "Qidiruvga mos ruxsat yo'q",
      "no_permissions": "Bu guard uchun ruxsatlar yo'q",
      "no_permissions_hint": "Ruxsatlar backendda seeder orqali qo'shiladi.",
      "no_permission_view": "Ruxsatlar ro'yxatini ko'rish huquqingiz yo'q (permission.view). Faqat rolga berilgan ruxsatlar ko'rinadi.",
      "unsaved": "Saqlanmagan o'zgarishlar:",
      "discard": "Bekor qilish",
      "discard_title": "O'zgarishlar saqlanmagan",
      "discard_text": "Saqlanmagan o'zgarishlar yo'qoladi. Davom etasizmi?",
      "protected": "Bu rol himoyalangan",
      "protected_note": "Super admin tizimdagi barcha ruxsatlarga ega bo'lishi kerak, shuning uchun uning ruxsatlarini qo'lda o'zgartirib bo'lmaydi. Yangi ruxsat qo'shilganda uni shu yerdan berish mumkin.",
      "grant_all": "Barcha ruxsatlarni berish",
      "grant_all_text": "Super adminga shu guarddagi barcha ruxsatlar beriladi.",
      "new_title": "Yangi rol",
      "rename_title": "Rol nomini o'zgartirish",
      "fields": {
        "name": "Rol nomi",
        "guard": "Kim uchun"
      },
      "name_hint": "Kodda ishlatiladigan nom: kichik lotin harflari, raqam, _ yoki -. Masalan: operator, moderator.",
      "guard_hint": "Admin — panel adminlari; Tashuvchi — kompaniya xodimlari uchun rollar.",
      "guard_locked": "Mavjud rolning guardini o'zgartirib bo'lmaydi.",
      "delete_title": "Rolni o'chirish",
      "delete_text": "«{name}» roli o'chiriladi va unga ega foydalanuvchilar bu ruxsatlardan mahrum bo'ladi.",
      "rules": {
        "name_format": "Kichik lotin harfi bilan boshlansin; faqat a–z, 0–9, _ va -",
        "name_taken": "Bu nomdagi rol allaqachon bor"
      },
      "done": {
        "created": "Rol qo'shildi",
        "renamed": "Rol nomi o'zgartirildi",
        "deleted": "Rol o'chirildi",
        "saved": "Ruxsatlar saqlandi"
      }
    }
  },
  "response": {
    "admin": {
      "cannot_delete_self": "O'zingizni o'chira olmaysiz",
      "last_super_admin": "Panelda kamida bitta super admin qolishi kerak"
    },
    "role": {
      "protected": "Super admin rolini o'zgartirib yoki o'chirib bo'lmaydi"
    }
  }
}
