<?php

use function Livewire\Volt\{state, rules, computed, action, layout, mount, uses, updated};
use Livewire\WithPagination;
use App\Models\Patient;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Carbon;

layout('layouts.app');
uses([WithPagination::class]);

state([
    'search' => '',
    'showCreateModal' => false,
    'showEditModal' => false,
    'showDeleteModal' => false,
    
    // Form States
    'full_name' => '',
    'identity_number' => '',
    'alias' => '',
    'birthdate' => '',
    'religion' => '',
    'marital' => '',
    'education_level' => '',
    'phone_number' => '',
    'email' => '',
    'address' => '',
    
    'aliases' => [],
    'educations' => [],
    'maritals' => [],
    
    'editing' => null,
    'deleting' => null,
]);

updated(['search' => function () {
    $this->resetPage();
}]);

$patients = computed(function () {
    $query = Patient::query();

    $searchTerm = strtolower(trim((string) $this->search));
    if ($searchTerm !== '') {
        $like = '%' . $searchTerm . '%';
        $query->where(function ($q) use ($like) {
            $q->whereRaw('LOWER(full_name) LIKE ?', [$like])
              ->orWhereRaw('LOWER(identity_number) LIKE ?', [$like])
              ->orWhereRaw('LOWER(medical_number) LIKE ?', [$like])
              ->orWhereRaw('LOWER(COALESCE(phone_number, \'\')) LIKE ?', [$like])
              ->orWhereRaw('LOWER(COALESCE(email, \'\')) LIKE ?', [$like]);
        });
    }

    return $query->orderBy('created_at', 'desc')->paginate(10);
});

$canManage = computed(function () {
    $role = Auth::user()->role;
    return in_array($role, ['superadmin', 'admin']);
});

mount(function () {
    $this->aliases = getAliases();
    $this->educations = getEducationLevels();
    $this->maritals = getMaritalStatus();
});

$store = action(function () {
    // Auths check
    if (!$this->canManage) {
        abort(403, 'Hanya admin atau superadmin yang dapat mengelola data pasien secara manual.');
    }

    // Validation
    $this->validate([
        'full_name' => 'required|string|min:5|max:100',
        'identity_number' => 'required|numeric|digits:16|unique:patients,identity_number',
        'alias' => 'required',
        'birthdate' => 'required|date',
        'religion' => 'required|string|min:4|max:50',
        'marital' => 'required',
        'education_level' => 'required',
        'phone_number' => 'required|numeric|digits_between:10,16',
        'email' => 'required|email|max:100|unique:patients,email',
        'address' => 'required|string',
    ]);

    $now = Carbon::now();
    DB::transaction(function () use ($now) {
        $patientId = DB::table('patients')->insertGetId([
            'medical_number' => generateMedicalNumber(),
            'full_name' => $this->full_name,
            'identity_number' => $this->identity_number,
            'alias' => $this->alias,
            'birthdate' => $this->birthdate,
            'religion' => $this->religion,
            'marital' => $this->marital,
            'education_level' => $this->education_level,
            'gender' => getGenderFromAlias($this->alias),
            'phone_number' => $this->phone_number,
            'email' => $this->email,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        DB::table('patient_addresses')->insert([
            'patient_id' => $patientId,
            'type' => 'lain',
            'detail' => $this->address,
            'is_primary' => true,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
    });

    $this->reset([
        'showCreateModal', 'full_name', 'identity_number', 'alias', 'birthdate', 
        'religion', 'marital', 'education_level', 'phone_number', 'email', 'address'
    ]);
    
    $this->dispatch('toast', message: 'Pasien baru berhasil ditambahkan.', type: 'success');
});

$edit = action(function (Patient $patient) {
    $this->editing = $patient;
    $this->full_name = $patient->full_name;
    $this->identity_number = $patient->identity_number;
    $this->alias = $patient->alias;
    $this->birthdate = $patient->birthdate;
    $this->religion = $patient->religion;
    $this->marital = $patient->marital;
    $this->education_level = $patient->education_level;
    $this->phone_number = $patient->phone_number;
    $this->email = $patient->email;
    
    $primaryAddress = DB::table('patient_addresses')
        ->where('patient_id', '=', $patient->id)
        ->where('is_primary', '=', true)
        ->first();
        
    $this->address = optional($primaryAddress)->detail ?? '';
    
    $this->showEditModal = true;
});

$update = action(function () {
    if (!$this->canManage) {
        abort(403, 'Hanya admin atau superadmin yang dapat mengelola data pasien secara manual.');
    }

    $emailRules = 'required|email|max:100|unique:patients,email,' . $this->editing->id;
    if ($this->editing->userid) {
        $emailRules .= '|unique:users,email,' . $this->editing->userid;
    }

    $this->validate([
        'full_name' => 'required|string|min:5|max:100',
        'identity_number' => 'required|numeric|digits:16|unique:patients,identity_number,' . $this->editing->id,
        'alias' => 'required',
        'birthdate' => 'required|date',
        'religion' => 'required|string|min:4|max:50',
        'marital' => 'required',
        'education_level' => 'required',
        'phone_number' => 'required|numeric|digits_between:10,16',
        'email' => $emailRules,
        'address' => 'required|string',
    ]);

    $now = Carbon::now();
    DB::transaction(function () use ($now) {
        $this->editing->update([
            'full_name' => $this->full_name,
            'identity_number' => $this->identity_number,
            'alias' => $this->alias,
            'birthdate' => $this->birthdate,
            'religion' => $this->religion,
            'marital' => $this->marital,
            'education_level' => $this->education_level,
            'gender' => getGenderFromAlias($this->alias),
            'phone_number' => $this->phone_number,
            'email' => $this->email,
        ]);

        // Synchronize email and name with users table so patient can login with updated email
        if ($this->editing->userid) {
            DB::table('users')
                ->where('id', $this->editing->userid)
                ->update([
                    'name' => $this->full_name,
                    'email' => $this->email,
                    'updated_at' => $now,
                ]);
        }

        DB::table('patient_addresses')
            ->updateOrInsert(
                ['patient_id' => $this->editing->id, 'is_primary' => true],
                [
                    'type' => 'lain',
                    'detail' => $this->address,
                    'updated_at' => $now
                ]
            );
    });

    $this->reset([
        'showEditModal', 'editing', 'full_name', 'identity_number', 'alias', 'birthdate', 
        'religion', 'marital', 'education_level', 'phone_number', 'email', 'address'
    ]);
    
    $this->dispatch('toast', message: 'Data pasien berhasil diperbarui.', type: 'success');
});

$confirmDelete = action(function (Patient $patient) {
    if ($patient->userid) {
        $this->dispatch('toast', message: 'Pasien yang sudah memiliki akun terdaftar/aktif tidak dapat dihapus.', type: 'error');
        return;
    }
    $this->deleting = $patient;
    $this->showDeleteModal = true;
});

$delete = action(function () {
    if (!$this->canManage) {
        abort(403, 'Hanya admin atau superadmin yang dapat mengelola data pasien secara manual.');
    }

    if ($this->deleting && $this->deleting->userid) {
        $this->reset(['deleting', 'showDeleteModal']);
        $this->dispatch('toast', message: 'Pasien yang sudah memiliki akun terdaftar/aktif tidak dapat dihapus.', type: 'error');
        return;
    }

    DB::transaction(function () {
        $this->deleting->delete();
    });

    $this->reset(['deleting', 'showDeleteModal']);
    $this->dispatch('toast', message: 'Pasien berhasil dihapus.', type: 'success');
});

?>

<div class="space-y-6">
    <!-- Header -->
    <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4">
        <div>
            <h2 class="text-2xl font-bold text-slate-800 tracking-tight">Manajemen Data Pasien</h2>
            <p class="text-slate-500 text-sm">Kelola data rekam medis pasien terdaftar serta entri pasien baru secara manual.</p>
        </div>
        @if($this->canManage)
        <button wire:click="$set('showCreateModal', true)" class="inline-flex items-center gap-2 px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white font-semibold rounded-lg shadow-sm text-sm transition-colors duration-150">
            <x-icon name="plus" class="size-4" />
            Tambah Data Pasien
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
                <input wire:model.live.debounce.300ms="search" type="text" placeholder="Cari pasien berdasarkan nama, NIK, atau nomor rekam medis..." class="w-full pl-10 pr-4 py-2 border border-slate-200 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-blue-500 transition-all">
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-100">
                <thead class="bg-slate-50/75">
                    <tr>
                        <th class="px-6 py-3.5 text-left text-xs font-semibold text-slate-500 uppercase tracking-wider">No. Rekam Medis</th>
                        <th class="px-6 py-3.5 text-left text-xs font-semibold text-slate-500 uppercase tracking-wider">Nama Pasien / NIK</th>
                        <th class="px-6 py-3.5 text-left text-xs font-semibold text-slate-500 uppercase tracking-wider">Kontak & Email</th>
                        <th class="px-6 py-3.5 text-left text-xs font-semibold text-slate-500 uppercase tracking-wider">Status Akun</th>
                        @if($this->canManage)
                        <th class="px-6 py-3.5 text-right text-xs font-semibold text-slate-500 uppercase tracking-wider">Aksi</th>
                        @endif
                    </tr>
                </thead>
                <tbody class="bg-white divide-y divide-slate-100 text-slate-700">
                    @forelse ($this->patients as $patient)
                        <tr class="hover:bg-slate-50/50 transition-colors">
                            <td class="px-6 py-4 whitespace-nowrap text-sm font-bold text-slate-800">
                                {{ $patient->medical_number }}
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm">
                                <span class="font-semibold text-slate-800 block">{{ $patient->full_name }}</span>
                                <span class="text-xs text-slate-400 block mt-0.5">NIK: {{ $patient->identity_number }}</span>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm">
                                <span class="block text-slate-700 font-medium">{{ $patient->phone_number }}</span>
                                <span class="block text-xs text-slate-400">{{ $patient->email }}</span>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm">
                                @if($patient->userid)
                                    <span class="px-2.5 py-1 text-xs font-bold rounded-full bg-emerald-50 text-emerald-700 border border-emerald-100">
                                        Sudah Diklaim
                                    </span>
                                @else
                                    <span class="px-2.5 py-1 text-xs font-bold rounded-full bg-amber-50 text-amber-700 border border-amber-100">
                                        Offline (Belum Registrasi)
                                    </span>
                                @endif
                            </td>
                            @if($this->canManage)
                            <td class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium">
                                <div class="inline-flex items-center gap-2">
                                    <button wire:click="edit({{ $patient->id }})" class="p-1 text-slate-400 hover:text-blue-600 rounded-md hover:bg-slate-50 transition-colors" title="Ubah">
                                        <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path></svg>
                                    </button>
                                    @if($patient->userid)
                                        <button type="button" disabled class="p-1 text-slate-300 cursor-not-allowed rounded-md" title="Pasien dengan akun aktif tidak dapat dihapus">
                                            <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" /></svg>
                                        </button>
                                    @else
                                        <button wire:click="confirmDelete({{ $patient->id }})" class="p-1 text-slate-400 hover:text-red-600 rounded-md hover:bg-slate-50 transition-colors" title="Hapus">
                                            <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" /></svg>
                                        </button>
                                    @endif
                                </div>
                            </td>
                            @endif
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-6 py-10 text-center text-sm text-slate-400">
                                Tidak ada pasien terdaftar yang ditemukan.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($this->patients->hasPages())
        <div class="p-4 border-t border-slate-100">
            {{ $this->patients->links() }}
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
                    <h3 class="text-lg font-bold text-slate-900">Tambah Data Pasien Manual</h3>
                    
                    <form wire:submit.prevent="store" class="space-y-4">
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label for="c_fullname" class="block text-xs font-semibold text-slate-600">Nama Lengkap</label>
                                <input wire:model="full_name" type="text" id="c_fullname" placeholder="cth: Budi Santoso" class="w-full mt-1.5 px-3 py-2 border border-slate-200 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
                                @error('full_name') <span class="text-red-500 text-xs mt-1 block">{{ $message }}</span> @enderror
                            </div>

                            <div>
                                <label for="c_identity" class="block text-xs font-semibold text-slate-600">NIK (16-digit)</label>
                                <input wire:model="identity_number" type="text" id="c_identity" placeholder="cth: 3171012345678901" class="w-full mt-1.5 px-3 py-2 border border-slate-200 rounded-lg text-sm focus:outline-none">
                                @error('identity_number') <span class="text-red-500 text-xs mt-1 block">{{ $message }}</span> @enderror
                            </div>

                            <div>
                                <label for="c_alias" class="block text-xs font-semibold text-slate-600">Gelar Sapaan</label>
                                <select wire:model="alias" id="c_alias" class="w-full mt-1.5 px-3 py-2 border border-slate-200 rounded-lg text-sm focus:outline-none">
                                    <option value="">Pilih Sapaan</option>
                                    @foreach($aliases as $a)
                                        <option value="{{ $a['value'] }}">{{ $a['label'] }}</option>
                                    @endforeach
                                </select>
                                @error('alias') <span class="text-red-500 text-xs mt-1 block">{{ $message }}</span> @enderror
                            </div>

                            <div>
                                <label for="c_dob" class="block text-xs font-semibold text-slate-600">Tanggal Lahir</label>
                                <input wire:model="birthdate" type="date" id="c_dob" class="w-full mt-1.5 px-3 py-2 border border-slate-200 rounded-lg text-sm focus:outline-none">
                                @error('birthdate') <span class="text-red-500 text-xs mt-1 block">{{ $message }}</span> @enderror
                            </div>

                            <div>
                                <label for="c_religion" class="block text-xs font-semibold text-slate-600">Agama</label>
                                <input wire:model="religion" type="text" id="c_religion" placeholder="cth: Islam, Kristen" class="w-full mt-1.5 px-3 py-2 border border-slate-200 rounded-lg text-sm focus:outline-none">
                                @error('religion') <span class="text-red-500 text-xs mt-1 block">{{ $message }}</span> @enderror
                            </div>

                            <div>
                                <label for="c_marital" class="block text-xs font-semibold text-slate-600">Status Pernikahan</label>
                                <select wire:model="marital" id="c_marital" class="w-full mt-1.5 px-3 py-2 border border-slate-200 rounded-lg text-sm focus:outline-none">
                                    <option value="">Pilih Status</option>
                                    @foreach($maritals as $m)
                                        <option value="{{ $m['value'] }}">{{ $m['label'] }}</option>
                                    @endforeach
                                </select>
                                @error('marital') <span class="text-red-500 text-xs mt-1 block">{{ $message }}</span> @enderror
                            </div>

                            <div>
                                <label for="c_education" class="block text-xs font-semibold text-slate-600">Tingkat Pendidikan</label>
                                <select wire:model="education_level" id="c_education" class="w-full mt-1.5 px-3 py-2 border border-slate-200 rounded-lg text-sm focus:outline-none">
                                    <option value="">Pilih Pendidikan</option>
                                    @foreach($educations as $e)
                                        <option value="{{ $e['value'] }}">{{ $e['label'] }}</option>
                                    @endforeach
                                </select>
                                @error('education_level') <span class="text-red-500 text-xs mt-1 block">{{ $message }}</span> @enderror
                            </div>

                            <div>
                                <label for="c_phone" class="block text-xs font-semibold text-slate-600">Nomor Telepon</label>
                                <input wire:model="phone_number" type="text" id="c_phone" placeholder="cth: 081234567890" class="w-full mt-1.5 px-3 py-2 border border-slate-200 rounded-lg text-sm focus:outline-none">
                                @error('phone_number') <span class="text-red-500 text-xs mt-1 block">{{ $message }}</span> @enderror
                            </div>

                            <div>
                                <label for="c_email" class="block text-xs font-semibold text-slate-600">Email Pasien</label>
                                <input wire:model="email" type="email" id="c_email" placeholder="cth: budi@gmail.com" class="w-full mt-1.5 px-3 py-2 border border-slate-200 rounded-lg text-sm focus:outline-none">
                                @error('email') <span class="text-red-500 text-xs mt-1 block">{{ $message }}</span> @enderror
                            </div>

                            <div class="sm:col-span-2">
                                <label for="c_address" class="block text-xs font-semibold text-slate-600">Alamat Lengkap</label>
                                <textarea wire:model="address" id="c_address" rows="3" placeholder="Masukkan alamat lengkap rumah pasien..." class="w-full mt-1.5 px-3 py-2 border border-slate-200 rounded-lg text-sm focus:outline-none"></textarea>
                                @error('address') <span class="text-red-500 text-xs mt-1 block">{{ $message }}</span> @enderror
                            </div>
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
                    <h3 class="text-lg font-bold text-slate-900">Ubah Data Pasien</h3>
                    
                    <form wire:submit.prevent="update" class="space-y-4">
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label for="e_fullname" class="block text-xs font-semibold text-slate-600">Nama Lengkap</label>
                                <input wire:model="full_name" type="text" id="e_fullname" class="w-full mt-1.5 px-3 py-2 border border-slate-200 rounded-lg text-sm focus:outline-none">
                                @error('full_name') <span class="text-red-500 text-xs mt-1 block">{{ $message }}</span> @enderror
                            </div>

                            <div>
                                <label for="e_identity" class="block text-xs font-semibold text-slate-600">NIK (16-digit)</label>
                                <input wire:model="identity_number" type="text" id="e_identity" class="w-full mt-1.5 px-3 py-2 border border-slate-200 rounded-lg text-sm focus:outline-none">
                                @error('identity_number') <span class="text-red-500 text-xs mt-1 block">{{ $message }}</span> @enderror
                            </div>

                            <div>
                                <label for="e_alias" class="block text-xs font-semibold text-slate-600">Gelar Sapaan</label>
                                <select wire:model="alias" id="e_alias" class="w-full mt-1.5 px-3 py-2 border border-slate-200 rounded-lg text-sm focus:outline-none">
                                    <option value="">Pilih Sapaan</option>
                                    @foreach($aliases as $a)
                                        <option value="{{ $a['value'] }}">{{ $a['label'] }}</option>
                                    @endforeach
                                </select>
                                @error('alias') <span class="text-red-500 text-xs mt-1 block">{{ $message }}</span> @enderror
                            </div>

                            <div>
                                <label for="e_dob" class="block text-xs font-semibold text-slate-600">Tanggal Lahir</label>
                                <input wire:model="birthdate" type="date" id="e_dob" class="w-full mt-1.5 px-3 py-2 border border-slate-200 rounded-lg text-sm focus:outline-none">
                                @error('birthdate') <span class="text-red-500 text-xs mt-1 block">{{ $message }}</span> @enderror
                            </div>

                            <div>
                                <label for="e_religion" class="block text-xs font-semibold text-slate-600">Agama</label>
                                <input wire:model="religion" type="text" id="e_religion" class="w-full mt-1.5 px-3 py-2 border border-slate-200 rounded-lg text-sm focus:outline-none">
                                @error('religion') <span class="text-red-500 text-xs mt-1 block">{{ $message }}</span> @enderror
                            </div>

                            <div>
                                <label for="e_marital" class="block text-xs font-semibold text-slate-600">Status Pernikahan</label>
                                <select wire:model="marital" id="e_marital" class="w-full mt-1.5 px-3 py-2 border border-slate-200 rounded-lg text-sm focus:outline-none">
                                    <option value="">Pilih Status</option>
                                    @foreach($maritals as $m)
                                        <option value="{{ $m['value'] }}">{{ $m['label'] }}</option>
                                    @endforeach
                                </select>
                                @error('marital') <span class="text-red-500 text-xs mt-1 block">{{ $message }}</span> @enderror
                            </div>

                            <div>
                                <label for="e_education" class="block text-xs font-semibold text-slate-600">Tingkat Pendidikan</label>
                                <select wire:model="education_level" id="e_education" class="w-full mt-1.5 px-3 py-2 border border-slate-200 rounded-lg text-sm focus:outline-none">
                                    <option value="">Pilih Pendidikan</option>
                                    @foreach($educations as $e)
                                        <option value="{{ $e['value'] }}">{{ $e['label'] }}</option>
                                    @endforeach
                                </select>
                                @error('education_level') <span class="text-red-500 text-xs mt-1 block">{{ $message }}</span> @enderror
                            </div>

                            <div>
                                <label for="e_phone" class="block text-xs font-semibold text-slate-600">Nomor Telepon</label>
                                <input wire:model="phone_number" type="text" id="e_phone" class="w-full mt-1.5 px-3 py-2 border border-slate-200 rounded-lg text-sm focus:outline-none">
                                @error('phone_number') <span class="text-red-500 text-xs mt-1 block">{{ $message }}</span> @enderror
                            </div>

                            <div>
                                <label for="e_email" class="block text-xs font-semibold text-slate-600">Email Pasien</label>
                                <input wire:model="email" type="email" id="e_email" class="w-full mt-1.5 px-3 py-2 border border-slate-200 rounded-lg text-sm focus:outline-none">
                                @error('email') <span class="text-red-500 text-xs mt-1 block">{{ $message }}</span> @enderror
                            </div>

                            <div class="sm:col-span-2">
                                <label for="e_address" class="block text-xs font-semibold text-slate-600">Alamat Lengkap</label>
                                <textarea wire:model="address" id="e_address" rows="3" class="w-full mt-1.5 px-3 py-2 border border-slate-200 rounded-lg text-sm focus:outline-none"></textarea>
                                @error('address') <span class="text-red-500 text-xs mt-1 block">{{ $message }}</span> @enderror
                            </div>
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
                            <h3 class="text-lg font-bold text-slate-900">Hapus Data Pasien</h3>
                            <p class="text-sm text-slate-500">Apakah Anda yakin ingin menghapus data pasien ini? Tindakan ini tidak dapat dibatalkan.</p>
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
