<?php

use function Livewire\Volt\{state, rules, computed, action, layout, mount, uses, updated};
use Livewire\WithPagination;
use App\Models\Department;
use Illuminate\Support\Facades\Gate;

layout('layouts.app');
uses([WithPagination::class]);

state([
    'search' => '',
    'showCreateModal' => false,
    'showEditModal' => false,
    'showDeleteModal' => false,
    'code' => '',
    'name' => '',
    'is_active' => true,
    'editing' => null,
    'deleting' => null,
]);

rules([
    'code' => 'required|string|max:10|unique:clinic_departments,code',
    'name' => 'required|string|max:80',
    'is_active' => 'boolean',
]);

mount(function () {
    Gate::authorize('manage-departments');
});

updated(['search' => function () {
    $this->resetPage();
}]);

$departments = computed(function () {
    $query = Department::query();

    $searchTerm = strtolower(trim((string) $this->search));
    if ($searchTerm !== '') {
        $like = '%' . $searchTerm . '%';
        $query->where(function ($q) use ($like) {
            $q->whereRaw('LOWER(name) LIKE ?', [$like])
              ->orWhereRaw('LOWER(code) LIKE ?', [$like]);
        });
    }

    return $query->orderBy('id', 'asc')->paginate(10);
});

$canManage = computed(function () {
    return Gate::allows('manage-departments');
});

$store = action(function () {
    Gate::authorize('manage-departments');
    $this->validate();

    Department::create([
        'code' => $this->code,
        'name' => $this->name,
        'is_active' => $this->is_active,
    ]);

    $this->reset('code', 'name', 'is_active', 'showCreateModal');
    $this->dispatch('toast', message: 'Departemen berhasil ditambahkan.', type: 'success');
});

$edit = action(function (Department $department) {
    Gate::authorize('manage-departments');
    $this->editing = $department;
    $this->code = $department->code;
    $this->name = $department->name;
    $this->is_active = (bool) $department->is_active;
    $this->showEditModal = true;
});

$update = action(function () {
    Gate::authorize('manage-departments');
    $this->validate([
        'code' => 'required|string|max:10|unique:clinic_departments,code,' . $this->editing->id,
        'name' => 'required|string|max:80',
        'is_active' => 'boolean',
    ]);

    $this->editing->update([
        'code' => $this->code,
        'name' => $this->name,
        'is_active' => $this->is_active,
    ]);

    $this->reset('code', 'name', 'is_active', 'editing', 'showEditModal');
    $this->dispatch('toast', message: 'Departemen berhasil diperbarui.', type: 'success');
});

$confirmDelete = action(function (Department $department) {
    Gate::authorize('manage-departments');
    $this->deleting = $department;
    $this->showDeleteModal = true;
});

$delete = action(function () {
    Gate::authorize('manage-departments');
    $this->deleting->delete();
    $this->reset('deleting', 'showDeleteModal');
    $this->dispatch('toast', message: 'Departemen berhasil dihapus.', type: 'success');
});

?>

<div class="space-y-6">
    <!-- Header -->
    <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4">
        <div>
            <h2 class="text-2xl font-bold text-slate-800 tracking-tight">Daftar Departemen Klinik</h2>
            <p class="text-slate-500 text-sm">Kelola unit kerja, kode departemen, dan status operasional masing-masing departemen.</p>
        </div>
        @if($this->canManage)
        <button wire:click="$set('showCreateModal', true)" class="inline-flex items-center gap-2 px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white font-semibold rounded-lg shadow-sm text-sm transition-colors duration-150">
            <x-icon name="plus" class="size-4" />
            Tambah Departemen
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
                <input wire:model.live.debounce.300ms="search" type="text" placeholder="Cari berdasarkan nama atau kode departemen..." class="w-full pl-10 pr-4 py-2 border border-slate-200 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-blue-500 transition-all">
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-100">
                <thead class="bg-slate-50/75">
                    <tr>
                        <th class="px-6 py-3.5 text-left text-xs font-semibold text-slate-500 uppercase tracking-wider">ID</th>
                        <th class="px-6 py-3.5 text-left text-xs font-semibold text-slate-500 uppercase tracking-wider">Kode</th>
                        <th class="px-6 py-3.5 text-left text-xs font-semibold text-slate-500 uppercase tracking-wider">Nama Departemen</th>
                        <th class="px-6 py-3.5 text-left text-xs font-semibold text-slate-500 uppercase tracking-wider">Status</th>
                        @if($this->canManage)
                        <th class="px-6 py-3.5 text-right text-xs font-semibold text-slate-500 uppercase tracking-wider">Aksi</th>
                        @endif
                    </tr>
                </thead>
                <tbody class="bg-white divide-y divide-slate-100">
                    @forelse ($this->departments as $department)
                        <tr class="hover:bg-slate-50/50 transition-colors">
                            <td class="px-6 py-4 whitespace-nowrap text-sm font-semibold text-slate-600">
                                #{{ $department->id }}
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm font-bold text-slate-800">
                                {{ $department->code }}
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm font-semibold text-slate-700">
                                {{ $department->name }}
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <span @class([
                                    'px-2.5 py-1 text-xs font-bold rounded-full',
                                    'bg-emerald-50 text-emerald-700 border border-emerald-100' => $department->is_active,
                                    'bg-slate-100 text-slate-600 border border-slate-200' => !$department->is_active
                                ])>
                                    {{ $department->is_active ? 'Aktif' : 'Non-Aktif' }}
                                </span>
                            </td>
                            @if($this->canManage)
                            <td class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium">
                                <div class="inline-flex items-center gap-2">
                                    <button wire:click="edit({{ $department->id }})" class="p-1 text-slate-400 hover:text-blue-600 rounded-md hover:bg-slate-50 transition-colors" title="Ubah">
                                        <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path></svg>
                                    </button>
                                    <button wire:click="confirmDelete({{ $department->id }})" class="p-1 text-slate-400 hover:text-red-600 rounded-md hover:bg-slate-50 transition-colors" title="Hapus">
                                        <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" /></svg>
                                    </button>
                                </div>
                            </td>
                            @endif
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-6 py-10 text-center text-sm text-slate-400">
                                Tidak ada departemen yang ditemukan.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($this->departments->hasPages())
        <div class="p-4 border-t border-slate-100">
            {{ $this->departments->links() }}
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
            
            <div class="inline-block align-bottom bg-white rounded-t-2xl sm:rounded-2xl text-left overflow-hidden shadow-xl transform transition-all sm:my-8 sm:align-middle sm:max-w-md sm:w-full w-full">
                <div class="p-6 space-y-4">
                    <h3 class="text-lg font-bold text-slate-900">Tambah Departemen Baru</h3>
                    
                    <form wire:submit.prevent="store" class="space-y-4">
                        <div>
                            <label for="c_code" class="block text-sm font-semibold text-slate-700">Kode Departemen</label>
                            <input wire:model="code" type="text" id="c_code" placeholder="Misal: GP, PED" class="w-full mt-1.5 px-3 py-2 border border-slate-200 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
                            @error('code') <span class="text-red-500 text-xs mt-1 block">{{ $message }}</span> @enderror
                        </div>

                        <div>
                            <label for="c_name" class="block text-sm font-semibold text-slate-700">Nama Departemen</label>
                            <input wire:model="name" type="text" id="c_name" placeholder="Misal: General Practice, Pediatrik" class="w-full mt-1.5 px-3 py-2 border border-slate-200 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
                            @error('name') <span class="text-red-500 text-xs mt-1 block">{{ $message }}</span> @enderror
                        </div>

                        <div class="flex items-center gap-3 py-2">
                            <input wire:model="is_active" type="checkbox" id="c_is_active" class="h-4.5 w-4.5 text-blue-600 rounded border-slate-300 focus:ring-blue-500">
                            <label for="c_is_active" class="text-sm font-semibold text-slate-700">Status Aktif</label>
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
    @if($showEditModal)
    <div class="fixed inset-0 z-50 overflow-y-auto">
        <div class="flex items-end sm:items-center justify-center min-h-screen px-4 pt-4 pb-20 text-center sm:block sm:p-0">
            <div class="fixed inset-0 transition-opacity" aria-hidden="true">
                <div class="absolute inset-0 bg-slate-900/40 backdrop-blur-xs"></div>
            </div>
            <span class="hidden sm:inline-block sm:align-middle sm:h-screen" aria-hidden="true">&#8203;</span>
            
            <div class="inline-block align-bottom bg-white rounded-t-2xl sm:rounded-2xl text-left overflow-hidden shadow-xl transform transition-all sm:my-8 sm:align-middle sm:max-w-md sm:w-full w-full">
                <div class="p-6 space-y-4">
                    <h3 class="text-lg font-bold text-slate-900">Ubah Departemen</h3>
                    
                    <form wire:submit.prevent="update" class="space-y-4">
                        <div>
                            <label for="e_code" class="block text-sm font-semibold text-slate-700">Kode Departemen</label>
                            <input wire:model="code" type="text" id="e_code" class="w-full mt-1.5 px-3 py-2 border border-slate-200 rounded-lg text-sm focus:outline-none">
                            @error('code') <span class="text-red-500 text-xs mt-1 block">{{ $message }}</span> @enderror
                        </div>

                        <div>
                            <label for="e_name" class="block text-sm font-semibold text-slate-700">Nama Departemen</label>
                            <input wire:model="name" type="text" id="e_name" class="w-full mt-1.5 px-3 py-2 border border-slate-200 rounded-lg text-sm focus:outline-none">
                            @error('name') <span class="text-red-500 text-xs mt-1 block">{{ $message }}</span> @enderror
                        </div>

                        <div class="flex items-center gap-3 py-2">
                            <input wire:model="is_active" type="checkbox" id="e_is_active" class="h-4.5 w-4.5 text-blue-600 rounded border-slate-300 focus:ring-blue-500">
                            <label for="e_is_active" class="text-sm font-semibold text-slate-700">Status Aktif</label>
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
                            <h3 class="text-lg font-bold text-slate-900">Hapus Departemen</h3>
                            <p class="text-sm text-slate-500">Apakah Anda yakin ingin menghapus departemen ini? Tindakan ini tidak dapat dibatalkan.</p>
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
