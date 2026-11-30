<?php

namespace Database\Seeders;

use App\Models\User;
// use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // 1. Seed Departments
        $deptGeneral = \App\Models\Department::create([
            'code' => 'GEN',
            'name' => 'Poli Umum',
            'is_active' => true,
        ]);

        $deptPedi = \App\Models\Department::create([
            'code' => 'PED',
            'name' => 'Poli Anak',
            'is_active' => true,
        ]);

        $deptDent = \App\Models\Department::create([
            'code' => 'DEN',
            'name' => 'Poli Gigi',
            'is_active' => true,
        ]);

        // 2. Seed Users
        $superadminUser = \App\Models\User::create([
            'name' => 'Super Administrator',
            'username' => 'superadmin',
            'email' => 'superadmin@clinic.com',
            'password' => \Illuminate\Support\Facades\Hash::make('password123'),
            'role' => 'superadmin',
            'is_active' => true,
        ]);

        $adminUser = \App\Models\User::create([
            'name' => 'Administrator',
            'username' => 'admin',
            'email' => 'admin@clinic.com',
            'password' => \Illuminate\Support\Facades\Hash::make('password123'),
            'role' => 'admin',
            'is_active' => true,
        ]);

        $doctorUser = \App\Models\User::create([
            'name' => 'Dr. H. Budi Utomo, Sp.A',
            'username' => 'drbudi',
            'email' => 'doctor@clinic.com',
            'password' => \Illuminate\Support\Facades\Hash::make('password123'),
            'role' => 'doctor',
            'is_active' => true,
        ]);

        $nurseUser = \App\Models\User::create([
            'name' => 'Suster Amelia, A.Md.Kep',
            'username' => 'nurseamelia',
            'email' => 'nurse@clinic.com',
            'password' => \Illuminate\Support\Facades\Hash::make('password123'),
            'role' => 'nurse',
            'is_active' => true,
        ]);

        $patientUser = \App\Models\User::create([
            'name' => 'Ahmad Subagjo',
            'username' => 'ahmad',
            'email' => 'patient@clinic.com',
            'password' => \Illuminate\Support\Facades\Hash::make('password123'),
            'role' => 'patient',
            'is_active' => true,
        ]);

        // 3. Seed Employees
        \App\Models\Employee::create([
            'userid' => $superadminUser->id,
            'full_name' => $superadminUser->name,
            'phone_number' => '081234567893',
            'department' => $deptGeneral->id,
            'position' => 'manager',
        ]);

        \App\Models\Employee::create([
            'userid' => $adminUser->id,
            'full_name' => $adminUser->name,
            'phone_number' => '081234567892',
            'department' => $deptGeneral->id,
            'position' => 'manager',
        ]);

        $doctorEmp = \App\Models\Employee::create([
            'userid' => $doctorUser->id,
            'full_name' => $doctorUser->name,
            'phone_number' => '081234567890',
            'department' => $deptPedi->id,
            'position' => 'staff',
        ]);

        $nurseEmp = \App\Models\Employee::create([
            'userid' => $nurseUser->id,
            'full_name' => $nurseUser->name,
            'phone_number' => '081234567891',
            'department' => $deptGeneral->id,
            'position' => 'staff',
        ]);

        // Seed Employee Docs
        \App\Models\EmployeeDoc::create([
            'employee_id' => $doctorEmp->id,
            'sip_number' => 'SIP/2026/10294-A',
            'sip_doc' => 'sip_drbudi.pdf',
            'certificate_degree' => 'Spesialis Anak - UI',
        ]);

        \App\Models\EmployeeDoc::create([
            'employee_id' => $nurseEmp->id,
            'sip_number' => 'SIPN/2026/98212',
            'sip_doc' => 'sip_amelia.pdf',
            'certificate_degree' => 'D3 Keperawatan - Poltekkes',
        ]);

        // 4. Seed Patients
        $patient = \App\Models\Patient::create([
            'userid' => $patientUser->id,
            'medical_number' => 'MR2026071500001',
            'full_name' => 'Ahmad Subagjo',
            'identity_number' => '3171012345670001', // NIK
            'alias' => 'tuan',
            'birthdate' => '1990-08-15',
            'religion' => 'Islam',
            'marital' => 'Menikah',
            'education_level' => 'Sarjana',
            'gender' => 'man',
            'phone_number' => '081399998888',
            'email' => $patientUser->email,
        ]);

        // Seed Patient Contacts & Addresses
        \App\Models\PatientContact::create([
            'patient_id' => $patient->id,
            'name' => 'Siti Aminah',
            'status' => 'Istri',
            'phone' => '081399998889',
            'is_primary' => true,
        ]);

        \App\Models\PatientAddress::create([
            'patient_id' => $patient->id,
            'type' => 'ktp',
            'detail' => 'Jl. Kemang Raya No. 42, RT 02/RW 05, Jakarta Selatan',
            'is_primary' => true,
        ]);

        // 5. Seed Services
        $serviceClinic = \App\Models\Service::create([
            'name' => 'Pemeriksaan Kesehatan Anak (Klinik)',
            'base_price' => 150000.00,
            'is_homecare_eligible' => false,
            'homecare_travel_fee' => 0.00,
            'is_active' => true,
        ]);

        $serviceHomecare = \App\Models\Service::create([
            'name' => 'Pemeriksaan Kesehatan Anak (Homecare)',
            'base_price' => 200000.00,
            'is_homecare_eligible' => true,
            'homecare_travel_fee' => 75000.00,
            'is_active' => true,
        ]);

        // 6. Seed Medicines & Inventories
        $medParacetamol = \App\Models\ClinicMedicine::create([
            'name' => 'Paracetamol Syrup 120mg/5ml',
            'generic_name' => 'Paracetamol',
            'brand_name' => 'Sanmol',
            'type_dosage' => 'syrup',
            'strength_dosage' => '120mg/5ml',
            'unit' => 'botol',
            'description' => 'Obat penurun demam anak',
            'side_effects' => 'Mual jika dosis berlebih',
            'contraindications' => 'Hipersensitivitas terhadap paracetamol',
            'use_prescription' => false,
        ]);

        $inventoryParacetamol = \App\Models\ClinicInventory::create([
            'medicine_id' => $medParacetamol->id,
            'batch_number' => 'B202607A',
            'expired' => '2028-07-15',
            'stock' => 50,
            'min_stock' => 5,
            'price_purchase' => 12000.00,
            'price_sale' => 18000.00,
            'date_create' => '2026-07-15',
            'date_purchase' => '2026-07-15',
        ]);

        // 7. Seed Schedules for Employee
        // Monday next week
        $nextMonday = \Illuminate\Support\Carbon::now()->next(\Illuminate\Support\Carbon::MONDAY);
        $sched1 = \App\Models\EmployeeSchedule::create([
            'employee_id' => $doctorEmp->id,
            'type' => 'hybrid',
            'shift_date' => $nextMonday->toDateString(),
            'start_time' => '08:00:00',
            'end_time' => '12:00:00',
            'max_session' => 4,
            'per_session' => 60,
        ]);

        // Seed some Sessions
        \App\Models\EmployeeSession::create([
            'schedule_id' => $sched1->id,
            'start_time' => '08:00:00',
            'note' => 'Sesi Pagi 1',
        ]);
        \App\Models\EmployeeSession::create([
            'schedule_id' => $sched1->id,
            'start_time' => '09:00:00',
            'note' => 'Sesi Pagi 2',
        ]);

        // 8. Seed Landing Settings
        \App\Models\LandingSetting::create([
            'hero_title' => 'CareFlow Clinic & Homecare',
            'hero_subtitle' => 'Layanan Kesehatan Modern Langsung ke Rumah Anda',
            'about_us_text' => 'Kami melayani kesehatan Anda baik di dalam klinik maupun kunjungan rumah (homecare) dengan tenaga medis terpercaya.',
            'contact_phone' => '021-12345678',
            'contact_email' => 'info@careflow.com',
            'clinic_address' => 'Jl. Kebon Jeruk No. 10, Jakarta Barat',
            'is_active' => true,
        ]);
    }
}
