<?php

use Illuminate\Support\Facades\Auth;
use App\Models\Patient;
use App\Models\Employee;
use App\Models\Service;
use App\Models\Appointment;
use App\Models\Transaction;
use App\Models\MedicalRecord;
use App\Models\EmployeeSchedule;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use function Livewire\Volt\{state, layout, mount, computed};

layout('layouts.app');

state([
    'role' => '',
    'userName' => '',
    'currentPatient' => null,
    'currentEmployee' => null,
]);

mount(function () {
    $user = Auth::user();
    $this->role = $user->role;
    $this->userName = $user->name ?? $user->username;

    if ($this->role === 'patient') {
        $this->currentPatient = Patient::where('userid', $user->id)->first();
    } else if (in_array($this->role, ['doctor', 'nurse'])) {
        $this->currentEmployee = Employee::where('userid', $user->id)->first();
    }
});

// Patient Data Queries
$patientAppointments = computed(function () {
    if (!$this->currentPatient) return collect();
    return Appointment::with(['employee', 'service'])
        ->where('patient_id', $this->currentPatient->id)
        ->orderBy('appointment_date', 'desc')
        ->take(5)
        ->get();
});

$patientRecords = computed(function () {
    if (!$this->currentPatient) return collect();
    return MedicalRecord::with(['employee'])
        ->where('patient_id', $this->currentPatient->id)
        ->orderBy('created_at', 'desc')
        ->take(5)
        ->get();
});

// Staff Data Queries
$staffAppointments = computed(function () {
    if (!$this->currentEmployee) return collect();
    return Appointment::with(['patient', 'service'])
        ->where('employee_id', $this->currentEmployee->id)
        ->whereIn('status', ['confirmed', 'completed'])
        ->orderBy('appointment_date', 'desc')
        ->take(5)
        ->get();
});

$staffSchedules = computed(function () {
    if (!$this->currentEmployee) return collect();
    return EmployeeSchedule::where('employee_id', $this->currentEmployee->id)
        ->orderBy('shift_date')
        ->get();
});

// Admin Statistics
$adminStats = computed(function () {
    if (!in_array($this->role, ['superadmin', 'admin'])) return [];
    
    return [
        'total_patients' => Patient::count(),
        'total_services' => Service::count(),
        'total_completed' => Appointment::where('status', 'completed')->count(),
        'total_revenue' => Transaction::where('payment_status', 'paid')->sum('total_amount'),
    ];
});

$recentTransactions = computed(function () {
    if (!in_array($this->role, ['superadmin', 'admin'])) return collect();
    return Transaction::with(['appointment.patient', 'appointment.service'])
        ->orderBy('created_at', 'desc')
        ->take(5)
        ->get();
});

?>

<div class="space-y-6">
    <!-- Welcome Banner -->
    <div class="bg-gradient-to-r from-blue-600 via-indigo-600 to-violet-700 rounded-2xl p-6 md:p-8 text-white relative overflow-hidden shadow-sm">
        <div class="absolute top-0 right-0 transform translate-x-12 -translate-y-12 w-64 h-64 bg-white/10 rounded-full blur-2xl"></div>
        <div class="relative z-10 space-y-2">
            <span class="bg-white/20 text-white text-[10px] font-bold uppercase tracking-widest px-3 py-1 rounded-full select-none">
                Portal {{ getRoleLabel($role) }}
            </span>
            <h2 class="text-2xl md:text-3xl font-extrabold tracking-tight font-display">
                Selamat Datang Kembali, {{ $this->userName }}!
            </h2>
            <p class="text-white/80 text-xs md:text-sm max-w-xl leading-relaxed">
                @if($role === 'patient')
                    Kelola riwayat pemesanan medis, pantau hasil rekam medis EMR Anda, dan jadwalkan kunjungan klinik atau homecare dengan mudah.
                @elseif(in_array($role, ['doctor', 'nurse']))
                    Pantau jadwal pelayanan Anda hari ini, periksa antrean sesi booking pasien, dan catat resume klinis rekam medis pasien di mana saja.
                @else
                    Akses ringkasan statistik klinik, verifikasi pemesanan pasien, tinjau transaksi keuangan, dan konfigurasi katalog medis.
                @endif
            </p>
        </div>
    </div>

    <!-- PATIENT DASHBOARD VIEW -->
    @if ($role === 'patient')
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
            <!-- Left 2 Cols: Appointments & Records -->
            <div class="lg:col-span-2 space-y-6">
                <!-- Active Appointments -->
                <div class="bg-white rounded-xl shadow-sm border border-slate-100 p-5 space-y-4">
                    <div class="flex justify-between items-center">
                        <h3 class="text-base font-bold text-slate-800">Pemesanan Kunjungan Terbaru</h3>
                        <a href="{{ route('appointments') }}" class="text-xs font-bold text-blue-600 hover:text-blue-700">Lihat Semua &rarr;</a>
                    </div>

                    <div class="divide-y divide-slate-100">
                        @forelse($this->patientAppointments as $appt)
                            <div class="py-3 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 first:pt-0 last:pb-0">
                                <div>
                                    <div class="text-sm font-bold text-slate-800">{{ optional($appt->service)->name }}</div>
                                    <div class="text-xs text-slate-500 mt-0.5">
                                        Staf: {{ optional($appt->employee)->full_name }} | Tanggal: {{ Carbon::parse($appt->appointment_date)->format('d-m-Y') }}
                                    </div>
                                </div>
                                <div class="flex items-center gap-3">
                                    <span @class([
                                        'px-2 py-0.5 text-[10px] font-bold rounded-full uppercase',
                                        'bg-emerald-50 text-emerald-700' => $appt->type === 'homecare',
                                        'bg-blue-50 text-blue-700' => $appt->type === 'in_clinic'
                                    ])>
                                        {{ $appt->type === 'homecare' ? 'Homecare' : 'In-Clinic' }}
                                    </span>
                                    <span @class([
                                        'px-2.5 py-1 text-xs font-bold rounded-full',
                                        'bg-amber-50 text-amber-700 border border-amber-100' => $appt->status === 'pending',
                                        'bg-blue-50 text-blue-700 border border-blue-100' => $appt->status === 'confirmed',
                                        'bg-emerald-50 text-emerald-700 border border-emerald-100' => $appt->status === 'completed',
                                        'bg-slate-100 text-slate-600 border border-slate-200' => $appt->status === 'canceled'
                                    ])>
                                        {{ getAppointmentStatusLabel($appt->status) }}
                                    </span>
                                </div>
                            </div>
                        @empty
                            <div class="py-4 text-center text-sm text-slate-400">Belum ada riwayat pemesanan medis.</div>
                        @endforelse
                    </div>
                </div>

                <!-- Patient EMR Resume -->
                <div class="bg-white rounded-xl shadow-sm border border-slate-100 p-5 space-y-4">
                    <div class="flex justify-between items-center">
                        <h3 class="text-base font-bold text-slate-800">Resume Rekam Medis (EMR) Anda</h3>
                        <a href="{{ route('emr') }}" class="text-xs font-bold text-blue-600 hover:text-blue-700">Buka Rekam Medis &rarr;</a>
                    </div>

                    <div class="divide-y divide-slate-100">
                        @forelse($this->patientRecords as $rec)
                            <div class="py-3 flex items-center justify-between gap-3 first:pt-0 last:pb-0">
                                <div>
                                    <div class="text-sm font-bold text-slate-800">{{ $rec->diagnoses }}</div>
                                    <div class="text-xs text-slate-500 mt-0.5">
                                        Pemeriksa: {{ optional($rec->employee)->full_name }} | Tanggal: {{ Carbon::parse($rec->created_at)->format('d-m-Y') }}
                                    </div>
                                </div>
                                <span class="text-xs font-semibold text-slate-600 bg-slate-50 border border-slate-100 px-2 py-1 rounded">
                                    {{ $rec->temperature }} °C | {{ $rec->blood_pressure }}
                                </span>
                            </div>
                        @empty
                            <div class="py-4 text-center text-sm text-slate-400">Tidak ada rekam medis yang diterbitkan.</div>
                        @endforelse
                    </div>
                </div>
            </div>

            <!-- Right 1 Col: Quick Actions & Profile Summary -->
            <div class="space-y-6">
                <!-- Quick Actions Card -->
                <div class="bg-white rounded-xl shadow-sm border border-slate-100 p-5 space-y-4">
                    <h3 class="text-base font-bold text-slate-800">Aksi Cepat</h3>
                    <div class="flex flex-col gap-2">
                        <a href="{{ route('appointments') }}" class="w-full text-center py-2.5 bg-blue-600 hover:bg-blue-700 text-white text-xs font-bold rounded-lg transition-colors">
                            Buat Pemesanan Baru
                        </a>
                        <a href="{{ route('profile') }}" class="w-full text-center py-2.5 border border-slate-200 hover:bg-slate-50 text-slate-700 text-xs font-bold rounded-lg transition-colors">
                            Perbarui Alamat Kunjungan
                        </a>
                    </div>
                </div>

                <!-- Patient Profile Summary -->
                <div class="bg-white rounded-xl shadow-sm border border-slate-100 p-5 space-y-3">
                    <h3 class="text-base font-bold text-slate-800">Ringkasan Profil</h3>
                    @if($this->currentPatient)
                        <div class="text-xs space-y-2 text-slate-600">
                            <div>
                                <span class="block text-slate-400">No. Rekam Medis:</span>
                                <span class="font-bold text-slate-800">{{ $this->currentPatient->medical_number }}</span>
                            </div>
                            <div>
                                <span class="block text-slate-400">NIK Pasien:</span>
                                <span class="font-bold text-slate-800">{{ $this->currentPatient->identity_number }}</span>
                            </div>
                            <div>
                                <span class="block text-slate-400">Telepon Terdaftar:</span>
                                <span class="font-bold text-slate-800">{{ $this->currentPatient->phone_number }}</span>
                            </div>
                        </div>
                    @else
                        <div class="text-xs text-amber-600 bg-amber-50 p-3 rounded-lg leading-relaxed">
                            Profil Pasien Anda belum lengkap. Silakan kunjungi menu <a href="{{ route('profile') }}" class="font-bold underline">Profil</a> untuk melengkapi identitas NIK dan alamat kunjungan homecare.
                        </div>
                    @endif
                </div>
            </div>
        </div>
    @endif

    <!-- DOCTOR / NURSE DASHBOARD VIEW -->
    @if (in_array($role, ['doctor', 'nurse']))
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
            <!-- Left 2 Cols: Assigned Appointments & Work Schedule -->
            <div class="lg:col-span-2 space-y-6">
                <!-- Today's Visits -->
                <div class="bg-white rounded-xl shadow-sm border border-slate-100 p-5 space-y-4">
                    <div class="flex justify-between items-center">
                        <h3 class="text-base font-bold text-slate-800">Daftar Pemeriksaan Hari Ini</h3>
                        <a href="{{ route('appointments') }}" class="text-xs font-bold text-blue-600 hover:text-blue-700">Lihat Semua &rarr;</a>
                    </div>

                    <div class="divide-y divide-slate-100">
                        @forelse($this->staffAppointments as $appt)
                            <div class="py-3 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 first:pt-0 last:pb-0">
                                <div>
                                    <div class="text-sm font-bold text-slate-800">{{ optional($appt->patient)->full_name }}</div>
                                    <div class="text-xs text-slate-500 mt-0.5">
                                        Layanan: {{ optional($appt->service)->name }} | Jam: {{ Carbon::parse($appt->appointment_time)->format('H:i') }} WIB
                                    </div>
                                </div>
                                <div class="flex items-center gap-3">
                                    <span @class([
                                        'px-2 py-0.5 text-[10px] font-bold rounded-full uppercase',
                                        'bg-emerald-50 text-emerald-700' => $appt->type === 'homecare',
                                        'bg-blue-50 text-blue-700' => $appt->type === 'in_clinic'
                                    ])>
                                        {{ $appt->type === 'homecare' ? 'Homecare' : 'In-Clinic' }}
                                    </span>
                                    <span @class([
                                        'px-2 py-0.5 text-xs font-bold rounded-full',
                                        'bg-blue-50 text-blue-700' => $appt->status === 'confirmed',
                                        'bg-emerald-50 text-emerald-700' => $appt->status === 'completed'
                                    ])>
                                        {{ getAppointmentStatusLabel($appt->status) }}
                                    </span>
                                </div>
                            </div>
                        @empty
                            <div class="py-4 text-center text-sm text-slate-400">Tidak ada pemeriksaan terdaftar hari ini.</div>
                        @endforelse
                    </div>
                </div>
            </div>

            <!-- Right 1 Col: Work Shifts & Quick Actions -->
            <div class="space-y-6">
                <!-- Actions -->
                <div class="bg-white rounded-xl shadow-sm border border-slate-100 p-5 space-y-4">
                    <h3 class="text-base font-bold text-slate-800">Layanan Klinis</h3>
                    <div class="flex flex-col gap-2">
                        <a href="{{ route('emr') }}" class="w-full text-center py-2.5 bg-blue-600 hover:bg-blue-700 text-white text-xs font-bold rounded-lg transition-colors">
                            Input Rekam Medis (EMR)
                        </a>
                        <a href="{{ route('inventory') }}" class="w-full text-center py-2.5 border border-slate-200 hover:bg-slate-50 text-slate-700 text-xs font-bold rounded-lg transition-colors">
                            Lihat Data Obat
                        </a>
                    </div>
                </div>

                <!-- Staff Shifts -->
                <div class="bg-white rounded-xl shadow-sm border border-slate-100 p-5 space-y-4">
                    <h3 class="text-base font-bold text-slate-800">Jadwal Shift Kerja Anda</h3>
                    
                    <div class="space-y-3">
                        @forelse($this->staffSchedules as $sched)
                            <div class="flex justify-between items-center text-xs border-b border-slate-50 pb-2 last:border-b-0 last:pb-0">
                                <div>
                                    <span class="font-bold text-slate-700">Hari {{ getIndonesianDayName(Carbon::parse($sched->shift_date)->dayOfWeekIso) }}</span>
                                    <span class="block text-slate-400 mt-0.5">{{ Carbon::parse($sched->shift_date)->format('d-m-Y') }} | {{ Carbon::parse($sched->start_time)->format('H:i') }} - {{ Carbon::parse($sched->end_time)->format('H:i') }} WIB</span>
                                </div>
                                <span @class([
                                    'px-2 py-0.5 font-bold rounded uppercase text-[10px]',
                                    'bg-blue-50 text-blue-600' => $sched->type === 'clinic',
                                    'bg-emerald-50 text-emerald-600' => $sched->type === 'homecare',
                                    'bg-violet-50 text-violet-600' => $sched->type === 'hybrid',
                                ])>
                                    {{ getServiceTypeLabel($sched->type) }}
                                </span>
                            </div>
                        @empty
                            <div class="text-center text-xs text-slate-400 py-2">Belum ada jadwal shift kerja terdaftar.</div>
                        @endforelse
                    </div>
                </div>
            </div>
        </div>
    @endif

    <!-- ADMIN / SUPERADMIN DASHBOARD VIEW -->
    @if (in_array($role, ['superadmin', 'admin']))
        <!-- Statistics Grid -->
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5">
            <!-- Total Patients -->
            <div class="bg-white p-5 rounded-xl border border-slate-100 shadow-xs flex items-center gap-4">
                <div class="p-3 bg-blue-50 text-blue-600 rounded-lg">
                    <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z" /></svg>
                </div>
                <div>
                    <span class="block text-xs font-bold text-slate-400 uppercase tracking-wider">Pasien Terdaftar</span>
                    <span class="text-xl font-extrabold text-slate-800">{{ $this->adminStats['total_patients'] }}</span>
                </div>
            </div>

            <!-- Total Services -->
            <div class="bg-white p-5 rounded-xl border border-slate-100 shadow-xs flex items-center gap-4">
                <div class="p-3 bg-violet-50 text-violet-600 rounded-lg">
                    <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M19.428 15.428a2 2 0 00-1.022-.547l-2.387-.477a6 6 0 00-3.86.517l-.318.158a6 6 0 01-3.86.517L6.05 15.21a2 2 0 00-1.806.547M8 4h8l-1 1v5.172a2 2 0 00.586 1.414l5 5c1.26 1.26.367 3.414-1.415 3.414H4.828c-1.782 0-2.674-2.154-1.414-3.414l5-5A2 2 0 009 10.172V5L8 4z" /></svg>
                </div>
                <div>
                    <span class="block text-xs font-bold text-slate-400 uppercase tracking-wider">Katalog Layanan</span>
                    <span class="text-xl font-extrabold text-slate-800">{{ $this->adminStats['total_services'] }}</span>
                </div>
            </div>

            <!-- Completed Visits -->
            <div class="bg-white p-5 rounded-xl border border-slate-100 shadow-xs flex items-center gap-4">
                <div class="p-3 bg-emerald-50 text-emerald-600 rounded-lg">
                    <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
                </div>
                <div>
                    <span class="block text-xs font-bold text-slate-400 uppercase tracking-wider">Pemeriksaan Selesai</span>
                    <span class="text-xl font-extrabold text-slate-800">{{ $this->adminStats['total_completed'] }}</span>
                </div>
            </div>

            <!-- Revenue -->
            <div class="bg-white p-5 rounded-xl border border-slate-100 shadow-xs flex items-center gap-4">
                <div class="p-3 bg-amber-50 text-amber-600 rounded-lg">
                    <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M12 16V5" /></svg>
                </div>
                <div>
                    <span class="block text-xs font-bold text-slate-400 uppercase tracking-wider">Omset Keuangan</span>
                    <span class="text-xl font-extrabold text-slate-800">Rp {{ number_format($this->adminStats['total_revenue'], 0, ',', '.') }}</span>
                </div>
            </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
            <!-- Left 2 Cols: Recent Transactions -->
            <div class="lg:col-span-2 bg-white rounded-xl shadow-sm border border-slate-100 p-5 space-y-4">
                <div class="flex justify-between items-center">
                    <h3 class="text-base font-bold text-slate-800">Transaksi Pembayaran Terbaru</h3>
                    <a href="{{ route('appointments') }}" class="text-xs font-bold text-blue-600 hover:text-blue-700">Kelola Pemesanan &rarr;</a>
                </div>

                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-slate-100">
                        <thead>
                            <tr class="text-xs text-slate-400 font-bold text-left uppercase">
                                <th class="pb-3">Pasien</th>
                                <th class="pb-3">Metode</th>
                                <th class="pb-3">Status</th>
                                <th class="pb-3 text-right">Jumlah</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 text-xs">
                            @forelse($this->recentTransactions as $tx)
                                <tr>
                                    <td class="py-3 font-semibold text-slate-800">
                                        {{ optional($tx->appointment->patient)->full_name }}
                                        <span class="block text-[10px] text-slate-400 mt-0.5">{{ optional($tx->appointment->service)->name }}</span>
                                    </td>
                                    <td class="py-3 text-slate-600 font-bold uppercase">{{ $tx->payment_method === 'Cash' ? 'Tunai' : ($tx->payment_method ?? '-') }}</td>
                                    <td class="py-3">
                                        <span @class([
                                            'px-2 py-0.5 font-bold rounded-full uppercase',
                                            'bg-emerald-50 text-emerald-700' => $tx->payment_status === 'paid',
                                            'bg-amber-50 text-amber-700' => $tx->payment_status === 'unpaid',
                                        ])>
                                            {{ getPaymentStatusLabel($tx->payment_status) }}
                                        </span>
                                    </td>
                                    <td class="py-3 text-right font-extrabold text-slate-800">
                                        Rp {{ number_format($tx->total_amount, 0, ',', '.') }}
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="4" class="py-4 text-center text-slate-400">Belum ada transaksi pembayaran.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Right 1 Col: Management shortcuts -->
            <div class="bg-white rounded-xl shadow-sm border border-slate-100 p-5 space-y-4">
                <h3 class="text-base font-bold text-slate-800">Aksi Manajemen</h3>
                <div class="flex flex-col gap-2.5">
                    <a href="{{ route('services') }}" class="w-full text-center py-2.5 bg-blue-600 hover:bg-blue-700 text-white text-xs font-bold rounded-lg transition-colors">
                        Atur Katalog Layanan
                    </a>
                    <a href="{{ route('schedules') }}" class="w-full text-center py-2.5 bg-slate-800 hover:bg-slate-700 text-white text-xs font-bold rounded-lg transition-colors">
                        Atur Jadwal Kerja
                    </a>
                    <a href="{{ route('inventory') }}" class="w-full text-center py-2.5 border border-slate-200 hover:bg-slate-50 text-slate-700 text-xs font-bold rounded-lg transition-colors">
                        Kelola Inventaris Obat
                    </a>
                </div>
            </div>
        </div>
    @endif
</div>
