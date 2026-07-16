-- =========================================================
-- SKEMA DATABASE: Sistem Berita TNI AU
-- Alur: User A (buat berita) -> User B (koreksi) -> User C (koreksi/pejabat)
-- =========================================================

CREATE DATABASE IF NOT EXISTS db_berita_tniau CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE db_berita_tniau;

-- ---------------------------------------------------------
-- 1. TABEL USERS
-- role A = pembuat berita (author)
-- role B = korektor tahap 1
-- role C = korektor tahap 2 / pejabat (viewer + correction)
-- ---------------------------------------------------------
CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nama VARCHAR(100) NOT NULL,
    email VARCHAR(150) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,      -- simpan hasil password_hash()
    role ENUM('A','B','C') NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- ---------------------------------------------------------
-- 2. TABEL NEWS (berita)
-- status merepresentasikan posisi berita di dalam alur
-- ---------------------------------------------------------
CREATE TABLE news (
    id INT AUTO_INCREMENT PRIMARY KEY,
    judul VARCHAR(255) NOT NULL,
    slug VARCHAR(255) NOT NULL UNIQUE,
    konten TEXT NOT NULL,
    gambar VARCHAR(255) DEFAULT NULL,
    author_id INT NOT NULL,              -- user A pembuat berita
    status ENUM(
        'draft',            -- disimpan user A, belum diajukan
        'diajukan',         -- diajukan A, menunggu review B
        'revisi_b',         -- B minta perbaikan, kembali ke A
        'disetujui_b',      -- B oke, lanjut ke C
        'revisi_c',         -- C minta perbaikan, kembali ke A
        'disetujui_c',      -- C oke
        'dipublikasikan',   -- tayang di web
        'ditolak'           -- ditolak permanen (opsional)
    ) NOT NULL DEFAULT 'draft',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (author_id) REFERENCES users(id) ON DELETE CASCADE,
    FULLTEXT KEY idx_search (judul, konten)   -- untuk fitur search
);

-- ---------------------------------------------------------
-- 3. TABEL NEWS_REVIEWS
-- catatan setiap keputusan review dari user B / C
-- decision: oke, tidak_oke, proses (sesuai request)
-- ---------------------------------------------------------
CREATE TABLE news_reviews (
    id INT AUTO_INCREMENT PRIMARY KEY,
    news_id INT NOT NULL,
    reviewer_id INT NOT NULL,
    reviewer_role ENUM('B','C') NOT NULL,
    decision ENUM('oke','tidak_oke','proses') NOT NULL,
    catatan TEXT DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (news_id) REFERENCES news(id) ON DELETE CASCADE,
    FOREIGN KEY (reviewer_id) REFERENCES users(id) ON DELETE CASCADE
);

-- ---------------------------------------------------------
-- 4. TABEL COMMENTS
-- komentar bebas dari A, B, atau C pada sebuah berita
-- ---------------------------------------------------------
CREATE TABLE comments (
    id INT AUTO_INCREMENT PRIMARY KEY,
    news_id INT NOT NULL,
    user_id INT NOT NULL,
    isi_komentar TEXT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (news_id) REFERENCES news(id) ON DELETE CASCADE,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- ---------------------------------------------------------
-- 5. TABEL CORRECTIONS
-- koreksi kata/kalimat spesifik yang dilakukan B atau C
-- ---------------------------------------------------------
CREATE TABLE corrections (
    id INT AUTO_INCREMENT PRIMARY KEY,
    news_id INT NOT NULL,
    user_id INT NOT NULL,
    teks_asli TEXT NOT NULL,
    teks_koreksi TEXT NOT NULL,
    catatan VARCHAR(255) DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (news_id) REFERENCES news(id) ON DELETE CASCADE,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- ---------------------------------------------------------
-- 6. TABEL NOTIFICATIONS
-- notifikasi ke user (mis. A diberitahu perlu revisi,
-- B/C diberitahu ada berita baru untuk direview)
-- ---------------------------------------------------------
CREATE TABLE notifications (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,                -- penerima notifikasi
    news_id INT NOT NULL,
    tipe ENUM('review_masuk','perlu_revisi','disetujui','dipublikasikan','komentar_baru','koreksi_baru') NOT NULL,
    pesan VARCHAR(255) NOT NULL,
    dibaca TINYINT(1) NOT NULL DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (news_id) REFERENCES news(id) ON DELETE CASCADE
);

-- ---------------------------------------------------------
-- INDEX tambahan untuk performa
-- ---------------------------------------------------------
CREATE INDEX idx_news_status ON news(status);
CREATE INDEX idx_news_author ON news(author_id);
CREATE INDEX idx_notif_user_dibaca ON notifications(user_id, dibaca);
