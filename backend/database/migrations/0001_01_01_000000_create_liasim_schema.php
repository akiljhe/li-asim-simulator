<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::unprepared(<<<'SQL'
-- Bersihkan tipe/sequence sisa jika migrate:fresh dijalankan
DROP TYPE IF EXISTS status_permohonan CASCADE;
DROP SEQUENCE IF EXISTS permohonan_nomor_seq CASCADE;

-- Enum status permohonan (9 nilai sesuai dokumen desain)
CREATE TYPE status_permohonan AS ENUM (
    'DRAFT',
    'DIAJUKAN',
    'PEMERIKSAAN_DOKUMEN',
    'DIKEMBALIKAN',
    'MENUNGGU_L1',
    'MENUNGGU_L2',
    'DISETUJUI',
    'DITOLAK',
    'KEDALUWARSA'
);

-- Sequence nomor otomatis LI-AAAA-NNNN (FR-02.2)
CREATE SEQUENCE permohonan_nomor_seq START WITH 1 INCREMENT BY 1;

-- 1. Tabel roles
CREATE TABLE roles (
    id BIGSERIAL PRIMARY KEY,
    nama_peran VARCHAR(30) NOT NULL UNIQUE,
    deskripsi TEXT
);

-- 2. Tabel users
-- Catatan penyimpangan desain: totp_secret menggunakan TEXT (bukan VARCHAR(64))
-- agar dapat menampung ciphertext Laravel encrypted cast secara aman.
-- Ditambahkan totp_enabled dan mfa_backup_codes untuk alur setup MFA & kode cadangan.
CREATE TABLE users (
    id BIGSERIAL PRIMARY KEY,
    nama_pengguna VARCHAR(50) NOT NULL UNIQUE,
    nama_lengkap VARCHAR(100) NOT NULL,
    email VARCHAR(100) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    role_id BIGINT NOT NULL REFERENCES roles(id) ON UPDATE RESTRICT ON DELETE RESTRICT,
    totp_secret TEXT,
    totp_enabled BOOLEAN NOT NULL DEFAULT FALSE,
    mfa_backup_codes TEXT,
    status_aktif BOOLEAN NOT NULL DEFAULT TRUE,
    percobaan_gagal SMALLINT NOT NULL DEFAULT 0,
    terkunci_hingga TIMESTAMPTZ,
    dibuat_pada TIMESTAMPTZ NOT NULL DEFAULT NOW()
);

-- 3. Tabel permohonan
CREATE TABLE permohonan (
    id BIGSERIAL PRIMARY KEY,
    nomor VARCHAR(20) NOT NULL UNIQUE DEFAULT (
        'LI-' || EXTRACT(YEAR FROM CURRENT_TIMESTAMP)::TEXT || '-' || LPAD(nextval('permohonan_nomor_seq')::TEXT, 4, '0')
    ),
    pemohon_id BIGINT NOT NULL REFERENCES users(id) ON UPDATE RESTRICT ON DELETE RESTRICT,
    instansi VARCHAR(100) NOT NULL,
    jenis_perkara VARCHAR(60) NOT NULL,
    nomor_perkara VARCHAR(40) NOT NULL,
    pengenal_sasaran VARCHAR(60) NOT NULL,
    alasan TEXT NOT NULL,
    tgl_mulai DATE NOT NULL,
    tgl_selesai DATE NOT NULL,
    urgensi VARCHAR(10) NOT NULL CHECK (urgensi IN ('RENDAH', 'SEDANG', 'TINGGI')),
    status status_permohonan NOT NULL DEFAULT 'DRAFT',
    dirujuk_dari_id BIGINT REFERENCES permohonan(id) ON UPDATE RESTRICT ON DELETE RESTRICT,
    dibuat_pada TIMESTAMPTZ NOT NULL DEFAULT NOW(),
    diubah_pada TIMESTAMPTZ NOT NULL DEFAULT NOW(),
    CONSTRAINT chk_permohonan_tanggal CHECK (tgl_selesai >= tgl_mulai)
);

-- 4. Tabel dokumen
CREATE TABLE dokumen (
    id BIGSERIAL PRIMARY KEY,
    permohonan_id BIGINT NOT NULL REFERENCES permohonan(id) ON UPDATE RESTRICT ON DELETE RESTRICT,
    nama_berkas VARCHAR(150) NOT NULL,
    tipe VARCHAR(10) NOT NULL CHECK (tipe IN ('pdf', 'jpg', 'png')),
    ukuran INTEGER NOT NULL CHECK (ukuran > 0 AND ukuran <= 5242880),
    path VARCHAR(255) NOT NULL,
    diunggah_oleh BIGINT NOT NULL REFERENCES users(id) ON UPDATE RESTRICT ON DELETE RESTRICT,
    diunggah_pada TIMESTAMPTZ NOT NULL DEFAULT NOW()
);

-- 5. Tabel checklist_item
CREATE TABLE checklist_item (
    id BIGSERIAL PRIMARY KEY,
    permohonan_id BIGINT NOT NULL REFERENCES permohonan(id) ON UPDATE RESTRICT ON DELETE RESTRICT,
    nama_item VARCHAR(100) NOT NULL,
    lengkap BOOLEAN,
    catatan TEXT,
    diperiksa_oleh BIGINT REFERENCES users(id) ON UPDATE RESTRICT ON DELETE RESTRICT,
    diperiksa_pada TIMESTAMPTZ
);

-- 6. Tabel persetujuan
CREATE TABLE persetujuan (
    id BIGSERIAL PRIMARY KEY,
    permohonan_id BIGINT NOT NULL REFERENCES permohonan(id) ON UPDATE RESTRICT ON DELETE RESTRICT,
    level SMALLINT NOT NULL CHECK (level IN (1, 2)),
    penyetuju_id BIGINT NOT NULL REFERENCES users(id) ON UPDATE RESTRICT ON DELETE RESTRICT,
    keputusan VARCHAR(10) NOT NULL CHECK (keputusan IN ('SETUJU', 'TOLAK')),
    alasan TEXT NOT NULL CHECK (length(trim(alasan)) > 0),
    waktu TIMESTAMPTZ NOT NULL DEFAULT NOW(),
    CONSTRAINT uq_persetujuan_permohonan_level UNIQUE (permohonan_id, level)
);

-- 7. Tabel riwayat_status
CREATE TABLE riwayat_status (
    id BIGSERIAL PRIMARY KEY,
    permohonan_id BIGINT NOT NULL REFERENCES permohonan(id) ON UPDATE RESTRICT ON DELETE RESTRICT,
    status_lama status_permohonan,
    status_baru status_permohonan NOT NULL,
    pelaku_id BIGINT REFERENCES users(id) ON UPDATE RESTRICT ON DELETE RESTRICT,
    alasan TEXT,
    waktu TIMESTAMPTZ NOT NULL DEFAULT NOW()
);

-- 8. Tabel riwayat_perubahan
CREATE TABLE riwayat_perubahan (
    id BIGSERIAL PRIMARY KEY,
    tabel VARCHAR(50) NOT NULL,
    record_id BIGINT NOT NULL,
    kolom VARCHAR(50) NOT NULL,
    nilai_lama TEXT,
    nilai_baru TEXT,
    pelaku_id BIGINT REFERENCES users(id) ON UPDATE RESTRICT ON DELETE RESTRICT,
    waktu TIMESTAMPTZ NOT NULL DEFAULT NOW()
);

-- 9. Tabel audit_log
CREATE TABLE audit_log (
    id BIGSERIAL PRIMARY KEY,
    user_id BIGINT REFERENCES users(id) ON UPDATE RESTRICT ON DELETE RESTRICT,
    peran VARCHAR(30),
    aksi VARCHAR(40) NOT NULL,
    objek VARCHAR(50),
    objek_id BIGINT,
    hasil VARCHAR(10) NOT NULL CHECK (hasil IN ('BERHASIL', 'GAGAL')),
    ip VARCHAR(45),
    waktu TIMESTAMPTZ NOT NULL DEFAULT NOW(),
    hash_sebelumnya CHAR(64) NOT NULL,
    hash CHAR(64) NOT NULL
);

-- Indeks untuk kinerja kueri (< 3 detik)
CREATE INDEX idx_users_role_id ON users (role_id);
CREATE INDEX idx_permohonan_status ON permohonan (status);
CREATE INDEX idx_permohonan_pemohon_id ON permohonan (pemohon_id);
CREATE INDEX idx_permohonan_dibuat_pada ON permohonan (dibuat_pada DESC);
CREATE INDEX idx_permohonan_diubah_pada ON permohonan (diubah_pada);
CREATE INDEX idx_dokumen_permohonan_id ON dokumen (permohonan_id);
CREATE INDEX idx_checklist_permohonan_id ON checklist_item (permohonan_id);
CREATE INDEX idx_persetujuan_permohonan_id ON persetujuan (permohonan_id);
CREATE INDEX idx_persetujuan_penyetuju_id ON persetujuan (penyetuju_id);
CREATE INDEX idx_riwayat_status_permohonan_id ON riwayat_status (permohonan_id);
CREATE INDEX idx_riwayat_status_waktu ON riwayat_status (waktu DESC);
CREATE INDEX idx_riwayat_perubahan_tabel_record ON riwayat_perubahan (tabel, record_id);
CREATE INDEX idx_riwayat_perubahan_waktu ON riwayat_perubahan (waktu DESC);
CREATE INDEX idx_audit_log_user_id ON audit_log (user_id);
CREATE INDEX idx_audit_log_aksi ON audit_log (aksi);
CREATE INDEX idx_audit_log_hasil ON audit_log (hasil);
CREATE INDEX idx_audit_log_waktu ON audit_log (waktu DESC);

-- Fungsi trigger integritas (Subbab 5.3 Dokumen Desain)
CREATE OR REPLACE FUNCTION fn_tolak_ubah_hapus_audit()
RETURNS TRIGGER AS $$
BEGIN
    RAISE EXCEPTION 'Operasi % pada tabel % ditolak: tabel bersifat append-only (FR-06.3)', TG_OP, TG_TABLE_NAME;
END;
$$ LANGUAGE plpgsql;

CREATE OR REPLACE FUNCTION fn_tolak_ubah_hapus_append_only()
RETURNS TRIGGER AS $$
BEGIN
    RAISE EXCEPTION 'Operasi % pada tabel % ditolak: tabel bersifat append-only', TG_OP, TG_TABLE_NAME;
END;
$$ LANGUAGE plpgsql;

CREATE OR REPLACE FUNCTION fn_tolak_hapus_permohonan()
RETURNS TRIGGER AS $$
BEGIN
    RAISE EXCEPTION 'Operasi DELETE pada tabel permohonan ditolak: data permohonan tidak dapat dihapus (BR-03)';
END;
$$ LANGUAGE plpgsql;

-- Trigger audit_log: tolak UPDATE, DELETE, TRUNCATE (FR-06.3)
CREATE TRIGGER trg_audit_log_no_update_delete
    BEFORE UPDATE OR DELETE ON audit_log
    FOR EACH ROW EXECUTE FUNCTION fn_tolak_ubah_hapus_audit();

CREATE TRIGGER trg_audit_log_no_truncate
    BEFORE TRUNCATE ON audit_log
    FOR EACH STATEMENT EXECUTE FUNCTION fn_tolak_ubah_hapus_audit();

-- Trigger append-only untuk riwayat_status, riwayat_perubahan, persetujuan
CREATE TRIGGER trg_riwayat_status_append_only
    BEFORE UPDATE OR DELETE ON riwayat_status
    FOR EACH ROW EXECUTE FUNCTION fn_tolak_ubah_hapus_append_only();

CREATE TRIGGER trg_riwayat_perubahan_append_only
    BEFORE UPDATE OR DELETE ON riwayat_perubahan
    FOR EACH ROW EXECUTE FUNCTION fn_tolak_ubah_hapus_append_only();

CREATE TRIGGER trg_persetujuan_append_only
    BEFORE UPDATE OR DELETE ON persetujuan
    FOR EACH ROW EXECUTE FUNCTION fn_tolak_ubah_hapus_append_only();

-- Trigger permohonan: tolak DELETE (BR-03)
CREATE TRIGGER trg_permohonan_no_delete
    BEFORE DELETE ON permohonan
    FOR EACH ROW EXECUTE FUNCTION fn_tolak_hapus_permohonan();
SQL);
    }

    public function down(): void
    {
        DB::unprepared(<<<'SQL'
DROP TABLE IF EXISTS audit_log CASCADE;
DROP TABLE IF EXISTS riwayat_perubahan CASCADE;
DROP TABLE IF EXISTS riwayat_status CASCADE;
DROP TABLE IF EXISTS persetujuan CASCADE;
DROP TABLE IF EXISTS checklist_item CASCADE;
DROP TABLE IF EXISTS dokumen CASCADE;
DROP TABLE IF EXISTS permohonan CASCADE;
DROP TABLE IF EXISTS users CASCADE;
DROP TABLE IF EXISTS roles CASCADE;
DROP FUNCTION IF EXISTS fn_tolak_ubah_hapus_audit() CASCADE;
DROP FUNCTION IF EXISTS fn_tolak_ubah_hapus_append_only() CASCADE;
DROP FUNCTION IF EXISTS fn_tolak_hapus_permohonan() CASCADE;
DROP SEQUENCE IF EXISTS permohonan_nomor_seq CASCADE;
DROP TYPE IF EXISTS status_permohonan CASCADE;
SQL);
    }
};
