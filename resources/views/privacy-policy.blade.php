@php
    use App\Support\PrivacyPolicy;

    $c = config('privacy');
    $app = e($c['app_name']);
    $company = e($c['company']);

    $months = ['yanvar', 'fevral', 'mart', 'aprel', 'may', 'iyun', 'iyul', 'avgust', 'sentabr', 'oktabr', 'noyabr', 'dekabr'];
    $version = \Illuminate\Support\Carbon::parse(PrivacyPolicy::CURRENT_VERSION);
    $date = $version->day.'-'.$months[$version->month - 1].', '.$version->year;
@endphp
<!DOCTYPE html>
<html lang="uz">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="robots" content="index, follow">
    <meta name="policy-version" content="{{ PrivacyPolicy::CURRENT_VERSION }}">
    <title>Maxfiylik siyosati — {{ $c['app_name'] }}</title>
    <style>
        :root {
            --bg: #ffffff;
            --surface: #f5f8fb;
            --primary: #083451;
            --primary-soft: #e6eef4;
            --text: #0f1b26;
            --muted: #5b6b7a;
            --border: #e3e9ef;
        }

        * { box-sizing: border-box; }

        html { -webkit-text-size-adjust: 100%; scroll-behavior: smooth; }

        body {
            margin: 0;
            background: var(--bg);
            color: var(--text);
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif;
            font-size: 15px;
            line-height: 1.65;
        }

        .page {
            max-width: 760px;
            margin: 0 auto;
            padding: 24px 16px calc(40px + env(safe-area-inset-bottom));
        }

        /* Header */
        .hero {
            background: var(--primary);
            color: #fff;
            border-radius: 16px;
            padding: 24px 20px;
            margin-bottom: 24px;
        }
        .hero .app {
            display: inline-block;
            background: rgba(255, 255, 255, 0.14);
            border-radius: 999px;
            padding: 4px 12px;
            font-size: 13px;
            font-weight: 600;
            letter-spacing: 0.02em;
            margin-bottom: 12px;
        }
        .hero h1 {
            margin: 0 0 8px;
            font-size: 24px;
            line-height: 1.25;
            letter-spacing: 0.01em;
        }
        .hero p { margin: 0; color: rgba(255, 255, 255, 0.82); font-size: 14px; }
        .dates {
            display: flex;
            flex-wrap: wrap;
            gap: 8px;
            margin-top: 16px;
        }
        .dates span {
            background: rgba(255, 255, 255, 0.12);
            border-radius: 10px;
            padding: 6px 10px;
            font-size: 13px;
        }

        /* Contents */
        .toc {
            background: var(--surface);
            border: 1px solid var(--border);
            border-radius: 16px;
            padding: 4px 16px;
            margin-bottom: 28px;
        }
        .toc summary {
            cursor: pointer;
            list-style: none;
            padding: 12px 0;
            font-weight: 600;
            color: var(--primary);
        }
        .toc summary::-webkit-details-marker { display: none; }
        .toc summary::after { content: "▾"; float: right; }
        .toc[open] summary::after { content: "▴"; }
        .toc ol { margin: 0 0 12px; padding-left: 22px; }
        .toc li { margin: 4px 0; }
        .toc a { color: var(--text); text-decoration: none; }

        /* Sections */
        section { margin-bottom: 28px; scroll-margin-top: 16px; }
        h2 {
            display: flex;
            align-items: center;
            gap: 10px;
            margin: 0 0 12px;
            font-size: 17px;
            line-height: 1.35;
            color: var(--primary);
        }
        h2 .num {
            flex: none;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 30px;
            height: 30px;
            border-radius: 9px;
            background: var(--primary-soft);
            font-size: 14px;
        }
        p { margin: 0 0 10px; }
        .clause { display: flex; gap: 8px; }
        .clause b { flex: none; color: var(--primary); font-weight: 600; min-width: 34px; }

        ul.bullets { margin: 4px 0 10px 42px; padding: 0; }
        ul.bullets li { margin: 4px 0; }

        /* Data table: a table on wide screens, stacked cards on phones */
        .data { width: 100%; border-collapse: collapse; margin: 8px 0 12px; font-size: 14px; }
        .data th, .data td { text-align: left; vertical-align: top; padding: 10px 12px; border-bottom: 1px solid var(--border); }
        .data th { background: var(--primary); color: #fff; font-weight: 600; }
        .data th:first-child { border-top-left-radius: 10px; }
        .data th:last-child { border-top-right-radius: 10px; }
        .data td:first-child { font-weight: 600; color: var(--primary); }

        @media (max-width: 600px) {
            .data thead { display: none; }
            .data, .data tbody, .data tr, .data td { display: block; width: 100%; }
            .data tr {
                background: var(--surface);
                border: 1px solid var(--border);
                border-radius: 12px;
                padding: 12px 14px;
                margin-bottom: 10px;
            }
            .data td { border: 0; padding: 2px 0; }
            .data td:first-child { font-size: 15px; margin-bottom: 4px; }
            .data td[data-label]::before {
                content: attr(data-label);
                display: block;
                font-size: 12px;
                color: var(--muted);
            }
        }

        /* Contacts + footer */
        .contacts {
            background: var(--surface);
            border: 1px solid var(--border);
            border-radius: 16px;
            padding: 8px 16px;
        }
        .contacts div { display: flex; justify-content: space-between; gap: 12px; padding: 10px 0; border-bottom: 1px solid var(--border); }
        .contacts div:last-child { border-bottom: 0; }
        .contacts span { color: var(--muted); }
        .contacts strong { text-align: right; word-break: break-word; }
        .contacts a { color: var(--primary); }

        footer {
            margin-top: 28px;
            padding-top: 20px;
            border-top: 1px solid var(--border);
            text-align: center;
            color: var(--muted);
            font-size: 13px;
        }
        #policy-end { height: 1px; }
    </style>
</head>
<body>
<main class="page">

    <header class="hero">
        <span class="app">{{ $c['app_name'] }}</span>
        <h1>Maxfiylik siyosati</h1>
        <p>Shaxsga doir ma’lumotlarni yig‘ish, qayta ishlash, saqlash va himoya qilish siyosati</p>
        <div class="dates">
            <span>Amalga kirish sanasi: {{ $date }}</span>
            <span>Oxirgi tahrir: {{ $date }}</span>
        </div>
    </header>

    <details class="toc">
        <summary>Mundarija</summary>
        <ol>
            <li><a href="#s1">Umumiy qoidalar</a></li>
            <li><a href="#s2">Atamalar va ta’riflar</a></li>
            <li><a href="#s3">Operator va ma’lumotlar subyektlari</a></li>
            <li><a href="#s4">Yig‘iladigan shaxsga doir ma’lumotlar</a></li>
            <li><a href="#s5">Qayta ishlash maqsadlari</a></li>
            <li><a href="#s6">Qayta ishlash asoslari</a></li>
            <li><a href="#s7">Hujjatlarni yig‘ish, tekshirish va himoya qilish</a></li>
            <li><a href="#s8">Lokatsiya ma’lumotlari</a></li>
            <li><a href="#s9">Uchinchi shaxslar bilan ma’lumot almashish</a></li>
            <li><a href="#s10">Ma’lumotlarni saqlash</a></li>
            <li><a href="#s11">Axborot xavfsizligi</a></li>
            <li><a href="#s12">Foydalanuvchining huquqlari</a></li>
            <li><a href="#s13">Voyaga yetmagan shaxslar ma’lumotlari</a></li>
            <li><a href="#s14">Hududda saqlash va transchegaraviy uzatish</a></li>
            <li><a href="#s15">Uchinchi tomon xizmatlari va havolalar</a></li>
            <li><a href="#s16">Siyosatga o‘zgartirishlar</a></li>
            <li><a href="#s17">Nizolarni hal qilish</a></li>
            <li><a href="#s18">Yakuniy qoidalar</a></li>
            <li><a href="#s19">Operator bilan bog‘lanish</a></li>
        </ol>
    </details>

    <section id="s1">
        <h2><span class="num">1</span>Umumiy qoidalar</h2>
        <p class="clause"><b>1.1.</b><span>{{ $c['company'] }} (keyingi o‘rinlarda — “Operator”) {{ $c['app_name'] }} mobil ilovasining ishlab chiqaruvchisi va operatori hisoblanadi.</span></p>
        <p class="clause"><b>1.2.</b><span>Ushbu Maxfiylik siyosati (keyingi o‘rinlarda — “Siyosat”) {{ $c['app_name'] }} mobil ilovasidan (keyingi o‘rinlarda — “Ilova”) foydalanish jarayonida foydalanuvchilarning shaxsga doir ma’lumotlarini yig‘ish, olish, tizimlashtirish, saqlash, foydalanish, taqdim etish, uzatish va yo‘q qilish tartibini belgilaydi.</span></p>
        <p class="clause"><b>1.3.</b><span>Siyosat O‘zbekiston Respublikasining amaldagi qonunchiligiga, shu jumladan 2019-yil 2-iyuldagi O‘RQ-547-son “Shaxsga doir ma’lumotlar to‘g‘risida”gi Qonuniga muvofiq ishlab chiqilgan.</span></p>
        <p class="clause"><b>1.4.</b><span>Ilovadan foydalanish orqali Foydalanuvchi ushbu Siyosat bilan tanishganini tasdiqlaydi. Shaxsga doir ma’lumotlarni qayta ishlashga rozilik qonunchilik talab qilgan hollarda alohida tartibda olinadi.</span></p>
        <p class="clause"><b>1.5.</b><span>Agar Foydalanuvchi Siyosat shartlariga rozi bo‘lmasa, Ilovadan foydalanishni to‘xtatishi lozim.</span></p>
    </section>

    <section id="s2">
        <h2><span class="num">2</span>Atamalar va ta’riflar</h2>
        <p class="clause"><b>2.1.</b><span>“Operator” — {{ $c['company'] }}, Ilovani boshqaruvchi va shaxsga doir ma’lumotlarga ishlov berish bilan bog‘liq jarayonlarni tashkil etuvchi yuridik shaxs.</span></p>
        <p class="clause"><b>2.2.</b><span>“Foydalanuvchi” — Ilovadan foydalanadigan jismoniy yoki yuridik shaxsning vakili.</span></p>
        <p class="clause"><b>2.3.</b><span>“Ilova” — {{ $c['app_name'] }} mobil ilovasi va u orqali taqdim etiladigan xizmatlar.</span></p>
        <p class="clause"><b>2.4.</b><span>“Shaxsga doir ma’lumotlar” — Muayyan jismoniy shaxsga taalluqli bo‘lgan yoki uni identifikatsiya qilish imkonini beradigan ma’lumotlar.</span></p>
        <p class="clause"><b>2.5.</b><span>“Ishlov berish” — Shaxsga doir ma’lumotlarni yig‘ish, olish, shakllantirish, tizimlashtirish, saqlash, o‘zgartirish, to‘ldirish, foydalanish, taqdim etish, tarqatish, uzatish, egasizlantirish va yo‘q qilish bilan bog‘liq bir yoki bir nechta harakat.</span></p>
        <p class="clause"><b>2.6.</b><span>“Hujjat” — Pasport, haydovchilik guvohnomasi, texpasport va shaxsni yoki transport vositasini tasdiqlovchi boshqa hujjatlarning rasm yoki elektron nusxasi.</span></p>
        <p class="clause"><b>2.7.</b><span>“Faol topshiriq/reys” — Foydalanuvchi tomonidan Ilova orqali qabul qilingan va bajarilayotgan yuk tashish yoki logistika topshirig‘i.</span></p>
    </section>

    <section id="s3">
        <h2><span class="num">3</span>Operator va ma’lumotlar subyektlari</h2>
        <p class="clause"><b>3.1.</b><span>Operatorning rekvizitlari: {{ $c['company'] }}, STIR: {{ $c['tin'] }}, yuridik manzil: {{ $c['address'] }}.</span></p>
        <p class="clause"><b>3.2.</b><span>Mazkur Siyosat Ilovadan foydalanuvchi haydovchilar, tashuvchi kompaniyalar (Carrier), tashkilotlar (Organization), buyurtmachilar (Client) va boshqa foydalanuvchilarga nisbatan qo‘llaniladi.</span></p>
        <p class="clause"><b>3.3.</b><span>Operator shaxsga doir ma’lumotlardan faqat qonuniy, aniq va oldindan belgilangan maqsadlarda foydalanadi.</span></p>
    </section>

    <section id="s4">
        <h2><span class="num">4</span>Yig‘iladigan shaxsga doir ma’lumotlar</h2>
        <p class="clause"><b>4.1.</b><span>Ilova xizmatlarni taqdim etish uchun zarur bo‘lgan ma’lumotlarni yig‘ishi mumkin. Ma’lumotlar tarkibi Foydalanuvchining Ilovadagi roli va foydalanayotgan funksiyalariga qarab farq qiladi.</span></p>
        <table class="data">
            <thead>
            <tr><th>Toifa</th><th>Ma’lumotlar</th><th>Foydalanish maqsadi</th></tr>
            </thead>
            <tbody>
            <tr><td>Identifikatsiya</td><td data-label="Ma’lumotlar">F.I.Sh., telefon raqami, til, akkaunt ma’lumotlari</td><td data-label="Maqsad">Ro‘yxatdan o‘tkazish, identifikatsiya va aloqa</td></tr>
            <tr><td>Kompaniya</td><td data-label="Ma’lumotlar">Kompaniya nomi, rekvizitlari va tegishli ma’lumotlar</td><td data-label="Maqsad">Carrier/Organization/Client hisobini yuritish</td></tr>
            <tr><td>Shaxsni tasdiqlash</td><td data-label="Ma’lumotlar">Pasport, haydovchilik guvohnomasi va texpasport rasm/skanlari</td><td data-label="Maqsad">Shaxs va hujjatlarni tekshirish</td></tr>
            <tr><td>Transport</td><td data-label="Ma’lumotlar">Davlat raqami, turi, texnik holati, VIN kodi</td><td data-label="Maqsad">Transport vositasini identifikatsiya qilish</td></tr>
            <tr><td>Lokatsiya</td><td data-label="Ma’lumotlar">GPS koordinatalari</td><td data-label="Maqsad">Faol reys/topshiriqni kuzatish</td></tr>
            <tr><td>Muloqot</td><td data-label="Ma’lumotlar">Chat xabarlari va bildirishnomalar</td><td data-label="Maqsad">Foydalanuvchilar o‘rtasida aloqa</td></tr>
            <tr><td>Texnik</td><td data-label="Ma’lumotlar">Qurilma turi, IP-manzil, texnik loglar</td><td data-label="Maqsad">Xavfsizlik va texnik xizmat</td></tr>
            <tr><td>To‘lov</td><td data-label="Ma’lumotlar">Tranzaksiya bilan bog‘liq ma’lumotlar</td><td data-label="Maqsad">To‘lovni amalga oshirish; karta ma’lumotlari Operator tomonidan saqlanmaydi</td></tr>
            </tbody>
        </table>
        <p class="clause"><b>4.2.</b><span>Operator xizmat ko‘rsatish uchun zarur bo‘lmagan ma’lumotlarni ortiqcha ravishda yig‘maslikka intiladi.</span></p>
        <p class="clause"><b>4.3.</b><span>To‘lov ma’lumotlari uchinchi tomon to‘lov provayderi orqali qayta ishlangan hollarda bank karta raqami va boshqa to‘lov rekvizitlari Operator serverlarida saqlanmaydi.</span></p>
    </section>

    <section id="s5">
        <h2><span class="num">5</span>Shaxsga doir ma’lumotlarni qayta ishlash maqsadlari</h2>
        <p class="clause"><b>5.1.</b><span>Foydalanuvchini ro‘yxatdan o‘tkazish va identifikatsiya qilish.</span></p>
        <p class="clause"><b>5.2.</b><span>Foydalanuvchi, Carrier, Organization va Client o‘rtasida logistika xizmatlarini tashkil etish.</span></p>
        <p class="clause"><b>5.3.</b><span>Yuk tashish va fura oldi-sotdi e’lonlarini joylashtirish, ko‘rsatish va boshqarish.</span></p>
        <p class="clause"><b>5.4.</b><span>Transport vositasini va taqdim etilgan hujjatlarni tekshirish.</span></p>
        <p class="clause"><b>5.5.</b><span>Firibgarlik, soxta akkauntlar, ruxsatsiz foydalanish va boshqa xavfsizlik tahdidlarining oldini olish.</span></p>
        <p class="clause"><b>5.6.</b><span>Texnik yordam ko‘rsatish, murojaatlarni ko‘rib chiqish va foydalanuvchi bilan aloqa qilish.</span></p>
        <p class="clause"><b>5.7.</b><span>Qonunchilikda nazarda tutilgan majburiyatlarni bajarish.</span></p>
        <p class="clause"><b>5.8.</b><span>Ilovaning xavfsizligi, barqarorligi va ishlash sifatini ta’minlash.</span></p>
    </section>

    <section id="s6">
        <h2><span class="num">6</span>Shaxsga doir ma’lumotlarni qayta ishlash asoslari</h2>
        <p class="clause"><b>6.1.</b><span>Ma’lumotlar Foydalanuvchining roziligi, shartnoma yoki xizmatni ko‘rsatish zarurati, qonunchilik talablari yoxud qonun hujjatlarida nazarda tutilgan boshqa asoslar mavjud bo‘lganda qayta ishlanadi.</span></p>
        <p class="clause"><b>6.2.</b><span>Rozilik talab qilinadigan hollarda Foydalanuvchi rozilik berishdan oldin ushbu Siyosat bilan tanishish imkoniyatiga ega bo‘ladi.</span></p>
        <p class="clause"><b>6.3.</b><span>Foydalanuvchi qonunchilikda nazarda tutilgan tartibda bergan roziligini qaytarib olishi mumkin. Bunda ayrim xizmatlarni ko‘rsatish imkoni cheklanishi mumkin.</span></p>
    </section>

    <section id="s7">
        <h2><span class="num">7</span>Hujjatlarni yig‘ish, tekshirish va himoya qilish</h2>
        <p class="clause"><b>7.1.</b><span>Pasport, haydovchilik guvohnomasi va texpasport kabi hujjatlar shaxsni yoki transport vositasini tasdiqlash zarur bo‘lgan hollarda olinadi.</span></p>
        <p class="clause"><b>7.2.</b><span>Hujjatlarning asl nusxalari faqat ushbu hujjatlarni tekshirish vakolatiga ega bo‘lgan Operator xodimlari yoki vakolatli shaxslar uchun ochiq bo‘ladi.</span></p>
        <p class="clause"><b>7.3.</b><span>Hujjatlarning asl nusxalari boshqa foydalanuvchilarga, shu jumladan potensial xaridorlarga ko‘rsatilmaydi.</span></p>
        <p class="clause"><b>7.4.</b><span>Hujjatdan boshqa foydalanuvchilarga ko‘rsatish zarur bo‘lgan hollarda pasport seriyasi va raqami, JSHSHIR, manzil va shaxsni bevosita aniqlash imkonini beruvchi boshqa ma’lumotlar yashirilgan (redaction/xiralashtirilgan) nusxadan foydalaniladi.</span></p>
        <p class="clause"><b>7.5.</b><span>Foydalanuvchi tomonidan hujjat yangilanganda yoki almashtirilganda, amaldagi texnik tartibga muvofiq eski nusxa o‘chiriladi, agar uni saqlash qonunchilik yoki boshqa qonuniy majburiyatlar bilan talab etilmasa.</span></p>
    </section>

    <section id="s8">
        <h2><span class="num">8</span>Lokatsiya ma’lumotlari</h2>
        <p class="clause"><b>8.1.</b><span>Haydovchi faol reys yoki topshiriqni bajarayotganda Ilova real vaqt rejimida GPS lokatsiya ma’lumotlarini yig‘ishi mumkin.</span></p>
        <p class="clause"><b>8.2.</b><span>Lokatsiya ma’lumotlari yukning holati va transport vositasining harakatini kuzatish, logistika jarayonini boshqarish va xizmatni bajarish uchun ishlatiladi.</span></p>
        <p class="clause"><b>8.3.</b><span>Faol reys yoki topshiriq yakunlanganidan keyin real vaqtli kuzatuv funksiyasi xizmat ko‘rsatish zaruratiga ko‘ra to‘xtatiladi.</span></p>
        <p class="clause"><b>8.4.</b><span>Lokatsiya ma’lumotlari qonuniy asos bo‘lmagan holda reklama maqsadida sotilmaydi.</span></p>
    </section>

    <section id="s9">
        <h2><span class="num">9</span>Uchinchi shaxslar bilan ma’lumot almashish</h2>
        <p class="clause"><b>9.1.</b><span>Shaxsga doir ma’lumotlar reklama maqsadida sotilmaydi.</span></p>
        <p class="clause"><b>9.2.</b><span>Xizmatlarni ko‘rsatish uchun zarur bo‘lgan doirada quyidagi toifadagi xizmat ko‘rsatuvchilar bilan ma’lumot almashilishi mumkin:</span></p>
        <ul class="bullets">
            <li>SMS orqali tasdiqlash kodi yuboruvchi provayderlar;</li>
            <li>Push-bildirishnoma xizmatlari, jumladan Firebase Cloud Messaging kabi texnologiyalar;</li>
            <li>To‘lov provayderlari, agar to‘lov funksiyasi mavjud bo‘lsa;</li>
            <li>Texnik infratuzilma, hosting va axborot xavfsizligi xizmatlarini ko‘rsatuvchi pudratchilar;</li>
            <li>Davlat organlari — faqat qonunchilikda nazarda tutilgan asos va tartibda.</li>
        </ul>
        <p class="clause"><b>9.3.</b><span>Uchinchi tomonlarga uzatiladigan ma’lumotlar xizmatni ko‘rsatish uchun zarur bo‘lgan hajm bilan cheklanadi.</span></p>
    </section>

    <section id="s10">
        <h2><span class="num">10</span>Shaxsga doir ma’lumotlarni saqlash</h2>
        <p class="clause"><b>10.1.</b><span>Ma’lumotlar tegishli maqsadga erishish uchun zarur bo‘lgan muddatda yoki qonunchilik talab qilgan muddat davomida saqlanadi.</span></p>
        <p class="clause"><b>10.2.</b><span>Foydalanuvchi hisobini o‘chirishni so‘raganidan keyin ma’lumotlar {{ $c['retention_days'] }} kun ichida o‘chiriladi yoki egasizlantiriladi, qonunchilikda yoki qonuniy majburiyatlarda uzoqroq saqlash talab etilgan holatlar bundan mustasno.</span></p>
        <p class="clause"><b>10.3.</b><span>Texnik zaxira nusxalarida qolgan ma’lumotlar tegishli zaxira nusxalarini yangilash yoki o‘chirish sikli doirasida yo‘q qilinadi.</span></p>
    </section>

    <section id="s11">
        <h2><span class="num">11</span>Axborot xavfsizligi</h2>
        <p class="clause"><b>11.1.</b><span>Operator shaxsga doir ma’lumotlarni ruxsatsiz kirish, yo‘q qilish, o‘zgartirish, nusxalash, tarqatish va boshqa noqonuniy ishlov berishdan himoya qilish uchun tashkiliy va texnik choralarni qo‘llaydi.</span></p>
        <p class="clause"><b>11.2.</b><span>Ma’lumotlar uzatilishi imkon qadar HTTPS/TLS kabi shifrlangan aloqa kanallari orqali amalga oshiriladi.</span></p>
        <p class="clause"><b>11.3.</b><span>Xodimlarning tizimlarga kirish huquqlari ularning xizmat vazifalariga muvofiq cheklanadi.</span></p>
        <p class="clause"><b>11.4.</b><span>Hujjatlarni tasdiqlash yoki rad etish kabi muhim amallar audit-jurnallarida qayd etilishi mumkin.</span></p>
        <p class="clause"><b>11.5.</b><span>Axborot xavfsizligi buzilishi aniqlangan taqdirda Operator qonunchilikda belgilangan tartibda tegishli choralarni ko‘radi.</span></p>
    </section>

    <section id="s12">
        <h2><span class="num">12</span>Foydalanuvchining huquqlari</h2>
        <p class="clause"><b>12.1.</b><span>Foydalanuvchi qonunchilikda nazarda tutilgan hollarda o‘ziga tegishli shaxsga doir ma’lumotlar haqida axborot olishga haqli.</span></p>
        <p class="clause"><b>12.2.</b><span>Foydalanuvchi noto‘g‘ri yoki eskirgan ma’lumotlarni tuzatishni talab qilishi mumkin.</span></p>
        <p class="clause"><b>12.3.</b><span>Foydalanuvchi qonunchilikda nazarda tutilgan asos va tartibda ma’lumotlarni o‘chirishni talab qilishi mumkin.</span></p>
        <p class="clause"><b>12.4.</b><span>Foydalanuvchi shaxsga doir ma’lumotlarni qayta ishlashga bergan roziligini qonunchilikda belgilangan tartibda qaytarib olishi mumkin.</span></p>
        <p class="clause"><b>12.5.</b><span>Murojaatlar {{ $c['email'] }} elektron pochta manzili yoki {{ $c['address'] }} manziliga yuborilishi mumkin.</span></p>
    </section>

    <section id="s13">
        <h2><span class="num">13</span>Voyaga yetmagan shaxslar ma’lumotlari</h2>
        <p class="clause"><b>13.1.</b><span>Ilova 18 yoshga to‘lmagan shaxslar uchun mo‘ljallanmagan.</span></p>
        <p class="clause"><b>13.2.</b><span>Operator voyaga yetmagan shaxslarning ma’lumotlarini bila turib va qonuniy asosga ega bo‘lmagan holda yig‘maydi.</span></p>
        <p class="clause"><b>13.3.</b><span>Voyaga yetmagan shaxsga tegishli ma’lumotlar tegishli qonuniy asos mavjud emasligi aniqlansa, qonunchilikka muvofiq o‘chiriladi.</span></p>
    </section>

    <section id="s14">
        <h2><span class="num">14</span>O‘zbekiston Respublikasi hududida saqlash va transchegaraviy uzatish</h2>
        <p class="clause"><b>14.1.</b><span>O‘zbekiston Respublikasi fuqarolarining shaxsga doir ma’lumotlarini saqlash va qayta ishlash bo‘yicha Operator amaldagi qonunchilik talablariga rioya qiladi.</span></p>
        <p class="clause"><b>14.2.</b><span>Serverlar va infratuzilma joylashuvi bo‘yicha aniq ma’lumotlar Operatorning amaldagi texnik infratuzilmasiga muvofiq ko‘rsatiladi.</span></p>
        <p class="clause"><b>14.3.</b><span>Agar shaxsga doir ma’lumotlar O‘zbekiston Respublikasi hududidan tashqariga uzatilsa, bunday uzatish amaldagi qonunchilikda belgilangan talablar va asoslar asosida amalga oshiriladi.</span></p>
        <p class="clause"><b>14.4.</b><span>Operator uchinchi tomon servislaridan foydalanganda ularning ma’lumotlarni himoya qilish shartlarini ham hisobga oladi.</span></p>
    </section>

    <section id="s15">
        <h2><span class="num">15</span>Uchinchi tomon xizmatlari va havolalar</h2>
        <p class="clause"><b>15.1.</b><span>Ilovada uchinchi tomonlarning servislariga yoki resurslariga havolalar bo‘lishi mumkin.</span></p>
        <p class="clause"><b>15.2.</b><span>Bunday uchinchi tomonlarning maxfiylik siyosati va ma’lumotlarni qayta ishlash tartibi Operator siyosatidan farq qilishi mumkin.</span></p>
        <p class="clause"><b>15.3.</b><span>Foydalanuvchiga tegishli uchinchi tomon servisidan foydalanishdan oldin uning maxfiylik shartlari bilan tanishish tavsiya etiladi.</span></p>
    </section>

    <section id="s16">
        <h2><span class="num">16</span>Siyosatga o‘zgartirishlar</h2>
        <p class="clause"><b>16.1.</b><span>Operator ushbu Siyosatni qonunchilikdagi o‘zgarishlar, Ilovadagi yangi funksiyalar yoki ma’lumotlarni qayta ishlash jarayonlaridagi o‘zgarishlar munosabati bilan yangilashi mumkin.</span></p>
        <p class="clause"><b>16.2.</b><span>Siyosatning yangi tahriri Ilovada e’lon qilingan yoki Foydalanuvchiga boshqa belgilangan usulda yetkazilgan paytdan boshlab kuchga kiradi, agar yangi tahrirda boshqa sana ko‘rsatilmagan bo‘lsa.</span></p>
        <p class="clause"><b>16.3.</b><span>Muhim o‘zgarishlar mavjud bo‘lsa, Operator imkon qadar Ilova ichidagi bildirishnoma yoki boshqa aloqa vositasi orqali Foydalanuvchini xabardor qiladi.</span></p>
    </section>

    <section id="s17">
        <h2><span class="num">17</span>Nizolarni hal qilish</h2>
        <p class="clause"><b>17.1.</b><span>Ushbu Siyosat O‘zbekiston Respublikasining amaldagi qonunchiligiga muvofiq talqin qilinadi.</span></p>
        <p class="clause"><b>17.2.</b><span>Foydalanuvchi va Operator o‘rtasidagi nizolar imkon qadar muzokara va yozma murojaat orqali hal qilinadi.</span></p>
        <p class="clause"><b>17.3.</b><span>Nizo muzokara yo‘li bilan hal etilmagan taqdirda, u O‘zbekiston Respublikasining amaldagi qonunchiligida belgilangan tartibda ko‘rib chiqiladi.</span></p>
    </section>

    <section id="s18">
        <h2><span class="num">18</span>Yakuniy qoidalar</h2>
        <p class="clause"><b>18.1.</b><span>Ushbu Siyosat Ilovadan foydalanish bilan bog‘liq shaxsga doir ma’lumotlarni qayta ishlash tartibini belgilovchi asosiy hujjatlardan biridir.</span></p>
        <p class="clause"><b>18.2.</b><span>Siyosatning biror qoidasi haqiqiy emas deb topilgan taqdirda, qolgan qoidalar o‘z kuchida qoladi.</span></p>
        <p class="clause"><b>18.3.</b><span>Siyosatda nazarda tutilmagan masalalar O‘zbekiston Respublikasining amaldagi qonunchiligiga muvofiq hal etiladi.</span></p>
    </section>

    <section id="s19">
        <h2><span class="num">19</span>Operator bilan bog‘lanish</h2>
        <div class="contacts">
            <div><span>Operator</span><strong>{{ $c['company'] }}</strong></div>
            <div><span>STIR</span><strong>{{ $c['tin'] }}</strong></div>
            <div><span>Elektron pochta</span><strong>{{ $c['email'] }}</strong></div>
            <div><span>Telefon</span><strong>{{ $c['phone'] }}</strong></div>
            <div><span>Yuridik manzil</span><strong>{{ $c['address'] }}</strong></div>
            <div><span>Veb-sayt</span><strong>{{ $c['website'] }}</strong></div>
        </div>
    </section>

    <footer>
        © {{ $version->year }} {{ $c['company'] }}. Barcha huquqlar himoyalangan.
    </footer>

    {{-- Reaching this marker means the reader got to the very end. --}}
    <div id="policy-end" aria-hidden="true"></div>
</main>

<script>
    /*
     * Inside the IziDriver app (react-native-webview) this page tells the app
     * once the reader has reached the end, so the consent checkbox can be
     * enabled. In a normal browser it does nothing.
     */
    (function () {
        var sent = false;
        var waiting = false;

        function send() {
            sent = true;
            window.ReactNativeWebView.postMessage(JSON.stringify({
                type: 'privacy-policy:end',
                version: '{{ PrivacyPolicy::CURRENT_VERSION }}'
            }));
        }

        // On some Android devices the app's bridge appears a moment after
        // this script runs; a reader who reached the end before that (a
        // short page needs no scrolling) must still be reported.
        function notify() {
            if (sent) return;
            if (window.ReactNativeWebView) return send();
            if (waiting) return;
            waiting = true;
            var tries = 0;
            var timer = setInterval(function () {
                if (window.ReactNativeWebView) { clearInterval(timer); if (!sent) send(); }
                else if (++tries > 40) clearInterval(timer);   // ~10 s, then it's a plain browser
            }, 250);
        }

        function atBottom() {
            var doc = document.documentElement;
            return window.innerHeight + (window.scrollY || doc.scrollTop) >= doc.scrollHeight - 40;
        }

        function check() { if (atBottom()) notify(); }

        var end = document.getElementById('policy-end');
        if ('IntersectionObserver' in window && end) {
            new IntersectionObserver(function (entries) {
                if (entries[0].isIntersecting) notify();
            }).observe(end);
        }

        window.addEventListener('scroll', check, { passive: true });
        window.addEventListener('load', check);
        check();
    })();
</script>
</body>
</html>
