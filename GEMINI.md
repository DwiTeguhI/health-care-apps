# Project Instructions: Clinic Management System (In-Clinic & Homecare O2O)

## 1. Project Overview
Build a comprehensive Clinic Management System that handles both standard in-clinic visits and Online-to-Offline (O2O) homecare medical checkups. The application must seamlessly connect scheduling logistics, clinical workflows, and financial transactions.

## 2. Technology Stack
- **Backend Framework:** Laravel v11
- **Frontend/Reactivity:** Livewire v3
- **Styling:** Tailwind CSS v3 (SaaS-style modern UI, highly responsive)
- **Database:** PostgreSQL (Strictly use UUIDs for primary keys)

## 3. Core Modules & Workflows
The system is divided into five interconnected modules:
1. **User & Profile Management:** Handles authentication and role-based access (`admin`, `doctor`, `nurse`, `patient`). Profiles must capture default addresses for dispatching homecare staff.
2. **Service & Inventory Catalog:** Defines medical services offered. Each service must indicate if it is eligible for homecare and store both the base price and homecare travel fees.
3. **Scheduling & Capacity Engine:** Manages staff working blocks. Shifts must be tagged by location (`in_clinic`, `homecare`, or `hybrid`) and enforce session limits to prevent overlap and account for travel time.
4. **Booking & Transactions:** Links a patient, medical professional, and service. It handles cost calculation (base price + homecare fee) and payment statuses.
5. **Electronic Medical Records (EMR):** The clinical hub. Captures patient vitals (temperature, blood pressure, heart rate) on-site via mobile/tablet, alongside doctor diagnoses and clinical notes.

## 4. Database Schema Requirements (PostgreSQL)
Ensure migrations utilize constraints, foreign keys, and `UUID` primary keys. 

### A. Users & Profiles
- `users`: `user_id` (UUID), `email` (Unique), `password_hash`, `role` (ENUM: admin, doctor, nurse, patient), `created_at`.
- `profiles`: `profile_id` (UUID), `user_id` (FK), `first_name`, `last_name`, `phone_number`, `date_of_birth`, `gender`, `address` (Critical for homecare routing).

### B. Departments (Optional but recommended)
- `departments`: `department_id` (UUID), `department_name` (e.g., General Practice, Pediatrics), `description`, `head_of_department_id` (FK to users), `contact_number`, `operating_hours`.

### C. Services
- `services`: `service_id` (UUID), `service_name`, `description`, `base_price` (Decimal), `allows_homecare` (Boolean), `homecare_fee` (Decimal).

### D. Scheduling & Appointments
- `staff_schedules`: `schedule_id` (UUID), `staff_id` (FK to users), `day_of_week` (Int 1-7), `start_time` (Time), `end_time` (Time), `service_location` (Enum: in_clinic, homecare, hybrid), `max_sessions` (Int).
- `appointments`: `appointment_id` (UUID), `patient_id` (FK), `staff_id` (FK), `service_id` (FK), `appointment_date`, `start_time`, `end_time`, `type` (Enum: in_clinic, homecare), `status` (Enum: pending, confirmed, completed, cancelled), `total_amount` (Decimal).

### E. Electronic Medical Records (EMR)
- `medical_records`: `record_id` (UUID), `appointment_id` (FK), `patient_id` (FK), `doctor_id` (FK), `chief_complaint`, `clinical_notes`, `diagnosis_code`, `status` (draft, finalized).
- `patient_vitals`: `vital_id` (UUID), `record_id` (FK), `temperature`, `blood_pressure`, `heart_rate`, `weight_kg`.
- `prescriptions`: `prescription_id` (UUID), `record_id` (FK), `medication_name`, `dosage`, `frequency`, `duration_days`, `instructions`.

## 5. UI/UX & Livewire Implementation Guidelines
- **Responsive Datatables:** All listing pages (e.g., Departments, Appointments, Patient Records) must use Tailwind CSS tables wrapped in `overflow-x-auto` for horizontal scrolling on mobile. 
- **Real-Time Interactivity:** Utilize Livewire v3 for real-time search filters, pagination, and modal toggles (e.g., Edit/Delete actions) without page reloads.
- **SaaS Aesthetics:** Use clear badge indicators for statuses (e.g., Emerald Green for Homecare services/appointments) and standard icon sets (like Lucide or Heroicons) for action columns (Edit/Trash).
- **Mobile-First for EMR:** The UI for `patient_vitals` must be heavily optimized for mobile and tablet browsers, as nurses/doctors will input this data on the go during homecare visits.

## 6. Development Execution Steps for AI
1. **Setup & Configuration:** Initialize Laravel 11, configure PostgreSQL database, and install Livewire v3 & Tailwind CSS.
2. **Migrations & Models:** Generate all Migrations, Models, and Factories based on the schema above. Ensure UUID traits and relationships are properly defined.
3. **Seeding:** Create a seeder to populate Admin, Doctor, Nurse, and Patient roles alongside sample Services and Departments.
4. **Livewire Components:** Build out the CRUD components utilizing standard Livewire form objects and validation.
5. **Business Logic:** Implement location-based scheduling queries (ensuring doctors are only booked for homecare if their schedule allows) and dynamic pricing calculations.