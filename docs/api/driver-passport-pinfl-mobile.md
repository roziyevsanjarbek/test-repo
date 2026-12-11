# Pasport rasmi va PINFL (mobil ilova)

> **Bu hujjat kim uchun:** haydovchi mobil ilovasi dasturchisi uchun.
>
> Oxirgi yangilanish: 2026-12-02.

## Nima o'zgaradi

Server haydovchi yuklagan pasport rasmidan **PINFL (JShShIR) ni o'zi o'qiydi (OCR)**. Haydovchi PINFL'ni qo'lda
kiritmaydi va ilovaga yangi maydon yoki yangi ekran kerak emas.

Hozir serverda faqat sinov qismi tayyor, PINFL hali saqlanmaydi. Ilova uchun **API o'zgarmadi**, eski
so'rovlar avvalgidek ishlaydi.

Ilovadan bitta narsa kerak: **pasport rasmi aniq bo'lsin.** OCR qanchalik yaxshi ishlashi shunga bog'liq.

## 1. Yuklash (o'zgarmagan)

```
POST /api/driver-verify
Authorization: Bearer {driver_token}
Content-Type: multipart/form-data

file[0]=<rasm>           document_type[0]=passport
file[1]=<rasm>           document_type[1]=passport      (ID-karta bo'lsa, orqa tomoni)
```

Formatlar: `jpg`, `jpeg`, `png`, `pdf`.

## 2. Pasport rasmi qanday bo'lishi kerak

Server rasmning pastki qismidagi **`<<<<` belgili 2–3 qatorni (MRZ)** o'qiydi. PINFL o'sha yerda yozilgan.

| Hujjat | Nimani suratga olish kerak |
|---|---|
| Biometrik pasport (yashil kitobcha) | rasmli sahifani to'liq. Pastdagi `<<<<` qatorlari kadrda bo'lishi shart |
| ID-karta | **ikkala tomonini** 2 ta rasm qilib. `<<<<` qatorlari orqa tomonda bo'ladi |

Ilovada qilish kerak bo'lgan ishlar:

1. **Kamera ekranida ramka (overlay) ko'rsating** va ostiga "Pasportning rasmli sahifasini ramkaga to'liq
   joylang, pastdagi `<<<` qatorlari ko'rinsin" deb yozing. ID-karta uchun: "Avval old, keyin orqa tomonini
   suratga oling".
2. **Rasmni qattiq siqmang.** Uzun tomoni kamida **1600 px**, JPEG sifati **85% va undan yuqori** bo'lsin.
   1000 px dan kichik yoki qattiq siqilgan rasmda harflar o'qilmay qoladi.
3. **Rasmni qirqmang va aylantirmang.** Server burilishni o'zi to'g'rilaydi (EXIF'ni ham o'qiydi). Ilova
   qirqsa, `<<<<` qatorlari kesilib qolishi mumkin.
4. **Yuborishdan oldin rasmni ko'rsating:** "Rasm aniqmi? Matn o'qiladimi?" deb so'rab, "Qayta olish"
   tugmasini qo'ying.
5. Haydovchiga maslahat bering: yorug' joyda, chaqnashsiz (flash'siz) va yaltiramaydigan holda suratga olsin.
   Pasportni plastik g'ilofidan chiqarsin.
6. Galereyadan tanlashga ham ruxsat bering, lekin u yerda ham 2-banddagi o'lcham talabi qo'llanadi.

## 3. Keyingi bosqichda (hali yo'q)

PINFL saqlanadigan bo'lgach, `GET /api/driver/profile` javobiga quyidagi maydonlar qo'shiladi. Ular hozircha
**kelmaydi**:

```json
"pinfl_masked": "3**********567",
"pinfl_status": "confirmed"
```

| `pinfl_status` | Ma'nosi | Ilovada |
|---|---|---|
| `null` | pasport hali yuklanmagan yoki o'qilmagan | hech narsa ko'rsatmang |
| `ocr_found` | rasmdan o'qildi, admin tekshiryapti | "Tekshirilmoqda" |
| `ocr_failed` | rasmdan o'qib bo'lmadi, admin qo'lda kiritadi | ixtiyoriy: "Aniqroq rasm yuklang" |
| `confirmed` | admin tasdiqladi | `pinfl_masked` ni profilda ko'rsatish mumkin |

To'liq PINFL ilovaga hech qachon qaytarilmaydi, faqat yashirilgan ko'rinishi keladi.

Maydonlar qo'shilganda bu hujjat yangilanadi.
