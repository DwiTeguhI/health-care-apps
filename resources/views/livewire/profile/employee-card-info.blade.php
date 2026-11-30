<?php

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use function Livewire\Volt\{state, mount, on};

state([
    'userid',
    'employee',
    'departmentName' => '',
    'role' => '',
]);

mount(function () {
    $this->userid = Auth::user()->id;
    $this->role = Auth::user()->role;
    
    $this->employee = DB::table('employees')
        ->where('userid', '=', $this->userid)
        ->first();

    if ($this->employee && $this->employee->department) {
        $dept = DB::table('clinic_departments')
            ->where('id', '=', $this->employee->department)
            ->first();
        $this->departmentName = optional($dept)->name ?? '-';
    }
});

on([
    'updated-employee-profile' => function () {
        $this->employee = DB::table('employees')
            ->where('userid', '=', $this->userid)
            ->first();
    }
]);

?>

<div class="bg-white overflow-hidden rounded-lg w-full shadow">
    <div class="p-6 flex flex-col items-center justify-center gap-3 bg-gradient-to-br from-blue-600 to-indigo-600 text-white">
        <div class="rounded-full size-20 bg-blue-50/20 border-2 border-blue-50 flex items-center justify-center text-2xl font-bold">
            {{ generateAliasName($employee->full_name ?? Auth::user()->name ?? 'ST') }}
        </div>
        <div class="text-center">
            <h4 class="text-lg font-bold">{{ $employee->full_name ?? Auth::user()->name }}</h4>
            <span class="text-xs bg-white/20 text-white px-2 py-0.5 rounded font-bold uppercase tracking-wider">
                {{ getRoleLabel($this->role) }}
            </span>
        </div>
    </div>
    <div class="p-6 space-y-4">
        <div class="flex flex-col gap-3">
            <div class="flex flex-row items-center justify-between text-sm font-bold text-slate-500">
                <span class="uppercase">Departemen</span>
                <span class="text-slate-800">{{ $this->departmentName ?: 'Tidak Ada' }}</span>
            </div>
            <div class="flex flex-row items-center justify-between text-sm font-bold text-slate-500">
                <span class="uppercase">ID Karyawan</span>
                <span class="text-slate-800">#{{ $employee->id ?? '-' }}</span>
            </div>
            @if($employee && $employee->position)
            <div class="flex flex-row items-center justify-between text-sm font-bold text-slate-500">
                <span class="uppercase">Posisi / Jabatan</span>
                <span class="text-slate-800 capitalize">{{ getPositionLabel($employee->position) }}</span>
            </div>
            @endif
        </div>
    </div>
</div>
