<?php

use function Livewire\Volt\{state, rules, computed, action, layout, mount, uses, updated};
use Livewire\WithPagination;
use App\Models\Appointment;
use App\Models\Patient;
use App\Models\Service;
use App\Models\Employee;
use App\Models\EmployeeSchedule;
use App\Models\EmployeeSession;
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
    'statusFilter' => '',
    'perPage' => 10,
    'role' => '',
    'currentPatient' => null,
    
    // Modals
    'showCreateModal' => false,
    'showPaymentModal' => false,
    'showDetailModal' => false,
    'showAlertModal' => false,
    'alertTitle' => '',
    'alertMessage' => '',

    // Create form states
    'c_patient_id' => '',
    'c_service_id' => '',
    'c_type' => 'in_clinic', // in_clinic, homecare
    'c_appointment_date' => '',
    'c_employee_id' => '',
    'c_session_id' => '',
    'c_homecare_address' => '',
    
    // Dynamic lists for booking dropdowns
    'availableEmployees' => [],
    'availableSessions' => [],
    'calc_subtotal' => 0,
    'calc_travel_fee' => 0,
    'calc_total' => 0,

    // Payment modal states
    'selectedAppointment' => null,
    'payment_method' => 'Tunai',

    // Detail modal state
    'detailAppointment' => null,
]);

mount(function () {
    $this->role = Auth::user()->role;
    $this->c_appointment_date = Carbon::tomorrow()->format('Y-m-d');
    
    if ($this->role === 'patient') {
        $this->currentPatient = Patient::where('userid', Auth::id())->first();
        if ($this->currentPatient) {
            $this->c_patient_id = $this->currentPatient->id;
            $this->c_homecare_address = DB::table('patient_addresses')
                ->where('patient_id', $this->currentPatient->id)
                ->where('is_primary', true)
                ->value('detail') ?? '';
        }
    }
});

// Load lists
$patients = computed(function () {
    return Patient::orderBy('full_name')->get();
});

$services = computed(function () {
    return Service::where('is_active', true)->get();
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
    'statusFilter' => function () {
        $this->resetPage();
    },
    'perPage' => function () {
        $this->resetPage();
    },
]);

$resetFilters = action(function () {
    $this->reset(['search', 'dateFrom', 'dateTo', 'statusFilter']);
    $this->perPage = 10;
    $this->resetPage();
});

$appointments = computed(function () {
    $query = Appointment::with(['patient', 'employee', 'service', 'transaction', 'medicalRecord']);

    // Role restrictions
    if ($this->role === 'patient') {
        if ($this->currentPatient) {
            $query->where('patient_id', $this->currentPatient->id);
        } else {
            // patient has no profile, return empty list
            $query->where('patient_id', 0);
        }
    }

    if ($this->dateFrom) {
        $query->whereDate('appointment_date', '>=', $this->dateFrom);
    }

    if ($this->dateTo) {
        $query->whereDate('appointment_date', '<=', $this->dateTo);
    }

    if ($this->statusFilter) {
        $query->where('status', $this->statusFilter);
    }

    // Case-insensitive search filter properly grouped
    $searchTerm = strtolower(trim((string) $this->search));
    if ($searchTerm !== '') {
        $like = '%' . $searchTerm . '%';
        $query->where(function ($subQuery) use ($like) {
            $subQuery->whereHas('patient', function ($q) use ($like) {
                $q->whereRaw('LOWER(full_name) LIKE ?', [$like])
                  ->orWhereRaw('LOWER(medical_number) LIKE ?', [$like])
                  ->orWhereRaw('LOWER(identity_number) LIKE ?', [$like]);
            })->orWhereHas('service', function ($q) use ($like) {
                $q->whereRaw('LOWER(name) LIKE ?', [$like]);
            })->orWhereHas('employee', function ($q) use ($like) {
                $q->whereRaw('LOWER(full_name) LIKE ?', [$like]);
            })->orWhereRaw('LOWER(status) LIKE ?', [$like])
              ->orWhereRaw('LOWER(type) LIKE ?', [$like]);
        });
    }

    $limit = max(5, (int) ($this->perPage ?: 10));
    return $query->orderBy('appointment_date', 'desc')->paginate($limit);
});

// Dynamic updates when selecting inputs in Booking Form
$updateServiceOrType = action(function () {
    if (!$this->c_service_id) return;
    
    $service = Service::find($this->c_service_id);
    if (!$service) return;

    $this->calc_subtotal = (float) $service->base_price;
    
    // Homecare verification
    if (!$service->is_homecare_eligible) {
        $this->c_type = 'in_clinic';
    }

    if ($this->c_type === 'homecare') {
        $this->calc_travel_fee = (float) $service->homecare_travel_fee;
    } else {
        $this->calc_travel_fee = 0;
    }

    $this->calc_total = $this->calc_subtotal + $this->calc_travel_fee;
    $this->loadAvailableEmployees();
});

$loadAvailableEmployees = action(function () {
    $this->availableEmployees = [];
    $this->c_employee_id = '';
    $this->availableSessions = [];
    $this->c_session_id = '';

    if (!$this->c_appointment_date || !$this->c_type) return;

    $selectedDate = Carbon::parse($this->c_appointment_date)->startOfDay();
    if ($selectedDate->lt(Carbon::today())) {
        return;
    }

    // Map appointment type to schedule location
    $scheduleTypeFilter = $this->c_type === 'homecare' ? ['homecare', 'hybrid'] : ['clinic', 'hybrid'];
    $isToday = $selectedDate->isToday();
    $nowTime = Carbon::now()->toTimeString();

    // Find employees who have schedule on that date with matching type (and shift hasn't ended if today)
    $this->availableEmployees = Employee::whereHas('schedules', function ($query) use ($scheduleTypeFilter, $isToday, $nowTime) {
        $query->where('shift_date', $this->c_appointment_date)
              ->whereIn('type', $scheduleTypeFilter);

        if ($isToday) {
            $query->where('end_time', '>', $nowTime);
        }
    })->get();
});

$loadAvailableSessions = action(function () {
    $this->availableSessions = [];
    $this->c_session_id = '';

    if (!$this->c_employee_id || !$this->c_appointment_date) return;

    $selectedDate = Carbon::parse($this->c_appointment_date)->startOfDay();
    if ($selectedDate->lt(Carbon::today())) {
        return;
    }

    // Find all matching schedules for the employee on that date
    $scheduleTypeFilter = $this->c_type === 'homecare' ? ['homecare', 'hybrid'] : ['clinic', 'hybrid'];
    $schedules = EmployeeSchedule::where('employee_id', $this->c_employee_id)
        ->where('shift_date', $this->c_appointment_date)
        ->whereIn('type', $scheduleTypeFilter)
        ->orderBy('start_time')
        ->get();

    if ($schedules->isEmpty()) return;

    $allSessions = collect();

    foreach ($schedules as $schedule) {
        $scheduleSessions = EmployeeSession::where('schedule_id', $schedule->id)
            ->orderBy('start_time')
            ->get();

        // Fallback: If schedule was created without auto_generate checked, generate its sessions automatically
        if ($scheduleSessions->isEmpty()) {
            $start = Carbon::parse($schedule->start_time);
            $end = Carbon::parse($schedule->end_time);
            $duration = max(15, (int) ($schedule->per_session ?: 60));
            $maxSession = max(1, (int) ($schedule->max_session ?: 1));

            $curr = $start->copy();
            $sessionsCount = 0;

            while ($curr->lt($end) && $sessionsCount < $maxSession) {
                $sessEnd = $curr->copy()->addMinutes($duration);
                if ($sessEnd->gt($end)) {
                    $sessEnd = $end->copy();
                }
                EmployeeSession::create([
                    'schedule_id' => $schedule->id,
                    'start_time' => $curr->toTimeString(),
                    'note' => 'Sesi Kunjungan ' . $curr->format('H:i') . ' - ' . $sessEnd->format('H:i') . ' WIB',
                ]);
                $curr->addMinutes($duration);
                $sessionsCount++;
            }

            // Guarantee at least 1 session at start_time if start >= end
            if ($sessionsCount === 0) {
                EmployeeSession::create([
                    'schedule_id' => $schedule->id,
                    'start_time' => $start->toTimeString(),
                    'note' => 'Sesi Kunjungan ' . $start->format('H:i') . ' WIB',
                ]);
            }

            $scheduleSessions = EmployeeSession::where('schedule_id', $schedule->id)
                ->orderBy('start_time')
                ->get();
        }

        $allSessions = $allSessions->merge($scheduleSessions);
    }

    // Find which sessions are already booked on this date
    $bookedSessionIds = Appointment::where('employee_id', $this->c_employee_id)
        ->where('appointment_date', $this->c_appointment_date)
        ->where('status', '!=', 'canceled')
        ->pluck('session_id')
        ->filter()
        ->toArray();

    $now = Carbon::now();
    $appointmentDateStr = $this->c_appointment_date;

    // Filter out booked sessions AND sessions whose operational time has already passed
    $this->availableSessions = $allSessions->reject(function ($session) use ($bookedSessionIds, $appointmentDateStr, $now) {
        if (in_array($session->id, $bookedSessionIds)) {
            return true;
        }

        $sessionDateTime = Carbon::parse($appointmentDateStr . ' ' . $session->start_time);
        return $sessionDateTime->lte($now);
    })->sortBy('start_time')->values()->toArray();
});

$store = action(function () {
    if (in_array($this->role, ['doctor', 'nurse'])) {
        abort(403, 'Dokter dan perawat tidak memiliki akses untuk membuat pemesanan.');
    }
    // Validation
    $this->validate([
        'c_patient_id' => 'required|exists:patients,id',
        'c_service_id' => 'required|exists:services,id',
        'c_type' => 'required|in:in_clinic,homecare',
        'c_appointment_date' => 'required|date|after_or_equal:today',
        'c_employee_id' => 'required|exists:employees,id',
        'c_session_id' => 'required|exists:employee_sessions,id',
        'c_homecare_address' => 'required_if:c_type,homecare',
    ]);

    $session = EmployeeSession::with('schedule')->find($this->c_session_id);
    if (!$session) {
        $this->addError('c_session_id', 'Sesi jam praktek tidak ditemukan.');
        return;
    }

    // Validate that the session time has not already passed
    $sessionDateTime = Carbon::parse($this->c_appointment_date . ' ' . $session->start_time);
    if ($sessionDateTime->lte(Carbon::now())) {
        $this->addError('c_session_id', 'Sesi jam praktek yang dipilih sudah lewat. Silakan pilih sesi jam atau tanggal lainnya.');
        $this->loadAvailableSessions();
        return;
    }

    // Validate that the session is not already booked
    $isAlreadyBooked = Appointment::where('employee_id', $this->c_employee_id)
        ->where('appointment_date', $this->c_appointment_date)
        ->where('session_id', $session->id)
        ->where('status', '!=', 'canceled')
        ->exists();

    if ($isAlreadyBooked) {
        $this->addError('c_session_id', 'Sesi jam praktek ini sudah dipesan oleh pasien lain. Silakan pilih sesi jam lain.');
        $this->loadAvailableSessions();
        return;
    }

    DB::transaction(function () use ($session) {
        // 1. Create Appointment
        $appointment = Appointment::create([
            'patient_id' => $this->c_patient_id,
            'employee_id' => $this->c_employee_id,
            'service_id' => $this->c_service_id,
            'session_id' => $this->c_session_id,
            'type' => $this->c_type,
            'appointment_date' => $this->c_appointment_date,
            'appointment_time' => $session->start_time,
            'status' => 'pending',
            'homecare_address' => $this->c_type === 'homecare' ? $this->c_homecare_address : null,
        ]);

        // 2. Create Transaction
        $transaction = Transaction::create([
            'appointment_id' => $appointment->id,
            'subtotal_amount' => $this->calc_subtotal,
            'travel_fee_amount' => $this->calc_travel_fee,
            'total_amount' => $this->calc_total,
            'payment_status' => 'unpaid',
        ]);

        // 3. Create Invoice Items
        $service = Service::find($this->c_service_id);
        InvoiceItem::create([
            'transaction_id' => $transaction->id,
            'item_name' => $service->name,
            'quantity' => 1,
            'unit_price' => $this->calc_subtotal,
            'subtotal' => $this->calc_subtotal,
        ]);

        if ($this->c_type === 'homecare') {
            InvoiceItem::create([
                'transaction_id' => $transaction->id,
                'item_name' => 'Biaya Transportasi Homecare',
                'quantity' => 1,
                'unit_price' => $this->calc_travel_fee,
                'subtotal' => $this->calc_travel_fee,
            ]);
        }
    });

    $this->reset([
        'c_service_id', 'c_employee_id', 'c_session_id', 'calc_subtotal', 'calc_travel_fee', 'calc_total',
        'availableEmployees', 'availableSessions', 'showCreateModal'
    ]);

    if ($this->role !== 'patient') {
        $this->reset('c_patient_id');
    }

    $this->dispatch('toast', message: 'Pemesanan jadwal berhasil disimpan.', type: 'success');
});

// Status update actions (Admin/Doctor/Nurse)
$confirmAppointment = action(function (Appointment $appointment) {
    Gate::authorize('manage-schedules');
    $appointment->update(['status' => 'confirmed']);
    $this->dispatch('toast', message: 'Pemesanan dikonfirmasi.', type: 'success');
});

$cancelAppointment = action(function (Appointment $appointment) {
    $appointment->update(['status' => 'canceled']);
    $this->dispatch('toast', message: 'Pemesanan berhasil dibatalkan.', type: 'success');
});

$completeAppointment = action(function (Appointment $appointment) {
    Gate::authorize('manage-schedules');
    if (!$appointment->medicalRecord()->exists()) {
        $this->dispatch('toast', message: 'Rekam medis (EMR) belum diisi oleh staf medis. Silakan lakukan pengisian EMR terlebih dahulu.', type: 'error');
        return;
    }
    $appointment->update(['status' => 'completed']);
    $this->dispatch('toast', message: 'Kunjungan ditandai selesai.', type: 'success');
});

// Payment update modal
$openPaymentModal = action(function (Appointment $appointment) {
    if ($this->role === 'patient') {
        $this->alertTitle = 'Akses Pembayaran Ditolak';
        $this->alertMessage = 'Pasien tidak memiliki akses untuk mengonfirmasi status pembayaran secara mandiri. Silakan lakukan pembayaran melalui petugas klinik atau staf medis.';
        $this->showAlertModal = true;
        return;
    }

    if (in_array($this->role, ['doctor', 'nurse'])) {
        if ($appointment->status === 'pending') {
            $this->alertTitle = 'Menunggu Persetujuan Admin';
            $this->alertMessage = 'Pembayaran belum dapat diproses karena pendaftaran pasien ini masih berstatus Menunggu Konfirmasi (Pending). Silakan tunggu persetujuan dari Admin terlebih dahulu.';
            $this->showAlertModal = true;
            return;
        }

        if ($appointment->type !== 'homecare') {
            $this->alertTitle = 'Akses Pembayaran Kunjungan Klinik';
            $this->alertMessage = 'Staf medis (Dokter/Perawat) hanya dapat mengonfirmasi pembayaran di tempat untuk kunjungan rumah (Homecare). Pembayaran kunjungan di dalam klinik diproses oleh Admin.';
            $this->showAlertModal = true;
            return;
        }
    } else {
        Gate::authorize('manage-schedules');
    }

    $this->selectedAppointment = $appointment;
    $this->payment_method = 'Tunai';
    $this->showPaymentModal = true;
});

$submitPayment = action(function () {
    if (!$this->selectedAppointment) {
        return;
    }

    if (in_array($this->role, ['doctor', 'nurse'])) {
        if ($this->selectedAppointment->status === 'pending') {
            $this->showPaymentModal = false;
            $this->alertTitle = 'Menunggu Persetujuan Admin';
            $this->alertMessage = 'Pembayaran belum dapat diproses karena pendaftaran pasien ini belum disetujui oleh Admin.';
            $this->showAlertModal = true;
            return;
        }

        if ($this->selectedAppointment->type !== 'homecare') {
            $this->showPaymentModal = false;
            $this->alertTitle = 'Akses Pembayaran Kunjungan Klinik';
            $this->alertMessage = 'Staf medis hanya diizinkan untuk mengonfirmasi pembayaran jika kunjungan bertipe Homecare.';
            $this->showAlertModal = true;
            return;
        }
    } else {
        Gate::authorize('manage-schedules');
    }

    $this->payment_method = 'Tunai';
    
    DB::transaction(function () {
        $transaction = $this->selectedAppointment->transaction;
        if ($transaction) {
            $transaction->update([
                'payment_status' => 'paid',
                'payment_method' => $this->payment_method,
                'paid_at' => now(),
            ]);
        }

        // If payment is processed while appointment is still pending, auto-confirm it so it enters the Doctor's EMR queue
        if ($this->selectedAppointment->status === 'pending') {
            $this->selectedAppointment->update([
                'status' => 'confirmed',
            ]);
        }
    });

    $this->reset(['selectedAppointment', 'showPaymentModal']);
    $this->dispatch('toast', message: 'Pembayaran berhasil disimpan.', type: 'success');
});

$viewDetail = action(function (Appointment $appointment) {
    $this->detailAppointment = Appointment::with(['patient', 'employee', 'service', 'transaction.items', 'medicalRecord'])->find($appointment->id);
    $this->showDetailModal = true;
});

?>

<div class="space-y-6">
    <!-- Header -->
    <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4">
        <div>
            <h2 class="text-2xl font-bold text-slate-800 tracking-tight">Pendaftaran Pasien & Transaksi</h2>
            <p class="text-slate-500 text-sm">Kelola pendaftaran kunjungan klinik/homecare, status persetujuan, dan transaksi pembayaran pasien.</p>
        </div>
        
        @if(!in_array($role, ['doctor', 'nurse']))
            @if($role === 'patient' && !$currentPatient)
                <!-- Patient has no profile completed -->
                <div class="p-3 bg-amber-50 border border-amber-200 rounded-lg text-amber-800 text-xs font-semibold">
                    Silakan lengkapi profil Anda di halaman Profil terlebih dahulu untuk melakukan pendaftaran kunjungan.
                </div>
            @else
                <button wire:click="$set('showCreateModal', true)" class="inline-flex items-center gap-2 px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white font-semibold rounded-lg shadow-sm text-sm transition-colors duration-150">
                    <x-icon name="calendar" class="size-4" />
                    Daftar Kunjungan Baru
                </button>
            @endif
        @endif
    </div>

    <!-- Filters & Datatable Card -->
    <div class="bg-white rounded-xl shadow-sm border border-slate-100 overflow-hidden">
        <div class="p-4 border-b border-slate-100 space-y-3">
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-6 gap-3">
                <div class="lg:col-span-2 relative">
                    <label class="block text-[11px] font-semibold text-slate-500 mb-1">Pencarian</label>
                    <input wire:model.live.debounce.300ms="search" type="text" placeholder="Cari pasien, RM, layanan, atau staf..." class="w-full px-3 py-2 border border-slate-200 rounded-lg text-xs focus:outline-none focus:ring-2 focus:ring-blue-500 transition-all">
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
                    <label class="block text-[11px] font-semibold text-slate-500 mb-1">Status</label>
                    <select wire:model.live="statusFilter" class="w-full px-3 py-2 border border-slate-200 rounded-lg text-xs focus:outline-none">
                        <option value="">Semua Status</option>
                        <option value="pending">Menunggu</option>
                        <option value="confirmed">Disetujui</option>
                        <option value="completed">Selesai</option>
                        <option value="canceled">Dibatalkan</option>
                    </select>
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
                    <a href="{{ route('export.report', array_filter(['type' => 'appointments', 'format' => 'pdf', 'date_from' => $dateFrom, 'date_to' => $dateTo, 'search' => $search, 'status' => $statusFilter])) }}" target="_blank" class="px-2.5 py-1 bg-red-50 border border-red-200 hover:bg-red-100 text-red-700 rounded text-xs font-semibold transition-colors">
                        Export PDF
                    </a>
                    <a href="{{ route('export.report', array_filter(['type' => 'appointments', 'format' => 'excel', 'date_from' => $dateFrom, 'date_to' => $dateTo, 'search' => $search, 'status' => $statusFilter])) }}" target="_blank" class="px-2.5 py-1 bg-emerald-50 border border-emerald-200 hover:bg-emerald-100 text-emerald-700 rounded text-xs font-semibold transition-colors">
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
                        <th class="px-6 py-3.5 text-left text-xs font-semibold text-slate-500 uppercase tracking-wider">Layanan & Tipe</th>
                        <th class="px-6 py-3.5 text-left text-xs font-semibold text-slate-500 uppercase tracking-wider">Tanggal & Sesi</th>
                        <th class="px-6 py-3.5 text-left text-xs font-semibold text-slate-500 uppercase tracking-wider">Pemeriksa (Staf)</th>
                        <th class="px-6 py-3.5 text-left text-xs font-semibold text-slate-500 uppercase tracking-wider">Total / Bayar</th>
                        <th class="px-6 py-3.5 text-left text-xs font-semibold text-slate-500 uppercase tracking-wider">Status</th>
                        <th class="px-6 py-3.5 text-right text-xs font-semibold text-slate-500 uppercase tracking-wider">Aksi</th>
                    </tr>
                </thead>
                <tbody class="bg-white divide-y divide-slate-100">
                    @forelse ($this->appointments as $appt)
                        <tr class="hover:bg-slate-50/50 transition-colors">
                            <td class="px-6 py-4 whitespace-nowrap">
                                <div class="text-sm font-semibold text-slate-800">{{ optional($appt->patient)->full_name }}</div>
                                <div class="text-xs text-slate-400">No. RM: {{ optional($appt->patient)->medical_number }}</div>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <div class="text-sm font-medium text-slate-800 truncate max-w-xs">{{ optional($appt->service)->name }}</div>
                                @if($appt->type === 'homecare')
                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-xs font-semibold bg-emerald-50 text-emerald-700 border border-emerald-200">
                                        <span class="h-1.5 w-1.5 rounded-full bg-emerald-500"></span>
                                        Homecare
                                    </span>
                                @else
                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-xs font-semibold bg-blue-50 text-blue-700 border border-blue-200">
                                        <span class="h-1.5 w-1.5 rounded-full bg-blue-500"></span>
                                        In-Clinic
                                    </span>
                                @endif
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-slate-600 font-medium">
                                <div>{{ Carbon::parse($appt->appointment_date)->format('d-m-Y') }}</div>
                                <div class="text-xs text-slate-400">{{ Carbon::parse($appt->appointment_time)->format('H:i') }} WIB</div>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-slate-600 font-semibold">
                                {{ optional($appt->employee)->full_name }}
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-slate-600">
                                <div class="font-semibold text-slate-800">Rp {{ number_format(optional($appt->transaction)->total_amount ?? 0, 2, ',', '.') }}</div>
                                @if(optional($appt->transaction)->payment_status === 'paid')
                                    <span class="px-2 py-0.5 inline-flex text-xs leading-5 font-semibold rounded-full bg-green-100 text-green-800">Lunas</span>
                                @else
                                    <span class="px-2 py-0.5 inline-flex text-xs leading-5 font-semibold rounded-full bg-red-100 text-red-800">Belum Bayar</span>
                                @endif
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                @if($appt->status === 'pending')
                                    <span class="px-2.5 py-0.5 inline-flex text-xs font-bold rounded-full bg-amber-100 text-amber-800">Menunggu</span>
                                @elseif($appt->status === 'confirmed')
                                    <span class="px-2.5 py-0.5 inline-flex text-xs font-bold rounded-full bg-blue-100 text-blue-800">Disetujui</span>
                                @elseif($appt->status === 'completed')
                                    <span class="px-2.5 py-0.5 inline-flex text-xs font-bold rounded-full bg-green-100 text-green-800">Selesai</span>
                                @else
                                    <span class="px-2.5 py-0.5 inline-flex text-xs font-bold rounded-full bg-slate-100 text-slate-800">Dibatalkan</span>
                                @endif
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium">
                                <div class="inline-flex items-center gap-1.5">
                                    <button wire:click="viewDetail({{ $appt->id }})" title="Rincian Invoice" class="px-2 py-1 bg-slate-50 border border-slate-200 hover:bg-slate-100 text-slate-700 text-xs font-semibold rounded transition-colors">
                                        Rincian
                                    </button>
                                    
                                    @if(Auth::user()->role !== 'patient')
                                        @if($appt->status === 'pending' && !in_array(Auth::user()->role, ['doctor', 'nurse']))
                                            <button wire:click="confirmAppointment({{ $appt->id }})" class="px-2 py-1 bg-blue-600 hover:bg-blue-700 text-white text-xs font-semibold rounded transition-colors">
                                                Konfirmasi
                                            </button>
                                        @endif
                                        @if($appt->status === 'confirmed' && optional($appt->transaction)->payment_status === 'paid' && !in_array(Auth::user()->role, ['doctor', 'nurse']))
                                            <button wire:click="completeAppointment({{ $appt->id }})" class="px-2 py-1 bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-semibold rounded transition-colors">
                                                Selesaikan
                                            </button>
                                        @endif
                                        @if(optional($appt->transaction)->payment_status === 'unpaid' && $appt->status !== 'canceled')
                                            @if(!in_array(Auth::user()->role, ['doctor', 'nurse']) || $appt->type === 'homecare')
                                                <button wire:click="openPaymentModal({{ $appt->id }})" class="px-2 py-1 bg-green-600 hover:bg-green-700 text-white text-xs font-semibold rounded transition-colors">
                                                    Bayar
                                                </button>
                                            @endif
                                        @endif
                                    @endif

                                    @if(in_array($appt->status, ['pending', 'confirmed']) && !in_array(Auth::user()->role, ['doctor', 'nurse']))
                                        <button wire:click="cancelAppointment({{ $appt->id }})" class="px-2 py-1 border border-red-200 hover:bg-red-50 text-red-600 text-xs font-semibold rounded transition-colors">
                                            Batal
                                        </button>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-6 py-10 text-center text-sm text-slate-400">
                                Tidak ada catatan pemesanan ditemukan.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="p-4 border-t border-slate-100 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            <div class="text-xs text-slate-500">
                Menampilkan <span class="font-bold text-slate-700">{{ $this->appointments->firstItem() ?? 0 }}</span> - <span class="font-bold text-slate-700">{{ $this->appointments->lastItem() ?? 0 }}</span> dari <span class="font-bold text-slate-700">{{ $this->appointments->total() }}</span> data
            </div>
            @if($this->appointments->hasPages())
            <div>
                {{ $this->appointments->links() }}
            </div>
            @endif
        </div>
    </div>

    <!-- Booking Form Modal -->
    @if($showCreateModal)
    <div class="fixed inset-0 z-50 overflow-y-auto">
        <div class="flex items-center justify-center min-h-screen px-4 pt-4 pb-20 text-center sm:block sm:p-0">
            <div class="fixed inset-0 transition-opacity" aria-hidden="true">
                <div class="absolute inset-0 bg-slate-900/40 backdrop-blur-xs"></div>
            </div>
            <span class="hidden sm:inline-block sm:align-middle sm:h-screen" aria-hidden="true">&#8203;</span>
            
            <div class="inline-block align-bottom bg-white rounded-xl text-left overflow-hidden shadow-xl transform transition-all sm:my-8 sm:align-middle sm:max-w-lg sm:w-full">
                <div class="p-6">
                    <h3 class="text-lg font-bold text-slate-900 mb-4">Buat Pemesanan Baru</h3>
                    
                    <form wire:submit.prevent="store" class="space-y-4">
                        @if($role !== 'patient')
                            <div>
                                <label for="b_patient" class="block text-sm font-semibold text-slate-700">Pasien</label>
                                <select wire:model="c_patient_id" id="b_patient" class="w-full mt-1.5 px-3 py-2 border border-slate-200 rounded-lg text-sm focus:outline-none">
                                    <option value="">-- Pilih Pasien --</option>
                                    @foreach($this->patients as $pat)
                                        <option value="{{ $pat->id }}">{{ $pat->full_name }} (NIK: {{ $pat->identity_number }})</option>
                                    @endforeach
                                </select>
                                @error('c_patient_id') <span class="text-red-500 text-xs mt-1 block">{{ $message }}</span> @enderror
                            </div>
                        @endif

                        <div>
                            <label for="b_service" class="block text-sm font-semibold text-slate-700">Layanan Medis</label>
                            <select wire:model.live="c_service_id" wire:change="updateServiceOrType" id="b_service" class="w-full mt-1.5 px-3 py-2 border border-slate-200 rounded-lg text-sm focus:outline-none">
                                <option value="">-- Pilih Layanan --</option>
                                @foreach($this->services as $ser)
                                    <option value="{{ $ser->id }}">{{ $ser->name }} (Rp {{ number_format($ser->base_price, 0, ',', '.') }})</option>
                                @endforeach
                            </select>
                            @error('c_service_id') <span class="text-red-500 text-xs mt-1 block">{{ $message }}</span> @enderror
                        </div>

                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div>
                                <label for="b_type" class="block text-sm font-semibold text-slate-700">Tipe Kunjungan</label>
                                <select wire:model.live="c_type" wire:change="updateServiceOrType" id="b_type" class="w-full mt-1.5 px-3 py-2 border border-slate-200 rounded-lg text-sm focus:outline-none">
                                    <option value="in_clinic">In-Clinic (Klinik)</option>
                                    <option value="homecare">Homecare (Kunjungan Rumah)</option>
                                </select>
                                @error('c_type') <span class="text-red-500 text-xs mt-1 block">{{ $message }}</span> @enderror
                            </div>
                            <div>
                                <label for="b_date" class="block text-sm font-semibold text-slate-700">Tanggal Kunjungan</label>
                                <input wire:model.live="c_appointment_date" wire:change="loadAvailableEmployees" type="date" min="{{ date('Y-m-d') }}" id="b_date" class="w-full mt-1.5 px-3 py-2 border border-slate-200 rounded-lg text-sm focus:outline-none">
                                @error('c_appointment_date') <span class="text-red-500 text-xs mt-1 block">{{ $message }}</span> @enderror
                            </div>
                        </div>

                        @if($c_type === 'homecare')
                            <div class="bg-slate-50 p-4 rounded-lg border border-slate-100 space-y-2">
                                <label for="b_address" class="block text-sm font-semibold text-slate-700">Alamat Lengkap Pengiriman</label>
                                <textarea wire:model="c_homecare_address" id="b_address" rows="2" class="w-full mt-1 px-3 py-2 bg-white border border-slate-200 rounded-lg text-sm focus:outline-none" placeholder="Masukkan alamat lengkap tujuan pengiriman staf medis..."></textarea>
                                @error('c_homecare_address') <span class="text-red-500 text-xs mt-1 block">{{ $message }}</span> @enderror
                            </div>
                        @endif

                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div>
                                <label for="b_emp" class="block text-sm font-semibold text-slate-700">Pilih Staf Pemeriksa</label>
                                <select wire:model.live="c_employee_id" wire:change="loadAvailableSessions" id="b_emp" class="w-full mt-1.5 px-3 py-2 border border-slate-200 rounded-lg text-sm focus:outline-none">
                                    <option value="">-- Pilih Staf --</option>
                                    @foreach($availableEmployees as $eItem)
                                        <option value="{{ $eItem->id }}">{{ $eItem->full_name }}</option>
                                    @endforeach
                                </select>
                                @error('c_employee_id') <span class="text-red-500 text-xs mt-1 block">{{ $message }}</span> @enderror
                            </div>
                            <div>
                                <label for="b_sess" class="block text-sm font-semibold text-slate-700">Pilih Sesi Jam</label>
                                <select wire:model.live="c_session_id" id="b_sess" class="w-full mt-1.5 px-3 py-2 border border-slate-200 rounded-lg text-sm focus:outline-none">
                                    <option value="">-- Pilih Sesi --</option>
                                    @foreach($availableSessions as $sItem)
                                        <option value="{{ $sItem['id'] }}">{{ Carbon::parse($sItem['start_time'])->format('H:i') }} WIB</option>
                                    @endforeach
                                </select>
                                @error('c_session_id') <span class="text-red-500 text-xs mt-1 block">{{ $message }}</span> @enderror
                            </div>
                        </div>

                        <!-- Price summary -->
                        @if($c_service_id)
                        <div class="bg-blue-50/50 p-4 border border-blue-100 rounded-lg space-y-2">
                            <div class="flex justify-between text-sm text-slate-600">
                                <span>Biaya Layanan Dasar</span>
                                <span>Rp {{ number_format($calc_subtotal, 2, ',', '.') }}</span>
                            </div>
                            @if($c_type === 'homecare')
                            <div class="flex justify-between text-sm text-slate-600">
                                <span>Biaya Transportasi Homecare</span>
                                <span>Rp {{ number_format($calc_travel_fee, 2, ',', '.') }}</span>
                            </div>
                            @endif
                            <div class="flex justify-between text-sm font-bold text-slate-900 border-t border-slate-200/50 pt-2">
                                <span>Total Tagihan</span>
                                <span class="text-blue-600">Rp {{ number_format($calc_total, 2, ',', '.') }}</span>
                            </div>
                        </div>
                        @endif

                        <div class="flex justify-end gap-3 pt-4 border-t border-slate-100">
                            <button wire:click="$set('showCreateModal', false)" type="button" class="px-4 py-2 border border-slate-200 hover:bg-slate-50 text-slate-700 rounded-lg text-sm font-semibold transition-colors duration-150">
                                Batal
                            </button>
                            <button type="submit" class="px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white rounded-lg text-sm font-semibold shadow-sm transition-colors duration-150">
                                Konfirmasi Booking
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
    @endif

    <!-- Payment Modal (Admin/Staff only) -->
    @if($showPaymentModal && $selectedAppointment)
    <div class="fixed inset-0 z-50 overflow-y-auto">
        <div class="flex items-center justify-center min-h-screen px-4 pt-4 pb-20 text-center sm:block sm:p-0">
            <div class="fixed inset-0 transition-opacity" aria-hidden="true">
                <div class="absolute inset-0 bg-slate-900/40 backdrop-blur-xs"></div>
            </div>
            <span class="hidden sm:inline-block sm:align-middle sm:h-screen" aria-hidden="true">&#8203;</span>
            
            <div class="inline-block align-bottom bg-white rounded-xl text-left overflow-hidden shadow-xl transform transition-all sm:my-8 sm:align-middle sm:max-w-md sm:w-full">
                <div class="p-6">
                    <h3 class="text-lg font-bold text-slate-900 mb-2">Simpan Pembayaran</h3>
                    <p class="text-xs text-slate-500 mb-4">Invoice No: INV-{{ $selectedAppointment->id }} | Pasien: {{ optional($selectedAppointment->patient)->full_name }}</p>
                    
                    <form wire:submit.prevent="submitPayment" class="space-y-4">
                        <div class="p-4 bg-slate-50 border border-slate-100 rounded-lg flex justify-between items-center">
                            <span class="text-sm font-semibold text-slate-700">Total Tagihan</span>
                            <span class="text-lg font-bold text-blue-600">Rp {{ number_format(optional($selectedAppointment->transaction)->total_amount ?? 0, 2, ',', '.') }}</span>
                        </div>

                        <div>
                            <label for="p_method" class="block text-sm font-semibold text-slate-700">Metode Pembayaran</label>
                            <select wire:model="payment_method" id="p_method" class="w-full mt-1.5 px-3 py-2 border border-slate-200 rounded-lg text-sm bg-slate-50 focus:outline-none">
                                <option value="Tunai">Tunai</option>
                            </select>
                        </div>

                        <div class="flex justify-end gap-3 pt-4 border-t border-slate-100">
                            <button wire:click="$set('showPaymentModal', false)" type="button" class="px-4 py-2 border border-slate-200 hover:bg-slate-50 text-slate-700 rounded-lg text-sm font-semibold transition-colors duration-150">
                                Batal
                            </button>
                            <button type="submit" class="px-4 py-2 bg-green-600 hover:bg-green-700 text-white rounded-lg text-sm font-semibold shadow-sm transition-colors duration-150">
                                Konfirmasi Lunas
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
    @endif

    <!-- Invoice Detail Modal -->
    @if($showDetailModal && $detailAppointment)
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
                            <h3 class="text-lg font-bold text-slate-900">Rincian Tagihan (Invoice)</h3>
                            <p class="text-xs text-slate-400 mt-0.5">ID Pemesanan: APP-{{ $detailAppointment->id }}</p>
                        </div>
                        <span class="px-2.5 py-0.5 rounded text-xs font-semibold {{ optional($detailAppointment->transaction)->payment_status === 'paid' ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800' }}">
                            {{ optional($detailAppointment->transaction)->payment_status === 'paid' ? 'LUNAS' : 'BELUM BAYAR' }}
                        </span>
                    </div>

                    <div class="grid grid-cols-2 gap-3 text-xs text-slate-600">
                        <div>
                            <span class="block text-slate-400">Nama Pasien</span>
                            <span class="font-bold text-slate-800">{{ optional($detailAppointment->patient)->full_name }}</span>
                        </div>
                        <div>
                            <span class="block text-slate-400">No. Rekam Medis</span>
                            <span class="font-bold text-slate-800">{{ optional($detailAppointment->patient)->medical_number }}</span>
                        </div>
                        <div>
                            <span class="block text-slate-400">Tanggal Kunjungan</span>
                            <span class="font-bold text-slate-800">{{ Carbon::parse($detailAppointment->appointment_date)->format('d-m-Y') }}</span>
                        </div>
                        <div>
                            <span class="block text-slate-400">Waktu / Sesi</span>
                            <span class="font-bold text-slate-800">{{ Carbon::parse($detailAppointment->appointment_time)->format('H:i') }} WIB</span>
                        </div>
                        <div class="col-span-2">
                            <span class="block text-slate-400">Dokter / Perawat Pemeriksa</span>
                            <span class="font-bold text-slate-800">{{ optional($detailAppointment->employee)->full_name }}</span>
                        </div>
                        @if($detailAppointment->type === 'homecare')
                        <div class="col-span-2">
                            <span class="block text-slate-400">Alamat Pengiriman Homecare</span>
                            <span class="font-bold text-slate-800">{{ $detailAppointment->homecare_address }}</span>
                        </div>
                        @endif
                    </div>

                    <!-- Items Table -->
                    <div class="border border-slate-100 rounded-lg overflow-hidden">
                        <table class="min-w-full divide-y divide-slate-100 text-xs">
                            <thead class="bg-slate-50">
                                <tr>
                                    <th class="px-4 py-2 text-left font-semibold text-slate-500 uppercase">Item Layanan</th>
                                    <th class="px-4 py-2 text-center font-semibold text-slate-500 uppercase">Qty</th>
                                    <th class="px-4 py-2 text-right font-semibold text-slate-500 uppercase">Harga</th>
                                    <th class="px-4 py-2 text-right font-semibold text-slate-500 uppercase">Subtotal</th>
                                </tr>
                            </thead>
                            <tbody class="bg-white divide-y divide-slate-100">
                                @if($detailAppointment->transaction)
                                    @foreach($detailAppointment->transaction->items as $item)
                                        <tr>
                                            <td class="px-4 py-2 text-slate-800 font-semibold">{{ $item->item_name }}</td>
                                            <td class="px-4 py-2 text-center text-slate-600">{{ $item->quantity }}</td>
                                            <td class="px-4 py-2 text-right text-slate-600">Rp {{ number_format($item->unit_price, 0, ',', '.') }}</td>
                                            <td class="px-4 py-2 text-right text-slate-800 font-semibold">Rp {{ number_format($item->subtotal, 0, ',', '.') }}</td>
                                        </tr>
                                    @endforeach
                                @endif
                            </tbody>
                        </table>
                    </div>

                    <!-- Totals summary -->
                    <div class="flex flex-col items-end gap-1.5 text-xs">
                        <div class="flex w-full justify-between max-w-xs text-slate-500">
                            <span>Subtotal Layanan:</span>
                            <span class="font-semibold text-slate-800">Rp {{ number_format(optional($detailAppointment->transaction)->subtotal_amount ?? 0, 0, ',', '.') }}</span>
                        </div>
                        @if($detailAppointment->type === 'homecare')
                        <div class="flex w-full justify-between max-w-xs text-slate-500">
                            <span>Biaya Transportasi:</span>
                            <span class="font-semibold text-slate-800">Rp {{ number_format(optional($detailAppointment->transaction)->travel_fee_amount ?? 0, 0, ',', '.') }}</span>
                        </div>
                        @endif
                        <div class="flex w-full justify-between max-w-xs text-sm font-bold text-slate-900 border-t border-slate-100 pt-2">
                            <span>Total Pembayaran:</span>
                            <span class="text-blue-600">Rp {{ number_format(optional($detailAppointment->transaction)->total_amount ?? 0, 0, ',', '.') }}</span>
                        </div>
                        @if(optional($detailAppointment->transaction)->payment_status === 'paid')
                        <div class="flex w-full justify-between max-w-xs text-[10px] text-slate-400 mt-1">
                            <span>Metode: {{ optional($detailAppointment->transaction)->payment_method === 'Cash' ? 'Tunai' : optional($detailAppointment->transaction)->payment_method }}</span>
                            <span>Dibayar pada: {{ optional($detailAppointment->transaction)->paid_at?->format('d-m-Y H:i') }} WIB</span>
                        </div>
                        @endif
                    </div>

                    <div class="flex flex-wrap items-center justify-between gap-3 pt-3 border-t border-slate-100">
                        <div>
                            @if($detailAppointment->medicalRecord)
                                <a href="{{ route('export.emr', $detailAppointment->medicalRecord->id) }}" target="_blank" class="inline-flex items-center gap-1.5 px-3 py-1.5 bg-blue-50 border border-blue-200 hover:bg-blue-100 text-blue-700 rounded-lg text-xs font-semibold transition-colors">
                                    Cetak Rekam Medis (EMR)
                                </a>
                            @else
                                <span class="inline-flex items-center px-2.5 py-1 rounded text-xs font-semibold bg-amber-50 text-amber-700 border border-amber-200">
                                    EMR Belum Tersedia (Menunggu Pemeriksaan)
                                </span>
                            @endif
                        </div>
                        <div class="flex items-center gap-2">
                            @if(optional($detailAppointment->transaction)->payment_status === 'paid')
                                <a href="{{ route('export.invoice', optional($detailAppointment->transaction)->id) }}" target="_blank" class="inline-flex items-center gap-1.5 px-4 py-2 bg-emerald-600 hover:bg-emerald-700 text-white rounded-lg text-sm font-semibold transition-colors duration-150">
                                    Cetak Invoice (PDF)
                                </a>
                            @endif
                            <button wire:click="$set('showDetailModal', false)" type="button" class="px-4 py-2 bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-lg text-sm font-semibold transition-colors duration-150">
                                Tutup
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    @endif

    <!-- Alert Dialog Modal (Informative Warning instead of 403 Error) -->
    @if($showAlertModal)
    <div class="fixed inset-0 z-50 overflow-y-auto">
        <div class="flex items-center justify-center min-h-screen px-4 pt-4 pb-20 text-center sm:block sm:p-0">
            <div class="fixed inset-0 transition-opacity" aria-hidden="true">
                <div class="absolute inset-0 bg-slate-900/40 backdrop-blur-xs"></div>
            </div>
            <span class="hidden sm:inline-block sm:align-middle sm:h-screen" aria-hidden="true">&#8203;</span>
            
            <div class="inline-block align-bottom bg-white rounded-xl text-left overflow-hidden shadow-xl transform transition-all sm:my-8 sm:align-middle sm:max-w-md sm:w-full">
                <div class="p-6 space-y-4">
                    <div class="flex items-start gap-4">
                        <div class="flex-shrink-0 flex items-center justify-center h-11 w-11 rounded-full bg-amber-100 text-amber-600">
                            <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                            </svg>
                        </div>
                        <div class="space-y-1.5">
                            <h3 class="text-base font-bold text-slate-900">{{ $alertTitle ?: 'Peringatan' }}</h3>
                            <p class="text-sm text-slate-600 leading-relaxed">{{ $alertMessage }}</p>
                        </div>
                    </div>
                    <div class="flex justify-end pt-3 border-t border-slate-100">
                        <button wire:click="$set('showAlertModal', false)" type="button" class="px-5 py-2 bg-blue-600 hover:bg-blue-700 text-white rounded-lg text-sm font-semibold shadow-sm transition-colors duration-150">
                            Mengerti
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>
    @endif
</div>
