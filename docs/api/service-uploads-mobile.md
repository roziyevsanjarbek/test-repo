# Servis hujjatlarini yuklash: mobil ilovada nimani o'zgartirish kerak

> **Bu hujjat kim uchun:** Driver mobil ilovasi dasturchisi va uning AI yordamchisi uchun. Unda servis arizasining
> hujjatlarini yuborish usuli qanday o'zgargani va ilovada nimani qayta yozish kerakligi yozilgan.
>
> Oxirgi yangilanish: 2026-10-08. Endpointlar, maydonlar va xatolar kod bilan solishtirilgan.
>
> Servislar bo'yicha to'liq qo'llanma: `docs/api/services-frontend.md` (2.4-bo'lim).

---

## 1. Nima o'zgardi va nega

Bir arizaning hujjatlari (CMR, invoice, deklaratsiya va boshqalar) 30–40 MB bo'lishi mumkin. Avval ularning hammasi
ariza bilan **bitta so'rovda** yuborilardi. Sekin mobil internetda bunday so'rov minutlab davom etadi, ko'pincha
uzilib qoladi va qayta urinilganda 40 MB qaytadan yuboriladi. Bir vaqtda bir nechta driver yuborsa, server ham
javob bermay qoladi.

Endi hujjatlar **ikki qadamda** yuboriladi:

1. Har bir fayl tanlangan zahoti **alohida** yuklanadi va backend unga `id` beradi.
2. Ariza yuborilganda fayllarning o'zi emas, faqat ularning **`id`lari** beriladi. Bu so'rov bir necha KB bo'ladi.

**Avval (endi ishlamaydi):**

```
POST /api/driver/services/kazepi            multipart/form-data, 30–40 MB
  document_types[0]=cmr       document_files[0]=<fayl>
  document_types[1]=invoice   document_files[1]=<fayl>
```

**Endi:**

```
POST /api/driver/services/uploads           file=<cmr.pdf>      → data.id = 15
POST /api/driver/services/uploads           file=<invoice.jpg>  → data.id = 16

POST /api/driver/services/kazepi            application/json, bir necha KB
  { "document_types": ["cmr", "invoice"], "document_ids": [15, 16], ... }
```

> ⚠️ **`document_files[]` endi e'tiborsiz qoldiriladi.** Eski usulda yuborilgan ariza xatosiz yaratiladi, lekin
> **hujjatsiz** bo'ladi. Shuning uchun ilovani yangilamasdan ariza yuborish formasidan foydalanib bo'lmaydi.

---

## 2. Endpointlar

Hammasi `Authorization: Bearer {driver_token}` bilan, base: `{API_URL}/api`.

### 2.1 `POST /driver/services/uploads`: bitta faylni yuklash

`multipart/form-data`, bitta maydon:

| Maydon | Majburiy | Qoida |
|---|---|---|
| `file` | Ha | `jpg`, `jpeg`, `png`, `heic`, `pdf`, `doc`, `docx`; **10 MB gacha** |

**Javob 201:**

```json
{
  "success": true,
  "message": "response.service.upload_created",
  "data": {
    "id": 15,
    "file_name": "cmr.pdf",
    "mime_type": "application/pdf",
    "extension": "pdf",
    "size": 845120,
    "created_at": "2026-10-08T10:00:00.000000Z",
    "expires_at": "2026-10-09T10:00:00.000000Z"
  }
}
```

**Cheklovlar:**

- Bitta so'rovda **bitta** fayl. Bir nechta faylni yuklash uchun endpointni har biri uchun alohida chaqiring.
- Arizaga bog'lanmagan fayl `expires_at` vaqtida (yuklangandan **24 soat** keyin) o'chiriladi.
- Bir driverda bir vaqtda ko'pi bilan **30 ta** bog'lanmagan fayl bo'lishi mumkin.
- Daqiqasiga ko'pi bilan **60 ta** yuklash mumkin, oshsa 429 qaytadi.

### 2.2 `DELETE /driver/services/uploads/{id}`: yuklangan faylni o'chirish

Foydalanuvchi faylni formadan olib tashlasa yoki boshqasiga almashtirsa chaqiriladi.

**Javob 200:** `{ "success": true, "message": "response.service.upload_deleted", "data": null }`.

Driver faqat o'z faylini o'chira oladi. Boshqasining fayli, allaqachon arizaga bog'langan yoki muddati o'tib o'chgan
fayl uchun 404 `response.service.upload_not_found` qaytadi. Bu holatni xato deb ko'rsatmang, faylni formadan
shunchaki olib tashlang.

### 2.3 `POST /driver/services/{type}`: ariza yaratish

Endi **JSON** ko'rinishida yuboriladi. Boshqa maydonlar (`border_name`, `service_date`, `time_from`, `time_to`,
`variant`) o'zgarmadi. O'zgargani faqat hujjatlar:

| Maydon | Majburiy | Qoida |
|---|---|---|
| `document_types[i]` | `document_ids` bo'lsa, ha | hujjat turi (`services-frontend.md`, 6-bo'lim) |
| `document_ids[i]` | Yo'q | 2.1 dan olingan `data.id`. Ko'pi bilan 30 ta, bitta `id` ikki marta kelmaydi |
| ~~`document_files[i]`~~ | — | **Olib tashlandi** |

`document_types` va `document_ids` **parallel massivlar**: *i*-tur *i*-faylga tegishli va ikkalasining uzunligi
teng bo'lishi shart.

```json
{
  "border_name": "Jibek Joli",
  "service_date": "2026-10-05",
  "variant": "default",
  "document_types": ["cmr", "invoice"],
  "document_ids": [15, 16]
}
```

**Javob 201:** avvalgidek, yaratilgan ariza. Fayllar arizaning `documents[]` ro'yxatiga o'tadi, ularni
`DELETE /driver/services/uploads/{id}` bilan endi o'chirib bo'lmaydi.

---

## 3. Ilovada nimani o'zgartirish kerak

### 3.1 Forma holati: har bir fayl alohida

Har bir hujjat uchun formada o'z holati saqlansin:

```ts
type UploadState =
    | { status: 'uploading'; progress: number }         // 0..1
    | { status: 'uploaded'; upload: ServiceUpload }
    | { status: 'failed'; error: string };

interface DocumentSlot {
    key: string;                 // ro'yxat uchun lokal kalit
    documentType: string;        // 'cmr' | 'invoice' | ...
    localUri: string;            // tanlangan fayl (telefonda)
    fileName: string;
    mimeType: string;
    state: UploadState;
}

/** POST /driver/services/uploads → data */
export interface ServiceUpload {
    id: number;
    file_name: string;
    mime_type: string | null;
    extension: string | null;
    size: number;                // bayt
    created_at: string;
    expires_at: string;          // shu vaqtgacha arizaga bog'lanmasa, o'chiriladi
}
```

### 3.2 Fayl tanlanganda: siqish, keyin darhol yuklash

1. Foydalanuvchi fayl tanlaydi yoki rasmga oladi.
2. **Rasm bo'lsa, uni siqing.** Telefon kamerasidagi 5–8 MB rasm siqilgandan keyin 300–800 KB bo'ladi va hujjat
   o'qilishi uchun bu yetarli. PDF va DOC fayllarni siqmang.
3. Faylni o'sha zahoti yuklashni boshlang, "Yuborish" tugmasi bosilishini kutmang.
4. Har bir fayl ostida progress ko'rsating. Xato bo'lsa, "Qayta urinish" tugmasini chiqaring va **faqat shu
   faylni** qayta yuklang.

```ts
import * as ImageManipulator from 'expo-image-manipulator';

const MAX_FILE_BYTES = 10 * 1024 * 1024;

async function prepareImage(uri: string): Promise<string> {
    const result = await ImageManipulator.manipulateAsync(
        uri,
        [{ resize: { width: 2000 } }],          // eng uzun tomoni ~2000 px (portret bo'lsa height ishlating)
        { compress: 0.8, format: ImageManipulator.SaveFormat.JPEG },
    );
    return result.uri;
}
```

Yuklash progressini ko'rsatish uchun `fetch` yaramaydi, chunki u yuborish progressini bermaydi. `XMLHttpRequest`
ishlating:

```ts
function uploadServiceFile(
    file: { uri: string; name: string; type: string },
    token: string,
    onProgress: (p: number) => void,
): Promise<ServiceUpload> {
    return new Promise((resolve, reject) => {
        const xhr = new XMLHttpRequest();
        xhr.open('POST', `${API_URL}/api/driver/services/uploads`);
        xhr.setRequestHeader('Authorization', `Bearer ${token}`);
        xhr.setRequestHeader('Accept', 'application/json');

        xhr.upload.onprogress = (e) => {
            if (e.lengthComputable) onProgress(e.loaded / e.total);
        };
        xhr.onload = () => {
            const body = JSON.parse(xhr.responseText || '{}');
            if (xhr.status === 201) resolve(body.data);
            else reject({ status: xhr.status, body });
        };
        xhr.onerror = () => reject({ status: 0, body: null });   // internet uzildi

        const form = new FormData();
        form.append('file', { uri: file.uri, name: file.name, type: file.type } as any);
        xhr.send(form);
    });
}
```

- Hajmni yuklashdan **oldin** tekshiring: siqilgandan keyin ham 10 MB dan katta bo'lsa, so'rov yubormang va
  "Fayl 10 MB dan katta" deb ko'rsating.
- Bir vaqtda 2–3 tadan ortiq faylni parallel yuklamang, sekin internetda ular bir-biriga xalaqit beradi.

### 3.3 Fayl olib tashlanganda yoki almashtirilganda

- Fayl `uploaded` holatida bo'lsa, `DELETE /driver/services/uploads/{id}` ni chaqiring. Javobni kutish shart emas,
  404 kelsa ham faylni formadan olib tashlayvering.
- Fayl hali `uploading` holatida bo'lsa, so'rovni to'xtating (`xhr.abort()`).
- Foydalanuvchi formani yubormasdan chiqib ketsa, yuklangan fayllarni o'chirish **ixtiyoriy**: backend ularni
  24 soatdan keyin o'zi tozalaydi.

### 3.4 "Yuborish" tugmasi

- Barcha fayllar `uploaded` holatiga o'tmaguncha tugma **bloklangan** tursin, yonida "Fayllar yuklanmoqda…" deb
  yozing. `failed` holatidagi fayl bo'lsa, uni qayta yuklash yoki olib tashlash so'ralsin.
- Majburiy hujjatlar (`services-frontend.md`, 6-bo'lim) hammasi tanlanganini oldindan tekshiring.
- So'rovni JSON bilan yuboring:

```ts
const uploaded = slots.filter((s) => s.state.status === 'uploaded');

await api.post(`/driver/services/${type}`, {
    border_name,
    service_date,
    variant,
    document_types: uploaded.map((s) => s.documentType),
    document_ids: uploaded.map((s) => (s.state as { upload: ServiceUpload }).upload.id),
});
```

- 201 kelsa, formaning lokal holatini (va saqlangan qoralamani) tozalang.

### 3.5 Qoralama (draft) saqlansa

Agar forma qoralama sifatida saqlanib, keyinroq ochilsa:

- har bir faylning `expires_at` vaqtini tekshiring. U o'tib ketgan bo'lsa, fayl serverda yo'q, uni lokal
  `localUri` dan **qayta yuklang**;
- ariza yuborilganda `response.service.upload_not_found` kelsa (3.6), `params.document_ids` ichidagi fayllarni
  `failed` holatiga o'tkazing va qayta yuklashni taklif qiling.

### 3.6 Xatolar

Xato javobi: `{ "success": false, "message": { "key": "...", "params": { ... } } }`.

| Qayerda | Status | `message.key` | Nima qilish kerak |
|---|---|---|---|
| Yuklash | 422 | Validatsiya, `errors.file` | Format noto'g'ri yoki 10 MB dan katta. Fayl ostida xabar ko'rsating |
| Yuklash | 422 | `response.service.too_many_uploads` (`params.limit`) | "Juda ko'p fayl yuklandi". Keraksizlarini o'chirib qayta urining |
| Yuklash | 429 | — | Bir necha soniyadan keyin avtomatik qayta urining |
| Yuklash | 0 / 5xx | — | Internet uzildi yoki server xatosi. Faylni `failed` qiling, "Qayta urinish" tugmasi |
| O'chirish | 404 | `response.service.upload_not_found` | E'tiborsiz qoldiring, faylni formadan olib tashlang |
| Ariza | 422 | `response.service.upload_not_found` (`params.document_ids`) | O'sha fayllar o'chgan yoki muddati o'tgan. Ularni qayta yuklang va yana yuboring |
| Ariza | 422 | Validatsiya, `errors.document_types` | `document_types` va `document_ids` uzunligi teng emas. Dasturiy xato |
| Ariza | 422 | `response.service.invalid_document_type` | Bu servis uchun noto'g'ri hujjat turi. Dasturiy xato |

Ariza yaratishdagi boshqa xatolar (`driver_not_verified`, `already_active`, `invalid_variant`) o'zgarmadi:
`services-frontend.md`, 8-bo'lim.

---

## 4. Checklist

- [ ] Ariza formasida har bir hujjat alohida holatga ega: `uploading` / `uploaded` / `failed`.
- [ ] Rasmlar yuklashdan oldin siqiladi (~2000 px, JPEG 80%). PDF/DOC siqilmaydi.
- [ ] Fayl tanlangan zahoti `POST /driver/services/uploads` bilan yuklanadi va progress ko'rsatiladi.
- [ ] Xato bo'lgan fayl yolg'iz o'zi qayta yuklanadi ("Qayta urinish").
- [ ] 10 MB dan katta fayl so'rovsiz rad etiladi.
- [ ] Bir vaqtda ko'pi bilan 2–3 ta fayl parallel yuklanadi.
- [ ] Olib tashlangan yoki almashtirilgan fayl `DELETE /driver/services/uploads/{id}` bilan o'chiriladi, 404 e'tiborsiz qoldiriladi.
- [ ] "Yuborish" barcha fayllar `uploaded` bo'lmaguncha bloklangan.
- [ ] Ariza JSON bilan yuboriladi: `document_types[]` + `document_ids[]`, `document_files[]` umuman yuborilmaydi.
- [ ] Ariza yuborilganda `upload_not_found` kelsa, `params.document_ids` dagi fayllar qayta yuklanadi.
- [ ] Qoralama ochilganda `expires_at` o'tgan fayllar qayta yuklanadi.
