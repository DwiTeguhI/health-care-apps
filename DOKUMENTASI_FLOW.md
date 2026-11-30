# Dokumentasi Alur Sistem (System Flow): CareFlow Clinic & Homecare Management System

Dokumen ini menjelaskan secara rinci alur kerja bisnis (*business workflow*), interaksi pengguna (*user flow*), serta alur pemrosesan data untuk setiap fitur di dalam aplikasi **CareFlow Clinic & Homecare Management System**.

---

## Daftar Isi Alur Fitur
1. [Alur End-to-End Operasional Klinik & Homecare (Big Picture)](#1-alur-end-to-end-operasional-klinik--homecare-big-picture)
2. [Alur Registrasi Pasien (Mandiri Baru vs Klaim Nomor Rekam Medis Offline)](#2-alur-registrasi-pasien-mandiri-baru-vs-klaim-nomor-rekam-medis-offline)
3. [Alur Login, Inisialisasi Sesi & Dasbor Multi-Peran](#3-alur-login-inisialisasi-sesi--dasbor-multi-peran)
4. [Alur Manajemen Profil Pasien & Staf](#4-alur-manajemen-profil-pasien--staf)
5. [Alur Manajemen Master Data (Departemen, Karyawan & Pasien Manual)](#5-alur-manajemen-master-data-departemen-karyawan--pasien-manual)
6. [Alur Manajemen Katalog Layanan & Inventaris Farmasi (Obat & Batch Stok)](#6-alur-manajemen-katalog-layanan--inventaris-farmasi-obat--batch-stok)
7. [Alur Manajemen Jadwal Shift & Kapasitas Sesi Staf Medis](#7-alur-manajemen-jadwal-shift--kapasitas-sesi-staf-medis)
8. [Alur Pemesanan Kunjungan (Booking Engine In-Clinic & Homecare)](#8-alur-pemesanan-kunjungan-booking-engine-in-clinic--homecare)
9. [Alur Pemeriksaan Klinis, Input EMR & Resep Obat Terintegrasi](#9-alur-pemeriksaan-klinis-input-emr--resep-obat-terintegrasi)
10. [Alur Transaksi Pembayaran & Pencetakan Dokumen PDF (Invoice & EMR)](#10-alur-transaksi-pembayaran--pencetakan-dokumen-pdf-invoice--emr)
11. [Alur Pengaturan CMS Landing Page Publik](#11-alur-pengaturan-cms-landing-page-publik)

---

## 1. Alur End-to-End Operasional Klinik & Homecare (Big Picture)

Diagram berikut menggambarkan bagaimana seluruh modul saling terhubung dari persiapan data master oleh Admin, pemesanan oleh Pasien, tindakan klinis oleh Dokter/Perawat, hingga penyelesaian transaksi keuangan.

```mermaid
flowchart TD
    subgraph Persiapan_Admin ["1. Persiapan Master Data (Admin / Superadmin)"]
        A1["Buat Departemen & Katalog Layanan"] --> A2["Daftarkan Staf Medis (Dokter/Perawat + SIP)"]
        A2 --> A3["Input Master Obat & Batch Stok Inventaris"]
        A2 --> A4["Buat Jadwal Shift Kerja (Clinic/Homecare/Hybrid) & Auto-Generate Sesi"]
    end

    subgraph Akuisisi_Pasien ["2. Akuisisi & Registrasi Pasien"]
        P1["Pasien Daftar Mandiri di /register"]
        P2["Admin Input Pasien Manual (Offline) -> Dapat No. RM"] --> P3["Pasien Klaim No. RM di /register"]
    end

    subgraph Proses_Booking ["3. Pemesanan Kunjungan (Booking & Invoicing Awal)"]
        B1["Pilih Layanan & Tipe (In-Clinic / Homecare)"] --> B2["Filter Otomatis Staf & Sesi Jam yang Tersedia"]
        B2 --> B3["Kalkulasi Harga Dasar + Biaya Transportasi Homecare"]
        B3 --> B4["Simpan Appointment (Pending) + Transaction (Unpaid) + Invoice Items"]
        B4 --> B5["Admin Konfirmasi Jadwal (Status: Confirmed)"]
    end

    subgraph Tindakan_Klinis ["4. Pemeriksaan Medis & EMR (Dokter / Perawat)"]
        C1["Pemeriksaan Pasien (Di Klinik / Kunjungan Rumah)"] --> C2["Input Tanda Vital (Suhu, Tensi, Nadi), Keluhan & Diagnosa"]
        C2 --> C3["Tambahkan Resep Obat dari Inventaris"]
        C3 --> C4["Simpan EMR -> Otomatis Potong Stok Obat & Update Total Tagihan Invoice"]
        C4 --> C5["Status Appointment Otomatis Menjadi 'Completed'"]
    end

    subgraph Penyelesaian_Keuangan ["5. Pembayaran & Ekspor Dokumen"]
        D1["Konfirmasi Pembayaran (Cash/Transfer/Debit/E-Wallet)"] --> D2["Status Transaksi Menjadi 'Paid' (Lunas)"]
        D2 --> D3["Unduh / Cetak PDF Invoice & PDF Resume Medis (EMR)"]
    end

    A4 --> B2
    P1 --> B1
    P3 --> B1
    B5 --> C1
    A3 --> C3
    C5 --> D1
```

---

## 2. Alur Registrasi Pasien (Mandiri Baru vs Klaim Nomor Rekam Medis Offline)

Fitur registrasi di [register.blade.php](health-care-application/resources/views/livewire/pages/auth/register.blade.php) mendukung dua skenario pendaftaran pasien:
1. **Pasien Baru (Belum pernah berobat di klinik)**
2. **Pasien Lama / Offline (Sudah pernah didaftarkan manual oleh Admin di klinik dan memiliki Nomor Rekam Medis `MR...`)**

### 2.1 Diagram Alur Registrasi Pasien

```mermaid
flowchart TD
    Start(["Buka Halaman /register"]) --> HasMR{"Punya Nomor Rekam Medis (Offline)?"}
    
    HasMR -- "Ya (Klaim Akun)" --> InputMR["Input Nomor Rekam Medis & Klik 'Cek Nomor Rekam Medis'"]
    InputMR --> CheckDB{"Cek Tabel patients"}
    CheckDB -- "Tidak Ditemukan" --> ErrNotFound["Notifikasi Error: Nomor rekam medis tidak ditemukan"]
    CheckDB -- "userid != NULL" --> ErrClaimed["Notifikasi Error: Data sudah terdaftar/diklaim"]
    CheckDB -- "Valid & userid == NULL" --> AutoFill["Auto-Fill Formulir (Nama, NIK, Tgl Lahir, Email, Alamat, dll) & Kunci Field Email"]
    
    AutoFill --> FillCreds["Isi Username & Password Baru"]
    FillCreds --> SubmitReg["Klik Tombol 'Daftar'"]
    
    HasMR -- "Tidak (Pasien Baru)" --> FillAll["Isi Seluruh Formulir (Username, Email, Password, NIK 16 Digit, Biodata, Alamat)"]
    FillAll --> SubmitReg
    
    SubmitReg --> Validate{"Validasi Input Form"}
    Validate -- "Gagal" --> ShowErr["Tampilkan Pesan Validasi"]
    Validate -- "Lolos" --> IsClaimMode{"Mode Klaim Pasien Offline?"}
    
    IsClaimMode -- "Ya (patientSelected ada)" --> TxClaim["DB Transaction:<br/>1. Insert ke tabel users (role: patient)<br/>2. Update tabel patients (set userid & biodata)<br/>3. Update/Insert tabel patient_addresses"]
    
    IsClaimMode -- "Tidak (Pasien Baru)" --> CheckDup{"Cek Duplikasi NIK / Email di patients"}
    CheckDup -- "Duplikat" --> ErrDup["Rollback & Tampilkan Error NIK/Email Terdaftar"]
    CheckDup -- "Unik" --> TxNew["DB Transaction:<br/>1. Insert ke tabel users (role: patient)<br/>2. Generate No. RM (generateMedicalNumber)<br/>3. Insert ke tabel patients<br/>4. Insert ke tabel patient_addresses (is_primary: true)"]
    
    TxClaim --> Success(["Commit, Notifikasi Sukses & Redirect ke /login"])
    TxNew --> Success
```

### 2.2 Rincian Langkah Teknis
- **Penentuan Gender Otomatis:** Saat pasien memilih gelar sapaan (`alias`: `tuan`, `nyonya`, atau `nona`), fungsi `getGenderFromAlias()` secara otomatis menetapkan `gender` menjadi `'man'` (untuk `tuan`) atau `'woman'` (untuk `nyonya`/`nona`).
- **Format Nomor Rekam Medis:** Untuk pasien baru, `generateMedicalNumber()` menghasilkan kode unik berformat `MR` + `YYYYMMDD` + `5 digit nomor urut harian` (contoh: `MR2026112100001`).

---

## 3. Alur Login, Inisialisasi Sesi & Dasbor Multi-Peran

### 3.1 Alur Autentikasi Login ([login.blade.php](health-care-application/resources/views/livewire/pages/auth/login.blade.php) & [LoginForm.php](health-care-application/app/Livewire/Forms/LoginForm.php))
1. Pengguna memasukkan `email` dan `password`.
2. `LoginForm::authenticate()` memeriksa *Rate Limiter* (`ensureIsNotRateLimited()`): maksimal **5 percobaan gagal** per kombinasi `email|ip_address`. Jika melebihi batas, sistem memicu event `Lockout` dan menampilkan pesan tunggu.
3. Jika kredensial valid, sesi diregenerasi (`Session::regenerate()`).
4. **Inisialisasi Data Sesi Berdasarkan Role:**
   - Jika `role == 'patient'`, sistem mengambil data dari tabel `patients` dan menyimpan `fullname`, `medical_number`, dan `phone_number` ke dalam session.
   - Jika `role != 'patient'` (staf/admin), sistem mengambil data dari tabel `employees` dan menyimpan `employeeid`, `fullname`, `specialist`, `position`, dan `phone_number` ke dalam session.
5. Pengguna diarahkan ke `/pages/dashboard`.

### 3.2 Alur Tampilan Dasbor Multi-Peran ([dashboard.blade.php](health-care-application/resources/views/livewire/pages/dashboard.blade.php))
Saat komponen `pages.dashboard` dimuat (`mount`), tampilan menyesuaikan dengan `Auth::user()->role`:

```mermaid
flowchart LR
    Login(["User Masuk ke /pages/dashboard"]) --> CheckRole{"Cek Auth::user()->role"}
    
    CheckRole -- "patient" --> DashPatient["Dasbor Pasien:<br/>- 5 Pemesanan Kunjungan Terbaru<br/>- 5 Resume EMR Terbaru<br/>- Ringkasan Profil (No. RM, NIK, Telp)<br/>- Aksi Cepat Booking & Update Alamat"]
    
    CheckRole -- "doctor / nurse" --> DashStaff["Dasbor Staf Medis:<br/>- Daftar Pemeriksaan Hari Ini (Confirmed/Completed)<br/>- Jadwal Shift Kerja Staf (Hari, Jam, Tipe Lokasi)<br/>- Pintasan Input Rekam Medis (EMR)"]
    
    CheckRole -- "admin / superadmin" --> DashAdmin["Dasbor Eksekutif Admin:<br/>- 4 Kartu KPI (Total Pasien, Layanan, Kunjungan Selesai, Omset Lunas)<br/>- Tabel 5 Transaksi Pembayaran Terbaru<br/>- Pintasan Manajemen Layanan, Jadwal & Inventaris"]
```

---

## 4. Alur Manajemen Profil Pasien & Staf

Halaman `/pages/profile` ([profile.blade.php](health-care-application/resources/views/livewire/pages/profile.blade.php)) memuat sub-komponen Livewire secara modular (dengan dukungan `lazy` loading & skeleton placeholder untuk pasien):

### 4.1 Alur Profil Pasien
1. **Kartu Informasi Pasien** ([card-info.blade.php](health-care-application/resources/views/livewire/profile/card-info.blade.php)):
   - Menampilkan avatar inisial (`generateAliasName`), nama lengkap, nomor rekam medis, umur otomatis (`calculateAge`), dan jenis kelamin.
   - Mendengarkan event Livewire `updated-profile` untuk memuat ulang kartu secara *real-time* ketika biodata diperbarui.
2. **Pembaruan Biodata Diri** ([update-data-form.blade.php](health-care-application/resources/views/livewire/profile/update-data-form.blade.php)):
   - Klik **"Ubah Data"** $\rightarrow$ form terbuka (`isEditing = true`). Email dan NIK dikunci (*disabled*) untuk menjaga integritas identitas.
   - Klik **"Simpan"** $\rightarrow$ memanggil `ProfileForm::updateDataProfile()`, memperbarui tabel `patients`, lalu memancarkan event `updated-profile`.
3. **Pembaruan Kontak Darurat** ([update-contact-form.blade.php](health-care-application/resources/views/livewire/profile/update-contact-form.blade.php)):
   - Memanggil `ProfileForm::updateEmergencyContact()`. Jika pasien belum memiliki kontak darurat (`contactid <= 0`), sistem melakukan `INSERT` ke `patient_contacts` dengan `is_primary = true`. Jika sudah ada, sistem melakukan `UPDATE`.
4. **Pembaruan Alamat Kunjungan Homecare** ([update-address-form.blade.php](health-care-application/resources/views/livewire/profile/update-address-form.blade.php)):
   - Memanggil `ProfileForm::updateAddress()`. Menyimpan atau memperbarui alamat utama pasien di tabel `patient_addresses` yang nantinya otomatis digunakan sebagai alamat default saat memesan layanan *Homecare*.

### 4.2 Alur Profil Staf / Karyawan
- Menampilkan **Kartu Profil Staf** ([employee-card-info.blade.php](health-care-application/resources/views/livewire/profile/employee-card-info.blade.php)) berisi departemen, ID karyawan, dan jabatan.
- Formulir **Ubah Profil Staf** ([employee-data-form.blade.php](health-care-application/resources/views/livewire/profile/employee-data-form.blade.php)) memperbarui `full_name` dan `phone_number` di tabel `employees` sekaligus menyinkronkan kolom `name` di tabel `users`, lalu memancarkan event `updated-employee-profile`.

### 4.3 Alur Ubah Password & Auto-Logout ([update-change-password-form.blade.php](health-care-application/resources/views/livewire/profile/update-change-password-form.blade.php))
- Berlaku untuk seluruh role.
- Setelah password baru dan konfirmasinya divalidasi (minimal 6 karakter), `ProfileForm::updatePasswordAccount()` memperbarui hash password di tabel `users`.
- Sistem menampilkan notifikasi sukses, melakukan `Auth::logout()`, menginvalidasi sesi (`session()->invalidate()`), meregenerasi token CSRF, dan mengarahkan pengguna kembali ke halaman `/login`.

---

## 5. Alur Manajemen Master Data (Departemen, Karyawan & Pasien Manual)

### 5.1 Manajemen Departemen / Poli ([department-manager.blade.php](health-care-application/resources/views/livewire/pages/department-manager.blade.php))
- **Akses:** Semua pengguna dapat melihat daftar departemen, namun tombol Tambah, Edit, dan Hapus hanya muncul dan diizinkan bagi pengguna dengan Gate `manage-departments` (`superadmin` & `admin`).
- **Alur CRUD:**
  - **Pencarian Real-Time:** Input pencarian dengan `wire:model.live.debounce.300ms="search"` memfilter berdasarkan `name` atau `code`.
  - **Tambah/Edit:** Validasi kode departemen unik maksimal 10 karakter (`unique:clinic_departments,code`) dan nama maksimal 80 karakter, beserta toggle status aktif (`is_active`).

### 5.2 Manajemen Staf & Karyawan ([employee-manager.blade.php](health-care-application/resources/views/livewire/pages/employee-manager.blade.php))
- **Aturan Hierarki Pembuatan Akun:**
  - `superadmin` dapat membuat karyawan dengan role `doctor`, `nurse`, maupun `admin`.
  - `admin` **hanya** diizinkan membuat karyawan dengan role `doctor` atau `nurse` (jika memilih selain itu, sistem menolak dengan pesan error).
  - Akun dengan role `superadmin` disembunyikan dari daftar tabel agar tidak dapat diubah/dihapus sembarangan.
- **Alur Transaksi Penyimpanan Staf Baru (`store`):**
  1. Validasi kredensial login (`username`, `email`, `password`) dan biodata (`full_name`, `phone_number`, `department_id`, `position`).
  2. Jika role yang dipilih adalah `doctor` atau `nurse`, field **Nomor SIP (`sip_number`)** menjadi **wajib diisi (`required`)**.
  3. Dalam `DB::transaction()`:
     - Membuat akun di tabel `users`.
     - Membuat profil pegawai di tabel `employees` yang berelasi ke `users.id` dan `clinic_departments.id`.
     - Jika `doctor` atau `nurse`, membuat dokumen sertifikasi di tabel `employee_docs` (`sip_number`, `certificate_degree`).
- **Alur Penghapusan Staf (`delete`):**
  - Menghapus record di tabel `users` dan `employees` secara atomik di dalam transaksi database (dokumen `employee_docs` dan jadwal `employee_schedules` ikut terhapus otomatis via `ON DELETE CASCADE`).

### 5.3 Manajemen Registrasi Pasien Manual / Offline ([patient-manager.blade.php](health-care-application/resources/views/livewire/pages/patient-manager.blade.php))
- Digunakan oleh resepsionis/admin ketika pasien datang langsung ke klinik tanpa memiliki akun portal terlebih dahulu.
- **Alur Tambah Pasien Manual (`store`):**
  1. Admin mengisi Nama Lengkap, NIK 16 digit (unik), Gelar Sapaan, Tanggal Lahir, Agama, Status Pernikahan, Pendidikan, No. Telepon, Email, dan Alamat Lengkap.
  2. Sistem menjalankan `DB::transaction()`:
     - Men-generate Nomor Rekam Medis otomatis via `generateMedicalNumber()`.
     - Menyimpan data ke tabel `patients` dengan kolom `userid` dibiarkan `NULL`.
     - Menyimpan alamat ke tabel `patient_addresses` dengan `is_primary = true`.
  3. Pada tabel daftar pasien, status akun pasien tersebut ditandai dengan badge kuning **"Offline (Belum Registrasi)"**. Setelah pasien mengklaim Nomor Rekam Medisnya di halaman `/register`, badge otomatis berubah menjadi hijau **"Sudah Diklaim"**.

---

## 6. Alur Manajemen Katalog Layanan & Inventaris Farmasi (Obat & Batch Stok)

### 6.1 Katalog Layanan Medis ([services-manager.blade.php](health-care-application/resources/views/livewire/pages/services-manager.blade.php))
1. Admin membuka modal **Tambah Layanan**.
2. Mengisi Nama Layanan dan Harga Dasar (`base_price`).
3. Jika checkbox **"Layanan ini layak untuk Kunjungan Homecare"** (`is_homecare_eligible`) dicentang:
   - Muncul input tambahan **Biaya Transportasi Homecare (`homecare_travel_fee`)** secara reaktif (`wire:model.live`).
   - Jika tidak dicentang, `homecare_travel_fee` otomatis diset ke `0`.
4. Layanan yang berstatus aktif (`is_active = true`) akan muncul pada pilihan pemesanan kunjungan pasien.

### 6.2 Inventaris Obat & Penyesuaian Stok ([inventory-manager.blade.php](health-care-application/resources/views/livewire/pages/inventory-manager.blade.php))
Modul inventaris dibagi menjadi 2 tab interaktif:

```mermaid
flowchart TD
    subgraph Tab1 ["Tab 1: Master Obat (clinic_medicines)"]
        M1["Input Data Obat:<br/>Nama, Merk, Generik, Jenis Sediaan (Tablet/Sirup/dll),<br/>Kekuatan Dosis, Satuan, Efek Samping, Kontraindikasi"] --> M2["Set Flag: Wajib Resep Dokter / Obat Bebas"]
    end

    subgraph Tab2 ["Tab 2: Batch Stok Fisik (clinic_inventories)"]
        I1["Pilih Obat dari Master Obat"] --> I2["Input Nomor Batch, Tgl Beli, Tgl Kadaluarsa,<br/>Harga Beli, Harga Jual, Stok Awal & Min. Stok"]
        I2 --> I3["Sistem Pantau Indikator Visual:<br/>- Merah 'KADALUARSA' jika lewat expired<br/>- Kuning 'EXPIRED SEGERA' jika < 90 hari<br/>- Merah 'Limit Stok Rendah!' jika stock <= min_stock"]
    end

    subgraph Adjust ["Fitur Penyesuaian Stok (clinic_stock_adjustments)"]
        A1["Klik Ikon Sesuaikan Stok pada Batch"] --> A2{"Pilih Tipe Penyesuaian"}
        A2 -- "Stock In (Penambahan)" --> A3["Stok Baru = Stok Saat Ini + Jumlah"]
        A2 -- "Stock Out (Pengurangan)" --> A4{"Jumlah > Stok Saat Ini?"}
        A4 -- "Ya" --> A5["Tolak & Tampilkan Error"]
        A4 -- "Tidak" --> A6["Stok Baru = Stok Saat Ini - Jumlah"]
        A3 --> A7["Update clinic_inventories.stock &<br/>Catat Audit Log di clinic_stock_adjustments (created_by)"]
        A6 --> A7
    end

    M2 --> I1
    I3 --> A1
```

---

## 7. Alur Manajemen Jadwal Shift & Kapasitas Sesi Staf Medis

Modul [schedules-manager.blade.php](health-care-application/resources/views/livewire/pages/schedules-manager.blade.php) mengatur kapan dan di mana staf medis bertugas, sekaligus membagi jam kerja menjadi slot sesi booking.

```mermaid
flowchart TD
    Start(["Admin Klik 'Tambah Jadwal'"]) --> Input["Pilih Staf Medis, Lokasi Kerja (In-Clinic / Homecare / Hybrid),<br/>Tanggal Shift (>= Hari Ini), Jam Mulai & Jam Selesai,<br/>Kapasitas Sesi (max_session) & Durasi per Sesi (per_session menit)"]
    
    Input --> CheckOverlap{"Cek Bentrok Jadwal ($checkOverlap)<br/>pada Staf & Tanggal yang Sama"}
    
    CheckOverlap -- "Bentrok / Overlap Waktu" --> ErrOverlap["Tampilkan Error: Staf medis sudah memiliki<br/>jadwal kerja lain yang bentrok pada jam tersebut"]
    
    CheckOverlap -- "Tidak Bentrok" --> SaveSched["Simpan ke Tabel employee_schedules"]
    
    SaveSched --> IsAuto{"Checkbox 'Buat sesi antrian<br/>secara otomatis' dicentang?"}
    
    IsAuto -- "Ya" --> LoopSess["Looping dari start_time s/d end_time<br/>selama curr < end_time DAN count < max_session:<br/>- Insert ke employee_sessions<br/>- Tambah waktu curr += per_session menit"]
    
    IsAuto -- "Tidak" --> Done(["Selesai & Tampilkan Toast Sukses"])
    LoopSess --> Done
```

- **Manajemen Sesi Individual (`viewSessions` & `deleteSession`)**:
  Admin dapat menekan tombol **"Lihat Sesi"** pada baris jadwal tertentu untuk melihat daftar jam sesi yang terbentuk (misal: `08:00 WIB`, `09:00 WIB`, `10:00 WIB`, `11:00 WIB`) dan menghapus slot sesi tertentu jika staf berhalangan pada jam tersebut.

---

## 8. Alur Pemesanan Kunjungan (Booking Engine In-Clinic & Homecare)

Modul [appointments-manager.blade.php](health-care-application/resources/views/livewire/pages/appointments-manager.blade.php) adalah jantung operasional O2O yang mencocokkan permintaan layanan pasien dengan ketersediaan jadwal staf dan menghitung biaya secara dinamis.

### 8.1 Diagram Sequence Pemesanan Kunjungan

```mermaid
sequenceDiagram
    actor User as Pasien / Admin
    participant UI as Volt: appointments-manager
    participant DB as Database

    User->>UI: Buka Modal 'Buat Pemesanan'
    Note over User,UI: Jika User = Pasien, patient_id & alamat homecare utama terisi otomatis.
    
    User->>UI: Pilih Layanan Medis (c_service_id)
    UI->>DB: Ambil detail Service (base_price, is_homecare_eligible, homecare_travel_fee)
    alt Layanan TIDAK mendukung Homecare
        UI->>UI: Paksa c_type = 'in_clinic', calc_travel_fee = 0
    else Layanan mendukung Homecare & c_type == 'homecare'
        UI->>UI: Set calc_travel_fee = service.homecare_travel_fee
    end
    UI->>UI: Hitung calc_total = calc_subtotal + calc_travel_fee

    User->>UI: Pilih Tipe Kunjungan & Tanggal Kunjungan
    UI->>DB: Query Employee yang punya Schedule pada tanggal tsb<br/>(in_clinic -> ['clinic','hybrid'], homecare -> ['homecare','hybrid'])
    DB-->>UI: Daftar Staf Pemeriksa Tersedia (availableEmployees)

    User->>UI: Pilih Staf Pemeriksa (c_employee_id)
    UI->>DB: 1. Ambil semua EmployeeSession pada jadwal staf tsb<br/>2. Ambil session_id di tabel appointments (status != 'canceled')
    UI->>UI: Eliminasi sesi yang sudah terpesan
    UI-->>User: Tampilkan Sesi Jam Kosong (availableSessions)

    User->>UI: Pilih Sesi Jam (& Isi Alamat jika Homecare) -> Klik 'Konfirmasi Booking'
    UI->>DB: Mulai DB::transaction()
    UI->>DB: 1. INSERT appointments (status: 'pending')
    UI->>DB: 2. INSERT transactions (payment_status: 'unpaid', subtotal, travel_fee, total)
    UI->>DB: 3. INSERT invoice_items (Item 1: Nama Layanan Medis)
    opt Jika c_type == 'homecare'
        UI->>DB: 4. INSERT invoice_items (Item 2: 'Biaya Transportasi Homecare')
    end
    UI->>DB: Commit Transaction
    UI-->>User: Tampilkan Toast Sukses & Perbarui Tabel Pemesanan
```

### 8.2 Siklus Hidup Status Pemesanan (*Appointment Status Lifecycle*)
1. **`pending`**: Status awal sesaat setelah booking dibuat oleh Pasien atau Admin.
2. **`confirmed`**: Admin menekan tombol **"Konfirmasi"** (`confirmAppointment`). Jadwal ini kini masuk ke antrean pemeriksaan aktif Dokter/Perawat di Dasbor dan halaman EMR.
3. **`completed`**:
   - Otomatis berubah menjadi `completed` ketika Dokter/Perawat menyimpan Rekam Medis (EMR) untuk kunjungan tersebut, ATAU
   - Diubah secara manual oleh Admin dengan menekan tombol **"Selesaikan"** (`completeAppointment`) setelah status pembayaran lunas (`paid`).
4. **`canceled`**: Pasien atau Admin menekan tombol **"Batal"** (`cancelAppointment`) saat status masih `pending` atau `confirmed`. Membatalkan pesanan otomatis membebaskan slot `session_id` sehingga sesi jam tersebut dapat dipesan kembali oleh pasien lain.

---

## 9. Alur Pemeriksaan Klinis, Input EMR & Resep Obat Terintegrasi

Modul [emr-manager.blade.php](health-care-application/resources/views/livewire/pages/emr-manager.blade.php) dirancang dengan pendekatan *Mobile-First* agar nyaman digunakan oleh Dokter dan Perawat melalui tablet/ponsel saat kunjungan *Homecare* maupun di ruang periksa klinik.

### 9.1 Diagram Alur Pencatatan EMR & Preskripsi Obat

```mermaid
flowchart TD
    Start(["Staf Medis / Admin Buka Halaman /pages/emr"]) --> Queue["Bagian 'Pemeriksaan Aktif (Perlu EMR)' menampilkan kartu<br/>Appointment berstatus Confirmed/Completed yang belum punya EMR"]
    
    Queue --> ClickInput["Klik 'Input Rekam Medis (EMR)' pada Kartu Pasien"]
    ClickInput --> OpenModal["Modal Input EMR Terbuka (Set appointment_id, patient_id, employee_id)"]
    
    OpenModal --> InputVitals["Input Tanda-Tanda Vital:<br/>- Suhu Tubuh (34 - 43 °C)<br/>- Tekanan Darah (Format Regex TDS/TDD, misal 120/80)<br/>- Detak Jantung (30 - 200 bpm)"]
    
    InputVitals --> InputClinical["Input Gejala / Keluhan Utama & Diagnosa Medis (Wajib)"]
    
    InputClinical --> NeedMed{"Tambahkan Resep Obat?"}
    
    NeedMed -- "Ya" --> SelectMed["Pilih Obat dari Dropdown, Input Qty & Aturan Pakai<br/>-> Klik '+ Tambahkan ke Resep Obat'"]
    SelectMed --> FetchPrice["Sistem ambil price_sale dari clinic_inventories,<br/>simpan ke array prescribed_medicines, dan<br/>append format teks resep ke textarea Catatan Klinis"]
    FetchPrice --> NeedMed
    
    NeedMed -- "Tidak / Selesai Pilih Obat" --> SubmitEMR["Klik 'Simpan EMR'"]
    
    SubmitEMR --> TxStart["Mulai DB::transaction()"]
    TxStart --> Step1["1. INSERT ke tabel medical_records"]
    Step1 --> Step2["2. UPDATE appointments SET status = 'completed'"]
    Step2 --> HasPresc{"Ada Obat di prescribed_medicines?"}
    
    HasPresc -- "Ya" --> Step3["3. Untuk setiap obat yang diresepkan:<br/>- INSERT ke invoice_items ('Obat: Nama + Kekuatan', qty, harga, subtotal)<br/>- DECREMENT stok di clinic_inventories sesuai qty<br/>- Akumulasi totalMedicinePrice"]
    Step3 --> Step4["4. UPDATE transactions:<br/>subtotal_amount += totalMedicinePrice<br/>total_amount += totalMedicinePrice"]
    
    HasPresc -- "Tidak" --> Commit["Commit DB Transaction"]
    Step4 --> Commit
    Commit --> End(["Tampilkan Toast Sukses & Kartu Hilang dari Antrean Pending"])
```

---

## 10. Alur Transaksi Pembayaran & Pencetakan Dokumen PDF (Invoice & EMR)

### 10.1 Alur Penyelesaian Pembayaran
1. Pada halaman **Pemesanan Kunjungan** (`/pages/appointments`), pesanan yang belum dibayar (`payment_status === 'unpaid'`) dan tidak dibatalkan memiliki tombol **"Bayar"**.
2. Saat tombol **"Bayar"** diklik (`openPaymentModal`):
   - Menampilkan Nomor Invoice (`INV-{id}`), Nama Pasien, dan **Total Tagihan Akhir** (sudah termasuk harga layanan dasar + biaya transportasi homecare jika ada + total harga obat yang diresepkan di EMR).
3. Petugas memilih **Metode Pembayaran** (`Cash`, `Transfer`, `Debit Card`, atau `E-Wallet`) lalu menekan **"Konfirmasi Lunas"** (`submitPayment`).
4. Sistem memperbarui record `transactions`:
   - `payment_status = 'paid'`
   - `payment_method = <metode dipilih>`
   - `paid_at = now()`

### 10.2 Alur Ekspor & Pencetakan PDF ([ExportController.php](health-care-application/app/Http/Controllers/ExportController.php))
Aplikasi menyediakan dua dokumen PDF resmi yang di-render menggunakan `Barryvdh\DomPDF\Facade\Pdf`:

```mermaid
flowchart LR
    subgraph PDF_Invoice ["1. Cetak Kwitansi / Invoice PDF"]
        I_Btn["Klik 'Rincian' di Tabel Pemesanan -> Klik 'Cetak Invoice (PDF)'<br/>(Hanya muncul jika status transaksi = LUNAS)"] --> I_Route["GET /pages/export/invoice/{transaction}"]
        I_Route --> I_Auth{"Cek Otorisasi ExportController"}
        I_Auth -- "Role = patient & bukan pemilik transaksi" --> I_403["Abort 403 Unauthorized"]
        I_Auth -- "Valid (Pemilik / Staf / Admin)" --> I_Render["Load relasi appointment.patient, service, items<br/>Render view exports.invoice"]
        I_Render --> I_Download(["Download File: INV-{id}-{Ymd-His}.pdf"])
    end

    subgraph PDF_EMR ["2. Cetak Resume Medis (EMR) PDF"]
        E_Btn["Klik 'Lihat' di Tabel EMR -> Klik 'Cetak PDF'"] --> E_Route["GET /pages/export/emr/{record}"]
        E_Route --> E_Auth{"Cek Otorisasi ExportController"}
        E_Auth -- "Role = patient & bukan pemilik rekam medis" --> E_403["Abort 403 Unauthorized"]
        E_Auth -- "Valid (Pemilik / Staf / Admin)" --> E_Render["Load relasi patient, employee, appointment.service<br/>Render view exports.emr"]
        E_Render --> E_Download(["Download File: EMR-{medical_number}-{Ymd-His}.pdf"])
    end
```

---

## 11. Alur Pengaturan CMS Landing Page Publik

Halaman depan publik (`/`) dirender oleh [welcome.blade.php](health-care-application/resources/views/welcome.blade.php) dan terhubung langsung ke tabel `landing_settings` yang dikelola melalui `/pages/landing` ([landing-manager.blade.php](health-care-application/resources/views/livewire/pages/landing-manager.blade.php)).

1. **Inisialisasi Otomatis (`mount`)**:
   - Saat Admin membuka menu **Info Landing** (`/pages/landing`), sistem mengambil baris pertama dari tabel `landing_settings`.
   - Jika tabel masih kosong, sistem otomatis membuat baris konfigurasi default (*CareFlow Clinic & Homecare*) agar tidak pernah terjadi error *null reference*.
2. **Pembaruan Konten (`save`)**:
   - Admin/Superadmin (diotorisasi via Gate `manage-catalog`) dapat mengubah:
     - **Hero Section:** `hero_title` & `hero_subtitle`
     - **Tentang Kami:** `about_us_text`
     - **Kontak & Lokasi:** `contact_phone`, `contact_email`, dan `clinic_address`
     - **Status Publikasi:** `is_active`
3. **Refleksi Real-Time ke Publik:**
   - Begitu tombol **"Simpan Konfigurasi"** ditekan, pengunjung yang mengakses halaman beranda `/` langsung melihat perubahan judul, deskripsi tentang kami, nomor telepon, email, dan alamat klinik secara instan.
   - Navigasi pada beranda publik juga mendeteksi status login pengunjung (`@auth`): menampilkan tombol **"Dashboard Saya"** jika sudah login, atau tombol **"Masuk Portal"** dan **"Daftar Pasien"** jika belum login.

---

## 12. Riwayat Perubahan Alur Sistem (Changelog Flow)

### [2026-11-21 / Bagian 1: Perbaikan Bug & Error Teknikal (Critical Fixes)]
- **Ringkasan:** Penyempurnaan alur pengisian Rekam Medis (EMR), penanganan alur pembayaran di awal sebelum pemeriksaan medis dilakukan, sinkronisasi kredensial email login pasien, pembentukan otomatis sesi jam praktek dokter, dan pencarian data lintas modul.
- **File Terdampak:**
  - `resources/views/livewire/pages/emr-manager.blade.php`
  - `resources/views/livewire/pages/appointments-manager.blade.php`
  - `resources/views/livewire/pages/schedules-manager.blade.php`
  - `resources/views/livewire/pages/patient-manager.blade.php`
  - `resources/views/livewire/pages/employee-manager.blade.php`
  - `resources/views/livewire/pages/inventory-manager.blade.php`
  - `resources/views/livewire/pages/department-manager.blade.php`
  - `resources/views/livewire/pages/services-manager.blade.php`
  - `app/Http/Controllers/ExportController.php`
- **Detail Perubahan:**
  1. **Alur Input & Edit EMR oleh Dokter/Perawat:**
     - Dokter dan Perawat kini dapat menyimpan EMR meskipun tanda-tanda vital opsional (seperti suhu tubuh, tekanan darah, atau detak jantung) dikosongkan tanpa memicu *Server Error 500*, serta dapat mengedit kembali EMR yang telah tersimpan.
     - Jika sebuah kunjungan sudah memiliki EMR sebelumnya, menekan tombol input EMR pada kunjungan tersebut otomatis mengalihkan staf medis ke mode *Edit EMR* untuk memperbarui data yang ada.
  2. **Alur Pembayaran Sebelum Pemeriksaan Medis (Pencegahan EMR Null / 404):**
     - Apabila Admin memproses pelunasan pembayaran (`Bayar`) ketika status kunjungan masih `pending`, sistem secara otomatis mengubah status kunjungan tersebut menjadi `confirmed`. Dengan demikian, kunjungan tersebut langsung muncul pada antrean **"Pemeriksaan Aktif (Perlu EMR)"** di halaman EMR dan Dasbor Dokter/Perawat.
     - Admin tidak dapat menekan tombol **"Selesaikan"** (`completeAppointment`) sebelum Dokter/Perawat mengisi data EMR untuk kunjungan tersebut (sistem akan menampilkan notifikasi peringatan bahwa EMR belum diisi).
     - Pada modal **"Rincian Tagihan (Invoice)"** di halaman pemesanan, sistem menampilkan indikator status EMR: jika EMR sudah diisi, muncul tombol **"Cetak Rekam Medis (EMR)"**; jika pembayaran sudah dilakukan tetapi pemeriksaan medis belum dilakukan, muncul badge **"EMR Belum Tersedia (Menunggu Pemeriksaan)"**.
     - Jika URL cetak PDF EMR diakses ketika EMR belum dibuat, sistem mengarahkan pengguna kembali ke halaman EMR dengan pesan peringatan *toast* alih-alih menampilkan halaman *Error 404*.
  3. **Alur Pembaruan Email Pasien oleh Superadmin/Admin:**
     - Ketika Superadmin/Admin memperbarui alamat email atau nama pasien pada halaman manajemen pasien, sistem memvalidasi bahwa email baru belum dipakai akun lain di tabel `users` dan secara otomatis memperbarui email login pasien di tabel `users` apabila pasien tersebut sudah memiliki akun terdaftar (`Sudah Diklaim`). Pasien dapat langsung login menggunakan email barunya.
  4. **Alur Pembuatan Jadwal & Pemilihan Sesi Jam Booking:**
     - Pembuatan jadwal shift dokter kini selalu menghasilkan slot sesi di tabel `employee_sessions` berdasarkan jam mulai, jam selesai, durasi per sesi, dan kapasitas sesi.
     - Apabila terdapat jadwal shift lama yang dibuat tanpa sesi, saat pasien atau admin memilih staf pemeriksa pada form booking (atau saat admin membuka modal *"Lihat Sesi"*), sistem otomatis men-generate slot sesi jam secara *on-the-fly* sehingga dropdown **"Pilih Sesi Jam"** selalu menampilkan jam praktek yang tersedia.
  5. **Alur Pencarian Data Real-Time:**
     - Pencarian pada seluruh tabel (Karyawan, Master Obat, Batch Stok, Pasien, Jadwal Kerja, Pemesanan, Rekam Medis, Departemen, dan Layanan) kini bekerja secara *case-insensitive* (tidak membedakan huruf besar/kecil) dan otomatis mengembalikan tampilan tabel ke halaman pertama (*reset pagination*) saat kata kunci diketik.

### [2026-11-21 / Bagian 2: Validasi & Logika Bisnis (Business Logic)]
- **Ringkasan:** Penambahan aturan bisnis pada pembatasan jam operasional booking hari-H, proteksi penghapusan pasien yang telah memiliki akun aktif, sinkronisasi kapasitas dan durasi sesi shift dokter (60 menit/sesi), serta penyederhanaan metode pembayaran menjadi Tunai.
- **File Terdampak:**
  - `resources/views/livewire/pages/appointments-manager.blade.php`
  - `resources/views/livewire/pages/patient-manager.blade.php`
  - `resources/views/livewire/pages/schedules-manager.blade.php`
- **Detail Perubahan:**
  1. **Alur Restriksi Jam Operasional Booking Pasien:**
     - Saat pasien atau admin memilih tanggal kunjungan untuk **hari ini**, sistem secara otomatis menyembunyikan staf medis yang jam shift kerjanya sudah berakhir pada hari tersebut.
     - Pada dropdown **"Pilih Sesi Jam"**, seluruh slot sesi yang jam mulainya sudah terlewat dari waktu saat ini (`Carbon::now()`) otomatis difilter dan tidak ditampilkan.
     - Apabila pengguna membiarkan form terbuka hingga jam sesi terlewat lalu menekan **"Konfirmasi Booking"**, validasi server menolak penyimpanan, memuat ulang daftar sesi yang masih tersedia, dan menampilkan pesan error bahwa sesi jam praktek yang dipilih sudah lewat.
  2. **Alur Proteksi Penghapusan Pasien Aktif:**
     - Pada tabel manajemen pasien, pasien yang masih berstatus **"Offline (Belum Registrasi)"** (`userid == null`) tetap dapat dihapus jika terjadi kesalahan input.
     - Sebaliknya, pasien yang berstatus **"Sudah Diklaim"** (`userid != null`) memiliki tombol hapus yang terkunci (*disabled*) dan dilindungi di sisi server agar riwayat akun serta rekam medis pasien aktif tidak dapat dihapus.
  3. **Alur Validasi Kapasitas & Durasi Sesi Shift Dokter:**
     - Saat Admin menentukan Jam Mulai, Jam Selesai, dan Durasi Per Sesi (standar **60 menit**), sistem secara *real-time* menghitung dan menampilkan jumlah maksimal slot sesi yang dapat ditampung dalam rentang shift tersebut (contoh: shift `08:00 - 12:00` dengan durasi `60 menit` = maksimal `4 slot sesi`).
     - Sistem menolak penyimpanan jadwal apabila rentang jam kerja kurang dari durasi 1 sesi atau apabila kapasitas sesi yang dimasukkan melebihi jumlah slot waktu yang tersedia.
     - Setiap slot sesi yang di-generate kini memiliki keterangan rentang jam yang jelas (misal: `Sesi 1 (08:00 - 09:00 WIB)`), dan perubahan jam kerja pada jadwal yang belum memiliki booking aktif akan otomatis memperbarui slot sesi antreannya.
  4. **Alur Pembayaran Tunai:**
     - Saat memproses pelunasan tagihan pada modal **"Simpan Pembayaran"**, metode pembayaran kini disederhanakan menjadi hanya **Tunai**.

### [2026-11-21 / Bagian 3: Hak Akses & Peran Pengguna (Role & Access Control)]
- **Ringkasan:** Penyesuaian hak akses peran dan visibilitas menu navigasi untuk Superadmin, Admin, Dokter, Perawat, dan Pasien.
- **File Terdampak:**
  - `app/Providers/AppServiceProvider.php`
  - `resources/views/components/sidebar.blade.php`
  - `resources/views/livewire/pages/employee-manager.blade.php`
  - `resources/views/livewire/pages/department-manager.blade.php`
  - `resources/views/livewire/pages/inventory-manager.blade.php`
  - `resources/views/livewire/pages/dashboard.blade.php`
- **Detail Perubahan:**
  1. **Alur Akses Modul Karyawan (Superadmin vs Admin):**
     - **Superadmin** memegang kendali penuh (*Full CRUD*) untuk menambah, mengubah, dan menghapus akun serta biodata karyawan (Admin, Dokter, dan Perawat).
     - **Admin** kini mengakses halaman Karyawan dalam mode **Read-Only** (hanya melihat daftar staf dan mencari data staf menggunakan *search bar* tanpa tombol Tambah, Ubah, atau Hapus).
  2. **Alur Navigasi & Akses Data Obat untuk Dokter dan Perawat:**
     - Menu **Departemen** telah dihapus dari sidebar dan diblokir aksesnya untuk role **Dokter** dan **Perawat**.
     - Menu **Data Obat** ditambahkan pada sidebar serta pintasan kartu *Layanan Klinis* di Dasbor Dokter dan Perawat. Melalui menu ini, Dokter dan Perawat dapat melihat daftar Master Obat maupun Batch Stok Fisik serta melakukan pencarian obat secara *Read-Only* (tanpa tombol modifikasi data atau penyesuaian stok).
  3. **Alur Navigasi Dashboard Pasien:**
     - Menu **Departemen** telah dihapus dari sidebar navigasi **Pasien**, sehingga Pasien hanya melihat menu yang relevan dengan pelayanannya (Beranda, Pemesanan, Rekam Medis, dan Profil).

### [2026-11-21 / Bagian 4: Antarmuka (UI/UX) & Lokalisasi Bahasa]
- **Ringkasan:** Penyempurnaan pengalaman pengguna (UX) melalui dialog peringatan informatif saat Dokter memproses pembayaran sebelum persetujuan Admin, penyeragaman istilah menu navigasi dan lokalisasi Bahasa Indonesia di seluruh antarmuka, serta sinkronisasi identitas branding klinik.
- **File Terdampak:**
  - `app/helpers.php`
  - `lang/id/*.php`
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
  1. **Alur Peringatan (*Alert Dialog*) Pembayaran oleh Dokter/Perawat:**
     - Apabila Dokter atau Perawat menekan tombol **"Bayar"** pada pendaftaran kunjungan *Homecare* yang statusnya masih **Menunggu** (*Pending* / belum disetujui Admin), sistem tidak lagi menampilkan layar error *403 Unauthorized*, melainkan membuka dialog peringatan informatif (**"Menunggu Persetujuan Admin"**) yang menjelaskan bahwa pendaftaran harus disetujui Admin terlebih dahulu.
     - Setelah pendaftaran *Homecare* disetujui oleh Admin (**Disetujui**), Dokter atau Perawat dapat menekan tombol **"Bayar"** dan menyelesaikan konfirmasi pembayaran tunai di lokasi pasien dengan lancar.
  2. **Alur Navigasi & Penamaan Menu Baru:**
     - Menu **Pemesanan** pada sidebar kini bernama **Pendaftaran Pasien**.
     - Menu **Pasien Manual** pada sidebar kini bernama **Data Pasien**.
     - Menu **Departments** pada sidebar kini bernama **Departemen**.
  3. **Alur Tampilan Bahasa Indonesia Menyeluruh:**
     - Seluruh label peran pengguna di Dasbor, Tabel Karyawan, dan Profil kini ditampilkan dalam Bahasa Indonesia (**Dokter**, **Perawat**, **Pasien**, **Admin**, **Superadmin**) beserta jabatan (**Manajer**, **Supervisor**, **Staf**) dan status kunjungan/pembayaran (**Menunggu**, **Disetujui**, **Selesai**, **Dibatalkan**, **Lunas**, **Belum Bayar**).
     - Seluruh pesan kesalahan validasi formulir dan autentikasi otomatis disajikan dalam Bahasa Indonesia.
  4. **Alur Sinkronisasi Branding Klinik:**
     - Perubahan nama klinik pada menu **Info Landing** (`/pages/landing`) kini secara otomatis memperbarui nama dan inisial logo klinik pada Navigation Bar dan Footer di Landing Page, header Sidebar aplikasi, halaman Login/Registrasi, hingga kop surat dokumen PDF EMR dan Invoice.

### [2026-11-21 / Bagian 5: Pelaporan & Manajemen Data (Reporting & Data Limit)]
- **Ringkasan:** Penambahan alur pusat pelaporan klinik terpadu dengan filter tanggal dan ekspor multi-format (PDF & Excel), serta penerapan filter rentang tanggal dan batas tampilan data (*pagination data limit*) pada halaman Pendaftaran Pasien dan Rekam Medis.
- **File Terdampak:**
  - `app/Providers/AppServiceProvider.php`
  - `app/Http/Controllers/ExportController.php`
  - `routes/web.php`
  - `resources/views/components/sidebar.blade.php`
  - `resources/views/exports/report-pdf.blade.php`
  - `resources/views/exports/report-excel.blade.php`
  - `resources/views/livewire/pages/reports-manager.blade.php`
  - `resources/views/livewire/pages/appointments-manager.blade.php`
  - `resources/views/livewire/pages/emr-manager.blade.php`
- **Detail Perubahan:**
  1. **Alur Penggunaan Pusat Pelaporan & Ekspor Data (`/pages/reports`):**
     - Staf dan Admin dapat membuka menu **Laporan Klinik** di sidebar dan memilih salah satu dari 4 kategori laporan: **Laporan Kunjungan Pasien**, **Laporan Transaksi**, **Laporan Rekam Medis (EMR)**, atau **Laporan Obat & Inventaris**.
     - Pengguna dapat memfilter data berdasarkan rentang tanggal (**Dari Tanggal** s/d **Sampai Tanggal**), menggunakan tombol filter cepat (**Hari Ini**, **Minggu Ini**, **Bulan Ini**), mencari kata kunci spesifik, memfilter status, serta mengatur jumlah baris per halaman (**5, 10, 25, 50, atau 100 data/halaman**).
     - Saat pengguna menekan tombol **Export PDF** atau **Export Excel (.xls)**, sistem mengunduh dokumen laporan resmi sesuai dengan filter tanggal dan kata kunci yang sedang aktif.
  2. **Alur Filter Rentang Tanggal & Batas Tampilan Data pada Pendaftaran Pasien & EMR:**
     - Pada halaman **Pendaftaran Pasien** (`/pages/appointments`) dan **Rekam Medis** (`/pages/emr`), pengguna kini dapat menyaring daftar pemeriksaan berdasarkan rentang tanggal (`Dari Tanggal` - `Sampai Tanggal`), memilih jumlah data per halaman (`Tampilkan Data: 5 / 10 / 25 / 50 / 100`), melihat indikator jumlah data (`Menampilkan X - Y dari Z data`), serta langsung mengekspor daftar hasil filter tersebut ke PDF atau Excel.






