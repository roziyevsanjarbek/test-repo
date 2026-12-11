-- =============================================================================
-- Client roli va platformadagi yuk bozorini serverdagi bazadan olib tashlash
-- 2026-11-17 · branch feature/cargo-logistics
--
-- Migratsiya fayllari o'chirildi yoki tahrirlandi, lekin allaqachon migratsiya
-- qilingan bazada jadvallar va ustunlar o'z-o'zidan o'chmaydi. Bu skript ularni
-- qo'lda tozalaydi. Yangi (bo'sh) bazaga kerak emas — `php artisan migrate`
-- to'g'ri sxemani o'zi yaratadi.
--
-- Ishga tushirishdan oldin:
--   1. Bazaning to'liq backup'ini oling (mysqldump).
--   2. Yangi kodni deploy qiling (eski kod o'chirilgan jadvallarga murojaat qiladi).
--   3. Skriptni bo'limma-bo'lim ishga tushiring; DDL (ALTER/DROP) MySQL'da
--      tranzaksiya ichida qaytarilmaydi.
--
-- Nima saqlanadi: bir martalik reyslar (cargo_trip_jobs, tashqi), ularning
-- arizalari, shu reyslardan chiqqan cargo_assignments va ularning tracking
-- tarixi (cargo_status_logs).
-- =============================================================================


-- -----------------------------------------------------------------------------
-- 1. Client'ga tegishli polymorphic qatorlar
-- -----------------------------------------------------------------------------

DELETE FROM personal_access_tokens
 WHERE tokenable_type IN ('client', 'App\\Domain\\Client\\Models\\Client');

DELETE FROM attachments          WHERE attachable_type  = 'client';
DELETE FROM message_reads        WHERE reader_type      = 'client';
DELETE FROM messages             WHERE sender_type      = 'client';
DELETE FROM conversation_participants WHERE participant_type = 'client';
DELETE FROM notifications        WHERE recipient_type   = 'client';
DELETE FROM click_transactions   WHERE payable_type     = 'client';
DELETE FROM wallets              WHERE walletable_type  = 'client';   -- wallet_transactions: CASCADE
DELETE FROM truck_listings       WHERE seller_type      = 'client';   -- texnik bo'limlar, media, hujjatlar: CASCADE
DELETE FROM model_has_roles      WHERE model_type       = 'client';
DELETE FROM model_has_permissions WHERE model_type      = 'client';

-- Client yuborgan transport so'rovlari va ularga qoldirilgan sharhlar
DELETE FROM reviews
 WHERE reviewable_type = 'transport_offer_request'
   AND reviewable_id IN (SELECT id FROM (SELECT id FROM transport_offer_requests WHERE requester_type = 'client') x);
DELETE FROM transport_offer_requests WHERE requester_type = 'client';

-- Client yozgan yoki client haqidagi sharhlar (review_reports: CASCADE)
DELETE FROM review_reports WHERE reporter_type = 'client';
DELETE FROM reviews WHERE reviewer_type = 'client' OR reviewee_type = 'client';

-- client.* ruxsatlari va `client` guard'idagi rollar
DELETE FROM role_has_permissions
 WHERE permission_id IN (SELECT id FROM (SELECT id FROM permissions WHERE name LIKE 'client.%' OR guard_name = 'client') x);
DELETE FROM model_has_permissions
 WHERE permission_id IN (SELECT id FROM (SELECT id FROM permissions WHERE name LIKE 'client.%' OR guard_name = 'client') x);
DELETE FROM permissions WHERE name LIKE 'client.%' OR guard_name = 'client';
DELETE FROM role_has_permissions
 WHERE role_id IN (SELECT id FROM (SELECT id FROM roles WHERE guard_name = 'client') x);
DELETE FROM model_has_roles
 WHERE role_id IN (SELECT id FROM (SELECT id FROM roles WHERE guard_name = 'client') x);
DELETE FROM roles WHERE guard_name = 'client';


-- -----------------------------------------------------------------------------
-- 2. Yuk bozoriga tegishli qatorlar
-- -----------------------------------------------------------------------------

-- Yukka yoki taklifga bog'langan bildirishnoma va sharhlar
DELETE FROM notifications WHERE notifiable_type IN ('cargo', 'cargo_offer');
DELETE FROM reviews       WHERE reviewable_type IN ('cargo', 'cargo_offer');

-- Platforma yukidan chiqqan reyslar (cargo_id bor) — ularga bog'langan
-- bildirishnoma va sharhlar, keyin reyslarning o'zi (cargo_status_logs: CASCADE)
DELETE FROM notifications
 WHERE notifiable_type = 'cargo_assignment'
   AND notifiable_id IN (SELECT id FROM (SELECT id FROM cargo_assignments WHERE cargo_id IS NOT NULL) x);
DELETE FROM reviews
 WHERE reviewable_type = 'cargo_assignment'
   AND reviewable_id IN (SELECT id FROM (SELECT id FROM cargo_assignments WHERE cargo_id IS NOT NULL) x);
DELETE FROM cargo_assignments WHERE cargo_id IS NOT NULL;

-- Reysga bog'lanmagan eski tracking yozuvlari
DROP TABLE IF EXISTS cargo_documents;              -- cargo_status_logs'ga FK bor, avval shu
DELETE FROM cargo_status_logs WHERE cargo_assignment_id IS NULL;

-- "Ichki" bir martalik ishlar (platforma yukiga bog'langan) — arizalari: CASCADE
DELETE FROM notifications
 WHERE notifiable_type = 'cargo_trip_job'
   AND notifiable_id IN (SELECT id FROM (SELECT id FROM cargo_trip_jobs WHERE cargo_id IS NOT NULL) x);
DELETE FROM cargo_trip_jobs WHERE cargo_id IS NOT NULL;

-- Saqlangan qidiruvlar: endi faqat transport_offer
DELETE FROM saved_searches WHERE search_type = 'cargo';


-- -----------------------------------------------------------------------------
-- 3. Qoladigan jadvallardan yuk ustunlarini olib tashlash
-- -----------------------------------------------------------------------------

ALTER TABLE cargo_assignments DROP CONSTRAINT cargo_assignments_has_a_subject;
ALTER TABLE cargo_assignments
    DROP FOREIGN KEY cargo_assignments_cargo_id_foreign,
    DROP FOREIGN KEY cargo_assignments_cargo_offer_id_foreign;
ALTER TABLE cargo_assignments
    DROP INDEX cargo_assignments_cargo_id_status_index,
    DROP COLUMN cargo_id,
    DROP COLUMN cargo_offer_id;
-- Endi har bir reys bir martalik ishdan chiqadi
ALTER TABLE cargo_assignments MODIFY cargo_trip_job_id BIGINT UNSIGNED NOT NULL;

ALTER TABLE cargo_status_logs DROP FOREIGN KEY cargo_status_logs_cargo_id_foreign;
ALTER TABLE cargo_status_logs
    DROP INDEX cargo_status_logs_cargo_id_created_at_index,
    DROP COLUMN cargo_id;

ALTER TABLE cargo_trip_jobs DROP FOREIGN KEY cargo_trip_jobs_cargo_id_foreign;
ALTER TABLE cargo_trip_jobs
    DROP INDEX cargo_trip_jobs_cargo_id_index,
    DROP COLUMN cargo_id;


-- -----------------------------------------------------------------------------
-- 4. Jadvallarni o'chirish (FK tartibida)
-- -----------------------------------------------------------------------------

DROP TABLE IF EXISTS cargo_payments;
DROP TABLE IF EXISTS cargo_required_documents;
DROP TABLE IF EXISTS cargo_applications;           -- eski LogiHub jadvali, cargos'ga FK bor
DROP TABLE IF EXISTS cargo_prices;
DROP TABLE IF EXISTS cargos;
DROP TABLE IF EXISTS clients;

-- Yuklarning manzillari bo'lgan, endi hech kim ishlatmaydigan lokatsiyalar
DELETE FROM locations
 WHERE id NOT IN (SELECT from_location_id FROM cargo_trip_jobs WHERE from_location_id IS NOT NULL)
   AND id NOT IN (SELECT to_location_id   FROM cargo_trip_jobs WHERE to_location_id   IS NOT NULL);


-- -----------------------------------------------------------------------------
-- 5. migrations jadvali: o'chirilgan migratsiya fayllari
-- -----------------------------------------------------------------------------

DELETE FROM migrations WHERE migration IN (
    '2026_07_31_111115_create_cargos_table',
    '2026_07_31_111116_create_cargo_required_documents_table',
    '2026_07_31_112653_create_cargo_documents_table',
    '2026_09_09_100003_create_cargo_prices_table',
    '2026_09_09_100004_create_cargo_payments_table',
    '2026_09_09_120000_create_clients_table',
    '2026_09_10_130001_finalize_cargo_offer_and_assignment_tables',
    '2026_09_15_120000_add_pricing_to_cargos_table',
    '2026_09_16_110004_add_privacy_policy_fields_to_clients_table',
    '2026_09_17_090003_add_driver_to_cargo_prices_table',
    '2026_09_17_160709_add_view_count_to_cargos_table',
    '2026_09_18_100001_add_driver_consent_to_cargo_prices_table',
    '2026_09_18_120001_close_assignments_left_open_on_cancelled_cargos',
    '2026_09_22_100001_add_payment_methods_and_note_to_cargos_table',
    '2026_09_25_100002_drop_required_at_status_from_cargo_required_documents_table'
);

-- Keyin: php artisan optimize:clear && php artisan migrate:status  (hech narsa "Pending" bo'lmasligi kerak,
-- notification_preferences jadvali uchun 2026_11_17_100000 dan tashqari)
