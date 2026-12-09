# LI-ASIM — Simulator Administrasi, Persetujuan, dan Audit Lawful Interception Berbasis Web

> **SIMULATOR PEMBELAJARAN – Data sintetis. Bukan pengganti prosedur hukum yang sebenarnya.**

Proyek Final Mata Kuliah **Rekayasa Perangkat Lunak 2026**, Program Studi Sistem Informasi, Universitas Hasanuddin.

**Kelompok 1:**
1. Syarief Rahmatullah (`H071251067`) — [@syariefrahmatullah](https://github.com/syariefrahmatullah)
2. Aqila (`H071251039`) — [@akiljhe](https://github.com/akiljhe)
3. Aditiya Izza Fahreza (`H071251069`) — [@Rza05](https://github.com/Rza05)
4. Ahmad Aidil Mansur (`H071251091`) — [@mansuraidil9-cpu](https://github.com/mansuraidil9-cpu)

---

## 1. Deskripsi & Batasan Wajib

**LI-ASIM** adalah aplikasi web simulator prosedur administrasi, pemeriksaan kelengkapan dokumen, persetujuan berjenjang (Level 1 & Level 2), pengendalian hak akses berbasis peran (RBAC + MFA), riwayat perubahan data, dan audit trail *append-only* dengan hash berantai SHA-256.

- **Hanya Simulator Administrasi:** Tidak ada fitur intersepsi, penyadapan, perekaman, atau integrasi ke jaringan operator/perangkat komunikasi nyata.
- **Data Sintetis 100%:** Seluruh identitas, nomor perkara, instansi, sasaran, dan berkas bersifat fiktif.
- **Bukan Penafsiran Hukum:** Rujukan pasal peraturan pada dokumen teknis diberi catatan *"perlu diverifikasi sebelum penulisan final"*.

## 2. Arsitektur & Tech Stack

- **Frontend:** React.js (Vite), React Router, Axios, Tailwind CSS, Recharts, Jest + React Testing Library.
- **Backend:** Laravel 13 REST API (`/api/v1`), Laravel Sanctum, `pragmarx/google2fa` (TOTP MFA), `bacon/bacon-qr-code`, `barryvdh/laravel-dompdf`.
- **Database:** PostgreSQL 14+ (diuji pada PostgreSQL 16 & 18) dengan 9 tabel domain persis sesuai Dokumen Desain, enum `status_permohonan`, sequence `LI-AAAA-NNNN`, constraint `CHECK`, serta trigger `BEFORE UPDATE/DELETE/TRUNCATE`.
- **Service Layer:** `AuthService`, `WorkflowService`, `AuditService`, `RiwayatPerubahanService`.

## 3. Prasyarat

- PHP 8.3+ (dengan ekstensi `pdo_pgsql`, `pgsql`, `mbstring`, `openssl`, `xml`, `zip`, `gd`) & Composer
- Node.js 20+ & npm
- PostgreSQL 14+ (atau Docker + Docker Compose)

## 4. Instalasi & Menjalankan Aplikasi

### Opsi A — Lokal (Direkomendasikan)

1. **Buat basis data PostgreSQL:**
   ```bash
   createdb liasim
   createdb liasim_test
   ```
2. **Setup Backend (Laravel):**
   ```bash
   cd backend
   cp .env.example .env
   # Sesuaikan DB_CONNECTION=pgsql, DB_DATABASE=liasim, DB_USERNAME, DB_PASSWORD
   composer install
   php artisan key:generate
   php artisan migrate:fresh --seed
   php artisan serve --host=127.0.0.1 --port=8000
   ```
3. **Jalankan Scheduler Kedaluwarsa 7 Hari (FR-04.5):**
   ```bash
   # Eksekusi manual sekali:
   php artisan liasim:kedaluwarsakan
   # Atau jalankan worker scheduler terjadwal (setiap jam):
   php artisan schedule:work
   ```
4. **Setup Frontend (React + Vite):**
   ```bash
   cd frontend
   npm install
   npm run dev
   ```
   Buka `http://localhost:5173`.

### Opsi B — Docker Compose

```bash
docker compose up --build
```
Backend tersedia di `http://localhost:8000/api/v1` dan Frontend di `http://localhost:5173`.

## 5. Akun Demo Sintetis (Khusus Demonstrasi)

Seluruh akun demo menggunakan kata sandi **`Password123!`** dan telah mengaktifkan MFA TOTP (secret demo: `JBSWY3DPEHPK3PXPJBSWY3DPEHPK3PXP`) serta kode cadangan demo **`DEMO-1001`**, **`DEMO-1002`**, **`DEMO-1003`**, **`DEMO-1004`** (masing-masing sekali pakai).

| Nama Pengguna | Peran RBAC | Kewenangan Utama (Use Case) |
|---|---|---|
| `admin` | `ADMIN` | Kelola pengguna & peran (UC-02), dashboard & laporan (UC-12). **Tidak bisa menyetujui.** |
| `pemohon1`, `pemohon2` | `PEMOHON` | Buat/ubah permohonan (UC-03), unggah dokumen (UC-04), ajukan (UC-05), lacak status (UC-09). |
| `pemeriksa1`, `pemeriksa2` | `PEMERIKSA` | Periksa kelengkapan checklist (UC-06), lacak status (UC-09), riwayat perubahan (UC-11). |
| `penyetuju_l1_a`, `penyetuju_l1_b` | `PENYETUJU_L1` | Setujui/tolak Level 1 (UC-07), lacak status (UC-09), riwayat perubahan (UC-11). |
| `penyetuju_l2_a`, `penyetuju_l2_b` | `PENYETUJU_L2` | Setujui/tolak Level 2 (UC-08), lacak status (UC-09), riwayat perubahan (UC-11), laporan (UC-12). |
| `auditor1` | `AUDITOR` | Hanya baca: Audit Trail & Verifikasi Integritas Hash (UC-10), riwayat perubahan (UC-11), laporan (UC-12). |

## 6. Menjalankan Pengujian Otomatis

- **Backend (PHPUnit pada PostgreSQL `liasim_test`):**
  ```bash
  cd backend && php artisan test --testdox
  ```
- **Frontend (Jest + React Testing Library):**
  ```bash
  cd frontend && npm test -- --watchAll=false
  ```

## 7. Struktur Repositori

```text
.
├── backend/              # Laravel 13 REST API (/api/v1), migrations, seeders, services, PHPUnit tests
├── frontend/             # React.js (Vite), Tailwind CSS, Recharts, Jest RTL tests
├── docs/
│   ├── diagrams/         # Berkas sumber diagram Mermaid (.mmd)
│   ├── openapi.yaml      # Spesifikasi REST API OpenAPI 3.0
│   ├── schema.sql        # Dump DDL PostgreSQL lengkap (9 tabel + trigger + indeks)
│   └── 01..06 *.docx     # Dokumen teknis proyek (SRS, SAD, UI/UX, Desain, Test Report, Laporan Akhir)
├── docker-compose.yml
├── .env.example
└── README.md
```

## 8. Panduan Kontribusi Git

Repositori menerapkan branching model `main` (rilis stabil), `develop` (integrasi), dan `feature/*` per modul dengan format **Conventional Commits** (`feat(...)`, `fix(...)`, `test(...)`, `docs(...)`, `chore(...)`).
