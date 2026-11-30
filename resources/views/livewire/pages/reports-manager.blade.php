<?php

use function Livewire\Volt\{state, computed, action, layout, mount, uses, updated};
use Livewire\WithPagination;
use App\Models\Appointment;
use App\Models\Transaction;
use App\Models\MedicalRecord;
use App\Models\ClinicInventory;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Carbon;

layout('layouts.app');
uses([WithPagination::class]);

state([
    'activeReport' => 'appointments', // appointments, transactions, emr, medicines
    'dateFrom' => '',
    'dateTo' => '',
    'search' => '',
    'statusFilter' => '',
    'perPage' => 10,
]);

mount(function () {
    Gate::authorize('view-reports');
});

updated([
    'activeReport' => function () {
        $this->statusFilter = '';
        $this->resetPage();
    },
    'dateFrom' => function () {
        $this->resetPage();
    },
    'dateTo' => function () {
        $this->resetPage();
    },
    'search' => function () {
        $this->resetPage();
    },
    'statusFilter' => function () {
        $this->resetPage();
    },
    'perPage' => function () {
        $this->resetPage();
    },
]);

$setQuickPeriod = action(function (string $period) {
    if ($period === 'today') {
        $this->dateFrom = Carbon::today()->toDateString();
        $this->dateTo = Carbon::today()->toDateString();
    } elseif ($period === 'week') {
        $this->dateFrom = Carbon::now()->startOfWeek()->toDateString();
        $this->dateTo = Carbon::now()->endOfWeek()->toDateString();
    } elseif ($period === 'month') {
        $this->dateFrom = Carbon::now()->startOfMonth()->toDateString();
        $this->dateTo = Carbon::now()->endOfMonth()->toDateString();
    } else {
        $this->dateFrom = '';
        $this->dateTo = '';
    }
    $this->resetPage();
});

$resetFilters = action(function () {
    $this->reset(['dateFrom', 'dateTo', 'search', 'statusFilter']);
    $this->perPage = 10;
    $this->resetPage();
});

$reportRows = computed(function () {
    $limit = max(5, (int) ($this->perPage ?: 10));
    $searchTerm = strtolower(trim((string) $this->search));
    $like = '%' . $searchTerm . '%';

    if ($this->activeReport === 'appointments') {
        $query = Appointment::with(['patient', 'employee', 'service', 'transaction']);
        if ($this->dateFrom) {
            $query->whereDate('appointment_date', '>=', $this->dateFrom);
        }
        if ($this->dateTo) {
            $query->whereDate('appointment_date', '<=', $this->dateTo);
        }
        if ($this->statusFilter) {
            $query->where('status', $this->statusFilter);
        }
        if ($searchTerm !== '') {
            $query->where(function ($sub) use ($like) {
                $sub->whereHas('patient', function ($q) use ($like) {
                    $q->whereRaw('LOWER(full_name) LIKE ?', [$like])
                      ->orWhereRaw('LOWER(medical_number) LIKE ?', [$like]);
                })->orWhereHas('service', function ($q) use ($like) {
                    $q->whereRaw('LOWER(name) LIKE ?', [$like]);
                })->orWhereHas('employee', function ($q) use ($like) {
                    $q->whereRaw('LOWER(full_name) LIKE ?', [$like]);
                });
            });
        }
        return $query->orderBy('appointment_date', 'desc')->orderBy('appointment_time', 'desc')->paginate($limit);
    }

    if ($this->activeReport === 'transactions') {
        $query = Transaction::with(['appointment.patient', 'appointment.service', 'appointment.employee']);
        if ($this->dateFrom) {
            $query->whereDate('created_at', '>=', $this->dateFrom);
        }
        if ($this->dateTo) {
            $query->whereDate('created_at', '<=', $this->dateTo);
        }
        if ($this->statusFilter) {
            $query->where('payment_status', $this->statusFilter);
        }
        if ($searchTerm !== '') {
            $query->whereHas('appointment.patient', function ($q) use ($like) {
                $q->whereRaw('LOWER(full_name) LIKE ?', [$like])
                  ->orWhereRaw('LOWER(medical_number) LIKE ?', [$like]);
            });
        }
        return $query->orderBy('created_at', 'desc')->paginate($limit);
    }

    if ($this->activeReport === 'emr') {
        $query = MedicalRecord::with(['patient', 'employee', 'appointment.service']);
        if ($this->dateFrom) {
            $query->whereDate('created_at', '>=', $this->dateFrom);
        }
        if ($this->dateTo) {
            $query->whereDate('created_at', '<=', $this->dateTo);
        }
        if ($searchTerm !== '') {
            $query->where(function ($sub) use ($like) {
                $sub->whereHas('patient', function ($q) use ($like) {
                    $q->whereRaw('LOWER(full_name) LIKE ?', [$like])
                      ->orWhereRaw('LOWER(medical_number) LIKE ?', [$like]);
                })->orWhereHas('employee', function ($q) use ($like) {
                    $q->whereRaw('LOWER(full_name) LIKE ?', [$like]);
                })->orWhereRaw('LOWER(COALESCE(diagnoses, \'\')) LIKE ?', [$like])
                  ->orWhereRaw('LOWER(COALESCE(symptoms, \'\')) LIKE ?', [$like]);
            });
        }
        return $query->orderBy('created_at', 'desc')->paginate($limit);
    }

    // medicines
    $query = ClinicInventory::with('medicine');
    if ($this->dateFrom) {
        $query->whereDate('date_purchase', '>=', $this->dateFrom);
    }
    if ($this->dateTo) {
        $query->whereDate('date_purchase', '<=', $this->dateTo);
    }
    if ($searchTerm !== '') {
        $query->where(function ($sub) use ($like) {
            $sub->whereHas('medicine', function ($q) use ($like) {
                $q->whereRaw('LOWER(name) LIKE ?', [$like])
                  ->orWhereRaw('LOWER(generic_name) LIKE ?', [$like])
                  ->orWhereRaw('LOWER(brand_name) LIKE ?', [$like]);
            })->orWhereRaw('LOWER(batch_number) LIKE ?', [$like]);
        });
    }
    return $query->orderBy('expired', 'asc')->paginate($limit);
});

$exportQueryParams = computed(function () {
    return array_filter([
        'date_from' => $this->dateFrom,
        'date_to' => $this->dateTo,
        'search' => $this->search,
        'status' => $this->statusFilter,
    ], fn($v) => $v !== null && $v !== '');
});

?>

<div class="space-y-6">
    <!-- Header & Export Actions -->
    <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4">
        <div>
            <h2 class="text-2xl font-bold text-slate-800 tracking-tight">Pusat Pelaporan & Ekspor Data</h2>
            <p class="text-slate-500 text-sm">Filter laporan berdasarkan rentang tanggal dan ekspor data ke format PDF maupun Microsoft Excel.</p>
        </div>
        <div class="inline-flex flex-wrap items-center gap-2.5">
            <a href="{{ route('export.report', array_merge(['type' => $activeReport, 'format' => 'pdf'], $this->exportQueryParams)) }}" target="_blank" class="inline-flex items-center gap-2 px-4 py-2 bg-red-600 hover:bg-red-700 text-white font-semibold rounded-lg shadow-sm text-xs transition-colors">
                <svg class="size-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M7 21h10a2 2 0 002-2V9.414a1 1 0 00-.293-.707l-5.414-5.414A1 1 0 0012.586 3H7a2 2 0 00-2 2v14a2 2 0 002 2z" /></svg>
                Export PDF
            </a>
            <a href="{{ route('export.report', array_merge(['type' => $activeReport, 'format' => 'excel'], $this->exportQueryParams)) }}" target="_blank" class="inline-flex items-center gap-2 px-4 py-2 bg-emerald-600 hover:bg-emerald-700 text-white font-semibold rounded-lg shadow-sm text-xs transition-colors">
                <svg class="size-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 10v6m0 0l-3-3m3 3l3-3M3 17V7a2 2 0 012-2h6l2 2h6a2 2 0 012 2v8a2 2 0 01-2 2H5a2 2 0 01-2-2z" /></svg>
                Export Excel (.xls)
            </a>
        </div>
    </div>

    <!-- Report Type Tabs -->
    <div class="flex flex-wrap border-b border-slate-200 gap-6">
        <button wire:click="$set('activeReport', 'appointments')" class="py-2.5 font-semibold text-sm border-b-2 transition-all {{ $activeReport === 'appointments' ? 'border-blue-600 text-blue-600' : 'border-transparent text-slate-500 hover:text-slate-700' }}">
            Laporan Kunjungan Pasien
        </button>
        <button wire:click="$set('activeReport', 'transactions')" class="py-2.5 font-semibold text-sm border-b-2 transition-all {{ $activeReport === 'transactions' ? 'border-blue-600 text-blue-600' : 'border-transparent text-slate-500 hover:text-slate-700' }}">
            Laporan Transaksi
        </button>
        <button wire:click="$set('activeReport', 'emr')" class="py-2.5 font-semibold text-sm border-b-2 transition-all {{ $activeReport === 'emr' ? 'border-blue-600 text-blue-600' : 'border-transparent text-slate-500 hover:text-slate-700' }}">
            Laporan Rekam Medis (EMR)
        </button>
        <button wire:click="$set('activeReport', 'medicines')" class="py-2.5 font-semibold text-sm border-b-2 transition-all {{ $activeReport === 'medicines' ? 'border-blue-600 text-blue-600' : 'border-transparent text-slate-500 hover:text-slate-700' }}">
            Laporan Obat & Inventaris
        </button>
    </div>

    <!-- Filter Bar & Table Card -->
    <div class="bg-white rounded-xl shadow-sm border border-slate-100 overflow-hidden">
        <div class="p-4 border-b border-slate-100 space-y-3">
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-6 gap-3">
                <!-- Search -->
                <div class="lg:col-span-2 relative">
                    <label class="block text-[11px] font-semibold text-slate-500 mb-1">Kata Kunci Pencarian</label>
                    <input wire:model.live.debounce.300ms="search" type="text" placeholder="Cari pasien, RM, obat, diagnosa..." class="w-full px-3 py-2 border border-slate-200 rounded-lg text-xs focus:outline-none focus:ring-2 focus:ring-blue-500">
                </div>

                <!-- Date From -->
                <div>
                    <label class="block text-[11px] font-semibold text-slate-500 mb-1">Dari Tanggal</label>
                    <input wire:model.live="dateFrom" type="date" class="w-full px-3 py-2 border border-slate-200 rounded-lg text-xs focus:outline-none focus:ring-2 focus:ring-blue-500">
                </div>

                <!-- Date To -->
                <div>
                    <label class="block text-[11px] font-semibold text-slate-500 mb-1">Sampai Tanggal</label>
                    <input wire:model.live="dateTo" type="date" class="w-full px-3 py-2 border border-slate-200 rounded-lg text-xs focus:outline-none focus:ring-2 focus:ring-blue-500">
                </div>

                <!-- Status Filter (Conditional) -->
                <div>
                    <label class="block text-[11px] font-semibold text-slate-500 mb-1">Filter Status</label>
                    @if($activeReport === 'appointments')
                        <select wire:model.live="statusFilter" class="w-full px-3 py-2 border border-slate-200 rounded-lg text-xs focus:outline-none">
                            <option value="">Semua Status</option>
                            <option value="pending">Menunggu</option>
                            <option value="confirmed">Disetujui</option>
                            <option value="completed">Selesai</option>
                            <option value="canceled">Dibatalkan</option>
                        </select>
                    @elseif($activeReport === 'transactions')
                        <select wire:model.live="statusFilter" class="w-full px-3 py-2 border border-slate-200 rounded-lg text-xs focus:outline-none">
                            <option value="">Semua Status</option>
                            <option value="paid">Lunas</option>
                            <option value="unpaid">Belum Bayar</option>
                        </select>
                    @else
                        <select disabled class="w-full px-3 py-2 border border-slate-200 bg-slate-50 text-slate-400 rounded-lg text-xs">
                            <option>Semua Data</option>
                        </select>
                    @endif
                </div>

                <!-- Per Page Data Limit -->
                <div>
                    <label class="block text-[11px] font-semibold text-slate-500 mb-1">Batas Tampilan</label>
                    <select wire:model.live="perPage" class="w-full px-3 py-2 border border-slate-200 rounded-lg text-xs focus:outline-none">
                        <option value="5">5 Data / Hal</option>
                        <option value="10">10 Data / Hal</option>
                        <option value="25">25 Data / Hal</option>
                        <option value="50">50 Data / Hal</option>
                        <option value="100">100 Data / Hal</option>
                    </select>
                </div>
            </div>

            <!-- Quick Period Buttons -->
            <div class="flex flex-wrap items-center justify-between gap-2 pt-1">
                <div class="inline-flex flex-wrap items-center gap-1.5 text-xs">
                    <span class="text-slate-400 font-semibold mr-1">Filter Cepat:</span>
                    <button wire:click="setQuickPeriod('today')" type="button" class="px-2.5 py-1 bg-slate-100 hover:bg-blue-50 hover:text-blue-600 rounded font-semibold text-slate-600 transition-colors">Hari Ini</button>
                    <button wire:click="setQuickPeriod('week')" type="button" class="px-2.5 py-1 bg-slate-100 hover:bg-blue-50 hover:text-blue-600 rounded font-semibold text-slate-600 transition-colors">Minggu Ini</button>
                    <button wire:click="setQuickPeriod('month')" type="button" class="px-2.5 py-1 bg-slate-100 hover:bg-blue-50 hover:text-blue-600 rounded font-semibold text-slate-600 transition-colors">Bulan Ini</button>
                    <button wire:click="resetFilters" type="button" class="px-2.5 py-1 bg-red-50 hover:bg-red-100 text-red-600 rounded font-semibold transition-colors">Reset Filter</button>
                </div>
                <div class="text-xs text-slate-500">
                    Total Ditemukan: <span class="font-bold text-slate-800">{{ $this->reportRows->total() }}</span> data
                </div>
            </div>
        </div>

        <!-- Dynamic Table Content -->
        <div class="overflow-x-auto">
            @if($activeReport === 'appointments')
                <table class="min-w-full divide-y divide-slate-100">
                    <thead class="bg-slate-50/75">
                        <tr>
                            <th class="px-6 py-3.5 text-left text-xs font-semibold text-slate-500 uppercase">Tanggal & Jam</th>
                            <th class="px-6 py-3.5 text-left text-xs font-semibold text-slate-500 uppercase">Pasien (No. RM)</th>
                            <th class="px-6 py-3.5 text-left text-xs font-semibold text-slate-500 uppercase">Layanan & Tipe</th>
                            <th class="px-6 py-3.5 text-left text-xs font-semibold text-slate-500 uppercase">Pemeriksa</th>
                            <th class="px-6 py-3.5 text-left text-xs font-semibold text-slate-500 uppercase">Status</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-slate-100 text-sm">
                        @forelse($this->reportRows as $row)
                            <tr class="hover:bg-slate-50/50">
                                <td class="px-6 py-3.5 whitespace-nowrap text-slate-700 font-medium">
                                    {{ Carbon::parse($row->appointment_date)->format('d-m-Y') }}
                                    <span class="block text-xs text-slate-400">{{ Carbon::parse($row->appointment_time)->format('H:i') }} WIB</span>
                                </td>
                                <td class="px-6 py-3.5 whitespace-nowrap">
                                    <div class="font-semibold text-slate-800">{{ optional($row->patient)->full_name }}</div>
                                    <div class="text-xs text-slate-400">{{ optional($row->patient)->medical_number }}</div>
                                </td>
                                <td class="px-6 py-3.5 whitespace-nowrap">
                                    <div class="font-medium text-slate-800">{{ optional($row->service)->name }}</div>
                                    <span class="text-xs font-bold {{ $row->type === 'homecare' ? 'text-emerald-600' : 'text-blue-600' }}">
                                        {{ getServiceTypeLabel($row->type) }}
                                    </span>
                                </td>
                                <td class="px-6 py-3.5 whitespace-nowrap text-slate-700 font-semibold">
                                    {{ optional($row->employee)->full_name }}
                                </td>
                                <td class="px-6 py-3.5 whitespace-nowrap">
                                    <span class="px-2.5 py-0.5 text-xs font-bold rounded-full bg-slate-100 text-slate-700">
                                        {{ getAppointmentStatusLabel($row->status) }}
                                    </span>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="px-6 py-10 text-center text-sm text-slate-400">Tidak ada data kunjungan pasien pada filter ini.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>

            @elseif($activeReport === 'transactions')
                <table class="min-w-full divide-y divide-slate-100">
                    <thead class="bg-slate-50/75">
                        <tr>
                            <th class="px-6 py-3.5 text-left text-xs font-semibold text-slate-500 uppercase">No. Invoice</th>
                            <th class="px-6 py-3.5 text-left text-xs font-semibold text-slate-500 uppercase">Tanggal</th>
                            <th class="px-6 py-3.5 text-left text-xs font-semibold text-slate-500 uppercase">Pasien</th>
                            <th class="px-6 py-3.5 text-left text-xs font-semibold text-slate-500 uppercase">Metode</th>
                            <th class="px-6 py-3.5 text-left text-xs font-semibold text-slate-500 uppercase">Status</th>
                            <th class="px-6 py-3.5 text-right text-xs font-semibold text-slate-500 uppercase">Total Tagihan</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-slate-100 text-sm">
                        @forelse($this->reportRows as $tx)
                            <tr class="hover:bg-slate-50/50">
                                <td class="px-6 py-3.5 whitespace-nowrap font-bold text-slate-800">INV-{{ $tx->id }}</td>
                                <td class="px-6 py-3.5 whitespace-nowrap text-slate-600">{{ Carbon::parse($tx->created_at)->format('d-m-Y H:i') }}</td>
                                <td class="px-6 py-3.5 whitespace-nowrap">
                                    <div class="font-semibold text-slate-800">{{ optional(optional($tx->appointment)->patient)->full_name }}</div>
                                    <div class="text-xs text-slate-400">{{ optional(optional($tx->appointment)->service)->name }}</div>
                                </td>
                                <td class="px-6 py-3.5 whitespace-nowrap font-semibold text-slate-700">{{ $tx->payment_method === 'Cash' ? 'Tunai' : ($tx->payment_method ?? 'Tunai') }}</td>
                                <td class="px-6 py-3.5 whitespace-nowrap">
                                    <span class="px-2.5 py-0.5 text-xs font-bold rounded-full {{ $tx->payment_status === 'paid' ? 'bg-emerald-50 text-emerald-700' : 'bg-amber-50 text-amber-700' }}">
                                        {{ getPaymentStatusLabel($tx->payment_status) }}
                                    </span>
                                </td>
                                <td class="px-6 py-3.5 whitespace-nowrap text-right font-bold text-slate-800">
                                    Rp {{ number_format($tx->total_amount, 0, ',', '.') }}
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="px-6 py-10 text-center text-sm text-slate-400">Tidak ada data transaksi pada filter ini.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>

            @elseif($activeReport === 'emr')
                <table class="min-w-full divide-y divide-slate-100">
                    <thead class="bg-slate-50/75">
                        <tr>
                            <th class="px-6 py-3.5 text-left text-xs font-semibold text-slate-500 uppercase">Tanggal Periksa</th>
                            <th class="px-6 py-3.5 text-left text-xs font-semibold text-slate-500 uppercase">Pasien (No. RM)</th>
                            <th class="px-6 py-3.5 text-left text-xs font-semibold text-slate-500 uppercase">Pemeriksa</th>
                            <th class="px-6 py-3.5 text-left text-xs font-semibold text-slate-500 uppercase">Tanda Vital</th>
                            <th class="px-6 py-3.5 text-left text-xs font-semibold text-slate-500 uppercase">Diagnosa & Keluhan</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-slate-100 text-sm">
                        @forelse($this->reportRows as $rec)
                            <tr class="hover:bg-slate-50/50">
                                <td class="px-6 py-3.5 whitespace-nowrap text-slate-600 font-medium">{{ Carbon::parse($rec->created_at)->format('d-m-Y H:i') }} WIB</td>
                                <td class="px-6 py-3.5 whitespace-nowrap">
                                    <div class="font-semibold text-slate-800">{{ optional($rec->patient)->full_name }}</div>
                                    <div class="text-xs text-slate-400">{{ optional($rec->patient)->medical_number }}</div>
                                </td>
                                <td class="px-6 py-3.5 whitespace-nowrap font-semibold text-slate-700">{{ optional($rec->employee)->full_name }}</td>
                                <td class="px-6 py-3.5 whitespace-nowrap text-xs text-slate-600">
                                    TD: <strong>{{ $rec->blood_pressure ?? '-' }}</strong> | Nadi: <strong>{{ $rec->heart_rate ?? '-' }}</strong> | Suhu: <strong>{{ $rec->temperature ?? '-' }}°C</strong>
                                </td>
                                <td class="px-6 py-3.5">
                                    <div class="font-bold text-slate-800">{{ $rec->diagnoses }}</div>
                                    <div class="text-xs text-slate-500 truncate max-w-md">{{ $rec->symptoms }}</div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="px-6 py-10 text-center text-sm text-slate-400">Tidak ada data rekam medis pada filter ini.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>

            @elseif($activeReport === 'medicines')
                <table class="min-w-full divide-y divide-slate-100">
                    <thead class="bg-slate-50/75">
                        <tr>
                            <th class="px-6 py-3.5 text-left text-xs font-semibold text-slate-500 uppercase">Nama Obat & Merk</th>
                            <th class="px-6 py-3.5 text-left text-xs font-semibold text-slate-500 uppercase">Sediaan & Dosis</th>
                            <th class="px-6 py-3.5 text-left text-xs font-semibold text-slate-500 uppercase">No. Batch</th>
                            <th class="px-6 py-3.5 text-left text-xs font-semibold text-slate-500 uppercase">Tgl Beli / Kadaluarsa</th>
                            <th class="px-6 py-3.5 text-right text-xs font-semibold text-slate-500 uppercase">Harga Jual</th>
                            <th class="px-6 py-3.5 text-center text-xs font-semibold text-slate-500 uppercase">Stok</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-slate-100 text-sm">
                        @forelse($this->reportRows as $inv)
                            <tr class="hover:bg-slate-50/50">
                                <td class="px-6 py-3.5 whitespace-nowrap">
                                    <div class="font-semibold text-slate-800">{{ optional($inv->medicine)->name }}</div>
                                    <div class="text-xs text-slate-400">{{ optional($inv->medicine)->brand_name }} ({{ optional($inv->medicine)->generic_name }})</div>
                                </td>
                                <td class="px-6 py-3.5 whitespace-nowrap text-slate-700">
                                    {{ getDosageTypeLabel(optional($inv->medicine)->type_dosage) }} - {{ optional($inv->medicine)->strength_dosage }}
                                </td>
                                <td class="px-6 py-3.5 whitespace-nowrap font-bold text-slate-700">{{ $inv->batch_number }}</td>
                                <td class="px-6 py-3.5 whitespace-nowrap text-xs text-slate-600">
                                    <div>Beli: {{ $inv->date_purchase ? $inv->date_purchase->format('d-m-Y') : '-' }}</div>
                                    <div class="font-semibold {{ $inv->expired && $inv->expired->isPast() ? 'text-red-600' : 'text-slate-700' }}">
                                        Exp: {{ $inv->expired ? $inv->expired->format('d-m-Y') : '-' }}
                                    </div>
                                </td>
                                <td class="px-6 py-3.5 whitespace-nowrap text-right font-semibold text-slate-700">
                                    Rp {{ number_format($inv->price_sale, 0, ',', '.') }}
                                </td>
                                <td class="px-6 py-3.5 whitespace-nowrap text-center font-bold {{ $inv->stock <= $inv->min_stock ? 'text-red-600' : 'text-slate-800' }}">
                                    {{ $inv->stock }} {{ optional($inv->medicine)->unit }}
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="px-6 py-10 text-center text-sm text-slate-400">Tidak ada data inventaris obat pada filter ini.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            @endif
        </div>

        <div class="p-4 border-t border-slate-100 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            <div class="text-xs text-slate-500">
                Menampilkan <span class="font-bold text-slate-700">{{ $this->reportRows->firstItem() ?? 0 }}</span> - <span class="font-bold text-slate-700">{{ $this->reportRows->lastItem() ?? 0 }}</span> dari <span class="font-bold text-slate-700">{{ $this->reportRows->total() }}</span> data
            </div>
            @if($this->reportRows->hasPages())
                <div>
                    {{ $this->reportRows->links() }}
                </div>
            @endif
        </div>
    </div>
</div>

