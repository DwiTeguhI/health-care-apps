<?php

use function Livewire\Volt\{state, rules, computed, action, layout, mount, uses, updated};
use Livewire\WithPagination;
use App\Models\MedicalRecord;
use App\Models\Appointment;
use App\Models\Patient;
use App\Models\Employee;
use App\Models\ClinicMedicine;
use App\Models\ClinicInventory;
use App\Models\Transaction;
use App\Models\InvoiceItem;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Carbon;

layout('layouts.app');
uses([WithPagination::class]);

state([
    'search' => '',
    'dateFrom' => '',
    'dateTo' => '',
    'perPage' => 10,
    'pendingLimit' => 6,
    'role' => '',
    'currentPatient' => null,
    
    // Modal states
    'showCreateModal' => false,
    'showDetailModal' => false,
    'showEditModal' => false,

    // Form fields
    'c_appointment_id' => '',
    'c_patient_id' => '',
    'c_employee_id' => '',
    'c_blood_pressure' => '',
    'c_heart_rate' => '',
    'c_temperature' => '',
    'c_symptoms' => '',
    'c_diagnoses' => '',
    'c_doctor_notes' => '',

    // Medicine Selection fields
    'selected_medicine_id' => '',
    'selected_medicine_qty' => 1,
    'selected_medicine_instruction' => '3x1 sehari',
    'prescribed_medicines' => [],

    'editingRecord' => null,
    'detailRecord' => null,
]);

$medicines = computed(function () {
    return ClinicMedicine::orderBy('name')->get();
});

mount(function () {
    $this->role = Auth::user()->role;
    if ($this->role === 'patient') {
        $this->currentPatient = Patient::where('userid', Auth::id())->first();
    }
});

updated([
    'search' => function () {
        $this->resetPage();
    },
    'dateFrom' => function () {
        $this->resetPage();
    },
    'dateTo' => function () {
        $this->resetPage();
    },
    'perPage' => function () {
        $this->resetPage();
    },
]);

$resetFilters = action(function () {
    $this->reset(['search', 'dateFrom', 'dateTo']);
    $this->perPage = 10;
    $this->resetPage();
});

$records = computed(function () {
    $query = MedicalRecord::with(['patient', 'employee', 'appointment.service']);

    if ($this->role === 'patient') {
        if ($this->currentPatient) {
            $query->where('patient_id', $this->currentPatient->id);
        } else {
            $query->where('patient_id', 0);
        }
    }

    if ($this->dateFrom) {
        $query->whereDate('created_at', '>=', $this->dateFrom);
    }

    if ($this->dateTo) {
        $query->whereDate('created_at', '<=', $this->dateTo);
    }

    $searchTerm = strtolower(trim((string) $this->search));
    if ($searchTerm !== '') {
        $like = '%' . $searchTerm . '%';
        $query->where(function ($subQuery) use ($like) {
            $subQuery->whereHas('patient', function ($q) use ($like) {
                $q->whereRaw('LOWER(full_name) LIKE ?', [$like])
                  ->orWhereRaw('LOWER(medical_number) LIKE ?', [$like])
                  ->orWhereRaw('LOWER(identity_number) LIKE ?', [$like]);
            })->orWhereHas('employee', function ($q) use ($like) {
                $q->whereRaw('LOWER(full_name) LIKE ?', [$like]);
            })->orWhereRaw('LOWER(COALESCE(diagnoses, \'\')) LIKE ?', [$like])
              ->orWhereRaw('LOWER(COALESCE(symptoms, \'\')) LIKE ?', [$like]);
        });
    }

    $limit = max(5, (int) ($this->perPage ?: 10));
    return $query->orderBy('created_at', 'desc')->paginate($limit);
});

// Appointments needing EMR (status is confirmed/completed, or already paid while pending, and has no EMR yet)
$pendingAppointments = computed(function () {
    if (in_array($this->role, ['patient'])) {
        return collect();
    }

    $query = Appointment::with(['patient', 'service', 'transaction'])
        ->where(function ($q) {
            $q->whereIn('status', ['confirmed', 'completed'])
              ->orWhere(function ($sub) {
                  $sub->where('status', 'pending')
                      ->whereHas('transaction', function ($tx) {
                          $tx->where('payment_status', 'paid');
                      });
              });
        })
        ->whereDoesntHave('medicalRecord');

    if ($this->dateFrom) {
        $query->whereDate('appointment_date', '>=', $this->dateFrom);
    }

    if ($this->dateTo) {
        $query->whereDate('appointment_date', '<=', $this->dateTo);
    }

    return $query->orderBy('appointment_date', 'asc')
        ->limit(max(3, (int) ($this->pendingLimit ?: 6)))
        ->get();
});

$canWriteEMR = computed(function () {
    return in_array($this->role, ['superadmin', 'admin', 'doctor', 'nurse']);
});

// Action: Open EMR writer for appointment
$openWriteEMR = action(function ($appointmentId) {
    if (!$this->canWriteEMR) {
        $this->dispatch('toast', message: 'Anda tidak memiliki akses untuk mengisi rekam medis.', type: 'error');
        return;
    }

    $appointment = Appointment::find($appointmentId);
    if (!$appointment) {
        $this->dispatch('toast', message: 'Data kunjungan tidak ditemukan.', type: 'error');
        return;
    }

    $this->c_appointment_id = $appointment->id;
    $this->c_patient_id = $appointment->patient_id;
    $this->c_employee_id = $appointment->employee_id;
    
    // Check if an EMR already exists for this appointment
    $existingRecord = MedicalRecord::where('appointment_id', $appointment->id)->first();
    if ($existingRecord) {
        $this->editingRecord = $existingRecord;
        $this->c_blood_pressure = $existingRecord->blood_pressure ?? '';
        $this->c_heart_rate = $existingRecord->heart_rate ?? '';
        $this->c_temperature = $existingRecord->temperature !== null ? (float) $existingRecord->temperature : '';
        $this->c_symptoms = $existingRecord->symptoms ?? '';
        $this->c_diagnoses = $existingRecord->diagnoses ?? '';
        $this->c_doctor_notes = $existingRecord->doctor_notes ?? '';
        $this->prescribed_medicines = [];
        $this->showEditModal = true;
        return;
    }

    // Reset form fields
    $this->c_blood_pressure = '';
    $this->c_heart_rate = '';
    $this->c_temperature = '';
    $this->c_symptoms = '';
    $this->c_diagnoses = '';
    $this->c_doctor_notes = '';
    $this->prescribed_medicines = [];
    $this->selected_medicine_id = '';
    $this->selected_medicine_qty = 1;
    $this->selected_medicine_instruction = '3x1 sehari';
    
    $this->showCreateModal = true;
});

// Action: Save EMR
$store = action(function () {
    if (!$this->canWriteEMR) {
        abort(403, 'Anda tidak memiliki akses untuk menyimpan rekam medis.');
    }

    // Normalize empty string inputs to null for nullable numeric/regex fields
    $this->c_blood_pressure = trim((string) $this->c_blood_pressure) !== '' ? trim((string) $this->c_blood_pressure) : null;
    $this->c_heart_rate = ($this->c_heart_rate !== '' && $this->c_heart_rate !== null) ? $this->c_heart_rate : null;
    $this->c_temperature = ($this->c_temperature !== '' && $this->c_temperature !== null) ? $this->c_temperature : null;
    $this->c_doctor_notes = trim((string) $this->c_doctor_notes) !== '' ? $this->c_doctor_notes : null;

    $this->validate([
        'c_appointment_id' => 'required|exists:appointments,id',
        'c_patient_id' => 'required|exists:patients,id',
        'c_employee_id' => 'required|exists:employees,id',
        'c_blood_pressure' => ['nullable', 'string', 'max:20', 'regex:/^\d{2,3}\/\d{2,3}$/'], // e.g. 120/80
        'c_heart_rate' => 'nullable|integer|min:30|max:250',
        'c_temperature' => 'nullable|numeric|min:30|max:45',
        'c_symptoms' => 'required|string',
        'c_diagnoses' => 'required|string',
        'c_doctor_notes' => 'nullable|string',
    ], [
        'c_blood_pressure.regex' => 'Format Tekanan Darah harus berupa TDS/TDD (misal: 120/80).',
        'c_heart_rate.integer' => 'Detak Jantung harus berupa angka.',
        'c_temperature.numeric' => 'Suhu Tubuh harus berupa angka desimal.',
        'c_symptoms.required' => 'Gejala / Keluhan Utama wajib diisi.',
        'c_diagnoses.required' => 'Diagnosa Medis wajib diisi.',
    ]);

    try {
        DB::transaction(function () {
            $heartRateVal = $this->c_heart_rate !== null ? (int) $this->c_heart_rate : null;
            $temperatureVal = $this->c_temperature !== null ? round((float) $this->c_temperature, 2) : null;

            // 1. Create or Update EMR safely (prevent unique constraint 500 error)
            MedicalRecord::updateOrCreate(
                ['appointment_id' => (int) $this->c_appointment_id],
                [
                    'patient_id' => (int) $this->c_patient_id,
                    'employee_id' => (int) $this->c_employee_id,
                    'blood_pressure' => $this->c_blood_pressure,
                    'heart_rate' => $heartRateVal,
                    'temperature' => $temperatureVal,
                    'symptoms' => $this->c_symptoms,
                    'diagnoses' => $this->c_diagnoses,
                    'doctor_notes' => $this->c_doctor_notes,
                ]
            );

            // 2. Set appointment as completed
            Appointment::where('id', $this->c_appointment_id)->update([
                'status' => 'completed',
            ]);

            // 3. Process Prescribed Medicines to Transaction
            $transaction = Transaction::where('appointment_id', $this->c_appointment_id)->first();
            if ($transaction && !empty($this->prescribed_medicines)) {
                $totalMedicinePrice = 0;
                foreach ($this->prescribed_medicines as $med) {
                    $qty = (int) ($med['qty'] ?? 1);
                    $price = (float) ($med['price'] ?? 0);
                    $itemTotal = $price * $qty;
                    $totalMedicinePrice += $itemTotal;

                    // Add to invoice_items
                    InvoiceItem::create([
                        'transaction_id' => $transaction->id,
                        'item_name' => 'Obat: ' . ($med['name'] ?? '') . ' ' . ($med['strength'] ?? ''),
                        'quantity' => $qty,
                        'unit_price' => $price,
                        'subtotal' => $itemTotal,
                    ]);

                    // Decrement inventory stock from earliest expiring batch with stock
                    $inventoryBatch = ClinicInventory::where('medicine_id', $med['id'])
                        ->where('stock', '>', 0)
                        ->orderBy('expired', 'asc')
                        ->first() ?? ClinicInventory::where('medicine_id', $med['id'])->first();

                    if ($inventoryBatch) {
                        $newStock = max(0, (int) $inventoryBatch->stock - $qty);
                        $inventoryBatch->update(['stock' => $newStock]);
                    }
                }

                if ($totalMedicinePrice > 0) {
                    $transaction->update([
                        'subtotal_amount' => (float) $transaction->subtotal_amount + $totalMedicinePrice,
                        'total_amount' => (float) $transaction->total_amount + $totalMedicinePrice,
                    ]);
                }
            }
        });

        $this->reset([
            'c_appointment_id', 'c_patient_id', 'c_employee_id', 'c_blood_pressure', 'c_heart_rate',
            'c_temperature', 'c_symptoms', 'c_diagnoses', 'c_doctor_notes', 'prescribed_medicines', 'showCreateModal'
        ]);

        $this->dispatch('toast', message: 'Rekam medis EMR berhasil disimpan.', type: 'success');
    } catch (\Throwable $e) {
        report($e);
        $this->dispatch('toast', message: 'Gagal menyimpan EMR: ' . $e->getMessage(), type: 'error');
    }
});

// Action: Edit EMR
$editRecord = action(function ($recordId) {
    if (!$this->canWriteEMR) {
        $this->dispatch('toast', message: 'Anda tidak memiliki akses untuk mengubah rekam medis.', type: 'error');
        return;
    }

    $record = MedicalRecord::find($recordId);
    if (!$record) {
        $this->dispatch('toast', message: 'Data rekam medis tidak ditemukan.', type: 'error');
        return;
    }

    $this->editingRecord = $record;
    $this->c_blood_pressure = $record->blood_pressure ?? '';
    $this->c_heart_rate = $record->heart_rate ?? '';
    $this->c_temperature = $record->temperature !== null ? (float) $record->temperature : '';
    $this->c_symptoms = $record->symptoms ?? '';
    $this->c_diagnoses = $record->diagnoses ?? '';
    $this->c_doctor_notes = $record->doctor_notes ?? '';
    $this->prescribed_medicines = [];
    $this->showEditModal = true;
});

// Action: Update EMR
$update = action(function () {
    if (!$this->canWriteEMR) {
        abort(403, 'Anda tidak memiliki akses untuk memperbarui rekam medis.');
    }

    if (!$this->editingRecord) {
        $this->dispatch('toast', message: 'Data rekam medis tidak ditemukan.', type: 'error');
        return;
    }

    // Normalize empty string inputs to null
    $this->c_blood_pressure = trim((string) $this->c_blood_pressure) !== '' ? trim((string) $this->c_blood_pressure) : null;
    $this->c_heart_rate = ($this->c_heart_rate !== '' && $this->c_heart_rate !== null) ? $this->c_heart_rate : null;
    $this->c_temperature = ($this->c_temperature !== '' && $this->c_temperature !== null) ? $this->c_temperature : null;
    $this->c_doctor_notes = trim((string) $this->c_doctor_notes) !== '' ? $this->c_doctor_notes : null;

    $this->validate([
        'c_blood_pressure' => ['nullable', 'string', 'max:20', 'regex:/^\d{2,3}\/\d{2,3}$/'],
        'c_heart_rate' => 'nullable|integer|min:30|max:250',
        'c_temperature' => 'nullable|numeric|min:30|max:45',
        'c_symptoms' => 'required|string',
        'c_diagnoses' => 'required|string',
        'c_doctor_notes' => 'nullable|string',
    ], [
        'c_blood_pressure.regex' => 'Format Tekanan Darah harus berupa TDS/TDD (misal: 120/80).',
        'c_heart_rate.integer' => 'Detak Jantung harus berupa angka.',
        'c_temperature.numeric' => 'Suhu Tubuh harus berupa angka desimal.',
        'c_symptoms.required' => 'Gejala / Keluhan Utama wajib diisi.',
        'c_diagnoses.required' => 'Diagnosa Medis wajib diisi.',
    ]);

    try {
        DB::transaction(function () {
            $heartRateVal = $this->c_heart_rate !== null ? (int) $this->c_heart_rate : null;
            $temperatureVal = $this->c_temperature !== null ? round((float) $this->c_temperature, 2) : null;

            $this->editingRecord->update([
                'blood_pressure' => $this->c_blood_pressure,
                'heart_rate' => $heartRateVal,
                'temperature' => $temperatureVal,
                'symptoms' => $this->c_symptoms,
                'diagnoses' => $this->c_diagnoses,
                'doctor_notes' => $this->c_doctor_notes,
            ]);

            // Process Prescribed Medicines to Transaction
            $transaction = Transaction::where('appointment_id', $this->editingRecord->appointment_id)->first();
            if ($transaction && !empty($this->prescribed_medicines)) {
                $totalMedicinePrice = 0;
                foreach ($this->prescribed_medicines as $med) {
                    $qty = (int) ($med['qty'] ?? 1);
                    $price = (float) ($med['price'] ?? 0);
                    $itemTotal = $price * $qty;
                    $totalMedicinePrice += $itemTotal;

                    InvoiceItem::create([
                        'transaction_id' => $transaction->id,
                        'item_name' => 'Obat: ' . ($med['name'] ?? '') . ' ' . ($med['strength'] ?? ''),
                        'quantity' => $qty,
                        'unit_price' => $price,
                        'subtotal' => $itemTotal,
                    ]);

                    $inventoryBatch = ClinicInventory::where('medicine_id', $med['id'])
                        ->where('stock', '>', 0)
                        ->orderBy('expired', 'asc')
                        ->first() ?? ClinicInventory::where('medicine_id', $med['id'])->first();

                    if ($inventoryBatch) {
                        $newStock = max(0, (int) $inventoryBatch->stock - $qty);
                        $inventoryBatch->update(['stock' => $newStock]);
                    }
                }

                if ($totalMedicinePrice > 0) {
                    $transaction->update([
                        'subtotal_amount' => (float) $transaction->subtotal_amount + $totalMedicinePrice,
                        'total_amount' => (float) $transaction->total_amount + $totalMedicinePrice,
                    ]);
                }
            }
        });

        $this->reset([
            'editingRecord', 'c_blood_pressure', 'c_heart_rate', 'c_temperature',
            'c_symptoms', 'c_diagnoses', 'c_doctor_notes', 'prescribed_medicines', 'showEditModal'
        ]);

        $this->dispatch('toast', message: 'Rekam medis EMR berhasil diperbarui.', type: 'success');
    } catch (\Throwable $e) {
        report($e);
        $this->dispatch('toast', message: 'Gagal memperbarui EMR: ' . $e->getMessage(), type: 'error');
    }
});

$addMedicineToNotes = action(function () {
    if (!$this->selected_medicine_id) return;
    $med = ClinicMedicine::find($this->selected_medicine_id);
    if ($med) {
        // Query inventory price_sale
        $inv = DB::table('clinic_inventories')
            ->where('medicine_id', $this->selected_medicine_id)
            ->first();
        $price = $inv ? $inv->price_sale : 0.00;

        $this->prescribed_medicines[] = [
            'id' => $med->id,
            'name' => $med->name,
            'strength' => $med->strength_dosage,
            'qty' => $this->selected_medicine_qty,
            'unit' => $med->unit,
            'price' => $price,
            'instruction' => $this->selected_medicine_instruction
        ];

        // Format and append to c_doctor_notes
        $line = sprintf(
            "- %s %s (%s %s) - %s (Rp %s)",
            $med->name,
            $med->strength_dosage,
            $this->selected_medicine_qty,
            $med->unit,
            $this->selected_medicine_instruction,
            number_format($price, 0, ',', '.')
        );
        
        if ($this->c_doctor_notes) {
            $this->c_doctor_notes .= "\n" . $line;
        } else {
            $this->c_doctor_notes = $line;
        }
        
        $this->selected_medicine_id = '';
        $this->selected_medicine_qty = 1;
        $this->selected_medicine_instruction = '3x1 sehari';
        
        $this->dispatch('toast', message: 'Obat ditambahkan ke resep.', type: 'success');
    }
});

// Action: View Detail EMR
$viewDetail = action(function ($recordId) {
    $this->detailRecord = MedicalRecord::with(['patient', 'employee', 'appointment.service'])->find($recordId);
    if (!$this->detailRecord) {
        $this->dispatch('toast', message: 'Data rekam medis belum tersedia untuk kunjungan ini.', type: 'error');
        return;
    }
    $this->showDetailModal = true;
});

?>

<div class="space-y-6">
    <!-- Header -->
    <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4">
        <div>
            <h2 class="text-2xl font-bold text-slate-800 tracking-tight">Electronic Medical Records (EMR)</h2>
            <p class="text-slate-500 text-sm">Kelola tanda-tanda vital pasien, gejala, diagnosa medis, dan riwayat klinis.</p>
        </div>
    </div>

    @if($this->canWriteEMR && count($this->pendingAppointments) > 0)
        <!-- Pending EMR List (Mobile-optimized cards) -->
        <div class="bg-blue-50/50 border border-blue-100 rounded-xl p-4 space-y-3">
            <h3 class="text-sm font-bold text-blue-800 uppercase tracking-wider flex items-center gap-2">
                <span class="h-2 w-2 rounded-full bg-blue-600 animate-pulse"></span>
                Pemeriksaan Aktif (Perlu EMR)
            </h3>
            
            <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 gap-3">
                @foreach($this->pendingAppointments as $pAppt)
                    <div class="bg-white rounded-lg p-3 border border-blue-100 shadow-xs flex flex-col justify-between gap-3">
                        <div>
                            <div class="text-sm font-bold text-slate-800">{{ optional($pAppt->patient)->full_name }}</div>
                            <div class="text-xs text-slate-500">{{ optional($pAppt->service)->name }}</div>
                            <div class="text-[10px] text-slate-400 font-semibold mt-1">
                                {{ Carbon::parse($pAppt->appointment_date)->format('d-m-Y') }} | {{ Carbon::parse($pAppt->appointment_time)->format('H:i') }} WIB
                                @if($pAppt->type === 'homecare')
                                    <span class="text-emerald-600 font-bold ml-1 uppercase">(Homecare)</span>
                                @endif
                            </div>
                        </div>
                        <button wire:click="openWriteEMR({{ $pAppt->id }})" class="w-full text-center py-2 bg-blue-600 hover:bg-blue-700 text-white text-xs font-bold rounded-md transition-colors shadow-xs">
                            Input Rekam Medis (EMR)
                        </button>
                    </div>
                @endforeach
            </div>
        </div>
    @endif

    <!-- EMR List Card -->
    <div class="bg-white rounded-xl shadow-sm border border-slate-100 overflow-hidden">
        <div class="p-4 border-b border-slate-100 space-y-3">
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3">
                <div class="lg:col-span-2 relative">
                    <label class="block text-[11px] font-semibold text-slate-500 mb-1">Pencarian Rekam Medis</label>
                    <input wire:model.live.debounce.300ms="search" type="text" placeholder="Cari pasien, No. RM, pemeriksa, atau diagnosa..." class="w-full px-3 py-2 border border-slate-200 rounded-lg text-xs focus:outline-none focus:ring-2 focus:ring-blue-500 transition-all">
                </div>
                <div>
                    <label class="block text-[11px] font-semibold text-slate-500 mb-1">Dari Tanggal</label>
                    <input wire:model.live="dateFrom" type="date" class="w-full px-3 py-2 border border-slate-200 rounded-lg text-xs focus:outline-none focus:ring-2 focus:ring-blue-500">
                </div>
                <div>
                    <label class="block text-[11px] font-semibold text-slate-500 mb-1">Sampai Tanggal</label>
                    <input wire:model.live="dateTo" type="date" class="w-full px-3 py-2 border border-slate-200 rounded-lg text-xs focus:outline-none focus:ring-2 focus:ring-blue-500">
                </div>
                <div>
                    <label class="block text-[11px] font-semibold text-slate-500 mb-1">Tampilkan Data</label>
                    <select wire:model.live="perPage" class="w-full px-3 py-2 border border-slate-200 rounded-lg text-xs focus:outline-none">
                        <option value="5">5 Data / Hal</option>
                        <option value="10">10 Data / Hal</option>
                        <option value="25">25 Data / Hal</option>
                        <option value="50">50 Data / Hal</option>
                        <option value="100">100 Data / Hal</option>
                    </select>
                </div>
            </div>

            <div class="flex flex-wrap items-center justify-between gap-2 pt-1">
                <button wire:click="resetFilters" type="button" class="px-2.5 py-1 bg-slate-100 hover:bg-slate-200 text-slate-600 rounded text-xs font-semibold transition-colors">
                    Reset Filter
                </button>
                @can('view-reports')
                <div class="inline-flex items-center gap-2">
                    <a href="{{ route('export.report', array_filter(['type' => 'emr', 'format' => 'pdf', 'date_from' => $dateFrom, 'date_to' => $dateTo, 'search' => $search])) }}" target="_blank" class="px-2.5 py-1 bg-red-50 border border-red-200 hover:bg-red-100 text-red-700 rounded text-xs font-semibold transition-colors">
                        Export PDF
                    </a>
                    <a href="{{ route('export.report', array_filter(['type' => 'emr', 'format' => 'excel', 'date_from' => $dateFrom, 'date_to' => $dateTo, 'search' => $search])) }}" target="_blank" class="px-2.5 py-1 bg-emerald-50 border border-emerald-200 hover:bg-emerald-100 text-emerald-700 rounded text-xs font-semibold transition-colors">
                        Export Excel
                    </a>
                </div>
                @endcan
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-100">
                <thead class="bg-slate-50/75">
                    <tr>
                        <th class="px-6 py-3.5 text-left text-xs font-semibold text-slate-500 uppercase tracking-wider">Pasien</th>
                        <th class="px-6 py-3.5 text-left text-xs font-semibold text-slate-500 uppercase tracking-wider">Tanggal Periksa</th>
                        <th class="px-6 py-3.5 text-left text-xs font-semibold text-slate-500 uppercase tracking-wider">Tanda Vital</th>
                        <th class="px-6 py-3.5 text-left text-xs font-semibold text-slate-500 uppercase tracking-wider">Pemeriksa (Staf)</th>
                        <th class="px-6 py-3.5 text-left text-xs font-semibold text-slate-500 uppercase tracking-wider">Diagnosa</th>
                        <th class="px-6 py-3.5 text-right text-xs font-semibold text-slate-500 uppercase tracking-wider">Aksi</th>
                    </tr>
                </thead>
                <tbody class="bg-white divide-y divide-slate-100">
                    @forelse ($this->records as $record)
                        <tr class="hover:bg-slate-50/50 transition-colors">
                            <td class="px-6 py-4 whitespace-nowrap">
                                <div class="text-sm font-semibold text-slate-800">{{ optional($record->patient)->full_name }}</div>
                                <div class="text-xs text-slate-400">No. RM: {{ optional($record->patient)->medical_number }}</div>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-slate-600 font-semibold">
                                {{ Carbon::parse($record->created_at)->format('d-m-Y H:i') }} WIB
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-xs text-slate-600">
                                <div>TD: <span class="font-bold text-slate-800">{{ $record->blood_pressure ?? '-' }}</span> mmHg</div>
                                <div>Nadi: <span class="font-bold text-slate-800">{{ $record->heart_rate ?? '-' }}</span> bpm</div>
                                <div>Suhu: <span class="font-bold text-slate-800">{{ $record->temperature ?? '-' }}</span> °C</div>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-slate-600 font-semibold">
                                {{ optional($record->employee)->full_name }}
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <div class="text-sm text-slate-800 font-medium truncate max-w-xs">{{ $record->diagnoses }}</div>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium">
                                <div class="inline-flex items-center gap-2">
                                    <button wire:click="viewDetail({{ $record->id }})" class="px-2 py-1 bg-slate-50 border border-slate-200 hover:bg-slate-100 text-slate-700 text-xs font-semibold rounded transition-colors">
                                        Lihat
                                    </button>
                                    @if(Auth::user()->role !== 'patient')
                                        <button wire:click="editRecord({{ $record->id }})" class="p-1 text-slate-400 hover:text-blue-600 rounded-md hover:bg-slate-50 transition-colors">
                                            <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
                                            </svg>
                                        </button>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-6 py-10 text-center text-sm text-slate-400">
                                Tidak ada rekam medis EMR yang ditemukan.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="p-4 border-t border-slate-100 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            <div class="text-xs text-slate-500">
                Menampilkan <span class="font-bold text-slate-700">{{ $this->records->firstItem() ?? 0 }}</span> - <span class="font-bold text-slate-700">{{ $this->records->lastItem() ?? 0 }}</span> dari <span class="font-bold text-slate-700">{{ $this->records->total() }}</span> data
            </div>
            @if($this->records->hasPages())
            <div>
                {{ $this->records->links() }}
            </div>
            @endif
        </div>
    </div>

    <!-- Create EMR Modal (Mobile-first, optimized touch targets) -->
    @if($showCreateModal)
    <div class="fixed inset-0 z-50 overflow-y-auto">
        <div class="flex items-end sm:items-center justify-center min-h-screen px-4 pt-4 pb-20 text-center sm:block sm:p-0">
            <div class="fixed inset-0 transition-opacity" aria-hidden="true">
                <div class="absolute inset-0 bg-slate-900/40 backdrop-blur-xs"></div>
            </div>
            <span class="hidden sm:inline-block sm:align-middle sm:h-screen" aria-hidden="true">&#8203;</span>
            
            <div class="inline-block align-bottom bg-white rounded-t-2xl sm:rounded-2xl text-left overflow-hidden shadow-xl transform transition-all sm:my-8 sm:align-middle sm:max-w-xl sm:w-full w-full">
                <div class="p-6 space-y-4">
                    <h3 class="text-lg font-bold text-slate-900">Input Rekam Medis (EMR)</h3>
                    
                    <form wire:submit.prevent="store" class="space-y-4">
                        <!-- Vitals Section (Optimized for Numeric Keyboards on Tablets/Mobiles) -->
                        <div class="bg-slate-50 p-4 rounded-xl border border-slate-100 space-y-3">
                            <h4 class="text-xs font-bold text-slate-400 uppercase tracking-widest">Tanda-tanda Vital</h4>
                            
                            <div class="grid grid-cols-3 gap-3">
                                <div>
                                    <label class="block text-xs font-semibold text-slate-600">Suhu (°C)</label>
                                    <input wire:model="c_temperature" type="number" step="0.1" inputmode="decimal" placeholder="36.5" class="w-full mt-1 px-3 py-2.5 bg-white border border-slate-200 rounded-lg text-sm font-semibold focus:outline-none focus:ring-2 focus:ring-blue-500">
                                    @error('c_temperature') <span class="text-red-500 text-[10px] mt-0.5 block leading-tight">{{ $message }}</span> @enderror
                                </div>
                                <div>
                                    <label class="block text-xs font-semibold text-slate-600">Tensi (mmHg)</label>
                                    <input wire:model="c_blood_pressure" type="text" placeholder="120/80" class="w-full mt-1 px-3 py-2.5 bg-white border border-slate-200 rounded-lg text-sm font-semibold focus:outline-none focus:ring-2 focus:ring-blue-500">
                                    @error('c_blood_pressure') <span class="text-red-500 text-[10px] mt-0.5 block leading-tight">{{ $message }}</span> @enderror
                                </div>
                                <div>
                                    <label class="block text-xs font-semibold text-slate-600">Nadi (bpm)</label>
                                    <input wire:model="c_heart_rate" type="number" inputmode="numeric" placeholder="80" class="w-full mt-1 px-3 py-2.5 bg-white border border-slate-200 rounded-lg text-sm font-semibold focus:outline-none focus:ring-2 focus:ring-blue-500">
                                    @error('c_heart_rate') <span class="text-red-500 text-[10px] mt-0.5 block leading-tight">{{ $message }}</span> @enderror
                                </div>
                            </div>
                        </div>

                        <!-- Clinical Findings -->
                        <div class="space-y-3">
                            <div>
                                <label for="e_sym" class="block text-sm font-semibold text-slate-700">Gejala / Keluhan Utama</label>
                                <textarea wire:model="c_symptoms" id="e_sym" rows="2" placeholder="Keluhan yang dirasakan pasien..." class="w-full mt-1.5 px-3 py-2 border border-slate-200 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-blue-500"></textarea>
                                @error('c_symptoms') <span class="text-red-500 text-xs mt-1 block">{{ $message }}</span> @enderror
                            </div>

                            <div>
                                <label for="e_diag" class="block text-sm font-semibold text-slate-700">Diagnosa Medis</label>
                                <textarea wire:model="c_diagnoses" id="e_diag" rows="2" placeholder="Diagnosa dokter / ICD-10 code..." class="w-full mt-1.5 px-3 py-2 border border-slate-200 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-blue-500"></textarea>
                                @error('c_diagnoses') <span class="text-red-500 text-xs mt-1 block">{{ $message }}</span> @enderror
                            </div>

                            <div class="p-3 bg-slate-50 border border-slate-200 rounded-lg space-y-2.5">
                                <span class="block text-xs font-bold text-slate-500 uppercase tracking-wide">Pilih Obat (Preskripsi)</span>
                                <div class="grid grid-cols-1 sm:grid-cols-3 gap-2">
                                    <div class="sm:col-span-1">
                                        <label class="block text-[10px] font-semibold text-slate-500">Nama Obat</label>
                                        <select wire:model="selected_medicine_id" class="w-full mt-1 px-2.5 py-1.5 border border-slate-200 rounded text-xs focus:outline-none bg-white">
                                            <option value="">Pilih Obat</option>
                                            @foreach($this->medicines as $med)
                                                <option value="{{ $med->id }}">{{ $med->name }} ({{ $med->strength_dosage }})</option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <div>
                                        <label class="block text-[10px] font-semibold text-slate-500">Qty / Jumlah</label>
                                        <input wire:model="selected_medicine_qty" type="number" min="1" class="w-full mt-1 px-2.5 py-1.5 border border-slate-200 rounded text-xs focus:outline-none bg-white">
                                    </div>
                                    <div>
                                        <label class="block text-[10px] font-semibold text-slate-500">Aturan Pakai</label>
                                        <input wire:model="selected_medicine_instruction" type="text" placeholder="cth: 3x1 sehari" class="w-full mt-1 px-2.5 py-1.5 border border-slate-200 rounded text-xs focus:outline-none bg-white">
                                    </div>
                                </div>
                                <button wire:click="addMedicineToNotes" type="button" class="w-full py-1.5 bg-blue-50 border border-blue-200 hover:bg-blue-100 text-blue-600 font-bold rounded text-xs transition-colors">
                                    + Tambahkan ke Resep Obat
                                </button>
                            </div>

                            <div>
                                <label for="e_note" class="block text-sm font-semibold text-slate-700">Catatan Klinis & Resep Obat</label>
                                <textarea wire:model="c_doctor_notes" id="e_note" rows="3" placeholder="Masukkan instruksi medis dan resep obat..." class="w-full mt-1.5 px-3 py-2 border border-slate-200 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-blue-500"></textarea>
                                @error('c_doctor_notes') <span class="text-red-500 text-xs mt-1 block">{{ $message }}</span> @enderror
                            </div>
                        </div>

                        <div class="flex justify-end gap-3 pt-4 border-t border-slate-100">
                            <button wire:click="$set('showCreateModal', false)" type="button" class="w-full sm:w-auto px-4 py-2.5 border border-slate-200 hover:bg-slate-50 text-slate-700 rounded-lg text-sm font-semibold transition-colors duration-150">
                                Batal
                            </button>
                            <button type="submit" class="w-full sm:w-auto px-4 py-2.5 bg-blue-600 hover:bg-blue-700 text-white rounded-lg text-sm font-semibold shadow-sm transition-colors duration-150">
                                Simpan EMR
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
    @endif

    <!-- Edit EMR Modal -->
    @if($showEditModal && $editingRecord)
    <div class="fixed inset-0 z-50 overflow-y-auto">
        <div class="flex items-end sm:items-center justify-center min-h-screen px-4 pt-4 pb-20 text-center sm:block sm:p-0">
            <div class="fixed inset-0 transition-opacity" aria-hidden="true">
                <div class="absolute inset-0 bg-slate-900/40 backdrop-blur-xs"></div>
            </div>
            <span class="hidden sm:inline-block sm:align-middle sm:h-screen" aria-hidden="true">&#8203;</span>
            
            <div class="inline-block align-bottom bg-white rounded-t-2xl sm:rounded-2xl text-left overflow-hidden shadow-xl transform transition-all sm:my-8 sm:align-middle sm:max-w-xl sm:w-full w-full">
                <div class="p-6 space-y-4">
                    <h3 class="text-lg font-bold text-slate-900">Ubah Rekam Medis (EMR)</h3>
                    
                    <form wire:submit.prevent="update" class="space-y-4">
                        <div class="bg-slate-50 p-4 rounded-xl border border-slate-100 space-y-3">
                            <h4 class="text-xs font-bold text-slate-400 uppercase tracking-widest">Tanda-tanda Vital</h4>
                            
                            <div class="grid grid-cols-3 gap-3">
                                <div>
                                    <label class="block text-xs font-semibold text-slate-600">Suhu (°C)</label>
                                    <input wire:model="c_temperature" type="number" step="0.1" inputmode="decimal" class="w-full mt-1 px-3 py-2.5 bg-white border border-slate-200 rounded-lg text-sm font-semibold focus:outline-none">
                                    @error('c_temperature') <span class="text-red-500 text-[10px] mt-0.5 block leading-tight">{{ $message }}</span> @enderror
                                </div>
                                <div>
                                    <label class="block text-xs font-semibold text-slate-600">Tensi (mmHg)</label>
                                    <input wire:model="c_blood_pressure" type="text" class="w-full mt-1 px-3 py-2.5 bg-white border border-slate-200 rounded-lg text-sm font-semibold focus:outline-none">
                                    @error('c_blood_pressure') <span class="text-red-500 text-[10px] mt-0.5 block leading-tight">{{ $message }}</span> @enderror
                                </div>
                                <div>
                                    <label class="block text-xs font-semibold text-slate-600">Nadi (bpm)</label>
                                    <input wire:model="c_heart_rate" type="number" inputmode="numeric" class="w-full mt-1 px-3 py-2.5 bg-white border border-slate-200 rounded-lg text-sm font-semibold focus:outline-none">
                                    @error('c_heart_rate') <span class="text-red-500 text-[10px] mt-0.5 block leading-tight">{{ $message }}</span> @enderror
                                </div>
                            </div>
                        </div>

                        <div class="space-y-3">
                            <div>
                                <label for="ee_sym" class="block text-sm font-semibold text-slate-700">Gejala / Keluhan Utama</label>
                                <textarea wire:model="c_symptoms" id="ee_sym" rows="2" class="w-full mt-1.5 px-3 py-2 border border-slate-200 rounded-lg text-sm focus:outline-none"></textarea>
                                @error('c_symptoms') <span class="text-red-500 text-xs mt-1 block">{{ $message }}</span> @enderror
                            </div>

                            <div>
                                <label for="ee_diag" class="block text-sm font-semibold text-slate-700">Diagnosa Medis</label>
                                <textarea wire:model="c_diagnoses" id="ee_diag" rows="2" class="w-full mt-1.5 px-3 py-2 border border-slate-200 rounded-lg text-sm focus:outline-none"></textarea>
                                @error('c_diagnoses') <span class="text-red-500 text-xs mt-1 block">{{ $message }}</span> @enderror
                            </div>

                            <div class="p-3 bg-slate-50 border border-slate-200 rounded-lg space-y-2.5">
                                <span class="block text-xs font-bold text-slate-500 uppercase tracking-wide">Pilih Obat (Preskripsi)</span>
                                <div class="grid grid-cols-1 sm:grid-cols-3 gap-2">
                                    <div class="sm:col-span-1">
                                        <label class="block text-[10px] font-semibold text-slate-500">Nama Obat</label>
                                        <select wire:model="selected_medicine_id" class="w-full mt-1 px-2.5 py-1.5 border border-slate-200 rounded text-xs focus:outline-none bg-white">
                                            <option value="">Pilih Obat</option>
                                            @foreach($this->medicines as $med)
                                                <option value="{{ $med->id }}">{{ $med->name }} ({{ $med->strength_dosage }})</option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <div>
                                        <label class="block text-[10px] font-semibold text-slate-500">Qty / Jumlah</label>
                                        <input wire:model="selected_medicine_qty" type="number" min="1" class="w-full mt-1 px-2.5 py-1.5 border border-slate-200 rounded text-xs focus:outline-none bg-white">
                                    </div>
                                    <div>
                                        <label class="block text-[10px] font-semibold text-slate-500">Aturan Pakai</label>
                                        <input wire:model="selected_medicine_instruction" type="text" placeholder="cth: 3x1 sehari" class="w-full mt-1 px-2.5 py-1.5 border border-slate-200 rounded text-xs focus:outline-none bg-white">
                                    </div>
                                </div>
                                <button wire:click="addMedicineToNotes" type="button" class="w-full py-1.5 bg-blue-50 border border-blue-200 hover:bg-blue-100 text-blue-600 font-bold rounded text-xs transition-colors">
                                    + Tambahkan ke Resep Obat
                                </button>
                            </div>

                            <div>
                                <label for="ee_note" class="block text-sm font-semibold text-slate-700">Catatan Klinis & Resep Obat</label>
                                <textarea wire:model="c_doctor_notes" id="ee_note" rows="3" class="w-full mt-1.5 px-3 py-2 border border-slate-200 rounded-lg text-sm focus:outline-none"></textarea>
                                @error('c_doctor_notes') <span class="text-red-500 text-xs mt-1 block">{{ $message }}</span> @enderror
                            </div>
                        </div>

                        <div class="flex justify-end gap-3 pt-4 border-t border-slate-100">
                            <button wire:click="$set('showEditModal', false)" type="button" class="w-full sm:w-auto px-4 py-2.5 border border-slate-200 hover:bg-slate-50 text-slate-700 rounded-lg text-sm font-semibold transition-colors duration-150">
                                Batal
                            </button>
                            <button type="submit" class="w-full sm:w-auto px-4 py-2.5 bg-blue-600 hover:bg-blue-700 text-white rounded-lg text-sm font-semibold shadow-sm transition-colors duration-150">
                                Simpan Perubahan
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
    @endif

    <!-- EMR Detail Modal (Patient read-only or print) -->
    @if($showDetailModal && $detailRecord)
    <div class="fixed inset-0 z-50 overflow-y-auto">
        <div class="flex items-center justify-center min-h-screen px-4 pt-4 pb-20 text-center sm:block sm:p-0">
            <div class="fixed inset-0 transition-opacity" aria-hidden="true">
                <div class="absolute inset-0 bg-slate-900/40 backdrop-blur-xs"></div>
            </div>
            <span class="hidden sm:inline-block sm:align-middle sm:h-screen" aria-hidden="true">&#8203;</span>
            
            <div class="inline-block align-bottom bg-white rounded-xl text-left overflow-hidden shadow-xl transform transition-all sm:my-8 sm:align-middle sm:max-w-lg sm:w-full">
                <div class="p-6 space-y-4">
                    <div class="flex justify-between items-start border-b border-slate-100 pb-3">
                        <div>
                            <h3 class="text-lg font-bold text-slate-900">Resume Medis Elektronik (EMR)</h3>
                            <p class="text-xs text-slate-400 mt-0.5">RM: {{ optional($detailRecord->patient)->medical_number }}</p>
                        </div>
                        <i data-lucide="stethoscope" class="text-blue-500 w-8 h-8"></i>
                    </div>

                    <div class="grid grid-cols-2 gap-3 text-xs text-slate-600 bg-slate-50 p-3 rounded-lg border border-slate-100">
                        <div>
                            <span class="block text-slate-400">Nama Pasien:</span>
                            <span class="font-bold text-slate-800">{{ optional($detailRecord->patient)->full_name }}</span>
                        </div>
                        <div>
                            <span class="block text-slate-400">Tanggal Lahir / Umur:</span>
                            <span class="font-bold text-slate-800">{{ optional($detailRecord->patient)->birthdate }} ({{ calculateAge(optional($detailRecord->patient)->birthdate) }} th)</span>
                        </div>
                        <div>
                            <span class="block text-slate-400">Tanggal Kunjungan:</span>
                            <span class="font-bold text-slate-800">{{ Carbon::parse($detailRecord->created_at)->format('d-m-Y H:i') }} WIB</span>
                        </div>
                        <div>
                            <span class="block text-slate-400">Pemeriksa:</span>
                            <span class="font-bold text-slate-800">{{ optional($detailRecord->employee)->full_name }}</span>
                        </div>
                    </div>

                    <!-- Vitals Summary Card -->
                    <div class="border border-slate-100 rounded-lg p-4 grid grid-cols-3 gap-2 text-center">
                        <div class="space-y-1">
                            <span class="block text-[10px] font-bold text-slate-400 uppercase tracking-wide">Suhu Tubuh</span>
                            <span class="text-base font-bold text-slate-800">{{ $detailRecord->temperature ?? '-' }} °C</span>
                        </div>
                        <div class="space-y-1 border-x border-slate-100">
                            <span class="block text-[10px] font-bold text-slate-400 uppercase tracking-wide">Tekanan Darah</span>
                            <span class="text-base font-bold text-slate-800">{{ $detailRecord->blood_pressure ?? '-' }} mmHg</span>
                        </div>
                        <div class="space-y-1">
                            <span class="block text-[10px] font-bold text-slate-400 uppercase tracking-wide">Detak Jantung</span>
                            <span class="text-base font-bold text-slate-800">{{ $detailRecord->heart_rate ?? '-' }} bpm</span>
                        </div>
                    </div>

                    <!-- Clinical Notes -->
                    <div class="space-y-3 text-sm">
                        <div class="space-y-1">
                            <span class="block text-xs font-bold text-slate-400 uppercase tracking-wide">Keluhan Utama</span>
                            <p class="text-slate-700 bg-slate-50/50 p-2.5 rounded border border-slate-100/50 leading-relaxed">{{ $detailRecord->symptoms }}</p>
                        </div>
                        <div class="space-y-1">
                            <span class="block text-xs font-bold text-slate-400 uppercase tracking-wide">Diagnosa</span>
                            <p class="text-slate-800 font-semibold bg-blue-50/20 p-2.5 rounded border border-blue-100/25 leading-relaxed">{{ $detailRecord->diagnoses }}</p>
                        </div>
                        <div class="space-y-1">
                            <span class="block text-xs font-bold text-slate-400 uppercase tracking-wide">Catatan & Resep Obat</span>
                            <p class="text-slate-700 bg-slate-50/50 p-2.5 rounded border border-slate-100/50 leading-relaxed whitespace-pre-line">{{ $detailRecord->doctor_notes ?? '-' }}</p>
                        </div>
                    </div>

                    <div class="flex justify-end gap-3 pt-3 border-t border-slate-100">
                        <a href="{{ route('export.emr', $detailRecord->id) }}" target="_blank" class="inline-flex items-center gap-1.5 px-4 py-2 bg-emerald-600 hover:bg-emerald-700 text-white rounded-lg text-sm font-semibold transition-colors duration-150">
                            Cetak PDF
                        </a>
                        <button wire:click="$set('showDetailModal', false)" type="button" class="px-4 py-2 bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-lg text-sm font-semibold transition-colors duration-150">
                            Tutup
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>
    @endif
</div>
