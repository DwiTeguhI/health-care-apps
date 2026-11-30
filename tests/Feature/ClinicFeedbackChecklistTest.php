<?php

namespace Tests\Feature;

use App\Models\Appointment;
use App\Models\ClinicInventory;
use App\Models\ClinicMedicine;
use App\Models\Department;
use App\Models\Employee;
use App\Models\EmployeeSchedule;
use App\Models\EmployeeSession;
use App\Models\MedicalRecord;
use App\Models\Patient;
use App\Models\Service;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Hash;
use Livewire\Volt\Volt;
use Tests\TestCase;

class ClinicFeedbackChecklistTest extends TestCase
{
    use DatabaseTransactions;

    private function createTestEntities(): array
    {
        $superadmin = User::create([
            'name' => 'Superadmin Test',
            'username' => 'sa_' . uniqid(),
            'email' => 'sa_' . uniqid() . '@clinic.test',
            'password' => Hash::make('password123'),
            'role' => 'superadmin',
            'is_active' => true,
        ]);

        $admin = User::create([
            'name' => 'Admin Test',
            'username' => 'adm_' . uniqid(),
            'email' => 'adm_' . uniqid() . '@clinic.test',
            'password' => Hash::make('password123'),
            'role' => 'admin',
            'is_active' => true,
        ]);

        $doctorUser = User::create([
            'name' => 'dr. Hendra Wijaya',
            'username' => 'doc_' . uniqid(),
            'email' => 'doc_' . uniqid() . '@clinic.test',
            'password' => Hash::make('password123'),
            'role' => 'doctor',
            'is_active' => true,
        ]);

        $dept = Department::create([
            'code' => 'D' . random_int(100, 999),
            'name' => 'Poli Spesialis Test',
            'is_active' => true,
        ]);

        $doctorEmp = Employee::create([
            'userid' => $doctorUser->id,
            'full_name' => $doctorUser->name,
            'phone_number' => '081234567890',
            'department' => $dept->id,
            'position' => 'staff',
        ]);

        $patientUser = User::create([
            'name' => 'Pasien Aktif Test',
            'username' => 'pat_' . uniqid(),
            'email' => 'pat_' . uniqid() . '@clinic.test',
            'password' => Hash::make('password123'),
            'role' => 'patient',
            'is_active' => true,
        ]);

        $patient = Patient::create([
            'userid' => $patientUser->id,
            'medical_number' => 'MRTEST' . random_int(10000, 99999),
            'full_name' => 'Pasien Aktif Test',
            'identity_number' => (string) random_int(1000000000000000, 9999999999999999),
            'alias' => 'tuan',
            'birthdate' => '1992-04-10',
            'religion' => 'Islam',
            'marital' => 'Menikah',
            'education_level' => 'Sarjana',
            'gender' => 'man',
            'phone_number' => '081311112222',
            'email' => $patientUser->email,
        ]);

        $serviceHomecare = Service::create([
            'name' => 'Layanan Homecare Test',
            'base_price' => 200000,
            'is_homecare_eligible' => true,
            'homecare_travel_fee' => 50000,
            'is_active' => true,
        ]);

        return compact('superadmin', 'admin', 'doctorUser', 'doctorEmp', 'dept', 'patientUser', 'patient', 'serviceHomecare');
    }

    public function test_emr_submission_with_empty_vitals_does_not_throw_500_error(): void
    {
        $entities = $this->createTestEntities();

        $appointment = Appointment::create([
            'patient_id' => $entities['patient']->id,
            'employee_id' => $entities['doctorEmp']->id,
            'service_id' => $entities['serviceHomecare']->id,
            'type' => 'homecare',
            'appointment_date' => Carbon::tomorrow()->toDateString(),
            'appointment_time' => '09:00:00',
            'status' => 'confirmed',
            'homecare_address' => 'Jl. Melati No. 10',
        ]);

        Transaction::create([
            'appointment_id' => $appointment->id,
            'subtotal_amount' => 200000,
            'travel_fee_amount' => 50000,
            'total_amount' => 250000,
            'payment_status' => 'unpaid',
        ]);

        $this->actingAs($entities['doctorUser']);

        $component = Volt::test('pages.emr-manager')
            ->call('openWriteEMR', $appointment->id)
            ->set('c_blood_pressure', '')
            ->set('c_heart_rate', '')
            ->set('c_temperature', '')
            ->set('c_symptoms', 'Demam dan batuk ringan')
            ->set('c_diagnoses', 'ISPA Ringan')
            ->set('c_doctor_notes', 'Istirahat cukup')
            ->call('store');

        $component->assertHasNoErrors();

        $this->assertDatabaseHas('medical_records', [
            'appointment_id' => $appointment->id,
            'diagnoses' => 'ISPA Ringan',
            'blood_pressure' => null,
            'heart_rate' => null,
            'temperature' => null,
        ]);

        $this->assertSame('completed', $appointment->fresh()->status);
    }

    public function test_payment_before_medical_exam_auto_confirms_and_handles_null_emr_safely(): void
    {
        $entities = $this->createTestEntities();

        $appointment = Appointment::create([
            'patient_id' => $entities['patient']->id,
            'employee_id' => $entities['doctorEmp']->id,
            'service_id' => $entities['serviceHomecare']->id,
            'type' => 'in_clinic',
            'appointment_date' => Carbon::tomorrow()->toDateString(),
            'appointment_time' => '10:00:00',
            'status' => 'pending',
        ]);

        $tx = Transaction::create([
            'appointment_id' => $appointment->id,
            'subtotal_amount' => 200000,
            'travel_fee_amount' => 0,
            'total_amount' => 200000,
            'payment_status' => 'unpaid',
        ]);

        $this->actingAs($entities['admin']);

        // Admin pays before medical examination is performed
        Volt::test('pages.appointments-manager')
            ->call('openPaymentModal', $appointment->id)
            ->call('submitPayment')
            ->assertHasNoErrors();

        $this->assertSame('paid', $tx->fresh()->payment_status);
        $this->assertSame('Tunai', $tx->fresh()->payment_method);
        $this->assertSame('confirmed', $appointment->fresh()->status);

        // Accessing export EMR when EMR is null redirects safely instead of throwing 404
        $response = $this->actingAs($entities['admin'])->get(route('export.emr', 99999999));
        $response->assertRedirect(route('emr'));
    }

    public function test_patient_email_update_by_superadmin_syncs_with_users_table(): void
    {
        $entities = $this->createTestEntities();
        $patient = $entities['patient'];
        $patientUser = $entities['patientUser'];
        $newEmail = 'updated_' . uniqid() . '@clinic.test';

        $this->actingAs($entities['superadmin']);

        Volt::test('pages.patient-manager')
            ->call('edit', $patient->id)
            ->set('email', $newEmail)
            ->set('address', 'Jl. Baru No. 99')
            ->call('update')
            ->assertHasNoErrors();

        $this->assertSame($newEmail, $patient->fresh()->email);
        $this->assertSame($newEmail, $patientUser->fresh()->email);
    }

    public function test_active_patient_cannot_be_deleted(): void
    {
        $entities = $this->createTestEntities();
        $activePatient = $entities['patient'];

        $this->actingAs($entities['superadmin']);

        Volt::test('pages.patient-manager')
            ->call('confirmDelete', $activePatient->id)
            ->assertSet('showDeleteModal', false);

        $this->assertNotNull($activePatient->fresh());
    }

    public function test_schedule_without_auto_generate_still_populates_sessions_and_validates_capacity(): void
    {
        $entities = $this->createTestEntities();
        $this->actingAs($entities['admin']);

        $shiftDate = Carbon::tomorrow()->addDays(2)->toDateString();

        // 1. Test exceeding session capacity fails validation (08:00 - 10:00 with 60m/session = max 2 sessions)
        Volt::test('pages.schedules-manager')
            ->set('employee_id', $entities['doctorEmp']->id)
            ->set('type', 'hybrid')
            ->set('shift_date', $shiftDate)
            ->set('start_time', '08:00')
            ->set('end_time', '10:00')
            ->set('per_session', 60)
            ->set('max_session', 5)
            ->call('store')
            ->assertHasErrors(['max_session']);

        // 2. Test valid schedule creation generates sessions even if auto_generate is false
        Volt::test('pages.schedules-manager')
            ->set('employee_id', $entities['doctorEmp']->id)
            ->set('type', 'hybrid')
            ->set('shift_date', $shiftDate)
            ->set('start_time', '08:00')
            ->set('end_time', '10:00')
            ->set('per_session', 60)
            ->set('max_session', 2)
            ->set('auto_generate', false)
            ->call('store')
            ->assertHasNoErrors();

        $schedule = EmployeeSchedule::where('employee_id', $entities['doctorEmp']->id)
            ->where('shift_date', $shiftDate)
            ->first();

        $this->assertNotNull($schedule);
        $this->assertCount(2, $schedule->sessions);
    }

    public function test_past_session_hours_on_today_cannot_be_booked(): void
    {
        $entities = $this->createTestEntities();
        $today = Carbon::today()->toDateString();

        $schedule = EmployeeSchedule::create([
            'employee_id' => $entities['doctorEmp']->id,
            'type' => 'hybrid',
            'shift_date' => $today,
            'start_time' => '00:01:00',
            'end_time' => '23:59:00',
            'max_session' => 2,
            'per_session' => 60,
        ]);

        // Past session at 00:01 today
        $pastSession = EmployeeSession::create([
            'schedule_id' => $schedule->id,
            'start_time' => '00:01:00',
            'note' => 'Sesi Lewat',
        ]);

        $this->actingAs($entities['patientUser']);

        // Attempting to book a past session today must fail validation on c_session_id
        Volt::test('pages.appointments-manager')
            ->set('c_patient_id', $entities['patient']->id)
            ->set('c_service_id', $entities['serviceHomecare']->id)
            ->set('c_type', 'in_clinic')
            ->set('c_appointment_date', $today)
            ->set('c_employee_id', $entities['doctorEmp']->id)
            ->set('c_session_id', $pastSession->id)
            ->call('store')
            ->assertHasErrors(['c_session_id']);
    }

    public function test_role_based_access_control_and_doctor_payment_alert_dialog(): void
    {
        $entities = $this->createTestEntities();

        // 1. Admin has Read-Only access to Employees (cannot store new employee)
        $this->actingAs($entities['admin']);
        $empComp = Volt::test('pages.employee-manager');
        $this->assertFalse($empComp->get('canManage'));

        // 2. Superadmin has full CRUD access to Employees
        $this->actingAs($entities['superadmin']);
        $saEmpComp = Volt::test('pages.employee-manager');
        $this->assertTrue($saEmpComp->get('canManage'));

        // 3. Doctor can view Inventory (Read-Only) and cannot access Departments
        $this->actingAs($entities['doctorUser']);
        $this->get(route('inventory'))->assertOk();
        $this->get(route('departments'))->assertForbidden();

        // 4. Patient cannot access Departments
        $this->actingAs($entities['patientUser']);
        $this->get(route('departments'))->assertForbidden();

        // 5. Doctor clicking Pay on pending homecare appointment triggers informative Alert Dialog instead of 403
        $pendingHomecare = Appointment::create([
            'patient_id' => $entities['patient']->id,
            'employee_id' => $entities['doctorEmp']->id,
            'service_id' => $entities['serviceHomecare']->id,
            'type' => 'homecare',
            'appointment_date' => Carbon::tomorrow()->toDateString(),
            'appointment_time' => '10:00:00',
            'status' => 'pending',
            'homecare_address' => 'Jl. Melati No. 10',
        ]);

        $this->actingAs($entities['doctorUser']);
        Volt::test('pages.appointments-manager')
            ->call('openPaymentModal', $pendingHomecare->id)
            ->assertSet('showAlertModal', true)
            ->assertSet('showPaymentModal', false);
    }

    public function test_reports_module_and_exports_work_for_all_report_types(): void
    {
        $entities = $this->createTestEntities();
        $this->actingAs($entities['admin']);

        $this->get(route('reports'))->assertOk();

        Volt::test('pages.reports-manager')
            ->set('activeReport', 'appointments')
            ->set('perPage', 25)
            ->call('setQuickPeriod', 'month')
            ->assertHasNoErrors();

        foreach (['appointments', 'transactions', 'emr', 'medicines'] as $reportType) {
            $pdfResponse = $this->get(route('export.report', ['type' => $reportType, 'format' => 'pdf']));
            $pdfResponse->assertOk();

            $excelResponse = $this->get(route('export.report', ['type' => $reportType, 'format' => 'excel']));
            $excelResponse->assertOk();
        }
    }
}

