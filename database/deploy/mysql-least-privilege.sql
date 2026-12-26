-- Skrip hardening MySQL untuk deployment production Inspection Vision
-- Jalankan sebagai admin/root MySQL saat setup server production.
-- GANTI 'GANTI_DENGAN_PASSWORD_KUAT_MIN_24_KARAKTER' sebelum dijalankan.

-- 1. User runtime aplikasi (hak minimal: hanya CRUD, tanpa DROP/ALTER/CREATE)
CREATE USER IF NOT EXISTS 'inspection_app'@'127.0.0.1'
    IDENTIFIED BY 'GANTI_DENGAN_PASSWORD_KUAT_MIN_24_KARAKTER';

GRANT SELECT, INSERT, UPDATE, DELETE
    ON `inspection_vision`.*
    TO 'inspection_app'@'127.0.0.1';

-- 2. (Opsional) User khusus migrasi (dipakai hanya saat php artisan migrate)
-- CREATE USER IF NOT EXISTS 'inspection_migrator'@'127.0.0.1'
--     IDENTIFIED BY 'GANTI_DENGAN_PASSWORD_MIGRATOR_KUAT';
-- GRANT ALL PRIVILEGES ON `inspection_vision`.* TO 'inspection_migrator'@'127.0.0.1';

FLUSH PRIVILEGES;

-- Catatan konfigurasi my.cnf / my.ini di server production:
-- [mysqld]
-- bind-address = 127.0.0.1
-- local_infile = 0
