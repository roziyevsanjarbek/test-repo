# IziCarrier'ni serverga chiqarish

IziCarrier serverga **yangi, bo'sh baza** bilan chiqadi. Eski bazadan hech
narsa ko'chirilmaydi: carrier qismi ilgari serverda ishlamagan.
IziCarrier **mustaqil rejimda** ishlaydi (`DRIVER_PROVIDER=none`), ya'ni
mobile-app (IziDriver) bilan bog'lanmaydi.

## Server odami tayyorlaydi

1. **Domen va SSL.** Masalan, `carrier.<domen>`.
2. **Dastur talablari:**
   - PHP 8.2+ (`pdo_mysql`, `mbstring`, `xml`, `curl`, `zip`, `gd`, `intl`, `bcmath`);
   - Composer;
   - MySQL 8 va `mysql` client: bo'sh bazaga sxema `mysql` orqali yuklanadi;
   - Node 20+ (frontend build uchun).
3. **Bo'sh baza va foydalanuvchi:**
   ```sql
   CREATE DATABASE izicarrier CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
   CREATE USER 'izicarrier'@'localhost' IDENTIFIED BY '<KUCHLI_PAROL>';
   GRANT ALL PRIVILEGES ON izicarrier.* TO 'izicarrier'@'localhost';
   FLUSH PRIVILEGES;
   ```
4. **Nginx.** Mobile-app bilan bir xil tartibda:
   - `/api`, `/broadcasting`, `/storage` Laravel'ga (`<papka>/public`) boradi;
   - qolgan hamma yo'l frontend'ning `frontend/dist` papkasiga boradi, SPA fallback `index.html`.
5. **Cron** (har daqiqa, Laravel jadvali):
   ```
   * * * * * cd <papka> && php artisan schedule:run >> /dev/null 2>&1
   ```
6. **Queue worker** (supervisor orqali). Ikkala navbatni tinglaydi: bildirishnomalar `notifications`
   navbatiga tushadi. `--timeout` eng uzun ishdan (ma'lumot manbalarini yangilash, 30 daqiqa) katta bo'ladi:
   ```
   php <papka>/artisan queue:work --queue=default,notifications --sleep=3 --tries=1 --timeout=1800 --max-time=3600
   ```
   `/etc/supervisor/conf.d/izicarrier-worker.conf`:
   ```ini
   [program:izicarrier-worker]
   command=php <papka>/artisan queue:work --queue=default,notifications --sleep=3 --tries=1 --timeout=1800 --max-time=3600
   directory=<papka>
   user=www-data
   numprocs=1
   autostart=true
   autorestart=true
   stopwaitsecs=1810
   redirect_stderr=true
   stdout_logfile=<papka>/storage/logs/worker.log
   ```
   Keyin: `sudo supervisorctl reread && sudo supervisorctl update && sudo supervisorctl status`.
   Har deploydan keyin: `php artisan queue:restart`.
7. **Fayl huquqlari.** `storage` va `bootstrap/cache` papkalariga web server yoza olishi kerak.

## Dasturchi ishga tushiradi

```bash
cd <papka>
composer install --no-dev --optimize-autoloader
cp .env.example .env && php artisan key:generate
```

`.env` dagi asosiy qiymatlar:

```
APP_ENV=production
APP_DEBUG=false
APP_URL=https://carrier.<domen>

IZI_SERVICE=izicarrier
DRIVER_PROVIDER=none
INTERNAL_EVENT_DELIVERY=none

DB_DATABASE=izicarrier
DB_USERNAME=izicarrier
DB_PASSWORD=<server odami bergan parol>

QUEUE_CONNECTION=database
DB_QUEUE_RETRY_AFTER=1900          # worker --timeout (1800) dan katta: uzun yangilash ikki marta ishlamasin
BROADCAST_CONNECTION=pusher        # chat real vaqtda ishlashi uchun (+ PUSHER_* kalitlari)
ZANJEER_API_URL=...                # EGS yuklari
ZANJEER_API_TOKEN=...
```

Shundan keyin:

```bash
php artisan migrate --force          # bo'sh bazaga database/schema/mysql-schema.sql + qolgan migratsiyalar
php artisan db:seed --force --class=RegionSeeder
php artisan db:seed --force --class=SubregionSeeder
php artisan db:seed --force --class=CountrySeeder
php artisan db:seed --force --class=StateSeeder
php artisan db:seed --force --class=CitySeeder
php artisan db:seed --force --class=CurrencySeeder
php artisan db:seed --force --class=CommonSeeder           # transport turlari, ish formatlari
php artisan db:seed --force --class=CheckpointSeeder       # chegara postlari
php artisan db:seed --force --class=CarrierPackageSeeder   # "Asosiy" (default) va "To'liq" paketlar
php artisan db:seed --force --class=CarrierAdminPermissionSeeder
php artisan storage:link
php artisan config:cache && php artisan route:cache

php artisan carrier-admin:create <email> --name="..." --super   # birinchi admin
```

Stoyanka va zapravkalarni birinchi marta darhol yig'ish (keyin jadval bo'yicha
o'zi ishlaydi):

```bash
php artisan data-sources:refresh transpark
php artisan data-sources:refresh fuel_stations     # 11 davlat, bir necha daqiqa oladi
```

Frontend:

```bash
cd frontend
# frontend/.env: VITE_API_URL=/api, VITE_PUSHER_APP_KEY, VITE_PUSHER_APP_CLUSTER, VITE_GOOGLE_MAPS_API_KEY
npm ci && npm run build      # natija: frontend/dist
```

## Jadval (cron orqali o'zi ishlaydi)

| Qachon | Buyruq | Nima |
|---|---|---|
| Har dushanba 01:00 | `data-sources:refresh transpark` | Yuk mashinalari stoyankalari (TransPark) |
| Har dushanba 03:00 | `data-sources:refresh fuel_stations` | Zapravkalar (OpenStreetMap) |
| Har soat | `transport-offer:expire` | Muddati o'tgan transport e'lonlari |
| Har kuni 09:00 | `vehicle-service:remind` | Texnik xizmat eslatmalari |

Natijalar admin panelning "Ma'lumot manbalari" bo'limida ko'rinadi. U yerdan
qo'lda ham yangilash mumkin. Loglar `storage/logs/transpark_sync.log` va
`storage/logs/fuel_stations_sync.log` fayllarida.
