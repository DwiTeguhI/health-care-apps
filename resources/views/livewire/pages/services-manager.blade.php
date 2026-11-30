<?php

use function Livewire\Volt\{state, rules, computed, action, layout, uses, updated};
use Livewire\WithPagination;
use App\Models\Service;
use Illuminate\Support\Facades\Gate;

layout('layouts.app');
uses([WithPagination::class]);

state([
    'search' => '',
    'showCreateModal' => false,
    'showEditModal' => false,
    'showDeleteModal' => false,
    'name' => '',
    'base_price' => 0,
    'is_homecare_eligible' => false,
    'homecare_travel_fee' => 0,
    'is_active' => true,
    'editing' => null,
    'deleting' => null,
]);

rules([
    'name' => 'required|string|max:100',
    'base_price' => 'required|numeric|min:0',
    'is_homecare_eligible' => 'boolean',
    'homecare_travel_fee' => 'required_if:is_homecare_eligible,true|numeric|min:0',
    'is_active' => 'boolean',
]);

updated(['search' => function () {
    $this->resetPage();
}]);

$services = computed(function () {
    $query = Service::query();

    $searchTerm = strtolower(trim((string) $this->search));
    if ($searchTerm !== '') {
        $like = '%' . $searchTerm . '%';
        $query->whereRaw('LOWER(name) LIKE ?', [$like]);
    }

    return $query->orderBy('name', 'asc')->paginate(10);
});

$canManage = computed(function () {
    return Gate::allows('manage-catalog');
});

$store = action(function () {
    Gate::authorize('manage-catalog');
    $this->validate();

    Service::create([
        'name' => $this->name,
        'base_price' => $this->base_price,
        'is_homecare_eligible' => $this->is_homecare_eligible,
        'homecare_travel_fee' => $this->is_homecare_eligible ? $this->homecare_travel_fee : 0,
        'is_active' => $this->is_active,
    ]);

    $this->reset('name', 'base_price', 'is_homecare_eligible', 'homecare_travel_fee', 'is_active', 'showCreateModal');
    
    // Dispatch toast event
    $this->dispatch('toast', message: 'Layanan medis berhasil ditambahkan.', type: 'success');
});

$edit = action(function (Service $service) {
    Gate::authorize('manage-catalog');
    $this->editing = $service;
    $this->name = $service->name;
    $this->base_price = (float) $service->base_price;
    $this->is_homecare_eligible = (bool) $service->is_homecare_eligible;
    $this->homecare_travel_fee = (float) $service->homecare_travel_fee;
    $this->is_active = (bool) $service->is_active;
    $this->showEditModal = true;
});

$update = action(function () {
    Gate::authorize('manage-catalog');
    $this->validate();

    $this->editing->update([
        'name' => $this->name,
        'base_price' => $this->base_price,
        'is_homecare_eligible' => $this->is_homecare_eligible,
        'homecare_travel_fee' => $this->is_homecare_eligible ? $this->homecare_travel_fee : 0,
        'is_active' => $this->is_active,
    ]);

    $this->reset('name', 'base_price', 'is_homecare_eligible', 'homecare_travel_fee', 'is_active', 'editing', 'showEditModal');
    
    $this->dispatch('toast', message: 'Layanan medis berhasil diperbarui.', type: 'success');
});

$confirmDelete = action(function (Service $service) {
    Gate::authorize('manage-catalog');
    $this->deleting = $service;
    $this->showDeleteModal = true;
});

$delete = action(function () {
    Gate::authorize('manage-catalog');
    $this->deleting->delete();
    $this->reset('deleting', 'showDeleteModal');
    
    $this->dispatch('toast', message: 'Layanan medis berhasil dihapus.', type: 'success');
});

?>

<div class="space-y-6">
    <!-- Header -->
    <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4">
        <div>
            <h2 class="text-2xl font-bold text-slate-800 tracking-tight">Katalog Layanan Medis</h2>
            <p class="text-slate-500 text-sm">Kelola jenis pemeriksaan medis, harga dasar, dan kelayakan layanan homecare.</p>
        </div>
        @if($this->canManage)
        <button wire:click="$set('showCreateModal', true)" class="inline-flex items-center gap-2 px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white font-semibold rounded-lg shadow-sm text-sm transition-colors duration-150">
            <x-icon name="plus" class="size-4" />
            Tambah Layanan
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
                <input wire:model.live.debounce.300ms="search" type="text" placeholder="Cari layanan berdasarkan nama..." class="w-full pl-10 pr-4 py-2 border border-slate-200 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-all">
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-100">
                <thead class="bg-slate-50/75">
                    <tr>
                        <th class="px-6 py-3.5 text-left text-xs font-semibold text-slate-500 uppercase tracking-wider">Nama Layanan</th>
                        <th class="px-6 py-3.5 text-left text-xs font-semibold text-slate-500 uppercase tracking-wider">Harga Dasar</th>
                        <th class="px-6 py-3.5 text-left text-xs font-semibold text-slate-500 uppercase tracking-wider">Kelayakan Homecare</th>
                        <th class="px-6 py-3.5 text-left text-xs font-semibold text-slate-500 uppercase tracking-wider">Biaya Perjalanan</th>
                        <th class="px-6 py-3.5 text-left text-xs font-semibold text-slate-500 uppercase tracking-wider">Status</th>
                        @if($this->canManage)
                        <th class="px-6 py-3.5 text-right text-xs font-semibold text-slate-500 uppercase tracking-wider">Aksi</th>
                        @endif
                    </tr>
                </thead>
                <tbody class="bg-white divide-y divide-slate-100">
                    @forelse ($this->services as $service)
                        <tr class="hover:bg-slate-50/50 transition-colors">
                            <td class="px-6 py-4 whitespace-nowrap">
                                <div class="text-sm font-semibold text-slate-800">{{ $service->name }}</div>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-slate-600 font-medium">
                                Rp {{ number_format($service->base_price, 2, ',', '.') }}
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                @if($service->is_homecare_eligible)
                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-xs font-semibold bg-emerald-50 text-emerald-700 border border-emerald-200">
                                        <span class="h-1.5 w-1.5 rounded-full bg-emerald-500"></span>
                                        Ya (Homecare)
                                    </span>
                                @else
                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-xs font-semibold bg-blue-50 text-blue-700 border border-blue-200">
                                        <span class="h-1.5 w-1.5 rounded-full bg-blue-500"></span>
                                        Hanya Klinik
                                    </span>
                                @endif
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-slate-600 font-medium">
                                @if($service->is_homecare_eligible)
                                    Rp {{ number_format($service->homecare_travel_fee, 2, ',', '.') }}
                                @else
                                    <span class="text-slate-400 font-normal">-</span>
                                @endif
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                @if($service->is_active)
                                    <span class="px-2 py-0.5 inline-flex text-xs leading-5 font-semibold rounded-full bg-green-100 text-green-800">Aktif</span>
                                @else
                                    <span class="px-2 py-0.5 inline-flex text-xs leading-5 font-semibold rounded-full bg-slate-100 text-slate-800">Nonaktif</span>
                                @endif
                            </td>
                            @if($this->canManage)
                            <td class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium">
                                <div class="inline-flex items-center gap-2">
                                    <button wire:click="edit({{ $service->id }})" class="p-1 text-slate-400 hover:text-blue-600 rounded-md hover:bg-slate-50 transition-colors">
                                        <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
                                        </svg>
                                    </button>
                                    <button wire:click="confirmDelete({{ $service->id }})" class="p-1 text-slate-400 hover:text-red-600 rounded-md hover:bg-slate-50 transition-colors">
                                        <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                                        </svg>
                                    </button>
                                </div>
                            </td>
                            @endif
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-6 py-10 text-center text-sm text-slate-400">
                                Tidak ada layanan medis yang ditemukan.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($this->services->hasPages())
        <div class="p-4 border-t border-slate-100">
            {{ $this->services->links() }}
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
                    <h3 class="text-lg font-bold text-slate-900 mb-4">Tambah Layanan Medis</h3>
                    
                    <form wire:submit.prevent="store" class="space-y-4">
                        <div>
                            <label for="c_name" class="block text-sm font-semibold text-slate-700">Nama Layanan</label>
                            <input wire:model="name" type="text" id="c_name" class="w-full mt-1.5 px-3 py-2 border border-slate-200 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                            @error('name') <span class="text-red-500 text-xs mt-1 block">{{ $message }}</span> @enderror
                        </div>

                        <div>
                            <label for="c_base_price" class="block text-sm font-semibold text-slate-700">Harga Dasar (Rupiah)</label>
                            <input wire:model="base_price" type="number" id="c_base_price" class="w-full mt-1.5 px-3 py-2 border border-slate-200 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                            @error('base_price') <span class="text-red-500 text-xs mt-1 block">{{ $message }}</span> @enderror
                        </div>

                        <div class="flex items-center gap-3 py-2">
                            <input wire:model.live="is_homecare_eligible" type="checkbox" id="c_is_homecare" class="h-4.5 w-4.5 text-blue-600 rounded border-slate-300 focus:ring-blue-500">
                            <label for="c_is_homecare" class="text-sm font-semibold text-slate-700">Layanan ini layak untuk Kunjungan Homecare</label>
                        </div>

                        @if($is_homecare_eligible)
                        <div class="bg-slate-50 p-4 rounded-lg border border-slate-100 space-y-3">
                            <label for="c_travel_fee" class="block text-sm font-semibold text-slate-700">Biaya Transportasi Homecare (Rupiah)</label>
                            <input wire:model="homecare_travel_fee" type="number" id="c_travel_fee" class="w-full mt-1 px-3 py-2 bg-white border border-slate-200 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                            @error('homecare_travel_fee') <span class="text-red-500 text-xs mt-1 block">{{ $message }}</span> @enderror
                        </div>
                        @endif

                        <div class="flex items-center gap-3 py-1">
                            <input wire:model="is_active" type="checkbox" id="c_is_active" class="h-4.5 w-4.5 text-blue-600 rounded border-slate-300 focus:ring-blue-500">
                            <label for="c_is_active" class="text-sm font-semibold text-slate-700">Status Aktif</label>
                        </div>

                        <div class="flex justify-end gap-3 pt-4 border-t border-slate-100">
                            <button wire:click="$set('showCreateModal', false)" type="button" class="px-4 py-2 border border-slate-200 hover:bg-slate-50 text-slate-700 rounded-lg text-sm font-semibold transition-colors duration-150">
                                Batal
                            </button>
                            <button type="submit" class="px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white rounded-lg text-sm font-semibold shadow-sm transition-colors duration-150">
                                Simpan Layanan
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
                    <h3 class="text-lg font-bold text-slate-900 mb-4">Edit Layanan Medis</h3>
                    
                    <form wire:submit.prevent="update" class="space-y-4">
                        <div>
                            <label for="e_name" class="block text-sm font-semibold text-slate-700">Nama Layanan</label>
                            <input wire:model="name" type="text" id="e_name" class="w-full mt-1.5 px-3 py-2 border border-slate-200 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                            @error('name') <span class="text-red-500 text-xs mt-1 block">{{ $message }}</span> @enderror
                        </div>

                        <div>
                            <label for="e_base_price" class="block text-sm font-semibold text-slate-700">Harga Dasar (Rupiah)</label>
                            <input wire:model="base_price" type="number" id="e_base_price" class="w-full mt-1.5 px-3 py-2 border border-slate-200 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                            @error('base_price') <span class="text-red-500 text-xs mt-1 block">{{ $message }}</span> @enderror
                        </div>

                        <div class="flex items-center gap-3 py-2">
                            <input wire:model.live="is_homecare_eligible" type="checkbox" id="e_is_homecare" class="h-4.5 w-4.5 text-blue-600 rounded border-slate-300 focus:ring-blue-500">
                            <label for="e_is_homecare" class="text-sm font-semibold text-slate-700">Layanan ini layak untuk Kunjungan Homecare</label>
                        </div>

                        @if($is_homecare_eligible)
                        <div class="bg-slate-50 p-4 rounded-lg border border-slate-100 space-y-3">
                            <label for="e_travel_fee" class="block text-sm font-semibold text-slate-700">Biaya Transportasi Homecare (Rupiah)</label>
                            <input wire:model="homecare_travel_fee" type="number" id="e_travel_fee" class="w-full mt-1 px-3 py-2 bg-white border border-slate-200 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                            @error('homecare_travel_fee') <span class="text-red-500 text-xs mt-1 block">{{ $message }}</span> @enderror
                        </div>
                        @endif

                        <div class="flex items-center gap-3 py-1">
                            <input wire:model="is_active" type="checkbox" id="e_is_active" class="h-4.5 w-4.5 text-blue-600 rounded border-slate-300 focus:ring-blue-500">
                            <label for="e_is_active" class="text-sm font-semibold text-slate-700">Status Aktif</label>
                        </div>

                        <div class="flex justify-end gap-3 pt-4 border-t border-slate-100">
                            <button wire:click="$set('showEditModal', false)" type="button" class="px-4 py-2 border border-slate-200 hover:bg-slate-50 text-slate-700 rounded-lg text-sm font-semibold transition-colors duration-150">
                                Batal
                            </button>
                            <button type="submit" class="px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white rounded-lg text-sm font-semibold shadow-sm transition-colors duration-150">
                                Perbarui Layanan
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
                            <h3 class="text-lg font-bold text-slate-900">Hapus Layanan Medis</h3>
                            <div class="mt-2">
                                <p class="text-sm text-slate-500">Apakah Anda yakin ingin menghapus layanan <span class="font-semibold text-slate-800">{{ $deleting?->name }}</span>? Tindakan ini tidak dapat dibatalkan.</p>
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
</div>
