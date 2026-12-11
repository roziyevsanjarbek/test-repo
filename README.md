# IziDriver Backend

IziDriver Backend - bu haydovchilar va buyurtmalarni boshqarish uchun mo'ljallangan Laravel REST API loyihasi. Loyiha real-time joylashuv kuzatuvi, Telegram bot integratsiyasi va admin paneliga ega.

## 🚀 Xususiyatlar

- **Haydovchi autentifikatsiyasi** - Telefon raqami orqali kirish va SMS tasdiqlash
- **Real-time joylashuv kuzatuvi** - Haydovchilarning jonli joylashuvini kuzatish
- **Buyurtmalar tizimi** - Buyurtmalarni boshqarish va izohlar qo'shish
- **Admin panel** - Administrator uchun alohida kirish va boshqaruv
- **Telegram bot integratsiyasi** - Telegram orqali xabarnomalar
- **Bonus tizimi** - Haydovchilar uchun bonus balans va tarixi
- **Swagger dokumentatsiya** - API uchun to'liq hujjatlar

## 📋 Talablar

- PHP 8.3+
- Laravel 12.x
- MySQL 5.7+
- Composer 2.x

## 🛠 O'rnatish

### 1. Loyihani klonlash
```bash
git clone https://github.com/yourusername/IziDriver-Backend.git
cd IziDriver-Backend
```

### 2. Dependencies o'rnatish
```bash
composer install
```

### 3. Environment sozlash
```bash
cp .env.example .env
php artisan key:generate
```

### 4. Environment o'zgaruvchilarni sozlash
`.env` faylini ochib quyidagi ma'lumotlarni o'zgartiring:

```env
APP_NAME=IziDriver
APP_URL=https://your-domain.com

# Database
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=your_database_name
DB_USERNAME=your_database_user
DB_PASSWORD=your_database_password

# Telegram Bot
TELEGRAM_BOT_TOKEN=your_telegram_bot_token

# Timezone
APP_TIMEZONE=Asia/Tashkent
```

### 5. Database migratsiya va seeding
```bash
php artisan migrate
php artisan db:seed
```

### 6. Storage bog'lanish
```bash
php artisan storage:link
```

### 7. Serverni ishga tushirish
```bash
php artisan serve
```

Loyiha `http://localhost:8000` manzilida ishga tushadi.

## 📖 API Hujjatlari

API uchun to'liq Swagger hujjatlari mavjud:

```
http://your-domain.com/api/documentation
```

## 🔐 Autentifikatsiya

API Laravel Sanctum orqali Bearer Token autentifikatsiyasidan foydalanadi.

### Kirish jarayoni:
1. `/api/auth/check-phone` - telefon raqamini tekshirish
2. `/api/auth/verify-login` - SMS kod bilan tasdiqlash va token olish
3. Header'da token ishlatish: `Authorization: Bearer your-token`

## 📡 Asosiy Endpoint'lar

### Autentifikatsiya
- `POST /api/auth/check-phone` - Telefon raqamini tekshirish
- `POST /api/auth/verify-login` - SMS kod bilan kirish
- `POST /api/auth/logout` - Chiqish

### Haydovchi
- `GET /api/user` - Joriy foydalanuvchi ma'lumotlari
- `GET /api/driver/profile` - Haydovchi profili
- `POST /api/start-driving` - Haydovchilikni boshlash
- `POST /api/track-location` - Joylashuvni yangilash
- `GET /api/track-location` - Oxirgi joylashuvni olish

### Buyurtmalar
- `GET /api/orders` - Buyurtmalar ro'yxati
- `POST /api/orders/{order_id}/comments` - Izoh qo'shish
- `GET /api/orders/{order_id}/comments` - Izohlarni ko'rish

### Bonus tizimi
- `GET /api/bonus-balance` - Bonus balansni ko'rish
- `GET /api/bonus-history` - Bonus tarixini ko'rish

### Admin
- `POST /api/admin/login` - Admin kirishi
- `GET /api/drivers-locations` - Barcha haydovchilar joylashuvi
- `GET /api/admin/all-comments` - Barcha izohlar
- `POST /api/admin/comments/{comment_id}/reply` - Izohga javob berish

### Telegram
- `POST /api/telegram/webhook` - Telegram bot webhook

## 🗄 Database

Loyiha MySQL database ishlatadi va quyidagi asosiy jadvallarni o'z ichiga oladi:

- `users` - Haydovchilar ma'lumotlari
- `orders` - Buyurtmalar
- `comments` - Izohlar tizimi
- `driver_locations` - Haydovchilar joylashuvi
- `bonus_transactions` - Bonus operatsiyalari

## 🔧 Sozlash

### Telegram Bot
1. BotFather orqali yangi bot yarating
2. Bot tokenini `.env` fayliga qo'shing:
```env
TELEGRAM_BOT_TOKEN=your_bot_token
```

### Queue sozlash (ixtiyoriy)
Agar background job'lar ishlatmoqchi bo'lsangiz:
```bash
php artisan queue:work
```

## 🚦 Xatoliklarni hal qilish

### Keng uchraydiganlar:
1. **Database connection error** - `.env` fayldagi database ma'lumotlarni tekshiring
2. **Token invalid** - Yangi token oling yoki header formatini tekshiring
3. **CORS error** - `config/cors.php` faylini sozlang

### Log'larni ko'rish:
```bash
php artisan pail
# yoki
tail -f storage/logs/laravel.log
```

## 🧪 Testing

```bash
php artisan test
```

## 📱 Misol So'rovlar

### Telefon raqamni tekshirish
```bash
curl -X POST http://your-domain.com/api/auth/check-phone \
  -H "Content-Type: application/json" \
  -d '{"phone": "+998901234567"}'
```

### Buyurtmalarni olish
```bash
curl -X GET http://your-domain.com/api/orders \
  -H "Authorization: Bearer your-token" \
  -H "Content-Type: application/json"
```

## 🏗 Deployment

### Production uchun:
1. `.env` faylida `APP_ENV=production` va `APP_DEBUG=false` qiling
2. Cache'ni optimizatsiya qiling:
```bash
php artisan config:cache
php artisan route:cache
php artisan view:cache
```

### Server talablari:
- PHP 8.3+
- MySQL 5.7+
- Nginx yoki Apache
- SSL sertifikati (HTTPS)
