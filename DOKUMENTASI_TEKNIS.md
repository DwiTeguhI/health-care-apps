# Dokumentasi Teknis: CareFlow Clinic & Homecare Management System (O2O)

Dokumen ini berisi spesifikasi teknis lengkap hasil analisis repositori **CareFlow Clinic & Homecare Management System** — aplikasi manajemen klinik terintegrasi untuk kunjungan langsung di klinik (*In-Clinic*) dan layanan kunjungan medis ke rumah (*Online-to-Offline / O2O Homecare*).

---

## 1. Ringkasan Arsitektur & Teknologi (*Tech Stack*)

Aplikasi dibangun dengan arsitektur **Full-Stack Reactive Monolith** berbasis ekosistem Laravel modern menggunakan pendekatan Single-File Livewire Components (**Livewire Volt**).

### 1.1 Komponen Teknologi Utama
| Kategori | Teknologi / Library | Versi | Peran dalam Sistem |
| :--- | :--- | :--- | :--- |
| **Language** | PHP | `^8.2` | Bahasa pemrograman utama backend |
| **Backend Framework** | Laravel Framework | `^11.31` | Routing, ORM (Eloquent & Query Builder), Auth, Middleware, Gate |
| **Reactive UI / Frontend** | Livewire & Livewire Volt | `^3.6.4` & `^1.7.0` | Reaktivitas UI *real-time* berbasis komponen *Single-File* (PHP + Blade) tanpa reload halaman |
| **CSS Framework** | Tailwind CSS | `^3.1.0` | Desain antarmuka bergaya *SaaS* modern & responsif (*mobile-first* untuk input EMR) |
| **Asset Bundler** | Vite | `^6.0.11` | Kompilasi aset CSS dan JavaScript |
| **PDF Engine** | `barryvdh/laravel-dompdf` | `^3.1` | Pencetakan dokumen PDF untuk Resume Rekam Medis (EMR) dan Kwitansi/Invoice |
| **Icon Set** | `mallardduck/blade-lucide-icons` | `^1.26` | Komponen ikon SVG Lucide di dalam template Blade |
| **Auth Scaffolding** | Laravel Breeze (Volt) | `^2.4` | Fondasi autentikasi pengguna, sesi, dan manajemen kata sandi |
| **Database** | SQLite / PostgreSQL / MySQL | - | Penyimpanan relasional (default menggunakan `database/database.sqlite` pada environment lokal) |
| **Localization** | Carbon & App Config | `id` (`Asia/Jakarta`) | Format tanggal, waktu (WIB), dan nama hari berbahasa Indonesia |

---

## 2. Struktur Direktori Proyek

```text
health-care-application/
├── app/
│   ├── Http/
│   │   ├── Controllers/
│   │   │   ├── Auth/VerifyEmailController.php  # Verifikasi email pengguna
│   │   │   └── ExportController.php            # Generator PDF untuk EMR & Invoice
│   │   └── Middleware/
│   │       └── RoleMiddleware.php              # Middleware pembatasan akses berbasis role
│   ├── Livewire/
│   │   ├── Actions/Logout.php                  # Action invokable untuk terminasi sesi
│   │   └── Forms/
│   │       ├── LoginForm.php                   # Form Object autentikasi & Rate Limiting
│   │       └── ProfileForm.php                 # Form Object manajemen profil, kontak, alamat & password
│   ├── Models/                                 # 17 Model Eloquent untuk seluruh entitas klinik
│   ├── Providers/
│   │   ├── AppServiceProvider.php              # Konfigurasi locale ID, timezone Jakarta, dan Gate Otorisasi
│   │   └── VoltServiceProvider.php             # Registrasi direktori mount Livewire Volt
│   └── helpers.php                             # Fungsi helper global (Auto-loaded via Composer)
├── bootstrap/
│   └── app.php                                 # Konfigurasi routing & alias middleware ('role')
├── database/
│   ├── migrations/                             # Definisi skema 19 tabel aplikasi & sistem
│   └── seeders/DatabaseSeeder.php              # Data awal (Role, Departemen, Staf, Pasien, Obat, Jadwal)
├── resources/
│   └── views/
│       ├── components/                         # Reusable UI Blade components (sidebar, modal, toast, input, dll)
│       ├── exports/                            # Template HTML-to-PDF (emr.blade.php, invoice.blade.php)
│       ├── layouts/                            # Layout utama (app.blade.php, guest.blade.php)
│       ├── livewire/
│       │   ├── layout/                         # Header & navigasi aplikasi
│       │   ├── pages/                          # Komponen halaman utama Volt (11 halaman fitur + auth)
│       │   ├── placeholders/                   # Skeleton loader untuk lazy-loaded komponen profil
│       │   └── profile/                        # Sub-komponen manajemen profil pasien & staf
│       └── welcome.blade.php                   # Landing Page publik dinamis
└── routes/
    ├── auth.php                                # Rute autentikasi (Login, Register, Reset Password)
    └── web.php                                 # Rute utama portal (/pages/*) dan ekspor PDF
```

---

## 3. Skema Database & Relasi Entitas (ERD)

Sistem menggunakan basis data relasional yang terbagi ke dalam 6 domain: **Autentikasi & Pengguna**, **Kepegawaian & Jadwal**, **Data Pasien**, **Katalog Layanan & Inventaris Obat**, **Pemesanan & Keuangan**, serta **Rekam Medis (EMR) & CMS Landing Page**.

### 3.1 Diagram Relasi Entitas (Entity-Relationship Diagram)

```mermaid
erDiagram
    users ||--o| employees : "1:1 (userid)"
    users ||--o| patients : "1:1 (userid)"
    clinic_departments ||--o{ employees : "1:N (department)"
    employees ||--o| employee_docs : "1:1 (employee_id)"
    employees ||--o{ employee_schedules : "1:N (employee_id)"
    employee_schedules ||--o{ employee_sessions : "1:N (schedule_id)"
    
    patients ||--o{ patient_contacts : "1:N (patient_id)"
    patients ||--o{ patient_addresses : "1:N (patient_id)"
    
    clinic_medicines ||--o{ clinic_inventories : "1:N (medicine_id)"
    clinic_inventories ||--o{ clinic_stock_adjustments : "1:N (inventory_id)"
    
    patients ||--o{ appointments : "1:N (patient_id)"
    employees ||--o{ appointments : "1:N (employee_id)"
    services ||--o{ appointments : "1:N (service_id)"
    employee_sessions ||--o| appointments : "1:1 (session_id)"
    
    appointments ||--|| transactions : "1:1 (appointment_id)"
    transactions ||--o{ invoice_items : "1:N (transaction_id)"
    
    appointments ||--o| medical_records : "1:1 (appointment_id)"
    patients ||--o{ medical_records : "1:N (patient_id)"
    employees ||--o{ medical_records : "1:N (employee_id)"
```

### 3.2 Spesifikasi Rinci Tabel Database

#### A. Domain Autentikasi & Organisasi
1. **`users`** ([0001_01_01_000000_create_users_table.php](health-care-application/database/migrations/0001_01_01_000000_create_users_table.php))
   - **Primary Key:** `id` (BigInt, Auto Increment)
   - **Kolom Utama:** `name`, `username` (Unique, Nullable), `email` (Unique), `password`, `role` (Default: `'patient'`, opsi: `superadmin`, `admin`, `doctor`, `nurse`, `patient`), `is_active` (Boolean), `email_verified_at`, `remember_token`, `timestamps`.
   - **Model:** [User.php](health-care-application/app/Models/User.php)

2. **`clinic_departments`** ([2026_07_06_211439_create_departments_table.php](health-care-application/database/migrations/2026_07_06_211439_create_departments_table.php))
   - **Primary Key:** `id`
   - **Kolom Utama:** `code` (Varchar 10, Unique — misal: `GEN`, `PED`, `DEN`), `name` (Varchar 80), `is_active` (Boolean), `timestamps`.
   - **Model:** [Department.php](health-care-application/app/Models/Department.php)

#### B. Domain Kepegawaian & Penjadwalan Kapasitas
3. **`employees`** ([2026_07_15_190000_create_clinic_tables.php](health-care-application/database/migrations/2026_07_15_190000_create_clinic_tables.php#L15-L26))
   - **Primary Key:** `id`
   - **Foreign Keys:**
     - `userid` $\rightarrow$ `users.id` (`ON DELETE SET NULL`)
     - `department` $\rightarrow$ `clinic_departments.id` (`ON DELETE SET NULL`)
   - **Kolom Utama:** `full_name` (Varchar 150, Indexed), `phone_number` (Varchar 16), `specialist` (BigInt, Nullable), `position` (`manager`, `supervisor`, `staff`), `timestamps`.
   - **Model:** [Employee.php](health-care-application/app/Models/Employee.php)

4. **`employee_docs`** ([2026_07_15_190000_create_clinic_tables.php](health-care-application/database/migrations/2026_07_15_190000_create_clinic_tables.php#L29-L39))
   - **Primary Key:** `id`
   - **Foreign Key:** `employee_id` $\rightarrow$ `employees.id` (`ON DELETE CASCADE`)
   - **Kolom Utama:** `sip_number` (Nomor Surat Izin Praktik, Varchar 30), `sip_doc`, `certificate_degree` (Gelar pendidikan/spesialisasi), `certificate_competition1..3`, `timestamps`.
   - **Model:** [EmployeeDoc.php](health-care-application/app/Models/EmployeeDoc.php)

5. **`employee_schedules`** ([2026_07_15_190000_create_clinic_tables.php](health-care-application/database/migrations/2026_07_15_190000_create_clinic_tables.php#L42-L54))
   - **Primary Key:** `id`
   - **Foreign Key:** `employee_id` $\rightarrow$ `employees.id` (`ON DELETE CASCADE`)
   - **Kolom Utama:** `type` (`clinic`, `homecare`, `hybrid`), `shift_date` (Date, Indexed), `start_time` (Time), `end_time` (Time), `max_session` (Integer, Default: 1), `per_session` (Durasi menit per sesi, Default: 60), `created_at`.
   - **Model:** [EmployeeSchedule.php](health-care-application/app/Models/EmployeeSchedule.php)

6. **`employee_sessions`** ([2026_07_15_190000_create_clinic_tables.php](health-care-application/database/migrations/2026_07_15_190000_create_clinic_tables.php#L57-L63))
   - **Primary Key:** `id`
   - **Foreign Key:** `schedule_id` $\rightarrow$ `employee_schedules.id` (`ON DELETE CASCADE`)
   - **Kolom Utama:** `start_time` (Time), `note` (Text), `created_at`.
   - **Model:** [EmployeeSession.php](health-care-application/app/Models/EmployeeSession.php)

#### C. Domain Pasien
7. **`patients`** ([2026_07_15_190000_create_clinic_tables.php](health-care-application/database/migrations/2026_07_15_190000_create_clinic_tables.php#L66-L81))
   - **Primary Key:** `id`
   - **Foreign Key:** `userid` $\rightarrow$ `users.id` (`ON DELETE SET NULL` — bernilai `NULL` jika pasien didaftarkan manual secara offline dan belum klaim akun)
   - **Kolom Utama:** `medical_number` (Varchar 50, Unique, format `MRYYYYMMDDXXXXX`), `full_name` (Varchar 150), `identity_number` (NIK 16 digit, Unique), `alias` (`tuan`, `nyonya`, `nona`), `birthdate` (Date), `religion`, `marital`, `education_level`, `gender` (`man`, `woman`), `phone_number`, `email`, `timestamps`.
   - **Model:** [Patient.php](health-care-application/app/Models/Patient.php)

8. **`patient_contacts`** ([2026_07_15_190000_create_clinic_tables.php](health-care-application/database/migrations/2026_07_15_190000_create_clinic_tables.php#L84-L92))
   - **Primary Key:** `id`
   - **Foreign Key:** `patient_id` $\rightarrow$ `patients.id` (`ON DELETE CASCADE`)
   - **Kolom Utama:** `name` (Nama kontak darurat), `status` (Hubungan keluarga), `phone`, `is_primary` (Boolean), `timestamps`.
   - **Model:** [PatientContact.php](health-care-application/app/Models/PatientContact.php)

9. **`patient_addresses`** ([2026_07_15_190000_create_clinic_tables.php](health-care-application/database/migrations/2026_07_15_190000_create_clinic_tables.php#L95-L102))
   - **Primary Key:** `id`
   - **Foreign Key:** `patient_id` $\rightarrow$ `patients.id` (`ON DELETE CASCADE`)
   - **Kolom Utama:** `type` (`ktp`, `lain`), `detail` (Alamat lengkap untuk pengiriman staf homecare), `is_primary` (Boolean), `timestamps`.
   - **Model:** [PatientAddress.php](health-care-application/app/Models/PatientAddress.php)

#### D. Domain Farmasi, Inventaris & Katalog Layanan
10. **`clinic_medicines`** ([2026_07_15_190000_create_clinic_tables.php](health-care-application/database/migrations/2026_07_15_190000_create_clinic_tables.php#L105-L121))
    - **Primary Key:** `id`
    - **Kolom Utama:** `name`, `generic_name`, `brand_name`, `type_dosage` (`tablet`, `capsule`, `syrup`, `inhaler`, `etc`), `strength_dosage`, `unit`, `description`, `side_effects`, `contraindications`, `note`, `use_prescription` (Boolean), `timestamps`.
    - **Model:** [ClinicMedicine.php](health-care-application/app/Models/ClinicMedicine.php)

11. **`clinic_inventories`** ([2026_07_15_190000_create_clinic_tables.php](health-care-application/database/migrations/2026_07_15_190000_create_clinic_tables.php#L124-L138))
    - **Primary Key:** `id`
    - **Foreign Key:** `medicine_id` $\rightarrow$ `clinic_medicines.id` (`ON DELETE SET NULL`)
    - **Kolom Utama:** `batch_number` (Varchar 10, Indexed), `expired` (Date), `stock` (Integer), `min_stock` (Ambang batas peringatan stok rendah), `price_purchase` (Double), `price_sale` (Double), `date_create`, `date_purchase`, `timestamps`.
    - **Model:** [ClinicInventory.php](health-care-application/app/Models/ClinicInventory.php)

12. **`clinic_stock_adjustments`** ([2026_07_15_190000_create_clinic_tables.php](health-care-application/database/migrations/2026_07_15_190000_create_clinic_tables.php#L141-L149))
    - **Primary Key:** `id`
    - **Foreign Key:** `inventory_id` $\rightarrow$ `clinic_inventories.id` (`ON DELETE SET NULL`)
    - **Kolom Utama:** `type` (`stockin`, `stockout`), `count` (Jumlah penyesuaian), `note`, `created_by` (Nama user penanggung jawab), `created_at`.
    - **Model:** [ClinicStockAdjustment.php](health-care-application/app/Models/ClinicStockAdjustment.php)

13. **`services`** ([2026_07_15_190000_create_clinic_tables.php](health-care-application/database/migrations/2026_07_15_190000_create_clinic_tables.php#L163-L171))
    - **Primary Key:** `id`
    - **Kolom Utama:** `name` (Varchar 100), `base_price` (Decimal 12,2), `is_homecare_eligible` (Boolean), `homecare_travel_fee` (Decimal 12,2), `is_active` (Boolean), `timestamps`.
    - **Model:** [Service.php](health-care-application/app/Models/Service.php)

14. **`clinic_procedures`** ([2026_07_15_190000_create_clinic_tables.php](health-care-application/database/migrations/2026_07_15_190000_create_clinic_tables.php#L152-L160))
    - **Primary Key:** `id`
    - **Kolom Utama:** `procedures`, `detail`, `price`, `allow_homecare`, `homecare_fee`, `timestamps`.
    - **Model:** [ClinicProcedure.php](health-care-application/app/Models/ClinicProcedure.php)

#### E. Domain Pemesanan, Transaksi & Rekam Medis (EMR)
15. **`appointments`** ([2026_07_15_190000_create_clinic_tables.php](health-care-application/database/migrations/2026_07_15_190000_create_clinic_tables.php#L174-L186))
    - **Primary Key:** `id`
    - **Foreign Keys:**
      - `patient_id` $\rightarrow$ `patients.id` (`ON DELETE CASCADE`)
      - `employee_id` $\rightarrow$ `employees.id` (`ON DELETE RESTRICT`)
      - `service_id` $\rightarrow$ `services.id` (`ON DELETE RESTRICT`)
      - `session_id` $\rightarrow$ `employee_sessions.id` (`ON DELETE SET NULL`)
    - **Kolom Utama:** `type` (`in_clinic`, `homecare`), `appointment_date` (Date), `appointment_time` (Time), `status` (`pending`, `confirmed`, `completed`, `canceled`), `homecare_address` (Text, Nullable), `timestamps`.
    - **Model:** [Appointment.php](health-care-application/app/Models/Appointment.php)

16. **`transactions`** ([2026_07_15_190000_create_clinic_tables.php](health-care-application/database/migrations/2026_07_15_190000_create_clinic_tables.php#L189-L199))
    - **Primary Key:** `id`
    - **Foreign Key:** `appointment_id` $\rightarrow$ `appointments.id` (`ON DELETE CASCADE`)
    - **Kolom Utama:** `subtotal_amount` (Decimal 12,2), `travel_fee_amount` (Decimal 12,2), `total_amount` (Decimal 12,2), `payment_status` (`unpaid`, `paid`, `refunded`), `payment_method` (`Cash`, `Transfer`, `Debit Card`, `E-Wallet`), `paid_at` (Timestamp), `timestamps`.
    - **Model:** [Transaction.php](health-care-application/app/Models/Transaction.php)

17. **`invoice_items`** ([2026_07_15_190000_create_clinic_tables.php](health-care-application/database/migrations/2026_07_15_190000_create_clinic_tables.php#L202-L209))
    - **Primary Key:** `id`
    - **Foreign Key:** `transaction_id` $\rightarrow$ `transactions.id` (`ON DELETE CASCADE`)
    - **Kolom Utama:** `item_name` (Nama layanan, biaya transportasi homecare, atau obat resep), `quantity` (Int), `unit_price` (Decimal 12,2), `subtotal` (Decimal 12,2).
    - **Model:** [InvoiceItem.php](health-care-application/app/Models/InvoiceItem.php)

18. **`medical_records`** ([2026_07_15_190000_create_clinic_tables.php](health-care-application/database/migrations/2026_07_15_190000_create_clinic_tables.php#L212-L224))
    - **Primary Key:** `id`
    - **Foreign Keys:**
      - `appointment_id` (Unique) $\rightarrow$ `appointments.id` (`ON DELETE CASCADE`)
      - `patient_id` $\rightarrow$ `patients.id` (`ON DELETE CASCADE`)
      - `employee_id` $\rightarrow$ `employees.id` (`ON DELETE RESTRICT`)
    - **Kolom Utama:** `blood_pressure` (Varchar 20, format regex `TDS/TDD`), `heart_rate` (Int, bpm), `temperature` (Decimal 4,2, °C), `symptoms` (Text), `diagnoses` (Text), `doctor_notes` (Text — termasuk rincian resep obat yang ditambahkan), `timestamps`.
    - **Model:** [MedicalRecord.php](health-care-application/app/Models/MedicalRecord.php)

19. **`landing_settings`** ([2026_07_15_190000_create_clinic_tables.php](health-care-application/database/migrations/2026_07_15_190000_create_clinic_tables.php#L227-L237))
    - **Primary Key:** `id`
    - **Kolom Utama:** `hero_title`, `hero_subtitle`, `about_us_text`, `contact_phone`, `contact_email`, `clinic_address`, `is_active`, `updated_at`.
    - **Model:** [LandingSetting.php](health-care-application/app/Models/LandingSetting.php)

---

## 4. Sistem Keamanan, Autentikasi & Otorisasi (RBAC)

### 4.1 Hirarki Peran Pengguna (*Roles*)
Sistem memiliki 5 peran pengguna yang disimpan pada kolom `users.role`:
1. **`superadmin`**: Akses tertinggi ke seluruh modul, termasuk menambahkan akun berlevel `admin`, `doctor`, dan `nurse`.
2. **`admin`**: Mengelola operasional klinik harian (departemen, katalog layanan, inventaris obat, jadwal shift, registrasi pasien manual, konfirmasi booking, pembayaran, dan menambahkan staf `doctor`/`nurse`).
3. **`doctor`**: Melihat jadwal shift pribadi, melihat daftar pemeriksaan pasien, menginput & memperbarui EMR beserta resep obat, serta menerima pembayaran langsung di lokasi khusus untuk kunjungan bertipe **`homecare`**.
4. **`nurse`**: Memiliki kapabilitas operasional klinis yang setara dengan `doctor` dalam pencatatan tanda vital/EMR dan konfirmasi pembayaran lapangan (*homecare*).
5. **`patient`**: Mengelola profil pribadi, kontak darurat, alamat homecare, membuat pemesanan kunjungan (*In-Clinic* / *Homecare*), melihat rincian tagihan & mengunduh PDF Invoice (setelah lunas), serta melihat & mengunduh PDF Resume Medis (EMR) miliknya sendiri.

### 4.2 Definisi Laravel Gates
Di dalam [AppServiceProvider.php](file:///Users/deoveloper/Development/health-care-application/app/Providers/AppServiceProvider.php#L30-L53), terdapat 6 Gate utama:
- `manage-departments`: Diizinkan hanya untuk `['superadmin', 'admin']`.
- `manage-catalog`: Diizinkan hanya untuk `['superadmin', 'admin']` (Mengontrol akses tulis untuk Layanan, Inventaris Obat, Landing Page, dan Pasien Manual).
- `manage-schedules`: Diizinkan hanya untuk `['superadmin', 'admin']` (Mengontrol manajemen Jadwal Kerja, sesi, serta sejumlah aksi manajerial pemesanan).
- `manage-employees`: Diizinkan **hanya untuk `superadmin`** (Mengontrol akses penuh CRUD modul Karyawan).
- `view-employees`: Diizinkan untuk `['superadmin', 'admin']` (Memberikan akses *Read-Only* & pencarian modul Karyawan bagi `admin`).
- `view-inventory`: Diizinkan untuk `['superadmin', 'admin', 'doctor', 'nurse']` (Memberikan akses menu **Data Obat** dengan mode *Read-Only* & pencarian bagi `doctor` dan `nurse`).

### 4.3 Matriks Hak Akses Fitur Berdasarkan Peran

| Modul / Fitur | `superadmin` | `admin` | `doctor` / `nurse` | `patient` |
| :--- | :---: | :---: | :---: | :---: |
| **Dashboard Statistik Keuangan & Total** | ✅ | ✅ | ❌ (View Jadwal & Antrean) | ❌ (View Riwayat Pribadi) |
| **Kelola Departemen (CRUD)** | ✅ | ✅ | ❌ (Dihapus dari Menu & Diblokir) | ❌ (Dihapus dari Menu & Diblokir) |
| **Kelola Staf & Karyawan** | ✅ (CRUD Penuh) | 👁️ (Read-Only + Search) | ❌ | ❌ |
| **Registrasi Pasien Manual (CRUD)** | ✅ | ✅ | ❌ | ❌ |
| **Katalog Layanan Medis (CRUD)** | ✅ | ✅ | 👁️ (Read-Only) | 👁️ (Read-Only) |
| **Inventaris / Data Obat** | ✅ (CRUD + Adjust Stok) | ✅ (CRUD + Adjust Stok) | 👁️ (Menu Data Obat: Read-Only + Search) | ❌ |
| **Manajemen Jadwal Shift & Sesi** | ✅ | ✅ | 👁️ (Read-Only) | 👁️ (Read-Only) |
| **Membuat Booking Kunjungan** | ✅ (Semua Pasien) | ✅ (Semua Pasien) | ❌ (Diblokir 403) | ✅ (Diri Sendiri) |
| **Konfirmasi / Selesaikan / Batalkan Booking** | ✅ | ✅ | ❌ | ✅ (Hanya Batalkan) |
| **Konfirmasi Pembayaran Tagihan** | ✅ (Semua Tipe) | ✅ (Semua Tipe) | ⚠️ (Khusus `homecare`\*) | ❌ |
| **Input & Edit EMR + Resep Obat** | ✅ | ✅ | ✅ | ❌ |
| **Lihat & Cetak PDF EMR / Invoice** | ✅ (Semua Data) | ✅ (Semua Data) | ✅ (Semua Data) | ✅ (Hanya Milik Sendiri) |
| **Konfigurasi CMS Landing Page** | ✅ | ✅ | ❌ | ❌ |

> \* **Catatan Teknis pada `appointments-manager.blade.php`:** Method `openPaymentModal` dan `submitPayment` memanggil `Gate::authorize('manage-schedules')` terlebih dahulu sebelum mengecek kondisi `if (in_array($this->role, ['doctor', 'nurse']) && $appointment->type !== 'homecare')`. Karena Gate `manage-schedules` di `AppServiceProvider` saat ini hanya mengizinkan `['superadmin', 'admin']`, pemanggilan oleh `doctor`/`nurse` akan tertahan oleh Gate tersebut kecuali `doctor`/`nurse` ditambahkan ke Gate atau pengecekan Gate disesuaikan. Hal serupa berlaku pada action `editRecord` dan `update` di `emr-manager.blade.php`.

---

## 5. Daftar Rute & Komponen Aplikasi

### 5.1 Rute Publik & Autentikasi ([routes/web.php](health-care-application/routes/web.php) & [routes/auth.php](health-care-application/routes/auth.php))
| Method | URI | Nama Rute | Handler / Komponen Volt | Middleware |
| :--- | :--- | :--- | :--- | :--- |
| `GET` | `/` | - | View `welcome.blade.php` | `web` |
| `GET/POST` | `/login` | `login` | Volt `pages.auth.login` | `guest` |
| `GET/POST` | `/register` | `register` | Volt `pages.auth.register` | `guest` |
| `GET/POST` | `/forgot-password` | `password.request` | Volt `pages.auth.forgot-password` | `guest` |
| `GET/POST` | `/reset-password/{token}` | `password.reset` | Volt `pages.auth.reset-password` | `guest` |
| `GET` | `/verify-email` | `verification.notice` | Volt `pages.auth.verify-email` | `auth` |
| `GET` | `/verify-email/{id}/{hash}` | `verification.verify` | `VerifyEmailController` | `auth`, `signed`, `throttle:6,1` |
| `GET/POST` | `/confirm-password` | `password.confirm` | Volt `pages.auth.confirm-password` | `auth` |

### 5.2 Rute Portal Internal (`prefix: /pages`, `middleware: auth`)
| Method | URI | Nama Rute | File Komponen Volt / Controller | Fungsi Utama |
| :--- | :--- | :--- | :--- | :--- |
| `GET` | `/pages/dashboard` | `dashboard` | [dashboard.blade.php](health-care-application/resources/views/livewire/pages/dashboard.blade.php) | Dasbor multi-peran (Pasien, Staf Medis, Admin) |
| `GET` | `/pages/profile` | `profile` | [profile.blade.php](health-care-application/resources/views/livewire/pages/profile.blade.php) | Manajemen biodata, kontak darurat, alamat & password |
| `GET` | `/pages/departments` | `departments` | [department-manager.blade.php](health-care-application/resources/views/livewire/pages/department-manager.blade.php) | CRUD poli / departemen klinik |
| `GET` | `/pages/employees` | `employees` | [employee-manager.blade.php](health-care-application/resources/views/livewire/pages/employee-manager.blade.php) | CRUD akun & biodata staf, jabatan, serta dokumen SIP |
| `GET` | `/pages/patients` | `patients` | [patient-manager.blade.php](health-care-application/resources/views/livewire/pages/patient-manager.blade.php) | Registrasi pasien manual (offline) & pantau status klaim akun |
| `GET` | `/pages/services` | `services` | [services-manager.blade.php](health-care-application/resources/views/livewire/pages/services-manager.blade.php) | CRUD layanan medis, harga dasar & biaya jalan homecare |
| `GET` | `/pages/inventory` | `inventory` | [inventory-manager.blade.php](health-care-application/resources/views/livewire/pages/inventory-manager.blade.php) | Dual-tab CRUD Master Obat, Batch Stok, & Log Adjust Stok |
| `GET` | `/pages/schedules` | `schedules` | [schedules-manager.blade.php](health-care-application/resources/views/livewire/pages/schedules-manager.blade.php) | CRUD jadwal shift staf, anti-bentrok & auto-generator sesi |
| `GET` | `/pages/appointments` | `appointments` | [appointments-manager.blade.php](health-care-application/resources/views/livewire/pages/appointments-manager.blade.php) | Booking cerdas berbasis lokasi/jadwal, status & pembayaran |
| `GET` | `/pages/emr` | `emr` | [emr-manager.blade.php](health-care-application/resources/views/livewire/pages/emr-manager.blade.php) | Input tanda vital, diagnosa, resep obat terintegrasi stok & invoice |
| `GET` | `/pages/landing` | `landing` | [landing-manager.blade.php](file:///Users/deoveloper/Development/health-care-application/resources/views/livewire/pages/landing-manager.blade.php) | Pengaturan konten halaman depan publik |
| `GET` | `/pages/reports` | `reports` | [reports-manager.blade.php](file:///Users/deoveloper/Development/health-care-application/resources/views/livewire/pages/reports-manager.blade.php) | Pusat pelaporan klinik (Kunjungan, Transaksi, EMR, Obat) dengan filter tanggal & ekspor |
| `GET` | `/pages/export/emr/{record}` | `export.emr` | [ExportController@exportEMR](file:///Users/deoveloper/Development/health-care-application/app/Http/Controllers/ExportController.php#L17-L44) | Unduh PDF Resume Medis (EMR) satuan |
| `GET` | `/pages/export/invoice/{transaction}` | `export.invoice` | [ExportController@exportInvoice](file:///Users/deoveloper/Development/health-care-application/app/Http/Controllers/ExportController.php#L46-L73) | Unduh PDF Kwitansi / Invoice satuan |
| `GET` | `/pages/export/report/{type}` | `export.report` | [ExportController@exportReport](file:///Users/deoveloper/Development/health-care-application/app/Http/Controllers/ExportController.php#L75-L240) | Unduh Laporan Rekapitulasi (PDF Landscape / Excel `.xls`) berdasarkan filter |

---

## 6. Spesifikasi Teknis Modul & Logika Bisnis Inti

### 6.1 Generator Nomor Rekam Medis & Utilitas Global ([app/helpers.php](health-care-application/app/helpers.php))
File `app/helpers.php` dimuat otomatis oleh Composer (`autoload.files`) dan menyediakan fungsi-fungsi berikut:
- **`generateMedicalNumber(string $prefix = 'MR'): string`**
  Mengambil tanggal hari ini dalam format `Ymd` (misal: `MR20260715`), mencari nomor rekam medis terakhir dengan prefix tanggal yang sama di tabel `patients`, lalu menambahkan urutan 5 digit dengan *zero-padding* (contoh hasil: `MR2026071500001`).
- **`getAliases()` & `getGenderFromAlias(string $alias): string`**
  Memetakan gelar sapaan (`tuan` $\rightarrow$ `man`, `nyonya` / `nona` $\rightarrow$ `woman`) secara otomatis saat registrasi dan pembaruan profil pasien.
- **`generateAliasName(string $fullname): string`**
  Menghasilkan inisial 2 huruf kapital dari nama lengkap untuk ditampilkan sebagai avatar profil.
- **`calculateAge(?string $birthdate): ?int`**
  Menghitung usia pasien dalam satuan tahun menggunakan `Carbon::parse($birthdate)->age`.
- **`getIndonesianDayName(int $dayOfWeek): string`**
  Mengonversi indeks hari ISO (1–7) menjadi nama hari Bahasa Indonesia (`Senin` s/d `Minggu`).

### 6.2 Mekanisme Klaim Akun Pasien Offline-to-Online ([register.blade.php](health-care-application/resources/views/livewire/pages/auth/register.blade.php))
Fitur unggulan pada proses registrasi yang menghubungkan pencatatan pasien secara manual di klinik dengan portal mandiri pasien:
1. Admin dapat mendaftarkan pasien yang datang langsung ke klinik melalui halaman **Pasien Manual** ([patient-manager.blade.php](health-care-application/resources/views/livewire/pages/patient-manager.blade.php)). Rekaman `patients` dibuat dengan `userid = NULL` dan mendapatkan `medical_number`.
2. Saat pasien ingin membuat akun online di `/register`, pasien dapat memasukkan **Nomor Rekam Medis** lalu menekan tombol **"Cek Nomor Rekam Medis"** (`checkMedicalNumber()`).
3. Sistem memvalidasi bahwa nomor rekam medis tersebut ada dan `userid`-nya masih `NULL`.
4. Jika valid, seluruh formulir registrasi (Nama, NIK, Tanggal Lahir, Agama, Pendidikan, Status Kawin, No. Telepon, Email, dan Alamat) **terisi otomatis (*auto-fill*)**.
5. Saat tombol **Daftar** ditekan, sistem menggunakan transaksi database (`DB::beginTransaction()`) untuk membuat record baru di tabel `users`, lalu memperbarui kolom `patients.userid` yang sudah ada agar tertaut ke akun baru tersebut tanpa menduplikasi data rekam medis pasien.

### 6.3 Mesin Penjadwalan Anti-Bentrok & Auto-Generate Sesi ([schedules-manager.blade.php](health-care-application/resources/views/livewire/pages/schedules-manager.blade.php))
- **Validasi Anti-Overlap (`$checkOverlap`)**:
  Sebelum jadwal shift baru disimpan atau diperbarui, sistem memeriksa apakah staf medis (`employee_id`) pada tanggal tersebut (`shift_date`) sudah memiliki jadwal lain yang beririsan waktu:
  - `start_time` baru berada di antara rentang shift yang sudah ada, ATAU
  - `end_time` baru berada di antara rentang shift yang sudah ada, ATAU
  - Shift baru mencakup keseluruhan rentang waktu shift yang sudah ada (`start_time <= $start` dan `end_time >= $end`).
- **Pembuatan Sesi Otomatis (`auto_generate`)**:
  Jika opsi *auto-generate* dicentang saat membuat jadwal shift, sistem melakukan iterasi dari `start_time` hingga `end_time` dengan interval sebesar `per_session` (menit) sebanyak maksimal `max_session` kali untuk membuat slot antrean di tabel `employee_sessions`.

### 6.4 Algoritma Pencocokan Jadwal & Kalkulasi Biaya Booking ([appointments-manager.blade.php](health-care-application/resources/views/livewire/pages/appointments-manager.blade.php))
- **Verifikasi Kelayakan Homecare & Kalkulasi Biaya (`updateServiceOrType`)**:
  - Ketika layanan dipilih, `calc_subtotal` diisi dengan `service.base_price`.
  - Jika layanan memiliki `is_homecare_eligible == false`, sistem otomatis mengunci tipe kunjungan ke `in_clinic` dan `calc_travel_fee = 0`.
  - Jika tipe kunjungan adalah `homecare` dan layanan mendukungnya, `calc_travel_fee` diisi dengan `service.homecare_travel_fee`.
  - `calc_total = calc_subtotal + calc_travel_fee`.
- **Pencarian Staf Medis Berdasarkan Lokasi & Tanggal (`loadAvailableEmployees`)**:
  - Jika pasien memilih `in_clinic`, sistem memfilter staf yang memiliki jadwal pada tanggal tersebut dengan tipe `['clinic', 'hybrid']`.
  - Jika pasien memilih `homecare`, sistem memfilter staf yang memiliki jadwal pada tanggal tersebut dengan tipe `['homecare', 'hybrid']`.
- **Penyaringan Slot Sesi Tersedia (`loadAvailableSessions`)**:
  - Mengambil seluruh `employee_sessions` milik jadwal staf pada tanggal terkait.
  - Mengambil daftar `session_id` yang sudah dipesan di tabel `appointments` pada tanggal dan staf tersebut yang statusnya **bukan** `'canceled'`.
  - Mengeliminasi sesi yang sudah terpesan sehingga pengguna hanya melihat slot jam yang benar-benar kosong.
- **Penyimpanan Transaksional (`store`)**:
  Dalam satu blok `DB::transaction()`, sistem sekaligus membuat:
  1. Record `Appointment` dengan status `'pending'`.
  2. Record `Transaction` dengan status `'unpaid'`.
  3. Record `InvoiceItem` untuk layanan medis utama, ditambah record `InvoiceItem` kedua berupa `"Biaya Transportasi Homecare"` apabila tipe kunjungan adalah `homecare`.

### 6.5 Integrasi Rekam Medis (EMR), Pemotongan Stok Obat & Tagihan Otomatis ([emr-manager.blade.php](health-care-application/resources/views/livewire/pages/emr-manager.blade.php))
Saat staf medis menginput atau memperbarui EMR:
1. **Validasi Klinis Ketat**:
   - Tekanan darah (`c_blood_pressure`): Regex `/^\d{2,3}\/\d{2,3}$/` (contoh: `120/80`).
   - Detak jantung (`c_heart_rate`): Integer antara `30` hingga `200` bpm.
   - Suhu tubuh (`c_temperature`): Numerik desimal antara `34` hingga `43` °C.
   - Gejala (`c_symptoms`) & Diagnosa (`c_diagnoses`): Wajib diisi.
2. **Preskripsi Obat Terintegrasi (`addMedicineToNotes`)**:
   - Staf memilih obat dari master `clinic_medicines`, menentukan jumlah (`qty`), dan aturan pakai.
   - Sistem mengambil harga jual (`price_sale`) dari `clinic_inventories`, menambahkan item ke array `prescribed_medicines`, dan otomatis memformat baris teks resep ke dalam kolom `c_doctor_notes`.
3. **Eksekusi Atomik saat Simpan EMR (`store` / `update`)**:
   Di dalam `DB::transaction()`:
   - Menyimpan data ke tabel `medical_records`.
   - Mengubah status `appointments` menjadi `'completed'`.
   - Untuk setiap obat di `prescribed_medicines`:
     - Menambahkan baris baru ke `invoice_items` (`Obat: <Nama> <Dosis>`).
     - Mengurangi (`decrement`) stok fisik pada tabel `clinic_inventories` berdasarkan `medicine_id` sejumlah `qty`.
     - Menambahkan total harga obat ke `subtotal_amount` dan `total_amount` pada tabel `transactions`.

---

## 7. Panduan Instalasi, Konfigurasi & Data Awal (Seeder)

### 7.1 Langkah Instalasi & Menjalankan Aplikasi
1. **Instalasi Dependensi PHP & Node.js:**
   ```bash
   composer install
   npm install
   ```
2. **Konfigurasi Environment:**
   ```bash
   cp .env.example .env
   php artisan key:generate
   ```
3. **Migrasi & Seeding Database:**
   ```bash
   php artisan migrate:fresh --seed
   ```
4. **Menjalankan Server Development Terpadu:**
   ```bash
   composer run dev
   ```
   *(Menjalankan `php artisan serve`, `queue:listen`, `pail`, dan `npm run dev` secara konkuren).*

### 7.2 Akun Default Hasil `DatabaseSeeder`
Seluruh akun default menggunakan password: **`password123`**

| Peran (`role`) | Nama Pengguna | Username | Email Login | Keterangan Relasi |
| :--- | :--- | :--- | :--- | :--- |
| **`superadmin`** | Super Administrator | `superadmin` | `superadmin@clinic.com` | Terhubung ke `Employee` (Manager - Poli Umum) |
| **`admin`** | Administrator | `admin` | `admin@clinic.com` | Terhubung ke `Employee` (Manager - Poli Umum) |
| **`doctor`** | Dr. H. Budi Utomo, Sp.A | `drbudi` | `doctor@clinic.com` | Terhubung ke `Employee` (Staff - Poli Anak) + Dokumen SIP & Jadwal Shift Hybrid |
| **`nurse`** | Suster Amelia, A.Md.Kep | `nurseamelia` | `nurse@clinic.com` | Terhubung ke `Employee` (Staff - Poli Umum) + Dokumen SIPN |
| **`patient`** | Ahmad Subagjo | `ahmad` | `patient@clinic.com` | Terhubung ke `Patient` (`MR2026071500001`), Kontak Darurat & Alamat KTP |

---

## 8. Riwayat Perubahan & Perbaikan Teknis (Changelog)

### [2026-11-21 / Bagian 1: Perbaikan Bug & Error Teknikal (Critical Fixes)]
- **Ringkasan:** Memperbaiki 5 bug kritikal pada sistem meliputi *Server Error 500* saat submit/edit EMR, *Error 404 / Null EMR* ketika Admin memproses pembayaran sebelum pemeriksaan medis, sinkronisasi email login pasien pada tabel `users` saat diperbarui oleh Superadmin/Admin, perbaikan menyeluruh fungsi *Search Bar* yang *case-insensitive* pada PostgreSQL beserta registrasi `WithPagination`, serta *auto-generation/fallback* sesi jam praktek dokter pada dropdown booking.
- **File Terdampak:**
  - `app/Models/User.php`
  - `app/Http/Controllers/ExportController.php`
  - `resources/views/components/toast.blade.php`
  - `resources/views/exports/emr.blade.php`
  - `resources/views/exports/invoice.blade.php`
  - `resources/views/livewire/pages/emr-manager.blade.php`
  - `resources/views/livewire/pages/appointments-manager.blade.php`
  - `resources/views/livewire/pages/schedules-manager.blade.php`
  - `resources/views/livewire/pages/patient-manager.blade.php`
  - `resources/views/livewire/pages/employee-manager.blade.php`
  - `resources/views/livewire/pages/inventory-manager.blade.php`
  - `resources/views/livewire/pages/department-manager.blade.php`
  - `resources/views/livewire/pages/services-manager.blade.php`
- **Detail Perubahan:**
  1. **Perbaikan Server Error 500 EMR (`emr-manager.blade.php`):**
     - Menormalisasi nilai input kosong (`''`) pada `c_blood_pressure`, `c_heart_rate`, `c_temperature`, dan `c_doctor_notes` menjadi `null` sebelum validasi dan sebelum penyimpanan ke database. Hal ini mencegah `TypeError: number_format()` pada cast `decimal:2` di model `MedicalRecord` serta mencegah `SQLSTATE[22P02]: invalid input syntax for type integer: ""` pada PostgreSQL.
     - Menggunakan `MedicalRecord::updateOrCreate(['appointment_id' => ...], [...])` untuk mencegah *Unique Constraint Violation* (`SQLSTATE[23505]`) jika EMR disubmit ulang pada `appointment_id` yang sama.
     - Memperbaiki otorisasi pada action `$editRecord` dan `$update` dari `Gate::authorize('manage-schedules')` menjadi pengecekan `$this->canWriteEMR` (`superadmin`, `admin`, `doctor`, `nurse`) agar dokter dan perawat dapat mengedit EMR tanpa error 403/500.
     - Menggunakan model Eloquent `Transaction`, `InvoiceItem`, dan `ClinicInventory` (dengan pengurangan stok berbasis batch aktif yang memiliki tanggal kadaluarsa terdekat) di dalam `DB::transaction()`.
  2. **Penanganan EMR Null / Error 404 (`appointments-manager.blade.php`, `emr-manager.blade.php`, `ExportController.php`, `exports/*.blade.php`):**
     - Pada `appointments-manager.blade.php`, saat Admin mengonfirmasi pembayaran (`$submitPayment`) untuk kunjungan yang masih berstatus `pending`, status kunjungan otomatis diperbarui menjadi `confirmed` agar kunjungan langsung masuk ke daftar antrean pemeriksaan aktif dokter (`$pendingAppointments`).
     - Pada `$pendingAppointments` di `emr-manager.blade.php`, query diperluas untuk mencakup kunjungan berstatus `confirmed`, `completed`, maupun `pending` yang sudah dibayar (`payment_status = 'paid'`) namun belum memiliki record di `medical_records` (`whereDoesntHave('medicalRecord')`).
     - Menambahkan validasi pada `$completeAppointment` agar kunjungan tidak dapat ditandai selesai secara manual sebelum EMR diisi oleh tenaga medis.
     - Mengubah `ExportController::exportEMR($recordId)` dan `exportInvoice($transactionId)` dari *implicit route model binding* menjadi pencarian eksplisit berdasarkan `id` atau `appointment_id` dengan *fallback redirect* disertai pesan error jika EMR masih `null` (menghindari halaman 404 mentah), serta menambahkan `optional()` pada seluruh properti relasi di `exports/emr.blade.php` dan `exports/invoice.blade.php`.
  3. **Sinkronisasi Autentikasi Email Pasien (`patient-manager.blade.php` & `User.php`):**
     - Menambahkan validasi keunikan email terhadap tabel `users` (`unique:users,email,{userid}`) ketika memperbarui pasien yang sudah memiliki akun (`userid != null`).
     - Menyinkronkan perubahan `email` dan `full_name` (`name`) ke tabel `users` di dalam `DB::transaction()` pada action `$update` di `patient-manager.blade.php`.
     - Menambahkan `username` dan `is_active` ke dalam `$fillable` pada `app/Models/User.php`.
  4. **Perbaikan Fungsi Pencarian / Search Bar & Pagination (`*-manager.blade.php`):**
     - Mengganti seluruh query pencarian `LIKE` (yang bersifat *case-sensitive* di PostgreSQL) menjadi `whereRaw('LOWER(...) LIKE ?', ['%' . strtolower(trim($this->search)) . '%'])` sehingga pencarian tidak peka huruf besar/kecil di PostgreSQL maupun SQLite/MySQL.
     - Membungkus kondisi pencarian `orWhere` / `orWhereHas` ke dalam *closure* `where(function ($subQuery) { ... })` pada `appointments-manager`, `emr-manager`, `inventory-manager`, `employee-manager`, `patient-manager`, `schedules-manager`, dan `department-manager` agar tidak merusak filter pembatasan role.
     - Mendaftarkan `uses([WithPagination::class])` dan lifecycle hook `updated(['search' => fn() => $this->resetPage()])` pada seluruh komponen tabel Volt.
  5. **Perbaikan Dropdown Sesi Jam (`schedules-manager.blade.php` & `appointments-manager.blade.php`):**
     - Pada `schedules-manager.blade.php`, pembuatan slot `employee_sessions` kini selalu dijalankan saat jadwal baru dibuat (`$store`), saat jadwal diperbarui (`$update`) jika belum memiliki sesi, maupun saat modal `"Lihat Sesi"` dibuka (`$viewSessions`).
     - Pada `appointments-manager.blade.php`, action `$loadAvailableSessions` kini mengambil seluruh jadwal staf pada tanggal dan tipe lokasi terkait (`->get()`), serta melakukan *auto-backfill* (membuat slot `employee_sessions` secara otomatis dari `start_time`, `end_time`, `per_session`, dan `max_session`) apabila jadwal di database belum memiliki record sesi.
     - Mengaktifkan `wire:model.live` pada dropdown form booking (`c_service_id`, `c_type`, `c_appointment_date`, `c_employee_id`, `c_session_id`) serta menambahkan listener `x-on:toast.window` pada `resources/views/components/toast.blade.php`.

### [2026-11-21 / Bagian 2: Validasi & Logika Bisnis (Business Logic)]
- **Ringkasan:** Mengimplementasikan validasi restriksi jam operasional sesi booking yang sudah lewat, proteksi penghapusan data pasien yang sudah memiliki akun aktif (`userid != null`), kalkulasi dan validasi kapasitas sesi shift dokter (durasi standar 60 menit/sesi), serta penyederhanaan metode pembayaran menjadi khusus **Tunai**.
- **File Terdampak:**
  - `resources/views/livewire/pages/appointments-manager.blade.php`
  - `resources/views/livewire/pages/patient-manager.blade.php`
  - `resources/views/livewire/pages/schedules-manager.blade.php`
- **Detail Perubahan:**
  1. **Validasi Jam Booking Pasien (`appointments-manager.blade.php`):**
     - Pada `$loadAvailableEmployees`: Memvalidasi bahwa tanggal kunjungan tidak berada di masa lalu (`< Carbon::today()`), dan apabila tanggal kunjungan adalah hari ini (`isToday()`), hanya menampilkan staf medis yang jadwal shift-nya belum berakhir (`end_time > Carbon::now()->toTimeString()`).
     - Pada `$loadAvailableSessions`: Mengeliminasi slot sesi yang waktu mulainya sudah lewat atau sedang berlangsung (`Carbon::parse($appointmentDateStr . ' ' . $session->start_time)->lte(Carbon::now())`).
     - Pada `$store`: Menambahkan validasi sisi server (*server-side validation*) sebelum transaksi disimpan untuk menolak pemesanan jika jam sesi sudah lewat (`$sessionDateTime->lte(Carbon::now())`) atau jika sesi baru saja dipesan oleh pasien lain (*race-condition guard*), serta menambahkan atribut `min="{{ date('Y-m-d') }}"` pada input tanggal kunjungan.
  2. **Proteksi Penghapusan Pasien Aktif (`patient-manager.blade.php`):**
     - Menambahkan pengecekan `$patient->userid` pada action `$confirmDelete` dan `$delete`. Jika pasien sudah memiliki akun terdaftar/diklaim (`userid != null`), proses penghapusan diblokir dan sistem menampilkan notifikasi error.
     - Pada tabel daftar pasien, tombol hapus untuk pasien berstatus **"Sudah Diklaim"** dinonaktifkan (`disabled`, `cursor-not-allowed`) disertai tooltip penjelas.
  3. **Validasi & Klarifikasi Sesi Shift Dokter (`schedules-manager.blade.php`):**
     - Menambahkan kalkulasi reaktif (`$recalculateMaxSession` & computed `$calculatedMaxPossibleSessions`) yang menghitung kapasitas maksimal slot sesi berdasarkan rumus `intdiv($totalMinutes, $perSession)` setiap kali `start_time`, `end_time`, atau `per_session` (default 60 menit) diubah.
     - Menambahkan fungsi `$validateSessionCapacity` pada `$store` dan `$update` untuk memastikan rentang waktu shift minimal mencukupi 1 sesi penuh dan `max_session` tidak melebihi kapasitas waktu shift yang tersedia.
     - Menyempurnakan generator sesi `$generateSessionsForSchedule` agar memastikan setiap sesi berdurasi penuh (`$curr->copy()->addMinutes($duration)->lte($end)`) dan mencantumkan rentang jam per sesi (`Sesi X (HH:mm - HH:mm WIB)`).
     - Pada `$update`, apabila jadwal diubah dan belum ada janji temu aktif pada sesi jadwal tersebut, sistem otomatis memperbarui/men-generate ulang daftar slot sesi agar sinkron dengan jam shift baru.
  4. **Penyederhanaan Metode Pembayaran (`appointments-manager.blade.php`):**
     - Mengubah nilai default state `payment_method` menjadi `'Tunai'`, mengunci nilai pembayaran pada `$openPaymentModal` dan `$submitPayment` menjadi `'Tunai'`, serta menyederhanakan dropdown Metode Pembayaran menjadi hanya opsi **Tunai**.

### [2026-11-21 / Bagian 3: Hak Akses & Peran Pengguna (Role & Access Control)]
- **Ringkasan:** Menyesuaikan kontrol akses berbasis peran (RBAC) dengan membatasi modul Karyawan menjadi *Read-Only* (+ pencarian) bagi `admin` dan CRUD penuh khusus untuk `superadmin`, menghapus menu Departemen dari navigasi `doctor`, `nurse`, dan `patient`, serta menambahkan akses menu **Data Obat** (*Read-Only* + pencarian) untuk `doctor` dan `nurse`.
- **File Terdampak:**
  - `app/Providers/AppServiceProvider.php`
  - `resources/views/components/sidebar.blade.php`
  - `resources/views/livewire/pages/employee-manager.blade.php`
  - `resources/views/livewire/pages/department-manager.blade.php`
  - `resources/views/livewire/pages/inventory-manager.blade.php`
  - `resources/views/livewire/pages/dashboard.blade.php`
- **Detail Perubahan:**
  1. **Penambahan Definisi Gate Baru (`AppServiceProvider.php`):**
     - `manage-employees`: Hanya mengizinkan `$user->role === 'superadmin'`.
     - `view-employees`: Mengizinkan `in_array($user->role, ['superadmin', 'admin'])`.
     - `view-inventory`: Mengizinkan `in_array($user->role, ['superadmin', 'admin', 'doctor', 'nurse'])`.
  2. **Pembatasan Modul Karyawan (`employee-manager.blade.php`):**
     - Menambahkan `Gate::authorize('view-employees')` pada `mount()` dan menggunakan `$canManage = computed(fn() => Gate::allows('manage-employees'))`.
     - Mengamankan action `$store`, `$edit`, `$update`, `$confirmDelete`, dan `$delete` dengan `Gate::authorize('manage-employees')` (khusus `superadmin`).
     - Menyembunyikan tombol **"Tambah Karyawan"** serta kolom **"Aksi"** (Ubah & Hapus) ketika diakses oleh `admin`, sambil mempertahankan fitur tabel dan *search bar* secara *Read-Only*.
  3. **Penghapusan Menu Departemen bagi Dokter, Perawat & Pasien (`sidebar.blade.php` & `department-manager.blade.php`):**
     - Membungkus item navigasi **Departments** di `sidebar.blade.php` dengan direktif `@can('manage-departments')` sehingga menu tersebut dihapus dari tampilan sidebar Dokter, Perawat, dan Pasien.
     - Menambahkan `Gate::authorize('manage-departments')` pada hook `mount()` di `department-manager.blade.php` untuk memblokir akses langsung melalui URL bagi non-admin.
  4. **Penambahan Menu Data Obat (Read-Only + Search) bagi Dokter & Perawat (`sidebar.blade.php`, `dashboard.blade.php`, `inventory-manager.blade.php`):**
     - Memindahkan item navigasi `route('inventory')` di `sidebar.blade.php` ke dalam direktif `@can('view-inventory')` dengan label dinamis **"Data Obat"** untuk `doctor`/`nurse` dan **"Inventaris Obat"** untuk `admin`/`superadmin`.
     - Menambahkan tombol pintasan **"Lihat Data Obat"** pada kartu *Layanan Klinis* di Dasbor Dokter & Perawat (`dashboard.blade.php`).
     - Menambahkan `Gate::authorize('view-inventory')` pada `mount()` di `inventory-manager.blade.php`, sementara seluruh aksi modifikasi tetap dilindungi oleh `Gate::authorize('manage-catalog')` sehingga Dokter dan Perawat mengakses daftar obat dan stok dalam mode *Read-Only* dengan fitur pencarian penuh.

### [2026-11-21 / Bagian 4: Antarmuka (UI/UX) & Lokalisasi Bahasa]
- **Ringkasan:** Mengganti error *403 Unauthorized* saat Dokter/Perawat menekan tombol bayar sebelum disetujui Admin dengan modal *Alert Dialog* yang informatif, menyesuaikan penamaan menu navigasi (`Pendaftaran Pasien` & `Data Pasien`), melakukan lokalisasi menyeluruh ke dalam Bahasa Indonesia (paket bahasa `lang/id/` serta fungsi helper pemetaan istilah role/status), dan menyelaraskan branding klinik pada Navbar, Footer, Sidebar, Portal Auth, serta kop surat PDF sesuai dengan pengaturan Landing Page.
- **File Terdampak:**
  - `app/helpers.php`
  - `app/Http/Middleware/RoleMiddleware.php`
  - `lang/id/auth.php` *(File Baru)*
  - `lang/id/pagination.php` *(File Baru)*
  - `lang/id/passwords.php` *(File Baru)*
  - `lang/id/validation.php` *(File Baru)*
  - `resources/views/welcome.blade.php`
  - `resources/views/components/sidebar.blade.php`
  - `resources/views/layouts/app.blade.php`
  - `resources/views/layouts/guest.blade.php`
  - `resources/views/exports/emr.blade.php`
  - `resources/views/exports/invoice.blade.php`
  - `resources/views/livewire/pages/appointments-manager.blade.php`
  - `resources/views/livewire/pages/dashboard.blade.php`
  - `resources/views/livewire/pages/employee-manager.blade.php`
  - `resources/views/livewire/pages/inventory-manager.blade.php`
  - `resources/views/livewire/pages/patient-manager.blade.php`
  - `resources/views/livewire/profile/employee-card-info.blade.php`
  - `resources/views/livewire/profile/employee-data-form.blade.php`
- **Detail Perubahan:**
  1. **Handling Error 403 Pembayaran Dokter (`appointments-manager.blade.php`):**
     - Menambahkan state `showAlertModal`, `alertTitle`, dan `alertMessage` beserta komponen UI modal peringatan (*Alert Dialog*).
     - Memperbaiki logika `$openPaymentModal` dan `$submitPayment`: menghapus panggilan `Gate::authorize('manage-schedules')` bagi role `doctor` dan `nurse`. Jika kunjungan masih berstatus `pending` (belum disetujui Admin), sistem membuka modal *Alert Dialog* dengan pesan *"Menunggu Persetujuan Admin"* alih-alih melempar halaman error 403. Jika kunjungan уже berstatus `confirmed`/`completed` dan bertipe `homecare`, Dokter/Perawat dapat langsung mengonfirmasi pelunasan pembayaran.
  2. **Penyesuaian Nama Menu Navigasi (`sidebar.blade.php`, `appointments-manager.blade.php`, `patient-manager.blade.php`):**
     - Mengubah label navigasi `Pemesanan` menjadi **`Pendaftaran Pasien`**, `Pasien Manual` menjadi **`Data Pasien`**, serta `Departments` menjadi **`Departemen`**.
  3. **Lokalisasi Bahasa Indonesia (`lang/id/*.php`, `app/helpers.php`, dan seluruh view):**
     - Membuat direktori `lang/id/` (`validation.php`, `auth.php`, `pagination.php`, `passwords.php`) lengkap dengan pemetaan atribut form klinik dalam Bahasa Indonesia.
     - Menambahkan fungsi helper global di `app/helpers.php`: `getRoleLabel()` (`Dokter`, `Perawat`, `Pasien`, `Admin`, `Superadmin`), `getPositionLabel()` (`Manajer`, `Supervisor`, `Staf`), `getAppointmentStatusLabel()` (`Menunggu`, `Disetujui`, `Selesai`, `Dibatalkan`), `getPaymentStatusLabel()` (`Lunas`, `Belum Bayar`), `getServiceTypeLabel()`, dan `getDosageTypeLabel()`.
     - Menerapkan helper lokalisasi pada Dasbor, Tabel Karyawan, Kartu Profil Staf, Tabel Pendaftaran Pasien, dan Tabel Inventaris Obat.
  4. **Konsistensi Branding Klinik (`app/helpers.php`, `welcome.blade.php`, `sidebar.blade.php`, `layouts/*.blade.php`, `exports/*.blade.php`):**
     - Menambahkan helper `getClinicSettings()` dan `getClinicName()` yang mengambil konfigurasi nama klinik (`hero_title`), alamat, telepon, dan email dari `LandingSetting::first()`.
     - Mengganti teks statis `"CareFlow"` / `"CareFlow Clinic"` / `"Healthcare"` pada Navigation Bar dan Footer di `welcome.blade.php`, header `sidebar.blade.php`, judul halaman `layouts/app.blade.php` & `layouts/guest.blade.php`, serta kop surat PDF (`exports/emr.blade.php` dan `exports/invoice.blade.php`) agar selalu sinkron dengan nama klinik pada Landing Page.

### [2026-11-21 / Bagian 5: Pelaporan & Manajemen Data (Reporting & Data Limit)]
- **Ringkasan:** Membangun modul **Pusat Pelaporan & Ekspor Data (`/pages/reports`)** yang mendukung Filter Rentang Tanggal, Pencarian, Batas Tampilan Data, dan Ekspor ke format **PDF** maupun **Microsoft Excel (`.xls`)** untuk Laporan Kunjungan Pasien, Transaksi, Rekam Medis (EMR), dan Obat/Inventaris, serta menerapkan kontrol *Pagination Data Limit* (`5/10/25/50/100`) dan *Filter Rentang Tanggal* pada halaman Pendaftaran Pasien dan Rekam Medis.
- **File Terdampak:**
  - `app/Providers/AppServiceProvider.php`
  - `app/Http/Controllers/ExportController.php`
  - `routes/web.php`
  - `resources/views/components/sidebar.blade.php`
  - `resources/views/exports/report-pdf.blade.php` *(File Baru)*
  - `resources/views/exports/report-excel.blade.php` *(File Baru)*
  - `resources/views/livewire/pages/reports-manager.blade.php` *(File Baru)*
  - `resources/views/livewire/pages/appointments-manager.blade.php`
  - `resources/views/livewire/pages/emr-manager.blade.php`
- **Detail Perubahan:**
  1. **Penambahan Gate, Rute & Endpoint Ekspor Laporan (`AppServiceProvider.php`, `routes/web.php`, `ExportController.php`):**
     - Menambahkan Gate `view-reports` untuk `['superadmin', 'admin', 'doctor', 'nurse']`.
     - Mendaftarkan rute Volt `GET /pages/reports` (`reports`) dan rute controller `GET /pages/export/report/{type}` (`export.report`).
     - Mengimplementasikan method `ExportController@exportReport(Request $request, string $type)` yang memproses query rekapitulasi untuk 4 jenis laporan (`appointments`, `transactions`, `emr`, `medicines`) dengan parameter query `format` (`pdf` atau `excel`), `date_from`, `date_to`, `search`, dan `status`.
     - Untuk `format=pdf`, sistem merender `resources/views/exports/report-pdf.blade.php` dalam ukuran kertas A4 Landscape beserta ringkasan statistik laporan.
     - Untuk `format=excel`, sistem merender `resources/views/exports/report-excel.blade.php` dengan header `Content-Type: application/vnd.ms-excel; charset=UTF-8` menghasilkan file `.xls` terformat lengkap.
  2. **Komponen Pusat Pelaporan Klinik (`reports-manager.blade.php` & `sidebar.blade.php`):**
     - Menambahkan menu navigasi **"Laporan Klinik"** pada sidebar.
     - Menyediakan 4 tab laporan interaktif (Kunjungan Pasien, Transaksi, Rekam Medis, Obat & Inventaris), filter `Dari Tanggal` dan `Sampai Tanggal`, tombol preset cepat (*Hari Ini*, *Minggu Ini*, *Bulan Ini*, *Reset Filter*), dropdown `Batas Tampilan` (`5`, `10`, `25`, `50`, `100` data/halaman), serta tombol **Export PDF** dan **Export Excel (.xls)**.
  3. **Penerapan Pagination, Data Limit & Filter Rentang Tanggal (`appointments-manager.blade.php` & `emr-manager.blade.php`):**
     - Menambahkan state `dateFrom`, `dateTo`, `perPage` (default `10`, opsi `5/10/25/50/100`), serta action `$resetFilters` pada komponen `appointments-manager` dan `emr-manager`.
     - Menambahkan batas tampilan (`pendingLimit`) pada kartu antrean *"Pemeriksaan Aktif (Perlu EMR)"* di `emr-manager.blade.php`.
     - Menambahkan informasi rentang baris (`Menampilkan X - Y dari Z data`) pada footer pagination serta tombol pintasan **Export PDF** dan **Export Excel** langsung pada bilah filter kedua halaman tersebut.

### [2026-11-21 / Unit & Feature Testing Keseluruhan (Database PostgreSQL Lokal)]
- **Ringkasan:** Menjalankan pengujian menyeluruh (*Unit & Feature Testing*) terhadap seluruh modul aplikasi, autentikasi, profil, helper lokalisasi, serta 18 poin perbaikan pada *Task Checklist - Feedback Aplikasi Klinik* menggunakan transaksi database (`DatabaseTransactions`) tanpa memodifikasi atau me-reset skema database PostgreSQL lokal (`clinic_management`).
- **File Terdampak:**
  - `tests/Unit/HelpersTest.php` *(File Baru)*
  - `tests/Feature/ClinicFeedbackChecklistTest.php` *(File Baru)*
  - `tests/Feature/ProfileTest.php`
  - `tests/Feature/Auth/AuthenticationTest.php`
  - `tests/Feature/Auth/EmailVerificationTest.php`
  - `tests/Feature/Auth/PasswordConfirmationTest.php`
  - `tests/Feature/Auth/PasswordResetTest.php`
  - `tests/Feature/Auth/PasswordUpdateTest.php`
  - `tests/Feature/Auth/RegistrationTest.php`
  - `resources/views/livewire/profile/update-contact-form.blade.php`
  - `resources/views/livewire/profile/update-address-form.blade.php`
  - `resources/views/livewire/pages/schedules-manager.blade.php`
- **Detail Perubahan:**
  1. **Keamanan Database pada Pengujian (`DatabaseTransactions`):**
     - Mengganti trait `RefreshDatabase` menjadi `DatabaseTransactions` pada seluruh file test di `tests/Feature/` agar eksekusi PHPUnit tidak pernah menjalankan `migrate:fresh` atau menghapus data yang ada pada database PostgreSQL lokal, melainkan membungkus setiap test case dalam transaksi database yang di-*rollback* otomatis setelah test selesai.
  2. **Unit Testing Fungsi Helper & Lokalisasi (`tests/Unit/HelpersTest.php`):**
     - Menguji fungsi `formatRupiah()`, `getRoleLabel()`, `getPositionLabel()`, `getAppointmentStatusLabel()`, `getPaymentStatusLabel()`, `getServiceTypeLabel()`, dan `getDosageTypeLabel()`.
  3. **Feature Testing Komprehensif 18 Poin Feedback (`tests/Feature/ClinicFeedbackChecklistTest.php`):**
     - **Bagian 1:** Penyimpanan EMR dengan *Patient Vitals* dikosongkan (`'' -> null`), alur pelunasan pembayaran Admin sebelum pemeriksaan dokter (`paid` -> `confirmed` + proteksi penyelesaian manual sebelum EMR dibuat + fallback aman PDF EMR), sinkronisasi update email/nama pasien ke tabel `users`, pencarian *case-insensitive* PostgreSQL (`LOWER(...) LIKE ?`), serta pembuatan otomatis slot sesi (`employee_sessions`) meskipun `auto_generate` bernilai `false`.
     - **Bagian 2:** Penolakan pemesanan sesi jam yang sudah terlewat pada hari yang sama, proteksi penghapusan pasien aktif yang sudah memiliki `userid`, kalkulasi reaktif & validasi kapasitas maksimal sesi shift dokter (`$recalculateMaxSession` & `$validateSessionCapacity`), serta penguncian metode pembayaran menjadi `Tunai`.
     - **Bagian 3:** Verifikasi hak akses RBAC untuk `superadmin`, `admin`, `doctor`, `nurse`, dan `patient` pada modul Karyawan (`view-employees` vs `manage-employees`), Departemen (`manage-departments`), serta Data Obat (`view-inventory` vs `manage-catalog`).
     - **Bagian 4:** Verifikasi *Alert Dialog Modal* (`showAlertModal`) saat Dokter menekan tombol bayar pada kunjungan `pending` (tanpa error 403) serta sinkronisasi nama klinik (`getClinicName()`) dari `LandingSetting`.
     - **Bagian 5:** Pengujian halaman Pusat Pelaporan (`/pages/reports`), filter rentang tanggal (`dateFrom`, `dateTo`), batas tampilan data (`perPage`), serta endpoint ekspor laporan ke format PDF dan Excel (`.xls`).
  4. **Perbaikan Komponen Profil & Volt Action Binding:**
     - Menambahkan guard pengecekan null `$patient` pada `update-contact-form.blade.php` dan `update-address-form.blade.php` ketika pengguna belum memiliki record profil pasien.
     - Membungkus helper `$recalculateMaxSession` dan `$validateSessionCapacity` menggunakan `action(function () { ... })` di `schedules-manager.blade.php` agar konteks `$this` selalu terikat pada instance komponen Livewire Volt.







