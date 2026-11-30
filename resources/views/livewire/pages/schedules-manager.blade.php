<?php

use function Livewire\Volt\{state, rules, computed, action, layout, uses, updated};
use Livewire\WithPagination;
use App\Models\Appointment;
use App\Models\Employee;
use App\Models\EmployeeSchedule;
use App\Models\EmployeeSession;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Carbon;

layout('layouts.app');
uses([WithPagination::class]);

state([
    'search' => '',
    'showCreateModal' => false,
    'showEditModal' => false,
    'showDeleteModal' => false,
    'showSessionsModal' => false,
    
    // Form fields
    'employee_id' => '',
    'type' => 'clinic', // clinic, homecare, hybrid
    'shift_date' => '',
    'start_time' => '08:00',
    'end_time' => '12:00',
    'max_session' => 4,
    'per_session' => 60, // minutes
    'auto_generate' => true,

    'editing' => null,
    'deleting' => null,
    'selectedSchedule' => null,
]);

rules([
    'employee_id' => 'required|exists:employees,id',
    'type' => 'required|in:clinic,homecare,hybrid',
    'shift_date' => 'required|date|after_or_equal:today',
    'start_time' => 'required',
    'end_time' => 'required|after:start_time',
    'max_session' => 'required|integer|min:1|max:24',
    'per_session' => 'required|integer|min:15|max:480',
]);

$recalculateMaxSession = action(function () {
    if (!$this->start_time || !$this->end_time) return;
    try {
        $start = Carbon::parse($this->start_time);
        $end = Carbon::parse($this->end_time);
        $duration = max(15, (int) ($this->per_session ?: 60));
        $totalMinutes = $start->diffInMinutes($end, false);
        if ($totalMinutes >= $duration) {
            $this->max_session = intdiv($totalMinutes, $duration);
        }
    } catch (\Throwable $e) {
        // ignore invalid time strings while typing
    }
});

updated([
    'search' => function () {
        $this->resetPage();
    },
    'start_time' => function () {
        $this->recalculateMaxSession();
    },
    'end_time' => function () {
        $this->recalculateMaxSession();
    },
    'per_session' => function () {
        $this->recalculateMaxSession();
    },
]);

$calculatedMaxPossibleSessions = computed(function () {
    if (!$this->start_time || !$this->end_time) return 0;
    try {
        $start = Carbon::parse($this->start_time);
        $end = Carbon::parse($this->end_time);
        $duration = max(15, (int) ($this->per_session ?: 60));
        $totalMinutes = $start->diffInMinutes($end, false);
        return $totalMinutes >= $duration ? intdiv($totalMinutes, $duration) : 0;
    } catch (\Throwable $e) {
        return 0;
    }
});

$schedules = computed(function () {
    $query = EmployeeSchedule::with(['employee.clinicDepartment', 'sessions']);

    $searchTerm = strtolower(trim((string) $this->search));
    if ($searchTerm !== '') {
        $like = '%' . $searchTerm . '%';
        $query->where(function ($subQuery) use ($like) {
            $subQuery->whereHas('employee', function ($q) use ($like) {
                $q->whereRaw('LOWER(full_name) LIKE ?', [$like])
                  ->orWhereHas('clinicDepartment', function ($dq) use ($like) {
                      $dq->whereRaw('LOWER(name) LIKE ?', [$like]);
                  });
            })->orWhereRaw('LOWER(type) LIKE ?', [$like]);
        });
    }

    return $query->orderBy('shift_date', 'desc')->paginate(10);
});

$employees = computed(function () {
    return Employee::orderBy('full_name')->get();
});

$canManage = computed(function () {
    return Gate::allows('manage-schedules');
});

// Helper validation for schedule overlaps
$checkOverlap = function ($employeeId, $date, $start, $end, $excludeId = null) {
    $query = EmployeeSchedule::where('employee_id', $employeeId)
        ->where('shift_date', $date)
        ->where(function ($q) use ($start, $end) {
            $q->where(function ($sub) use ($start, $end) {
                $sub->where('start_time', '>=', $start)
                    ->where('start_time', '<', $end);
            })->orWhere(function ($sub) use ($start, $end) {
                $sub->where('end_time', '>', $start)
                    ->where('end_time', '<=', $end);
            })->orWhere(function ($sub) use ($start, $end) {
                $sub->where('start_time', '<=', $start)
                    ->where('end_time', '>=', $end);
            });
        });

    if ($excludeId) {
        $query->where('id', '!=', $excludeId);
    }

    return $query->exists();
};

$validateSessionCapacity = action(function () {
    $start = Carbon::parse($this->start_time);
    $end = Carbon::parse($this->end_time);
    $duration = max(15, (int) ($this->per_session ?: 60));
    $totalMinutes = $start->diffInMinutes($end, false);

    if ($totalMinutes < $duration) {
        $this->addError('end_time', "Rentang jam shift ({$totalMinutes} menit) tidak mencukupi untuk minimal 1 sesi berdurasi {$duration} menit.");
        return false;
    }

    $maxPossible = intdiv($totalMinutes, $duration);
    if ((int) $this->max_session > $maxPossible) {
        $this->addError('max_session', "Kapasitas maksimal untuk shift {$this->start_time} - {$this->end_time} ({$totalMinutes} menit) dengan durasi {$duration} menit/sesi adalah {$maxPossible} sesi.");
        return false;
    }

    return true;
});

$generateSessionsForSchedule = function (EmployeeSchedule $schedule) {
    $start = Carbon::parse($schedule->start_time);
    $end = Carbon::parse($schedule->end_time);
    $duration = max(15, (int) ($schedule->per_session ?: 60));
    $maxSession = max(1, (int) ($schedule->max_session ?: 1));

    $curr = $start->copy();
    $sessionsCount = 0;

    while ($curr->copy()->addMinutes($duration)->lte($end) && $sessionsCount < $maxSession) {
        $sessEnd = $curr->copy()->addMinutes($duration);
        EmployeeSession::create([
            'schedule_id' => $schedule->id,
            'start_time' => $curr->toTimeString(),
            'note' => 'Sesi ' . ($sessionsCount + 1) . ' (' . $curr->format('H:i') . ' - ' . $sessEnd->format('H:i') . ' WIB)',
        ]);
        $curr->addMinutes($duration);
        $sessionsCount++;
    }

    if ($sessionsCount === 0) {
        $sessEnd = $start->copy()->addMinutes($duration);
        if ($sessEnd->gt($end)) {
            $sessEnd = $end->copy();
        }
        EmployeeSession::create([
            'schedule_id' => $schedule->id,
            'start_time' => $start->toTimeString(),
            'note' => 'Sesi 1 (' . $start->format('H:i') . ' - ' . $sessEnd->format('H:i') . ' WIB)',
        ]);
    }
};

$store = action(function () use ($checkOverlap, $generateSessionsForSchedule) {
    Gate::authorize('manage-schedules');
    $this->validate();

    if (!$this->validateSessionCapacity()) {
        return;
    }

    // Check overlaps
    if ($checkOverlap($this->employee_id, $this->shift_date, $this->start_time, $this->end_time)) {
        $this->addError('employee_id', 'Staf medis sudah memiliki jadwal kerja lain yang bentrok pada jam tersebut.');
        return;
    }

    $schedule = EmployeeSchedule::create([
        'employee_id' => $this->employee_id,
        'type' => $this->type,
        'shift_date' => $this->shift_date,
        'start_time' => $this->start_time,
        'end_time' => $this->end_time,
        'max_session' => $this->max_session,
        'per_session' => $this->per_session,
    ]);

    // Always generate session blocks so dropdown sesi jam in booking is never empty
    $generateSessionsForSchedule($schedule);

    $this->reset('employee_id', 'type', 'shift_date', 'start_time', 'end_time', 'max_session', 'per_session', 'auto_generate', 'showCreateModal');
    $this->dispatch('toast', message: 'Jadwal kerja dan slot sesi antrean berhasil dibuat.', type: 'success');
});

$edit = action(function (EmployeeSchedule $schedule) {
    Gate::authorize('manage-schedules');
    $this->editing = $schedule;
    $this->employee_id = $schedule->employee_id;
    $this->type = $schedule->type;
    $this->shift_date = $schedule->shift_date;
    $this->start_time = Carbon::parse($schedule->start_time)->format('H:i');
    $this->end_time = Carbon::parse($schedule->end_time)->format('H:i');
    $this->max_session = $schedule->max_session;
    $this->per_session = $schedule->per_session;
    $this->auto_generate = true;
    $this->showEditModal = true;
});

$update = action(function () use ($checkOverlap, $generateSessionsForSchedule) {
    Gate::authorize('manage-schedules');
    $this->validate([
        'employee_id' => 'required|exists:employees,id',
        'type' => 'required|in:clinic,homecare,hybrid',
        'shift_date' => 'required|date',
        'start_time' => 'required',
        'end_time' => 'required|after:start_time',
        'max_session' => 'required|integer|min:1|max:24',
        'per_session' => 'required|integer|min:15|max:480',
    ]);

    if (!$this->validateSessionCapacity()) {
        return;
    }

    // Check overlaps excluding current schedule
    if ($checkOverlap($this->employee_id, $this->shift_date, $this->start_time, $this->end_time, $this->editing->id)) {
        $this->addError('employee_id', 'Staf medis sudah memiliki jadwal kerja lain yang bentrok pada jam tersebut.');
        return;
    }

    $this->editing->update([
        'employee_id' => $this->employee_id,
        'type' => $this->type,
        'shift_date' => $this->shift_date,
        'start_time' => $this->start_time,
        'end_time' => $this->end_time,
        'max_session' => $this->max_session,
        'per_session' => $this->per_session,
    ]);

    // Check if any existing session in this schedule is already booked
    $existingSessionIds = $this->editing->sessions()->pluck('id')->toArray();
    $hasBookedAppointments = !empty($existingSessionIds) && Appointment::whereIn('session_id', $existingSessionIds)
        ->where('status', '!=', 'canceled')
        ->exists();

    if (!$hasBookedAppointments && $this->auto_generate) {
        $this->editing->sessions()->delete();
        $generateSessionsForSchedule($this->editing);
    } elseif ($this->editing->sessions()->count() === 0) {
        $generateSessionsForSchedule($this->editing);
    }

    $this->reset('employee_id', 'type', 'shift_date', 'start_time', 'end_time', 'max_session', 'per_session', 'editing', 'showEditModal');
    $this->dispatch('toast', message: 'Jadwal kerja berhasil diperbarui.', type: 'success');
});

$confirmDelete = action(function (EmployeeSchedule $schedule) {
    Gate::authorize('manage-schedules');
    $this->deleting = $schedule;
    $this->showDeleteModal = true;
});

$delete = action(function () {
    Gate::authorize('manage-schedules');
    $this->deleting->delete();
    $this->reset('deleting', 'showDeleteModal');
    $this->dispatch('toast', message: 'Jadwal kerja beserta seluruh sesinya berhasil dihapus.', type: 'success');
});

$viewSessions = action(function (EmployeeSchedule $schedule) use ($generateSessionsForSchedule) {
    $sched = EmployeeSchedule::with('sessions')->find($schedule->id);
    if ($sched && $sched->sessions->isEmpty()) {
        $generateSessionsForSchedule($sched);
        $sched = EmployeeSchedule::with('sessions')->find($schedule->id);
    }
    $this->selectedSchedule = $sched;
    $this->showSessionsModal = true;
});

$deleteSession = action(function ($sessionId) {
    Gate::authorize('manage-schedules');
    EmployeeSession::destroy($sessionId);
    // Refresh sessions view
    $this->selectedSchedule = EmployeeSchedule::with('sessions')->find($this->selectedSchedule->id);
    $this->dispatch('toast', message: 'Sesi jadwal berhasil dihapus.', type: 'success');
});

?>

<div class="space-y-6">
    <!-- Header -->
    <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4">
        <div>
            <h2 class="text-2xl font-bold text-slate-800 tracking-tight">Manajemen Penjadwalan & Kapasitas</h2>
            <p class="text-slate-500 text-sm">Kelola shift kerja staf medis, tentukan lokasi operasional, dan alokasikan kapasitas sesi.</p>
        </div>
        @if($this->canManage)
        <button wire:click="$set('showCreateModal', true)" class="inline-flex items-center gap-2 px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white font-semibold rounded-lg shadow-sm text-sm transition-colors duration-150">
            <x-icon name="plus" class="size-4" />
            Tambah Jadwal
        </button>
        @endif
    </div>

    <!-- Filters & Datatable Card -->
    <div class="bg-white rounded-xl shadow-sm border border-slate-100 overflow-hidden">
        <div class="p-4 border-b border-slate-100 flex flex-col md:flex-row gap-3">
            <div class="relative flex-1">
                <span class="absolute inset-y-0 left-0 pl-3 flex items-center text-slate-400">
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path></svg>
                </span>
                <input wire:model.live.debounce.300ms="search" type="text" placeholder="Cari berdasarkan nama staf medis..." class="w-full pl-10 pr-4 py-2 border border-slate-200 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-all">
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-100">
                <thead class="bg-slate-50/75">
                    <tr>
                        <th class="px-6 py-3.5 text-left text-xs font-semibold text-slate-500 uppercase tracking-wider">Staf Medis</th>
                        <th class="px-6 py-3.5 text-left text-xs font-semibold text-slate-500 uppercase tracking-wider">Tanggal Kerja</th>
                        <th class="px-6 py-3.5 text-left text-xs font-semibold text-slate-500 uppercase tracking-wider">Jam Shift</th>
                        <th class="px-6 py-3.5 text-left text-xs font-semibold text-slate-500 uppercase tracking-wider">Lokasi Layanan</th>
                        <th class="px-6 py-3.5 text-left text-xs font-semibold text-slate-500 uppercase tracking-wider">Kapasitas (Durasi)</th>
                        <th class="px-6 py-3.5 text-right text-xs font-semibold text-slate-500 uppercase tracking-wider">Aksi</th>
                    </tr>
                </thead>
                <tbody class="bg-white divide-y divide-slate-100">
                    @forelse ($this->schedules as $sched)
                        <tr class="hover:bg-slate-50/50 transition-colors">
                            <td class="px-6 py-4 whitespace-nowrap">
                                <div class="text-sm font-semibold text-slate-800">{{ optional($sched->employee)->full_name }}</div>
                                <div class="text-xs text-slate-400">{{ optional(optional($sched->employee)->clinicDepartment)->name }}</div>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-slate-600 font-semibold">
                                {{ Carbon::parse($sched->shift_date)->format('d-m-Y') }}
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-slate-600 font-medium">
                                {{ Carbon::parse($sched->start_time)->format('H:i') }} - {{ Carbon::parse($sched->end_time)->format('H:i') }} WIB
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                @if($sched->type === 'homecare')
                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-xs font-semibold bg-emerald-50 text-emerald-700 border border-emerald-200">
                                        <span class="h-1.5 w-1.5 rounded-full bg-emerald-500"></span>
                                        Homecare
                                    </span>
                                @elseif($sched->type === 'clinic')
                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-xs font-semibold bg-blue-50 text-blue-700 border border-blue-200">
                                        <span class="h-1.5 w-1.5 rounded-full bg-blue-500"></span>
                                        In-Clinic
                                    </span>
                                @else
                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-xs font-semibold bg-purple-50 text-purple-700 border border-purple-200">
                                        <span class="h-1.5 w-1.5 rounded-full bg-purple-500"></span>
                                        Hybrid
                                    </span>
                                @endif
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-slate-600 font-medium">
                                {{ $sched->max_session }} sesi ({{ $sched->per_session }} mnt/sesi)
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium">
                                <div class="inline-flex items-center gap-2">
                                    <button wire:click="viewSessions({{ $sched->id }})" title="Lihat Sesi Kunjungan" class="px-2 py-1 bg-slate-50 border border-slate-200 hover:bg-blue-50 hover:text-blue-600 hover:border-blue-200 text-slate-600 text-xs font-semibold rounded-md transition-colors">
                                        Lihat Sesi
                                    </button>
                                    @if($this->canManage)
                                    <button wire:click="edit({{ $sched->id }})" class="p-1 text-slate-400 hover:text-blue-600 rounded-md hover:bg-slate-50 transition-colors">
                                        <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
                                        </svg>
                                    </button>
                                    <button wire:click="confirmDelete({{ $sched->id }})" class="p-1 text-slate-400 hover:text-red-600 rounded-md hover:bg-slate-50 transition-colors">
                                        <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                                        </svg>
                                    </button>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-6 py-10 text-center text-sm text-slate-400">
                                Tidak ada jadwal kerja yang ditemukan.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($this->schedules->hasPages())
        <div class="p-4 border-t border-slate-100">
            {{ $this->schedules->links() }}
        </div>
        @endif
    </div>

    <!-- Create Modal -->
    @if($showCreateModal)
    <div class="fixed inset-0 z-50 overflow-y-auto">
        <div class="flex items-center justify-center min-h-screen px-4 pt-4 pb-20 text-center sm:block sm:p-0">
            <div class="fixed inset-0 transition-opacity" aria-hidden="true">
                <div class="absolute inset-0 bg-slate-900/40 backdrop-blur-xs"></div>
            </div>
            <span class="hidden sm:inline-block sm:align-middle sm:h-screen" aria-hidden="true">&#8203;</span>
            
            <div class="inline-block align-bottom bg-white rounded-xl text-left overflow-hidden shadow-xl transform transition-all sm:my-8 sm:align-middle sm:max-w-lg sm:w-full">
                <div class="p-6">
                    <h3 class="text-lg font-bold text-slate-900 mb-4">Buat Jadwal Shift Baru</h3>
                    
                    <form wire:submit.prevent="store" class="space-y-4">
                        <div>
                            <label for="c_employee" class="block text-sm font-semibold text-slate-700">Pilih Staf Medis</label>
                            <select wire:model="employee_id" id="c_employee" class="w-full mt-1.5 px-3 py-2 border border-slate-200 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
                                <option value="">-- Pilih Staf Medis --</option>
                                @foreach($this->employees as $emp)
                                    <option value="{{ $emp->id }}">{{ $emp->full_name }} ({{ optional($emp->clinicDepartment)->name }})</option>
                                @endforeach
                            </select>
                            @error('employee_id') <span class="text-red-500 text-xs mt-1 block">{{ $message }}</span> @enderror
                        </div>

                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div>
                                <label for="c_type" class="block text-sm font-semibold text-slate-700">Lokasi Kerja</label>
                                <select wire:model="type" id="c_type" class="w-full mt-1.5 px-3 py-2 border border-slate-200 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
                                    <option value="clinic">In-Clinic</option>
                                    <option value="homecare">Homecare</option>
                                    <option value="hybrid">Hybrid</option>
                                </select>
                            </div>
                            <div>
                                <label for="c_date" class="block text-sm font-semibold text-slate-700">Tanggal Shift</label>
                                <input wire:model="shift_date" type="date" min="{{ date('Y-m-d') }}" id="c_date" class="w-full mt-1.5 px-3 py-2 border border-slate-200 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
                                @error('shift_date') <span class="text-red-500 text-xs mt-1 block">{{ $message }}</span> @enderror
                            </div>
                            <div>
                                <label for="c_start" class="block text-sm font-semibold text-slate-700">Jam Mulai</label>
                                <input wire:model.live="start_time" type="time" id="c_start" class="w-full mt-1.5 px-3 py-2 border border-slate-200 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
                                @error('start_time') <span class="text-red-500 text-xs mt-1 block">{{ $message }}</span> @enderror
                            </div>
                            <div>
                                <label for="c_end" class="block text-sm font-semibold text-slate-700">Jam Selesai</label>
                                <input wire:model.live="end_time" type="time" id="c_end" class="w-full mt-1.5 px-3 py-2 border border-slate-200 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
                                @error('end_time') <span class="text-red-500 text-xs mt-1 block">{{ $message }}</span> @enderror
                            </div>
                            <div>
                                <label for="c_per" class="block text-sm font-semibold text-slate-700">Durasi Per Sesi (Menit)</label>
                                <input wire:model.live="per_session" type="number" min="15" step="15" id="c_per" class="w-full mt-1.5 px-3 py-2 border border-slate-200 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
                                @error('per_session') <span class="text-red-500 text-xs mt-1 block">{{ $message }}</span> @enderror
                            </div>
                            <div>
                                <label for="c_max" class="block text-sm font-semibold text-slate-700">Kapasitas Sesi Kerja</label>
                                <input wire:model.live="max_session" type="number" min="1" max="{{ max(1, $this->calculatedMaxPossibleSessions) }}" id="c_max" class="w-full mt-1.5 px-3 py-2 border border-slate-200 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
                                @error('max_session') <span class="text-red-500 text-xs mt-1 block">{{ $message }}</span> @enderror
                            </div>
                        </div>

                        <div class="bg-blue-50/70 border border-blue-100 rounded-lg p-3 text-xs text-slate-600 space-y-1">
                            <div class="font-bold text-blue-800">Informasi Kapasitas & Sesi Antrean:</div>
                            <div>Rentang shift <span class="font-semibold text-slate-800">{{ $start_time }} - {{ $end_time }} WIB</span> dengan durasi <span class="font-semibold text-slate-800">{{ $per_session ?: 60 }} menit/sesi</span> menyediakan maksimal <span class="font-bold text-blue-700">{{ $this->calculatedMaxPossibleSessions }} slot sesi</span>.</div>
                        </div>

                        <div class="flex items-center gap-3 py-2">
                            <input wire:model="auto_generate" type="checkbox" id="c_auto" class="h-4.5 w-4.5 text-blue-600 rounded border-slate-300 focus:ring-blue-500">
                            <label for="c_auto" class="text-sm font-semibold text-slate-700">Buat sesi antrian pemesanan secara otomatis</label>
                        </div>

                        <div class="flex justify-end gap-3 pt-4 border-t border-slate-100">
                            <button wire:click="$set('showCreateModal', false)" type="button" class="px-4 py-2 border border-slate-200 hover:bg-slate-50 text-slate-700 rounded-lg text-sm font-semibold transition-colors duration-150">
                                Batal
                            </button>
                            <button type="submit" class="px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white rounded-lg text-sm font-semibold shadow-sm transition-colors duration-150">
                                Simpan Shift
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
    @endif

    <!-- Edit Modal -->
    @if($showEditModal)
    <div class="fixed inset-0 z-50 overflow-y-auto">
        <div class="flex items-center justify-center min-h-screen px-4 pt-4 pb-20 text-center sm:block sm:p-0">
            <div class="fixed inset-0 transition-opacity" aria-hidden="true">
                <div class="absolute inset-0 bg-slate-900/40 backdrop-blur-xs"></div>
            </div>
            <span class="hidden sm:inline-block sm:align-middle sm:h-screen" aria-hidden="true">&#8203;</span>
            
            <div class="inline-block align-bottom bg-white rounded-xl text-left overflow-hidden shadow-xl transform transition-all sm:my-8 sm:align-middle sm:max-w-lg sm:w-full">
                <div class="p-6">
                    <h3 class="text-lg font-bold text-slate-900 mb-4">Edit Jadwal Shift</h3>
                    
                    <form wire:submit.prevent="update" class="space-y-4">
                        <div>
                            <label for="e_employee" class="block text-sm font-semibold text-slate-700">Pilih Staf Medis</label>
                            <select wire:model="employee_id" id="e_employee" class="w-full mt-1.5 px-3 py-2 border border-slate-200 rounded-lg text-sm focus:outline-none">
                                <option value="">-- Pilih Staf Medis --</option>
                                @foreach($this->employees as $emp)
                                    <option value="{{ $emp->id }}">{{ $emp->full_name }} ({{ optional($emp->clinicDepartment)->name }})</option>
                                @endforeach
                            </select>
                            @error('employee_id') <span class="text-red-500 text-xs mt-1 block">{{ $message }}</span> @enderror
                        </div>

                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div>
                                <label for="e_type" class="block text-sm font-semibold text-slate-700">Lokasi Kerja</label>
                                <select wire:model="type" id="e_type" class="w-full mt-1.5 px-3 py-2 border border-slate-200 rounded-lg text-sm focus:outline-none">
                                    <option value="clinic">In-Clinic</option>
                                    <option value="homecare">Homecare</option>
                                    <option value="hybrid">Hybrid</option>
                                </select>
                            </div>
                            <div>
                                <label for="e_date" class="block text-sm font-semibold text-slate-700">Tanggal Shift</label>
                                <input wire:model="shift_date" type="date" id="e_date" class="w-full mt-1.5 px-3 py-2 border border-slate-200 rounded-lg text-sm focus:outline-none">
                                @error('shift_date') <span class="text-red-500 text-xs mt-1 block">{{ $message }}</span> @enderror
                            </div>
                            <div>
                                <label for="e_start" class="block text-sm font-semibold text-slate-700">Jam Mulai</label>
                                <input wire:model.live="start_time" type="time" id="e_start" class="w-full mt-1.5 px-3 py-2 border border-slate-200 rounded-lg text-sm focus:outline-none">
                                @error('start_time') <span class="text-red-500 text-xs mt-1 block">{{ $message }}</span> @enderror
                            </div>
                            <div>
                                <label for="e_end" class="block text-sm font-semibold text-slate-700">Jam Selesai</label>
                                <input wire:model.live="end_time" type="time" id="e_end" class="w-full mt-1.5 px-3 py-2 border border-slate-200 rounded-lg text-sm focus:outline-none">
                                @error('end_time') <span class="text-red-500 text-xs mt-1 block">{{ $message }}</span> @enderror
                            </div>
                            <div>
                                <label for="e_per" class="block text-sm font-semibold text-slate-700">Durasi Per Sesi (Menit)</label>
                                <input wire:model.live="per_session" type="number" min="15" step="15" id="e_per" class="w-full mt-1.5 px-3 py-2 border border-slate-200 rounded-lg text-sm focus:outline-none">
                                @error('per_session') <span class="text-red-500 text-xs mt-1 block">{{ $message }}</span> @enderror
                            </div>
                            <div>
                                <label for="e_max" class="block text-sm font-semibold text-slate-700">Kapasitas Sesi Kerja</label>
                                <input wire:model.live="max_session" type="number" min="1" max="{{ max(1, $this->calculatedMaxPossibleSessions) }}" id="e_max" class="w-full mt-1.5 px-3 py-2 border border-slate-200 rounded-lg text-sm focus:outline-none">
                                @error('max_session') <span class="text-red-500 text-xs mt-1 block">{{ $message }}</span> @enderror
                            </div>
                        </div>

                        <div class="bg-blue-50/70 border border-blue-100 rounded-lg p-3 text-xs text-slate-600 space-y-1">
                            <div class="font-bold text-blue-800">Informasi Kapasitas & Sesi Antrean:</div>
                            <div>Rentang shift <span class="font-semibold text-slate-800">{{ $start_time }} - {{ $end_time }} WIB</span> dengan durasi <span class="font-semibold text-slate-800">{{ $per_session ?: 60 }} menit/sesi</span> menyediakan maksimal <span class="font-bold text-blue-700">{{ $this->calculatedMaxPossibleSessions }} slot sesi</span>.</div>
                        </div>

                        <div class="flex items-center gap-3 py-1">
                            <input wire:model="auto_generate" type="checkbox" id="e_auto" class="h-4.5 w-4.5 text-blue-600 rounded border-slate-300 focus:ring-blue-500">
                            <label for="e_auto" class="text-sm font-semibold text-slate-700">Perbarui slot sesi antrean otomatis (jika belum ada booking aktif)</label>
                        </div>

                        <div class="flex justify-end gap-3 pt-4 border-t border-slate-100">
                            <button wire:click="$set('showEditModal', false)" type="button" class="px-4 py-2 border border-slate-200 hover:bg-slate-50 text-slate-700 rounded-lg text-sm font-semibold transition-colors duration-150">
                                Batal
                            </button>
                            <button type="submit" class="px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white rounded-lg text-sm font-semibold shadow-sm transition-colors duration-150">
                                Perbarui Shift
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
    @endif

    <!-- Delete Confirmation Modal -->
    @if($showDeleteModal)
    <div class="fixed inset-0 z-50 overflow-y-auto">
        <div class="flex items-center justify-center min-h-screen px-4 pt-4 pb-20 text-center sm:block sm:p-0">
            <div class="fixed inset-0 transition-opacity" aria-hidden="true">
                <div class="absolute inset-0 bg-slate-900/40 backdrop-blur-xs"></div>
            </div>
            <span class="hidden sm:inline-block sm:align-middle sm:h-screen" aria-hidden="true">&#8203;</span>
            
            <div class="inline-block align-bottom bg-white rounded-xl text-left overflow-hidden shadow-xl transform transition-all sm:my-8 sm:align-middle sm:max-w-md sm:w-full">
                <div class="p-6">
                    <div class="sm:flex sm:items-start">
                        <div class="mx-auto flex-shrink-0 flex items-center justify-center h-12 w-12 rounded-full bg-red-100 sm:mx-0 sm:h-10 sm:w-10">
                            <svg class="h-6 w-6 text-red-600" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                            </svg>
                        </div>
                        <div class="mt-3 text-center sm:mt-0 sm:ml-4 sm:text-left">
                            <h3 class="text-lg font-bold text-slate-900">Hapus Jadwal Shift</h3>
                            <div class="mt-2">
                                <p class="text-sm text-slate-500">Apakah Anda yakin ingin menghapus jadwal shift untuk staf medis <span class="font-semibold text-slate-800">{{ optional($deleting?->employee)->full_name }}</span> pada tanggal {{ $deleting?->shift_date }}? Seluruh sesi yang berkaitan akan ikut dihapus permanen.</p>
                            </div>
                        </div>
                    </div>
                    <div class="mt-5 sm:mt-4 sm:flex sm:flex-row-reverse gap-2">
                        <button wire:click="delete" type="button" class="w-full sm:w-auto px-4 py-2 bg-red-600 hover:bg-red-700 text-white rounded-lg text-sm font-semibold shadow-sm transition-colors duration-150">
                            Hapus
                        </button>
                        <button wire:click="$set('showDeleteModal', false)" type="button" class="w-full sm:w-auto mt-3 sm:mt-0 px-4 py-2 border border-slate-200 hover:bg-slate-50 text-slate-700 rounded-lg text-sm font-semibold transition-colors duration-150">
                            Batal
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>
    @endif

    <!-- Sessions Detail Modal -->
    @if($showSessionsModal && $selectedSchedule)
    <div class="fixed inset-0 z-50 overflow-y-auto">
        <div class="flex items-center justify-center min-h-screen px-4 pt-4 pb-20 text-center sm:block sm:p-0">
            <div class="fixed inset-0 transition-opacity" aria-hidden="true">
                <div class="absolute inset-0 bg-slate-900/40 backdrop-blur-xs"></div>
            </div>
            <span class="hidden sm:inline-block sm:align-middle sm:h-screen" aria-hidden="true">&#8203;</span>
            
            <div class="inline-block align-bottom bg-white rounded-xl text-left overflow-hidden shadow-xl transform transition-all sm:my-8 sm:align-middle sm:max-w-lg sm:w-full">
                <div class="p-6">
                    <h3 class="text-lg font-bold text-slate-900 mb-2">Daftar Sesi Kunjungan</h3>
                    <p class="text-xs text-slate-500 mb-4">Staf Medis: <span class="font-bold text-slate-700">{{ optional($selectedSchedule->employee)->full_name }}</span> (Tanggal: {{ Carbon::parse($selectedSchedule->shift_date)->format('d-m-Y') }})</p>
                    
                    <div class="max-h-60 overflow-y-auto border border-slate-100 rounded-lg divide-y divide-slate-100 mb-4">
                        @forelse($selectedSchedule->sessions as $session)
                            <div class="p-3 flex items-center justify-between hover:bg-slate-50 transition-colors">
                                <div>
                                    <span class="text-sm font-bold text-slate-800">{{ Carbon::parse($session->start_time)->format('H:i') }} WIB</span>
                                    <span class="text-xs text-slate-400 ml-2">({{ $session->note }})</span>
                                </div>
                                @if($this->canManage)
                                <button wire:click="deleteSession({{ $session->id }})" title="Hapus Sesi" class="p-1 text-slate-400 hover:text-red-600 rounded hover:bg-slate-100">
                                    <svg class="size-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" /></svg>
                                </button>
                                @endif
                            </div>
                        @empty
                            <div class="p-4 text-center text-xs text-slate-400">Tidak ada sesi yang terdaftar untuk jadwal ini.</div>
                        @endforelse
                    </div>

                    <div class="flex justify-end pt-4 border-t border-slate-100">
                        <button wire:click="$set('showSessionsModal', false)" type="button" class="px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white rounded-lg text-sm font-semibold transition-colors duration-150">
                            Tutup
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>
    @endif
</div>
