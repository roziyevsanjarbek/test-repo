# Maxfiylik siyosati va driver hujjatlari: frontend uchun qo'llanma

> **Bu hujjat kim uchun:** frontend dasturchi va uning AI yordamchisi (Claude) uchun. Unda ikki ish uchun kerakli hamma narsa bor:
> 1. **Maxfiylik siyosatiga rozilik:** siyosat ilova ichida ochiladi, driver uni **oxirigacha o'qiydi**, keyin **ptichka qo'yib** "Qabul qilaman" tugmasini bosadi.
> 2. **Driver hujjatlari:** verifikatsiya hujjatlari, jumladan yangi ixtiyoriy **kompaniya litsenziyasi**.
>
> Backend tayyor. Frontend faqat shu hujjatdagi shartnomaga amal qiladi.

---

## 0. Claude uchun ko'rsatma (avval shuni o'qing)

Siz Driver mobil ilovasining (Expo / React Native) repozitoriyasida ishlayapsiz. Vazifa: [3-bo'lim](#3-driver-ilovasi-rozilik-ekrani)dagi rozilik oqimini ilovaga qo'shish.

Quyidagi tartibda ishlang:

1. **Mavjud kodni toping:**
   - API client (base URL, bearer token qo'shiladigan joy);
   - navigatsiya va login'dan keyin asosiy ekranga o'tiladigan joy;
   - UI komponentlari va ranglar;
   - `react-native-webview` o'rnatilgan-o'rnatilmaganligi.

   Mavjudini ishlating, yangi UI kutubxonasi qo'shmang.
2. **`react-native-webview` yo'q bo'lsa**, o'rnating: `npx expo install react-native-webview`.
3. **[3.4](#34-tayyor-komponent)dagi `PrivacyConsentScreen` komponentini** loyihaning uslubiga moslab qo'shing. Ranglar: oq fon, `#083451`.
4. **[3.5](#35-ilovaga-ulash-gate)dagi "gate"ni ulang:** login'dan keyin va ilova ochilganda `needs_acceptance` tekshiriladi. `true` bo'lsa, asosiy ekran o'rniga rozilik ekrani ochiladi.
5. **[3.6](#36-chekka-holatlar)dagi chekka holatlarni** qo'llang.
6. **[5-bo'lim](#5-qabul-mezonlari)dagi qabul mezonlarini** birma-bir tekshiring va foydalanuvchiga natijani ayting.

Eng muhim 5 ta qoida:
- Siyosat **matni ilovaga yozilmaydi.** U backend'dagi sahifada, uning manzili `GET /api/driver/privacy-policy` javobidagi `data.url` maydonida keladi.
- **"Oxirigacha o'qidi" signalini sahifaning o'zi yuboradi:** `{"type":"privacy-policy:end"}`. Ilova faqat shu xabarni tinglaydi, o'zidan JavaScript qo'shishi shart emas.
- **Tartib qat'iy:** oxiriga yetmaguncha checkbox o'chiq, checkbox belgilanmaguncha "Qabul qilaman" o'chiq.
- **Rozilik ekrani bloklovchi.** Uni yopib yoki orqaga qaytib, rozilikni aylanib o'tib bo'lmaydi. Server buni tekshirmaydi, shuning uchun himoya faqat ilovada.
- **Rozilik holati keshlanmaydi.** Har safar serverdan so'raladi, chunki siyosat versiyasi o'zgarishi mumkin.

---

## 1. Qisqacha

| Kim | Rozilik qachon olinadi | Qanday |
|---|---|---|
| **Driver** (mobil) | Birinchi login'dan keyin va siyosat yangilanganda | Ilova ichidagi rozilik ekrani: WebView → oxirigacha o'qish → ptichka → "Qabul qilaman" |
| **Carrier** (web) | Ro'yxatdan o'tishda, siyosat yangilanganda esa login'dan keyin | Ro'yxatdan o'tish formasida checkbox, keyin rozilik oynasi ([4-bo'lim](#4-carrier-web)) |

Driver ro'yxatdan o'tish formasini to'ldirmaydi, u telefon va SMS kod bilan kiradi. Shuning uchun rozilik **ilova ichida alohida ekran** orqali olinadi.

Siyosatning **versiyasi** bor, masalan `2026-09-16`. Backend versiyani yangilasa, avval rozi bo'lgan foydalanuvchilarda ham `needs_acceptance` yana `true` bo'ladi va ulardan **qayta rozilik** so'raladi.

---

## 2. Backend shartnomasi

### 2.1 Holatni olish

```
GET {API_URL}/api/driver/privacy-policy
Authorization: Bearer <driver token>
Accept: application/json
```

```json
{
  "success": true,
  "message": "success",
  "data": {
    "current_version": "2026-09-16",
    "url": "http://192.168.10.25:8000/privacy-policy",
    "accepted_version": null,
    "accepted_at": null,
    "needs_acceptance": true
  }
}
```

| Maydon | Ma'nosi |
|---|---|
| `current_version` | Amaldagi siyosat versiyasi |
| `url` | **WebView'da ochiladigan siyosat sahifasi** |
| `accepted_version` | Driver rozi bo'lgan versiya yoki `null` |
| `accepted_at` | Rozi bo'lgan vaqt (ISO 8601) yoki `null` |
| `needs_acceptance` | **`true` bo'lsa, rozilik ekranini ko'rsating** |

### 2.2 Rozilik berish

```
POST {API_URL}/api/driver/privacy-policy/accept
Authorization: Bearer <driver token>
Content-Type: application/json

{ "accepted": true }
```

```json
{
  "success": true,
  "message": "privacy_policy.accepted",
  "data": { "accepted_at": "2026-09-29T08:40:11.000000Z", "accepted_version": "2026-09-16" }
}
```

| Status | Qachon | Nima qilish kerak |
|---|---|---|
| 200 | Muvaffaqiyatli | Asosiy ekranga o'ting |
| 401 | Token eskirgan yoki noto'g'ri | Login ekraniga qaytaring |
| 422 | `accepted` yuborilmagan yoki `true` emas | Bo'lmasligi kerak, doim `{ "accepted": true }` yuboring |
| tarmoq xatosi / 5xx | | Ekran ochiq qolsin, "Qayta urinib ko'ring" deb ko'rsating |

### 2.3 Siyosat sahifasi (`data.url`)

Sahifani backend tayyorlaydi (`GET /privacy-policy`). U:
- **oq fonli, telefonga moslashgan HTML sahifa**, siyosat matni o'zbekcha. PDF emas, shuning uchun Android WebView'da ham to'g'ri ochiladi;
- tashqi resurs (shrift, skript) yuklamaydi, tez ochiladi;
- oxiriga yetilganda **ilovaga o'zi xabar yuboradi**.

**Sahifa yuboradigan xabar** (`window.ReactNativeWebView.postMessage`):

```json
{ "type": "privacy-policy:end", "version": "2026-09-16" }
```

- Driver sahifaning eng pastigacha aylantirganda **bir marta** yuboriladi.
- Matn ekranga to'liq sig'sa (masalan planshetda), sahifa ochilishi bilanoq yuboriladi.
- Oddiy brauzerda ochilganda hech narsa qilmaydi.

---

## 3. Driver ilovasi: rozilik ekrani

### 3.1 Oqim

```
Login muvaffaqiyatli  /  ilova ochildi (token bor)
                │
                ▼
     GET /api/driver/privacy-policy
                │
     ┌──────────┴───────────┐
     ▼                      ▼
needs_acceptance      needs_acceptance
    = false               = true
     │                      │
     ▼                      ▼
 Asosiy ekran      PrivacyConsentScreen (bloklovchi)
                     1. data.url WebView'da ochiladi
                     2. driver oxirigacha o'qiydi → "privacy-policy:end"
                     3. checkbox faollashadi → driver ptichka qo'yadi
                     4. "Qabul qilaman" faollashadi → bosiladi
                     5. POST /api/driver/privacy-policy/accept
                            │
                            ▼
                       Asosiy ekran
```

### 3.2 Ekran maketi

```
┌──────────────────────────────────────┐
│ Maxfiylik siyosati                   │  ← sarlavha, #083451
│ Davom etish uchun siyosatni          │
│ oxirigacha o'qing                    │  ← yordamchi matn, kulrang
│ ┌──────────────────────────────────┐ │
│ │                                  │ │
│ │   WebView: data.url              │ │
│ │   (siyosat sahifasi)             │ │
│ │                                  │ │
│ │                                  │ │
│ └──────────────────────────────────┘ │
│ ━━━━━━━━━━━━━━━━━━░░░░░░░░░░░░░░░░░ │  ← ixtiyoriy: o'qish progressi
│                                      │
│ ☐ Maxfiylik siyosatini o'qidim va    │  ← oxiriga yetmaguncha o'chiq
│   unga roziman                       │
│                                      │
│ [          Qabul qilaman           ] │  ← ptichka qo'yilmaguncha o'chiq
│              Chiqish                 │  ← ixtiyoriy: logout
└──────────────────────────────────────┘
```

**Holatlar:**

| Holat | Yordamchi matn | Checkbox | Tugma |
|---|---|---|---|
| Sahifa yuklanmoqda | — (WebView ustida spinner) | o'chiq | o'chiq |
| O'qilmoqda | "Davom etish uchun siyosatni oxirigacha o'qing" | o'chiq (40 % shaffof) | o'chiq |
| Oxiriga yetdi | "Rahmat! Endi roziligingizni belgilang" | **faol** | o'chiq |
| Ptichka qo'yildi | — | ✓ belgilangan | **faol** |
| Yuborilmoqda | — | ✓ | spinner, bosilmaydi |
| Sahifa ochilmadi | "Sahifani yuklab bo'lmadi" + "Qayta urinish" | o'chiq | o'chiq |

**Dizayn:**
- Fon oq (`#FFFFFF`). Asosiy rang `#083451`: sarlavha, checkbox, tugma.
- Tugma to'liq kenglikda, 52 px balandlikda, 12 px burchak radiusi bilan.
- Checkbox 22 px, 6 px radius, `#083451` chegara bilan. Belgilanganda ichi `#083451` bo'ladi va oq ✓ chiqadi.
- Checkbox va tugma o'chiq paytda 40 % shaffof bo'ladi.
- Pastki qism `SafeAreaView` ichida, iPhone'ning pastki chizig'iga tegmaydi.

### 3.3 Tiplar va API funksiyalari

```ts
export interface PrivacyPolicyStatus {
  current_version: string;
  url: string;
  accepted_version: string | null;
  accepted_at: string | null;
  needs_acceptance: boolean;
}

export const privacyApi = {
  status: () =>
    http.get<{ data: PrivacyPolicyStatus }>('/api/driver/privacy-policy').then((r) => r.data.data),

  accept: () =>
    http.post('/api/driver/privacy-policy/accept', { accepted: true }),
};
```

`http` loyihadagi mavjud API client (axios yoki fetch wrapper). Bearer token o'sha client ichida qo'shiladi.

### 3.4 Tayyor komponent

```tsx
import { useEffect, useRef, useState } from 'react';
import { ActivityIndicator, BackHandler, Pressable, StyleSheet, Text, View } from 'react-native';
import { SafeAreaView } from 'react-native-safe-area-context';
import { WebView, WebViewMessageEvent } from 'react-native-webview';

const NAVY = '#083451';

type Props = {
  url: string;                 // GET /api/driver/privacy-policy → data.url
  onAccepted: () => void;      // rozilikdan keyin asosiy ekranga o'tish
  onLogout?: () => void;       // ixtiyoriy "Chiqish"
};

export function PrivacyConsentScreen({ url, onAccepted, onLogout }: Props) {
  const webview = useRef<WebView>(null);
  const [loading, setLoading] = useState(true);
  const [loadError, setLoadError] = useState(false);
  const [reachedEnd, setReachedEnd] = useState(false);
  const [checked, setChecked] = useState(false);
  const [sending, setSending] = useState(false);
  const [sendError, setSendError] = useState<string | null>(null);

  // Android "orqaga" tugmasi rozilikni aylanib o'tmasin.
  useEffect(() => {
    const sub = BackHandler.addEventListener('hardwareBackPress', () => true);
    return () => sub.remove();
  }, []);

  // Siyosat sahifasi oxiriga yetilganda o'zi xabar yuboradi.
  function onMessage(e: WebViewMessageEvent) {
    try {
      const msg = JSON.parse(e.nativeEvent.data);
      if (msg?.type === 'privacy-policy:end') setReachedEnd(true);
    } catch {
      // boshqa xabarlar e'tiborsiz qoldiriladi
    }
  }

  async function accept() {
    setSending(true);
    setSendError(null);
    try {
      await privacyApi.accept();
      onAccepted();
    } catch {
      setSendError("Yuborib bo'lmadi. Internetni tekshirib, qayta urinib ko'ring.");
    } finally {
      setSending(false);
    }
  }

  const hint = loadError
    ? "Sahifani yuklab bo'lmadi"
    : reachedEnd
      ? 'Rahmat! Endi roziligingizni belgilang'
      : "Davom etish uchun siyosatni oxirigacha o'qing";

  return (
    <SafeAreaView style={s.screen} edges={['top', 'bottom']}>
      <View style={s.header}>
        <Text style={s.title}>Maxfiylik siyosati</Text>
        <Text style={s.hint}>{hint}</Text>
      </View>

      <View style={s.webWrap}>
        {loadError ? (
          <View style={s.center}>
            <Pressable
              onPress={() => { setLoadError(false); setLoading(true); webview.current?.reload(); }}
              style={s.retry}
            >
              <Text style={s.retryText}>Qayta urinish</Text>
            </Pressable>
          </View>
        ) : (
          <WebView
            ref={webview}
            source={{ uri: url }}
            onMessage={onMessage}
            onLoadEnd={() => setLoading(false)}
            onError={() => { setLoading(false); setLoadError(true); }}
            onHttpError={() => { setLoading(false); setLoadError(true); }}
            setSupportMultipleWindows={false}
            style={s.web}
          />
        )}
        {loading && !loadError && (
          <View style={[s.center, StyleSheet.absoluteFill]}>
            <ActivityIndicator color={NAVY} />
          </View>
        )}
      </View>

      <View style={s.footer}>
        <Pressable
          disabled={!reachedEnd}
          onPress={() => setChecked((v) => !v)}
          style={[s.checkRow, !reachedEnd && s.disabled]}
          accessibilityRole="checkbox"
          accessibilityState={{ checked, disabled: !reachedEnd }}
        >
          <View style={[s.box, checked && s.boxOn]}>
            {checked && <Text style={s.tick}>✓</Text>}
          </View>
          <Text style={s.checkText}>Maxfiylik siyosatini o'qidim va unga roziman</Text>
        </Pressable>

        {sendError && <Text style={s.error}>{sendError}</Text>}

        <Pressable
          disabled={!checked || sending}
          onPress={accept}
          style={[s.button, (!checked || sending) && s.disabled]}
          accessibilityRole="button"
        >
          {sending ? <ActivityIndicator color="#fff" /> : <Text style={s.buttonText}>Qabul qilaman</Text>}
        </Pressable>

        {onLogout && (
          <Pressable onPress={onLogout} style={s.logout}>
            <Text style={s.logoutText}>Chiqish</Text>
          </Pressable>
        )}
      </View>
    </SafeAreaView>
  );
}

const s = StyleSheet.create({
  screen: { flex: 1, backgroundColor: '#FFFFFF' },
  header: { paddingHorizontal: 16, paddingTop: 12, paddingBottom: 12, gap: 4 },
  title: { fontSize: 22, fontWeight: '600', color: NAVY },
  hint: { fontSize: 14, color: '#5B6B7A' },
  webWrap: {
    flex: 1, marginHorizontal: 16, borderRadius: 16, overflow: 'hidden',
    borderWidth: 1, borderColor: '#E3E9EF', backgroundColor: '#FFFFFF',
  },
  web: { flex: 1, backgroundColor: '#FFFFFF' },
  center: { flex: 1, alignItems: 'center', justifyContent: 'center', backgroundColor: '#FFFFFF' },
  retry: { paddingHorizontal: 20, paddingVertical: 12, borderRadius: 12, borderWidth: 1.5, borderColor: NAVY },
  retryText: { color: NAVY, fontWeight: '600' },
  footer: { padding: 16, gap: 12 },
  checkRow: { flexDirection: 'row', alignItems: 'center', gap: 10, minHeight: 44 },
  box: {
    width: 22, height: 22, borderRadius: 6, borderWidth: 1.5, borderColor: NAVY,
    alignItems: 'center', justifyContent: 'center', backgroundColor: '#FFFFFF',
  },
  boxOn: { backgroundColor: NAVY },
  tick: { color: '#FFFFFF', fontSize: 14, fontWeight: '700', lineHeight: 16 },
  checkText: { flex: 1, fontSize: 15, color: '#0F1B26' },
  error: { color: '#C62828', fontSize: 13 },
  button: { height: 52, borderRadius: 12, backgroundColor: NAVY, alignItems: 'center', justifyContent: 'center' },
  buttonText: { color: '#FFFFFF', fontSize: 16, fontWeight: '600' },
  disabled: { opacity: 0.4 },
  logout: { alignItems: 'center', paddingVertical: 4 },
  logoutText: { color: '#5B6B7A', fontSize: 14 },
});
```

### 3.5 Ilovaga ulash (gate)

Rozilik tekshiruvi login'dan keyin va ilova ochilganda, asosiy ekrandan **oldin** turadi:

```tsx
export function PrivacyGate({ children }: { children: React.ReactNode }) {
  const [status, setStatus] = useState<PrivacyPolicyStatus | null>(null);
  const [error, setError] = useState(false);

  const load = () => {
    setError(false);
    privacyApi.status().then(setStatus).catch(() => setError(true));
  };

  useEffect(load, []);

  if (error) return <ErrorScreen message="Ma'lumotni yuklab bo'lmadi" onRetry={load} />;
  if (!status) return <SplashLoader />;

  if (status.needs_acceptance) {
    return (
      <PrivacyConsentScreen
        url={status.url}
        onAccepted={() => setStatus({ ...status, needs_acceptance: false })}
        onLogout={logout}
      />
    );
  }

  return <>{children}</>;
}

// Login qilingan foydalanuvchi uchun asosiy navigatsiyani o'rang:
// <PrivacyGate><MainNavigator /></PrivacyGate>
```

- `ErrorScreen`, `SplashLoader` va `logout` loyihadagi mavjud narsalar bilan almashtiriladi.
- Ixtiyoriy, lekin tavsiya etiladi: ilova fondan qaytganda (`AppState` → `active`) `load()` ni qayta chaqiring. Shunda ilova ochiq turganda siyosat yangilansa ham bilinadi.

### 3.6 Chekka holatlar

| Holat | To'g'ri xatti-harakat |
|---|---|
| Driver oxirigacha tushmasdan ptichka qo'ymoqchi | Checkbox o'chiq, yordamchi matn "oxirigacha o'qing" deydi |
| Matn ekranga to'liq sig'di | Sahifa darhol `privacy-policy:end` yuboradi, checkbox faollashadi |
| WebView ochilmadi (internet yo'q, 404) | "Sahifani yuklab bo'lmadi" va "Qayta urinish" ko'rsatiladi. Checkbox o'chiq qoladi |
| `accept` so'rovi xato bilan tugadi | Ekran ochiq qoladi, xato matni chiqadi, ptichka saqlanadi, qayta bosish mumkin |
| "Qabul qilaman" ikki marta bosildi | Birinchi bosishdan keyin tugma spinner bilan o'chadi |
| Android "orqaga" tugmasi | Hech narsa bo'lmaydi (`BackHandler` ushlaydi) |
| Driver rozi emas | "Chiqish" bilan logout qilishi mumkin. Asosiy ekranga kirolmaydi |
| Siyosat yangilandi (versiya o'zgardi) | Keyingi `status` so'rovida `needs_acceptance: true` keladi va rozilik ekrani yana ochiladi |
| Sahifadagi havolalar (mundarija) | Sahifa ichida qoladi. Tashqi saytga o'tish yo'q |

### 3.7 Lokal ishlab chiqish

- **Tarmoq:** lokal serverdagi `url`, masalan `http://192.168.10.25:8000/privacy-policy`, telefon **o'sha Wi-Fi tarmog'ida** bo'lganda ochiladi.
- **Android va `http://`:** Android oddiy `http://` sahifani ochishi uchun `app.json`ga qo'shing (serverda `https` bo'lgani uchun faqat development'da kerak):
  ```json
  { "expo": { "android": { "usesCleartextTraffic": true } } }
  ```
  Expo SDK versiyasiga qarab bu `expo-build-properties` plugini orqali qilinadi, loyihadagi usulni tekshiring.
- **Brauzerda tekshirish:** sahifani kompyuter brauzerida ham ochib ko'rish mumkin. U yerda `privacy-policy:end` signali yuborilmaydi, bu normal holat.

---

## 4. Carrier web

**Ro'yxatdan o'tishda:**
- Formaga majburiy checkbox qo'ying: *"Maxfiylik siyosatini o'qidim va unga roziman"*. Unda siyosatga havola bo'lsin, havola yangi tabda ochiladi.
- Belgilanganda so'rovga `privacy_accepted: true` qo'shing. Belgilanmasa, backend **422** qaytaradi.

| Kim | Ro'yxatdan o'tish endpointi |
|---|---|
| Carrier | `POST /api/auth/register` |

Ro'yxatdan o'tish sahifasida hali token yo'q, shuning uchun `GET .../privacy-policy` ni chaqirib bo'lmaydi. Havola manzili: `{BACKEND_URL}/privacy-policy`. Lokal uchun: `http://192.168.10.25:8000/privacy-policy`.

**Login'dan keyin:**
- `GET /api/carrier/privacy-policy` ni chaqiring. Javob Driver'dagi bilan bir xil.
- `needs_acceptance: true` bo'lsa, bloklovchi oyna ko'rsating. Oynada siyosat `iframe`da yoki yangi tabda ochiladi, checkbox belgilanadi, keyin `POST /api/carrier/privacy-policy/accept` yuboriladi.

---

## 5. Qabul mezonlari

**Driver ilovasi: rozilik**
- [ ] Birinchi login'dan keyin rozilik ekrani ochiladi, asosiy ekran ochilmaydi.
- [ ] Siyosat matni ilova ichida, WebView'da ochiladi (`data.url`).
- [ ] Matn oxirigacha aylantirilmaguncha checkbox bosilmaydi.
- [ ] Oxiriga yetilgach checkbox faollashadi, yordamchi matn o'zgaradi.
- [ ] Ptichka qo'yilmaguncha "Qabul qilaman" bosilmaydi.
- [ ] "Qabul qilaman" bosilganda `POST /api/driver/privacy-policy/accept` ketadi va asosiy ekran ochiladi.
- [ ] Ilova qayta ochilganda rozilik ekrani **chiqmaydi** (server `needs_acceptance: false` qaytaradi).
- [ ] Android "orqaga" tugmasi rozilik ekranidan chiqarib yubormaydi.
- [ ] Internet uzilganda "Qayta urinish" ishlaydi, ilova yiqilmaydi.
- [ ] Ekran oq fonda, `#083451` rangida, kichik (360 px) va katta telefonlarda to'g'ri ko'rinadi.

**Driver ilovasi: hujjatlar** ([6-bo'lim](#6-driver-hujjatlari-verifikatsiya))
- [ ] Hujjatlar ekranida "Kompaniya litsenziyasi" ixtiyoriy maydon sifatida bor va `document_type=company_license` bilan yuklanadi.
- [ ] 3 ta majburiy hujjat yuklangach, "Tekshirilmoqda" holati ko'rinadi.

**Carrier web**
- [ ] Ro'yxatdan o'tish formasida siyosat havolasi bilan majburiy checkbox bor.
- [ ] Login'dan keyin `needs_acceptance: true` bo'lsa, rozilik oynasi chiqadi.

---

## 6. Driver hujjatlari (verifikatsiya)

### 6.1 Hujjat turlari

| `document_type` | Nomi | Majburiymi |
|---|---|---|
| `passport` | Pasport | **Ha** |
| `driving_license` | Haydovchilik guvohnomasi | **Ha** |
| `tex_passport` | Transport vositasining texnik pasporti | **Ha** |
| `company_license` | **Kompaniya litsenziyasi** (yangi) | **Yo'q** |

**Kompaniya litsenziyasi** haqida:
- Litsenziyani driver ishlaydigan kompaniya beradi.
- Driver hech qaysi kompaniyada ishlamasa, unda bu hujjat bo'lmaydi.
- Shuning uchun u **ixtiyoriy**: 3 ta majburiy hujjat yuklangach, litsenziya bo'lmasa ham driver tekshiruvga tushadi.
- Admin driverni tasdiqlaganda yoki rad etganda, litsenziya ham boshqa hujjatlar bilan birga ko'rib chiqiladi.

### 6.2 Yuklash

```
POST /api/driver-verify
Authorization: Bearer <driver token>
Content-Type: multipart/form-data

file[]          = <fayl 1>
document_type[] = passport
file[]          = <fayl 2>
document_type[] = company_license
```

- `file[]` va `document_type[]` massivlari **bir xil tartibda** va **bir xil uzunlikda** bo'lishi kerak: 1-fayl 1-turga, 2-fayl 2-turga mos keladi.
- Fayl formatlari: `jpg`, `jpeg`, `png`, `pdf`.
- Hujjatlarni birdaniga ham, alohida-alohida ham yuklash mumkin.

**Javob:**

```json
{
  "message": { "key": "response.profile.documents_uploaded", "params": [] },
  "uploaded_count": 2,
  "is_verified": "pending",
  "files": [ "..." ]
}
```

`is_verified` qiymatlari:
- `pending`: majburiy hujjatlardan biri hali yetishmaydi;
- `inprogress`: 3 ta majburiy hujjatning hammasi yuklangan va admin tekshiruvini kutmoqda.

⚠️ `selfie` va `other` turlarini yubormang: backend ularni rad etadi.

### 6.3 Yuklangan hujjatlarni ko'rish

```
GET /api/driver/my-documents
```

```json
{
  "status": true,
  "message": { "key": "response.profile.documents_fetched", "params": [] },
  "data": [
    {
      "id": 101,
      "type": "company_license",
      "file_url": "http://.../storage/uploads/documents/....jpg",
      "name": "license.jpg",
      "status": "pending",
      "extension": "jpg",
      "mime_type": "image/jpeg",
      "uploaded_at": "2026-09-28 12:45:03"
    }
  ]
}
```

- Ro'yxatga `company_license` ham kiradi. Rad etilgan (`rejected`) hujjatlar ro'yxatda ko'rinmaydi, ularni qayta yuklash kerak.
- ✅ Tuzatildi: bu endpoint oldin driverda hujjat bo'lsa **500 xato** qaytarardi va boshqa driverlarning hujjatlarini ham qaytarardi. Endi faqat driverning o'z hujjatlari to'g'ri qaytadi.

### 6.4 UI tavsiyasi

```
Hujjatlarim
───────────────────────────────────────────
Pasport                         ✅ Yuklangan
Haydovchilik guvohnomasi        ⏳ Tekshirilmoqda
Texnik pasport                  ➕ Yuklash
───────────────────────────────────────────
Kompaniyada ishlaysizmi?        [ Ha | Yo'q ]
  └─ (Ha bo'lsa)
     Kompaniya litsenziyasi      ➕ Yuklash
     "Litsenziyani ishlaydigan kompaniyangiz beradi"
───────────────────────────────────────────
Holat: Tekshirilmoqda   (3 ta majburiy hujjat yuklangach avtomatik)
```

- Litsenziyani majburiy qilib ko'rsatmang. U faqat "Kompaniyada ishlayman" tanlanganda chiqsin.
- Alohida "Tekshiruvga yuborish" endpointi yo'q. 3 ta majburiy hujjat yuklangan zahoti driver tekshiruvga tushadi (`is_verified: "inprogress"`) va adminga xabar boradi. Litsenziyani undan oldin ham, keyin ham yuklash mumkin.
- Hujjat holatlari: `pending` (tekshirilmoqda), `approved` (tasdiqlangan), `rejected` (rad etilgan, qayta yuklash kerak).
