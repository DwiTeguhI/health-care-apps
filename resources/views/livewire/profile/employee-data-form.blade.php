<?php

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use function Livewire\Volt\{state, mount, action};

state([
    'isEditing' => false,
    'full_name' => '',
    'phone_number' => '',
    'position' => '',
    'employee' => null,
]);

mount(function () {
    $userid = Auth::user()->id;
    $this->employee = DB::table('employees')
        ->where('userid', '=', $userid)
        ->first();

    if ($this->employee) {
        $this->full_name = $this->employee->full_name;
        $this->phone_number = $this->employee->phone_number;
        $this->position = $this->employee->position ?? '';
    } else {
        $this->full_name = Auth::user()->name;
    }
});

$onEdit = action(function () {
    $this->isEditing = true;
});

$onCancelEdit = action(function () {
    if ($this->employee) {
        $this->full_name = $this->employee->full_name;
        $this->phone_number = $this->employee->phone_number;
    }
    $this->isEditing = false;
});

$onUpdateData = action(function () {
    $this->validate([
        'full_name' => 'required|string|max:100',
        'phone_number' => 'required|numeric|digits_between:10,16',
    ], [
        'full_name.required' => 'Nama lengkap wajib diisi.',
        'phone_number.required' => 'Nomor telepon wajib diisi.',
        'phone_number.digits_between' => 'Nomor telepon harus antara 10 sampai 16 digit.',
    ]);

    $userid = Auth::user()->id;

    if ($this->employee) {
        DB::table('employees')
            ->where('userid', '=', $userid)
            ->update([
                'full_name' => $this->full_name,
                'phone_number' => $this->phone_number,
                'updated_at' => now(),
            ]);
    } else {
        // Create employee profile if missing
        $employeeId = DB::table('employees')->insertGetId([
            'userid' => $userid,
            'full_name' => $this->full_name,
            'phone_number' => $this->phone_number,
            'position' => 'staff',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $this->employee = DB::table('employees')->find($employeeId);
    }

    // Sync with users table name
    DB::table('users')->where('id', '=', $userid)->update([
        'name' => $this->full_name
    ]);

    $this->isEditing = false;
    $this->dispatch('updated-employee-profile');
    $this->dispatch('notify', type: 'success', message: 'Profil staf berhasil diperbarui.');
});

?>

<div class="bg-white rounded-lg p-5 space-y-5 shadow-xs">
    <div class="flex flex-row items-center justify-between border-b border-slate-200 pb-2">
        <div class="flex items-center gap-3">
            <x-icon name="user" class="size-5" />
            <h3 class="text-lg font-bold text-slate-800">Ubah Profil Staf</h3>
        </div>
        @if(!$isEditing)
            <button wire:click="onEdit" class="text-xs font-bold text-blue-600 hover:text-blue-700">Ubah Profil</button>
        @endif
    </div>

    <form wire:submit.prevent="onUpdateData" class="space-y-4">
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <div>
                <label class="block text-xs font-semibold text-slate-600">Nama Lengkap</label>
                <input wire:model="full_name" type="text" :disabled="!$isEditing" class="w-full mt-1 px-3 py-2 border border-slate-200 rounded-lg text-sm disabled:bg-slate-50 focus:outline-none focus:ring-2 focus:ring-blue-500">
                @error('full_name') <span class="text-red-500 text-xs mt-1 block">{{ $message }}</span> @enderror
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-600">Nomor Telepon</label>
                <input wire:model="phone_number" type="text" :disabled="!$isEditing" class="w-full mt-1 px-3 py-2 border border-slate-200 rounded-lg text-sm disabled:bg-slate-50 focus:outline-none">
                @error('phone_number') <span class="text-red-500 text-xs mt-1 block">{{ $message }}</span> @enderror
            </div>

            @if($position)
            <div>
                <label class="block text-xs font-semibold text-slate-600">Posisi / Jabatan</label>
                <input type="text" value="{{ getPositionLabel($position) }}" disabled class="w-full mt-1 px-3 py-2 border border-slate-200 rounded-lg text-sm bg-slate-50 text-slate-500">
            </div>
            @endif
        </div>

        @if($isEditing)
            <div class="flex justify-end gap-3 pt-3 border-t border-slate-100">
                <button wire:click="onCancelEdit" type="button" class="px-4 py-2 border border-slate-200 hover:bg-slate-50 text-slate-700 rounded-lg text-sm font-semibold transition-colors duration-150">
                    Batal
                </button>
                <button type="submit" class="px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white rounded-lg text-sm font-semibold transition-colors duration-150">
                    Simpan
                </button>
            </div>
        @endif
    </form>
</div>
