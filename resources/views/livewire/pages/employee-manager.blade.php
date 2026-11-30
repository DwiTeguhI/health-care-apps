<?php

use function Livewire\Volt\{state, rules, computed, action, layout, mount, uses, updated};
use Livewire\WithPagination;
use App\Models\User;
use App\Models\Employee;
use App\Models\EmployeeDoc;
use App\Models\Department;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\DB;

layout('layouts.app');
uses([WithPagination::class]);

state([
    'search' => '',
    'showCreateModal' => false,
    'showEditModal' => false,
    'showDeleteModal' => false,
    
    // Form States
    'username' => '',
    'email' => '',
    'password' => '',
    'role' => 'doctor',
    'full_name' => '',
    'phone_number' => '',
    'department_id' => '',
    'position' => 'staff',
    'specialist' => '',
    
    // Docs Form States
    'sip_number' => '',
    'certificate_degree' => '',
    'certificate_competition1' => '',
    
    'editing' => null,
    'deleting' => null,
]);

mount(function () {
    Gate::authorize('view-employees');
});

$canManage = computed(function () {
    return Gate::allows('manage-employees');
});

$departments = computed(function () {
    return Department::where('is_active', true)->get();
});

updated(['search' => function () {
    $this->resetPage();
}]);

$employees = computed(function () {
    $query = Employee::with(['user', 'clinicDepartment', 'doc'])
        ->whereHas('user', function ($query) {
            $query->where('role', '!=', 'superadmin');
        });

    $searchTerm = strtolower(trim((string) $this->search));
    if ($searchTerm !== '') {
        $like = '%' . $searchTerm . '%';
        $query->where(function ($q) use ($like) {
            $q->whereRaw('LOWER(full_name) LIKE ?', [$like])
              ->orWhereRaw('LOWER(COALESCE(phone_number, \'\')) LIKE ?', [$like])
              ->orWhereRaw('LOWER(COALESCE(position, \'\')) LIKE ?', [$like])
              ->orWhereHas('user', function ($uq) use ($like) {
                  $uq->whereRaw('LOWER(email) LIKE ?', [$like])
                     ->orWhereRaw('LOWER(COALESCE(username, \'\')) LIKE ?', [$like])
                     ->orWhereRaw('LOWER(role) LIKE ?', [$like]);
              })
              ->orWhereHas('clinicDepartment', function ($dq) use ($like) {
                  $dq->whereRaw('LOWER(name) LIKE ?', [$like]);
              })
              ->orWhereHas('doc', function ($docQ) use ($like) {
                  $docQ->whereRaw('LOWER(COALESCE(sip_number, \'\')) LIKE ?', [$like]);
              });
        });
    }

    return $query->paginate(10);
});

$store = action(function () {
    // Only Superadmin can perform CRUD on employees
    Gate::authorize('manage-employees');

    // Validation
    $rules = [
        'username' => 'required|string|max:50|unique:users,username',
        'email' => 'required|email|max:100|unique:users,email',
        'password' => 'required|string|min:6',
        'role' => 'required|in:admin,doctor,nurse',
        'full_name' => 'required|string|max:100',
        'phone_number' => 'required|numeric|digits_between:10,16',
        'department_id' => 'nullable|exists:clinic_departments,id',
        'position' => 'required|in:manager,supervisor,staff',
    ];

    if (in_array($this->role, ['doctor', 'nurse'])) {
        $rules['sip_number'] = 'required|string|max:30';
    }

    $this->validate($rules);

    DB::transaction(function () {
        // 1. Create User
        $user = User::create([
            'name' => $this->full_name,
            'username' => $this->username,
            'email' => $this->email,
            'password' => Hash::make($this->password),
            'role' => $this->role,
        ]);

        // 2. Create Employee
        $employee = Employee::create([
            'userid' => $user->id,
            'full_name' => $this->full_name,
            'phone_number' => $this->phone_number,
            'department' => $this->department_id ?: null,
            'position' => $this->position,
            'specialist' => $this->specialist ? (int)$this->specialist : null,
        ]);

        // 3. Create Employee Doc if Doctor/Nurse
        if (in_array($this->role, ['doctor', 'nurse'])) {
            EmployeeDoc::create([
                'employee_id' => $employee->id,
                'sip_number' => $this->sip_number,
                'certificate_degree' => $this->certificate_degree ?: null,
                'certificate_competition1' => $this->certificate_competition1 ?: null,
            ]);
        }
    });

    $this->reset([
        'showCreateModal', 'username', 'email', 'password', 'role', 'full_name', 
        'phone_number', 'department_id', 'position', 'specialist', 'sip_number', 
        'certificate_degree', 'certificate_competition1'
    ]);
    
    $this->dispatch('toast', message: 'Karyawan baru berhasil ditambahkan.', type: 'success');
});

$edit = action(function (Employee $employee) {
    Gate::authorize('manage-employees');
    $this->editing = $employee;
    $this->full_name = $employee->full_name;
    $this->phone_number = $employee->phone_number;
    $this->department_id = $employee->department;
    $this->position = $employee->position ?? 'staff';
    $this->specialist = $employee->specialist ?? '';
    
    $doc = $employee->doc;
    if ($doc) {
        $this->sip_number = $doc->sip_number ?? '';
        $this->certificate_degree = $doc->certificate_degree ?? '';
        $this->certificate_competition1 = $doc->certificate_competition1 ?? '';
    } else {
        $this->sip_number = '';
        $this->certificate_degree = '';
        $this->certificate_competition1 = '';
    }
    
    $this->showEditModal = true;
});

$update = action(function () {
    Gate::authorize('manage-employees');

    $rules = [
        'full_name' => 'required|string|max:100',
        'phone_number' => 'required|numeric|digits_between:10,16',
        'department_id' => 'nullable|exists:clinic_departments,id',
        'position' => 'required|in:manager,supervisor,staff',
    ];

    if ($this->editing->user && in_array($this->editing->user->role, ['doctor', 'nurse'])) {
        $rules['sip_number'] = 'required|string|max:30';
    }

    $this->validate($rules);

    DB::transaction(function () {
        $this->editing->update([
            'full_name' => $this->full_name,
            'phone_number' => $this->phone_number,
            'department' => $this->department_id ?: null,
            'position' => $this->position,
            'specialist' => $this->specialist ? (int)$this->specialist : null,
        ]);

        if ($this->editing->user) {
            $this->editing->user->update([
                'name' => $this->full_name
            ]);

            if (in_array($this->editing->user->role, ['doctor', 'nurse'])) {
                DB::table('employee_docs')->updateOrInsert(
                    ['employee_id' => $this->editing->id],
                    [
                        'sip_number' => $this->sip_number,
                        'certificate_degree' => $this->certificate_degree ?: null,
                        'certificate_competition1' => $this->certificate_competition1 ?: null,
                        'updated_at' => now(),
                    ]
                );
            }
        }
    });

    $this->reset([
        'showEditModal', 'editing', 'full_name', 'phone_number', 'department_id', 
        'position', 'specialist', 'sip_number', 'certificate_degree', 'certificate_competition1'
    ]);
    
    $this->dispatch('toast', message: 'Data karyawan berhasil diperbarui.', type: 'success');
});

$confirmDelete = action(function (Employee $employee) {
    Gate::authorize('manage-employees');
    $this->deleting = $employee;
    $this->showDeleteModal = true;
});

$delete = action(function () {
    Gate::authorize('manage-employees');

    DB::transaction(function () {
        if ($this->deleting->user) {
            $this->deleting->user->delete();
        }
        $this->deleting->delete();
    });

    $this->reset(['deleting', 'showDeleteModal']);
    $this->dispatch('toast', message: 'Karyawan berhasil dihapus.', type: 'success');
});

?>

<div class="space-y-6">
    <!-- Header -->
    <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4">
        <div>
            <h2 class="text-2xl font-bold text-slate-800 tracking-tight">Manajemen Staf & Karyawan</h2>
            <p class="text-slate-500 text-sm">Kelola data login, jabatan departemen, nomor SIP medis, dan sertifikasi dokter & perawat.</p>
        </div>
        @if($this->canManage)
        <button wire:click="$set('showCreateModal', true)" class="inline-flex items-center gap-2 px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white font-semibold rounded-lg shadow-sm text-sm transition-colors duration-150">
            <x-icon name="plus" class="size-4" />
            Tambah Karyawan
        </button>
        @endif
    </div>

    <!-- Table Card -->
    <div class="bg-white rounded-xl shadow-sm border border-slate-100 overflow-hidden">
        <div class="p-4 border-b border-slate-100 flex flex-col md:flex-row gap-3">
            <div class="relative flex-1">
                <span class="absolute inset-y-0 left-0 pl-3 flex items-center text-slate-400">
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path></svg>
                </span>
                <input wire:model.live.debounce.300ms="search" type="text" placeholder="Cari staf berdasarkan nama, telepon, email, departemen, atau SIP..." class="w-full pl-10 pr-4 py-2 border border-slate-200 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-blue-500 transition-all">
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-100">
                <thead class="bg-slate-50/75">
                    <tr>
                        <th class="px-6 py-3.5 text-left text-xs font-semibold text-slate-500 uppercase tracking-wider">Nama Staf</th>
                        <th class="px-6 py-3.5 text-left text-xs font-semibold text-slate-500 uppercase tracking-wider">Kontak & Email</th>
                        <th class="px-6 py-3.5 text-left text-xs font-semibold text-slate-500 uppercase tracking-wider">Departemen</th>
                        <th class="px-6 py-3.5 text-left text-xs font-semibold text-slate-500 uppercase tracking-wider">Peran (Role)</th>
                        <th class="px-6 py-3.5 text-left text-xs font-semibold text-slate-500 uppercase tracking-wider">SIP / Medis</th>
                        @if($this->canManage)
                        <th class="px-6 py-3.5 text-right text-xs font-semibold text-slate-500 uppercase tracking-wider">Aksi</th>
                        @endif
                    </tr>
                </thead>
                <tbody class="bg-white divide-y divide-slate-100 text-slate-700">
                    @forelse ($this->employees as $emp)
                        <tr class="hover:bg-slate-50/50 transition-colors">
                            <td class="px-6 py-4 whitespace-nowrap text-sm font-semibold text-slate-800">
                                {{ $emp->full_name }}
                                <span class="block text-[10px] text-slate-400 capitalize mt-0.5">Posisi: {{ getPositionLabel($emp->position) }}</span>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm">
                                <span class="block text-slate-700 font-medium">{{ $emp->phone_number }}</span>
                                <span class="block text-xs text-slate-400">{{ optional($emp->user)->email }}</span>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm font-semibold text-slate-600">
                                {{ optional($emp->clinicDepartment)->name ?? '-' }}
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <span class="px-2 py-0.5 text-[10px] font-bold rounded-full uppercase bg-slate-100 text-slate-700">
                                    {{ getRoleLabel(optional($emp->user)->role) }}
                                </span>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm">
                                @if(optional($emp->user)->role && in_array($emp->user->role, ['doctor', 'nurse']))
                                    <span class="block font-bold text-slate-700">SIP: {{ optional($emp->doc)->sip_number ?: '-' }}</span>
                                    <span class="block text-[10px] text-slate-400">{{ optional($emp->doc)->certificate_degree ?: 'Sertifikat (-)' }}</span>
                                @else
                                    <span class="text-slate-400">-</span>
                                @endif
                            </td>
                            @if($this->canManage)
                            <td class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium">
                                <div class="inline-flex items-center gap-2">
                                    <button wire:click="edit({{ $emp->id }})" class="p-1 text-slate-400 hover:text-blue-600 rounded-md hover:bg-slate-50 transition-colors" title="Ubah">
                                        <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path></svg>
                                    </button>
                                    <button wire:click="confirmDelete({{ $emp->id }})" class="p-1 text-slate-400 hover:text-red-600 rounded-md hover:bg-slate-50 transition-colors" title="Hapus">
                                        <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" /></svg>
                                    </button>
                                </div>
                            </td>
                            @endif
                        </tr>
                    @empty
                        <tr>
                            <td colspan="{{ $this->canManage ? 6 : 5 }}" class="px-6 py-10 text-center text-sm text-slate-400">
                                Tidak ada karyawan terdaftar yang ditemukan.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($this->employees->hasPages())
        <div class="p-4 border-t border-slate-100">
            {{ $this->employees->links() }}
        </div>
        @endif
    </div>

    <!-- Create Modal -->
    @if($showCreateModal)
    <div class="fixed inset-0 z-50 overflow-y-auto">
        <div class="flex items-end sm:items-center justify-center min-h-screen px-4 pt-4 pb-20 text-center sm:block sm:p-0">
            <div class="fixed inset-0 transition-opacity" aria-hidden="true">
                <div class="absolute inset-0 bg-slate-900/40 backdrop-blur-xs"></div>
            </div>
            <span class="hidden sm:inline-block sm:align-middle sm:h-screen" aria-hidden="true">&#8203;</span>
            
            <div class="inline-block align-bottom bg-white rounded-t-2xl sm:rounded-2xl text-left overflow-hidden shadow-xl transform transition-all sm:my-8 sm:align-middle sm:max-w-xl sm:w-full w-full">
                <div class="p-6 space-y-4">
                    <h3 class="text-lg font-bold text-slate-900">Tambah Staf Karyawan Baru</h3>
                    
                    <form wire:submit.prevent="store" class="space-y-4">
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <!-- Credentials -->
                            <div>
                                <label for="c_username" class="block text-xs font-semibold text-slate-600">Username Login</label>
                                <input wire:model="username" type="text" id="c_username" placeholder="cth: budidoc" class="w-full mt-1.5 px-3 py-2 border border-slate-200 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
                                @error('username') <span class="text-red-500 text-xs mt-1 block">{{ $message }}</span> @enderror
                            </div>

                            <div>
                                <label for="c_email" class="block text-xs font-semibold text-slate-600">Email</label>
                                <input wire:model="email" type="email" id="c_email" placeholder="cth: budi@careflow.com" class="w-full mt-1.5 px-3 py-2 border border-slate-200 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
                                @error('email') <span class="text-red-500 text-xs mt-1 block">{{ $message }}</span> @enderror
                            </div>

                            <div>
                                <label for="c_password" class="block text-xs font-semibold text-slate-600">Password</label>
                                <input wire:model="password" type="password" id="c_password" placeholder="Minimal 6 karakter" class="w-full mt-1.5 px-3 py-2 border border-slate-200 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
                                @error('password') <span class="text-red-500 text-xs mt-1 block">{{ $message }}</span> @enderror
                            </div>

                            <div>
                                <label for="c_role" class="block text-xs font-semibold text-slate-600">Hak Akses / Peran</label>
                                <select wire:model.live="role" id="c_role" class="w-full mt-1.5 px-3 py-2 border border-slate-200 rounded-lg text-sm focus:outline-none">
                                    <option value="doctor">Dokter</option>
                                    <option value="nurse">Perawat</option>
                                    @if(Auth::user()->role === 'superadmin')
                                        <option value="admin">Admin</option>
                                    @endif
                                </select>
                                @error('role') <span class="text-red-500 text-xs mt-1 block">{{ $message }}</span> @enderror
                            </div>

                            <!-- Biodata -->
                            <div class="sm:col-span-2 border-t border-slate-100 pt-3 mt-1">
                                <h4 class="text-xs font-bold text-slate-400 uppercase tracking-wide">Biodata Karyawan</h4>
                            </div>

                            <div>
                                <label for="c_fullname" class="block text-xs font-semibold text-slate-600">Nama Lengkap</label>
                                <input wire:model="full_name" type="text" id="c_fullname" placeholder="cth: dr. Budi Santoso" class="w-full mt-1.5 px-3 py-2 border border-slate-200 rounded-lg text-sm focus:outline-none">
                                @error('full_name') <span class="text-red-500 text-xs mt-1 block">{{ $message }}</span> @enderror
                            </div>

                            <div>
                                <label for="c_phone" class="block text-xs font-semibold text-slate-600">Nomor Telepon</label>
                                <input wire:model="phone_number" type="text" id="c_phone" placeholder="cth: 081234567890" class="w-full mt-1.5 px-3 py-2 border border-slate-200 rounded-lg text-sm focus:outline-none">
                                @error('phone_number') <span class="text-red-500 text-xs mt-1 block">{{ $message }}</span> @enderror
                            </div>

                            <div>
                                <label for="c_dept" class="block text-xs font-semibold text-slate-600">Departemen Kerja</label>
                                <select wire:model="department_id" id="c_dept" class="w-full mt-1.5 px-3 py-2 border border-slate-200 rounded-lg text-sm focus:outline-none">
                                    <option value="">Pilih Departemen</option>
                                    @foreach($this->departments as $dept)
                                        <option value="{{ $dept->id }}">{{ $dept->name }}</option>
                                    @endforeach
                                </select>
                                @error('department_id') <span class="text-red-500 text-xs mt-1 block">{{ $message }}</span> @enderror
                            </div>

                            <div>
                                <label for="c_position" class="block text-xs font-semibold text-slate-600">Jabatan Posisi</label>
                                <select wire:model="position" id="c_position" class="w-full mt-1.5 px-3 py-2 border border-slate-200 rounded-lg text-sm focus:outline-none">
                                    <option value="staff">Staff</option>
                                    <option value="supervisor">Supervisor</option>
                                    <option value="manager">Manager</option>
                                </select>
                                @error('position') <span class="text-red-500 text-xs mt-1 block">{{ $message }}</span> @enderror
                            </div>

                            <!-- Docs only for medical staff -->
                            @if(in_array($role, ['doctor', 'nurse']))
                                <div class="sm:col-span-2 border-t border-slate-100 pt-3 mt-1">
                                    <h4 class="text-xs font-bold text-slate-400 uppercase tracking-wide">Dokumen Medis (Wajib Staf Medis)</h4>
                                </div>

                                <div>
                                    <label for="c_sip" class="block text-xs font-semibold text-slate-600">Nomor SIP (Surat Izin Praktik)</label>
                                    <input wire:model="sip_number" type="text" id="c_sip" placeholder="cth: SIP/123/XX/2026" class="w-full mt-1.5 px-3 py-2 border border-slate-200 rounded-lg text-sm focus:outline-none">
                                    @error('sip_number') <span class="text-red-500 text-xs mt-1 block">{{ $message }}</span> @enderror
                                </div>

                                <div>
                                    <label for="c_degree" class="block text-xs font-semibold text-slate-600">Gelar Pendidikan</label>
                                    <input wire:model="certificate_degree" type="text" id="c_degree" placeholder="cth: Sp.PD, S.Kep" class="w-full mt-1.5 px-3 py-2 border border-slate-200 rounded-lg text-sm focus:outline-none">
                                </div>
                            @endif
                        </div>

                        <div class="flex justify-end gap-3 pt-4 border-t border-slate-100">
                            <button wire:click="$set('showCreateModal', false)" type="button" class="w-full sm:w-auto px-4 py-2 border border-slate-200 hover:bg-slate-50 text-slate-700 rounded-lg text-sm font-semibold transition-colors duration-150">
                                Batal
                            </button>
                            <button type="submit" class="w-full sm:w-auto px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white rounded-lg text-sm font-semibold shadow-sm transition-colors duration-150">
                                Simpan
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
    @endif

    <!-- Edit Modal -->
    @if($showEditModal && $editing)
    <div class="fixed inset-0 z-50 overflow-y-auto">
        <div class="flex items-end sm:items-center justify-center min-h-screen px-4 pt-4 pb-20 text-center sm:block sm:p-0">
            <div class="fixed inset-0 transition-opacity" aria-hidden="true">
                <div class="absolute inset-0 bg-slate-900/40 backdrop-blur-xs"></div>
            </div>
            <span class="hidden sm:inline-block sm:align-middle sm:h-screen" aria-hidden="true">&#8203;</span>
            
            <div class="inline-block align-bottom bg-white rounded-t-2xl sm:rounded-2xl text-left overflow-hidden shadow-xl transform transition-all sm:my-8 sm:align-middle sm:max-w-xl sm:w-full w-full">
                <div class="p-6 space-y-4">
                    <h3 class="text-lg font-bold text-slate-900">Ubah Data Karyawan</h3>
                    
                    <form wire:submit.prevent="update" class="space-y-4">
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label for="e_fullname" class="block text-xs font-semibold text-slate-600">Nama Lengkap</label>
                                <input wire:model="full_name" type="text" id="e_fullname" class="w-full mt-1.5 px-3 py-2 border border-slate-200 rounded-lg text-sm focus:outline-none">
                                @error('full_name') <span class="text-red-500 text-xs mt-1 block">{{ $message }}</span> @enderror
                            </div>

                            <div>
                                <label for="e_phone" class="block text-xs font-semibold text-slate-600">Nomor Telepon</label>
                                <input wire:model="phone_number" type="text" id="e_phone" class="w-full mt-1.5 px-3 py-2 border border-slate-200 rounded-lg text-sm focus:outline-none">
                                @error('phone_number') <span class="text-red-500 text-xs mt-1 block">{{ $message }}</span> @enderror
                            </div>

                            <div>
                                <label for="e_dept" class="block text-xs font-semibold text-slate-600">Departemen Kerja</label>
                                <select wire:model="department_id" id="e_dept" class="w-full mt-1.5 px-3 py-2 border border-slate-200 rounded-lg text-sm focus:outline-none">
                                    <option value="">Pilih Departemen</option>
                                    @foreach($this->departments as $dept)
                                        <option value="{{ $dept->id }}">{{ $dept->name }}</option>
                                    @endforeach
                                </select>
                                @error('department_id') <span class="text-red-500 text-xs mt-1 block">{{ $message }}</span> @enderror
                            </div>

                            <div>
                                <label for="e_position" class="block text-xs font-semibold text-slate-600">Jabatan Posisi</label>
                                <select wire:model="position" id="e_position" class="w-full mt-1.5 px-3 py-2 border border-slate-200 rounded-lg text-sm focus:outline-none">
                                    <option value="staff">Staff</option>
                                    <option value="supervisor">Supervisor</option>
                                    <option value="manager">Manager</option>
                                </select>
                                @error('position') <span class="text-red-500 text-xs mt-1 block">{{ $message }}</span> @enderror
                            </div>

                            <!-- Docs only for medical staff -->
                            @if($editing->user && in_array($editing->user->role, ['doctor', 'nurse']))
                                <div class="sm:col-span-2 border-t border-slate-100 pt-3 mt-1">
                                    <h4 class="text-xs font-bold text-slate-400 uppercase tracking-wide">Dokumen Medis (Wajib Staf Medis)</h4>
                                </div>

                                <div>
                                    <label for="e_sip" class="block text-xs font-semibold text-slate-600">Nomor SIP (Surat Izin Praktik)</label>
                                    <input wire:model="sip_number" type="text" id="e_sip" class="w-full mt-1.5 px-3 py-2 border border-slate-200 rounded-lg text-sm focus:outline-none">
                                    @error('sip_number') <span class="text-red-500 text-xs mt-1 block">{{ $message }}</span> @enderror
                                </div>

                                <div>
                                    <label for="e_degree" class="block text-xs font-semibold text-slate-600">Gelar Pendidikan</label>
                                    <input wire:model="certificate_degree" type="text" id="e_degree" class="w-full mt-1.5 px-3 py-2 border border-slate-200 rounded-lg text-sm focus:outline-none">
                                </div>
                            @endif
                        </div>

                        <div class="flex justify-end gap-3 pt-4 border-t border-slate-100">
                            <button wire:click="$set('showEditModal', false)" type="button" class="w-full sm:w-auto px-4 py-2 border border-slate-200 hover:bg-slate-50 text-slate-700 rounded-lg text-sm font-semibold transition-colors duration-150">
                                Batal
                            </button>
                            <button type="submit" class="w-full sm:w-auto px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white rounded-lg text-sm font-semibold shadow-sm transition-colors duration-150">
                                Simpan Perubahan
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
    @endif

    <!-- Delete Modal -->
    @if($showDeleteModal)
    <div class="fixed inset-0 z-50 overflow-y-auto">
        <div class="flex items-end sm:items-center justify-center min-h-screen px-4 pt-4 pb-20 text-center sm:block sm:p-0">
            <div class="fixed inset-0 transition-opacity" aria-hidden="true">
                <div class="absolute inset-0 bg-slate-900/40 backdrop-blur-xs"></div>
            </div>
            <span class="hidden sm:inline-block sm:align-middle sm:h-screen" aria-hidden="true">&#8203;</span>
            
            <div class="inline-block align-bottom bg-white rounded-t-2xl sm:rounded-2xl text-left overflow-hidden shadow-xl transform transition-all sm:my-8 sm:align-middle sm:max-w-md sm:w-full w-full">
                <div class="p-6 space-y-4">
                    <div class="flex items-start gap-4">
                        <div class="flex-shrink-0 flex items-center justify-center h-10 w-10 rounded-full bg-red-100 text-red-600">
                            <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"></path></svg>
                        </div>
                        <div class="space-y-1">
                            <h3 class="text-lg font-bold text-slate-900">Hapus Akun Karyawan</h3>
                            <p class="text-sm text-slate-500">Apakah Anda yakin ingin menghapus data karyawan ini? Tindakan ini juga akan menghapus akun login pengguna terkait.</p>
                        </div>
                    </div>
                    
                    <div class="flex justify-end gap-3 pt-4 border-t border-slate-100">
                        <button wire:click="$set('showDeleteModal', false)" type="button" class="w-full sm:w-auto px-4 py-2 border border-slate-200 hover:bg-slate-50 text-slate-700 rounded-lg text-sm font-semibold transition-colors duration-150">
                            Batal
                        </button>
                        <button wire:click="delete()" type="button" class="w-full sm:w-auto px-4 py-2 bg-red-600 hover:bg-red-700 text-white rounded-lg text-sm font-semibold shadow-sm transition-colors duration-150">
                            Hapus
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>
    @endif
</div>
