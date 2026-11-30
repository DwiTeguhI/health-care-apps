<?php

use function Livewire\Volt\{state, rules, computed, action, layout, mount, uses, updated};
use Livewire\WithPagination;
use App\Models\ClinicMedicine;
use App\Models\ClinicInventory;
use App\Models\ClinicStockAdjustment;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Auth;

layout('layouts.app');
uses([WithPagination::class]);

state([
    'activeTab' => 'medicines', // 'medicines' or 'inventories'
    'search' => '',
    
    // Modal states
    'showMedicineCreateModal' => false,
    'showMedicineEditModal' => false,
    'showMedicineDeleteModal' => false,
    
    'showInventoryCreateModal' => false,
    'showInventoryEditModal' => false,
    'showInventoryDeleteModal' => false,
    
    'showAdjustmentModal' => false,

    // Medicine form state
    'med_name' => '',
    'med_generic_name' => '',
    'med_brand_name' => '',
    'med_type_dosage' => 'tablet',
    'med_strength_dosage' => '',
    'med_unit' => '',
    'med_description' => '',
    'med_side_effects' => '',
    'med_contraindications' => '',
    'med_note' => '',
    'med_use_prescription' => false,
    'editingMedicine' => null,
    'deletingMedicine' => null,

    // Inventory form state
    'inv_medicine_id' => '',
    'inv_batch_number' => '',
    'inv_expired' => '',
    'inv_stock' => 0,
    'inv_min_stock' => 0,
    'inv_price_purchase' => 0,
    'inv_price_sale' => 0,
    'inv_date_create' => '',
    'inv_date_purchase' => '',
    'editingInventory' => null,
    'deletingInventory' => null,

    // Adjustment form state
    'adj_inventory' => null,
    'adj_type' => 'stockin',
    'adj_count' => 1,
    'adj_note' => '',
]);

mount(function () {
    Gate::authorize('view-inventory');
});

$canManage = computed(function () {
    return Gate::allows('manage-catalog');
});

updated([
    'search' => function () {
        $this->resetPage();
    },
    'activeTab' => function () {
        $this->resetPage();
    },
]);

$medicinesList = computed(function () {
    $query = ClinicMedicine::query();

    $searchTerm = strtolower(trim((string) $this->search));
    if ($searchTerm !== '') {
        $like = '%' . $searchTerm . '%';
        $query->where(function ($q) use ($like) {
            $q->whereRaw('LOWER(name) LIKE ?', [$like])
              ->orWhereRaw('LOWER(generic_name) LIKE ?', [$like])
              ->orWhereRaw('LOWER(brand_name) LIKE ?', [$like])
              ->orWhereRaw('LOWER(type_dosage) LIKE ?', [$like])
              ->orWhereRaw('LOWER(strength_dosage) LIKE ?', [$like]);
        });
    }

    return $query->orderBy('name')->paginate(10);
});

$inventoriesList = computed(function () {
    $query = ClinicInventory::with('medicine');

    $searchTerm = strtolower(trim((string) $this->search));
    if ($searchTerm !== '') {
        $like = '%' . $searchTerm . '%';
        $query->where(function ($subQuery) use ($like) {
            $subQuery->whereHas('medicine', function ($q) use ($like) {
                $q->whereRaw('LOWER(name) LIKE ?', [$like])
                  ->orWhereRaw('LOWER(generic_name) LIKE ?', [$like])
                  ->orWhereRaw('LOWER(brand_name) LIKE ?', [$like]);
            })->orWhereRaw('LOWER(batch_number) LIKE ?', [$like]);
        });
    }

    return $query->orderBy('expired', 'asc')->paginate(10);
});

// All medicines for dropdown selector
$allMedicines = computed(function () {
    return ClinicMedicine::orderBy('name')->get();
});

// Action: Store Medicine
$storeMedicine = action(function () {
    Gate::authorize('manage-catalog');
    $this->validate([
        'med_name' => 'required|string|max:100',
        'med_generic_name' => 'required|string|max:100',
        'med_brand_name' => 'required|string|max:100',
        'med_type_dosage' => 'required|string',
        'med_strength_dosage' => 'required|string|max:50',
        'med_unit' => 'required|string|max:20',
        'med_description' => 'nullable|string',
        'med_side_effects' => 'required|string',
        'med_contraindications' => 'required|string',
        'med_note' => 'nullable|string',
        'med_use_prescription' => 'boolean',
    ]);

    ClinicMedicine::create([
        'name' => $this->med_name,
        'generic_name' => $this->med_generic_name,
        'brand_name' => $this->med_brand_name,
        'type_dosage' => $this->med_type_dosage,
        'strength_dosage' => $this->med_strength_dosage,
        'unit' => $this->med_unit,
        'description' => $this->med_description,
        'side_effects' => $this->med_side_effects,
        'contraindications' => $this->med_contraindications,
        'note' => $this->med_note,
        'use_prescription' => $this->med_use_prescription,
    ]);

    $this->reset([
        'med_name', 'med_generic_name', 'med_brand_name', 'med_type_dosage', 'med_strength_dosage',
        'med_unit', 'med_description', 'med_side_effects', 'med_contraindications', 'med_note',
        'med_use_prescription', 'showMedicineCreateModal'
    ]);

    $this->dispatch('toast', message: 'Obat berhasil ditambahkan.', type: 'success');
});

// Action: Edit Medicine
$editMedicine = action(function (ClinicMedicine $medicine) {
    Gate::authorize('manage-catalog');
    $this->editingMedicine = $medicine;
    $this->med_name = $medicine->name;
    $this->med_generic_name = $medicine->generic_name;
    $this->med_brand_name = $medicine->brand_name;
    $this->med_type_dosage = $medicine->type_dosage;
    $this->med_strength_dosage = $medicine->strength_dosage;
    $this->med_unit = $medicine->unit;
    $this->med_description = $medicine->description;
    $this->med_side_effects = $medicine->side_effects;
    $this->med_contraindications = $medicine->contraindications;
    $this->med_note = $medicine->note;
    $this->med_use_prescription = (bool) $medicine->use_prescription;
    $this->showMedicineEditModal = true;
});

// Action: Update Medicine
$updateMedicine = action(function () {
    Gate::authorize('manage-catalog');
    $this->validate([
        'med_name' => 'required|string|max:100',
        'med_generic_name' => 'required|string|max:100',
        'med_brand_name' => 'required|string|max:100',
        'med_type_dosage' => 'required|string',
        'med_strength_dosage' => 'required|string|max:50',
        'med_unit' => 'required|string|max:20',
        'med_description' => 'nullable|string',
        'med_side_effects' => 'required|string',
        'med_contraindications' => 'required|string',
        'med_note' => 'nullable|string',
        'med_use_prescription' => 'boolean',
    ]);

    $this->editingMedicine->update([
        'name' => $this->med_name,
        'generic_name' => $this->med_generic_name,
        'brand_name' => $this->med_brand_name,
        'type_dosage' => $this->med_type_dosage,
        'strength_dosage' => $this->med_strength_dosage,
        'unit' => $this->med_unit,
        'description' => $this->med_description,
        'side_effects' => $this->med_side_effects,
        'contraindications' => $this->med_contraindications,
        'note' => $this->med_note,
        'use_prescription' => $this->med_use_prescription,
    ]);

    $this->reset([
        'med_name', 'med_generic_name', 'med_brand_name', 'med_type_dosage', 'med_strength_dosage',
        'med_unit', 'med_description', 'med_side_effects', 'med_contraindications', 'med_note',
        'med_use_prescription', 'editingMedicine', 'showMedicineEditModal'
    ]);

    $this->dispatch('toast', message: 'Data obat berhasil diperbarui.', type: 'success');
});

// Action: Confirm Delete Medicine
$confirmDeleteMedicine = action(function (ClinicMedicine $medicine) {
    Gate::authorize('manage-catalog');
    $this->deletingMedicine = $medicine;
    $this->showMedicineDeleteModal = true;
});

// Action: Delete Medicine
$deleteMedicine = action(function () {
    Gate::authorize('manage-catalog');
    $this->deletingMedicine->delete();
    $this->reset('deletingMedicine', 'showMedicineDeleteModal');
    $this->dispatch('toast', message: 'Obat berhasil dihapus.', type: 'success');
});

// Action: Store Inventory Batch
$storeInventory = action(function () {
    Gate::authorize('manage-catalog');
    $this->validate([
        'inv_medicine_id' => 'required|exists:clinic_medicines,id',
        'inv_batch_number' => 'required|string|max:10',
        'inv_expired' => 'required|date',
        'inv_stock' => 'required|integer|min:0',
        'inv_min_stock' => 'required|integer|min:0',
        'inv_price_purchase' => 'required|numeric|min:0',
        'inv_price_sale' => 'required|numeric|min:0',
        'inv_date_create' => 'required|date',
        'inv_date_purchase' => 'required|date',
    ]);

    ClinicInventory::create([
        'medicine_id' => $this->inv_medicine_id,
        'batch_number' => $this->inv_batch_number,
        'expired' => $this->inv_expired,
        'stock' => $this->inv_stock,
        'min_stock' => $this->inv_min_stock,
        'price_purchase' => $this->inv_price_purchase,
        'price_sale' => $this->inv_price_sale,
        'date_create' => $this->inv_date_create,
        'date_purchase' => $this->inv_date_purchase,
    ]);

    $this->reset([
        'inv_medicine_id', 'inv_batch_number', 'inv_expired', 'inv_stock', 'inv_min_stock',
        'inv_price_purchase', 'inv_price_sale', 'inv_date_create', 'inv_date_purchase',
        'showInventoryCreateModal'
    ]);

    $this->dispatch('toast', message: 'Batch inventaris berhasil ditambahkan.', type: 'success');
});

// Action: Edit Inventory
$editInventory = action(function (ClinicInventory $inventory) {
    Gate::authorize('manage-catalog');
    $this->editingInventory = $inventory;
    $this->inv_medicine_id = $inventory->medicine_id;
    $this->inv_batch_number = $inventory->batch_number;
    $this->inv_expired = $inventory->expired->format('Y-m-d');
    $this->inv_stock = $inventory->stock;
    $this->inv_min_stock = $inventory->min_stock;
    $this->inv_price_purchase = $inventory->price_purchase;
    $this->inv_price_sale = $inventory->price_sale;
    $this->inv_date_create = $inventory->date_create->format('Y-m-d');
    $this->inv_date_purchase = $inventory->date_purchase->format('Y-m-d');
    $this->showInventoryEditModal = true;
});

// Action: Update Inventory
$updateInventory = action(function () {
    Gate::authorize('manage-catalog');
    $this->validate([
        'inv_medicine_id' => 'required|exists:clinic_medicines,id',
        'inv_batch_number' => 'required|string|max:10',
        'inv_expired' => 'required|date',
        'inv_stock' => 'required|integer|min:0',
        'inv_min_stock' => 'required|integer|min:0',
        'inv_price_purchase' => 'required|numeric|min:0',
        'inv_price_sale' => 'required|numeric|min:0',
        'inv_date_create' => 'required|date',
        'inv_date_purchase' => 'required|date',
    ]);

    $this->editingInventory->update([
        'medicine_id' => $this->inv_medicine_id,
        'batch_number' => $this->inv_batch_number,
        'expired' => $this->inv_expired,
        'stock' => $this->inv_stock,
        'min_stock' => $this->inv_min_stock,
        'price_purchase' => $this->inv_price_purchase,
        'price_sale' => $this->inv_price_sale,
        'date_create' => $this->inv_date_create,
        'date_purchase' => $this->inv_date_purchase,
    ]);

    $this->reset([
        'inv_medicine_id', 'inv_batch_number', 'inv_expired', 'inv_stock', 'inv_min_stock',
        'inv_price_purchase', 'inv_price_sale', 'inv_date_create', 'inv_date_purchase',
        'editingInventory', 'showInventoryEditModal'
    ]);

    $this->dispatch('toast', message: 'Batch inventaris berhasil diperbarui.', type: 'success');
});

// Action: Confirm Delete Inventory
$confirmDeleteInventory = action(function (ClinicInventory $inventory) {
    Gate::authorize('manage-catalog');
    $this->deletingInventory = $inventory;
    $this->showInventoryDeleteModal = true;
});

// Action: Delete Inventory
$deleteInventory = action(function () {
    Gate::authorize('manage-catalog');
    $this->deletingInventory->delete();
    $this->reset('deletingInventory', 'showInventoryDeleteModal');
    $this->dispatch('toast', message: 'Batch inventaris berhasil dihapus.', type: 'success');
});

// Action: Open Adjustment Modal
$openAdjustmentModal = action(function (ClinicInventory $inventory) {
    Gate::authorize('manage-catalog');
    $this->adj_inventory = $inventory;
    $this->adj_type = 'stockin';
    $this->adj_count = 1;
    $this->adj_note = '';
    $this->showAdjustmentModal = true;
});

// Action: Save Adjustment
$saveAdjustment = action(function () {
    Gate::authorize('manage-catalog');
    $this->validate([
        'adj_count' => 'required|integer|min:1',
        'adj_type' => 'required|in:stockin,stockout',
        'adj_note' => 'nullable|string|max:150',
    ]);

    $currentStock = $this->adj_inventory->stock;
    $newStock = $currentStock;

    if ($this->adj_type === 'stockin') {
        $newStock += $this->adj_count;
    } else {
        if ($this->adj_count > $currentStock) {
            $this->addError('adj_count', 'Jumlah pengeluaran stok melebihi stok yang ada!');
            return;
        }
        $newStock -= $this->adj_count;
    }

    // Update stock
    $this->adj_inventory->update([
        'stock' => $newStock,
    ]);

    // Create adjustment log
    ClinicStockAdjustment::create([
        'inventory_id' => $this->adj_inventory->id,
        'type' => $this->adj_type,
        'count' => $this->adj_count,
        'note' => $this->adj_note,
        'created_by' => Auth::user()->name,
    ]);

    $this->reset(['adj_inventory', 'adj_type', 'adj_count', 'adj_note', 'showAdjustmentModal']);
    $this->dispatch('toast', message: 'Penyesuaian stok berhasil disimpan.', type: 'success');
});

?>

<div class="space-y-6">
    <!-- Header -->
    <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4">
        <div>
            <h2 class="text-2xl font-bold text-slate-800 tracking-tight">Inventaris Obat & Alkes</h2>
            <p class="text-slate-500 text-sm">Kelola master data obat klinik beserta detail stok per-batch nomor.</p>
        </div>
        
        @if($this->canManage)
        <div class="inline-flex gap-2">
            @if($activeTab === 'medicines')
            <button wire:click="$set('showMedicineCreateModal', true)" class="inline-flex items-center gap-2 px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white font-semibold rounded-lg shadow-sm text-sm transition-colors duration-150">
                <x-icon name="plus" class="size-4" />
                Tambah Obat Baru
            </button>
            @else
            <button wire:click="$set('showInventoryCreateModal', true)" class="inline-flex items-center gap-2 px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white font-semibold rounded-lg shadow-sm text-sm transition-colors duration-150">
                <x-icon name="plus" class="size-4" />
                Tambah Batch Stok
            </button>
            @endif
        </div>
        @endif
    </div>

    <!-- Tabs Header -->
    <div class="flex border-b border-slate-200 gap-6">
        <button wire:click="$set('activeTab', 'medicines')" class="py-2.5 font-semibold text-sm border-b-2 transition-all {{ $activeTab === 'medicines' ? 'border-blue-600 text-blue-600' : 'border-transparent text-slate-500 hover:text-slate-700' }}">
            Master Obat
        </button>
        <button wire:click="$set('activeTab', 'inventories')" class="py-2.5 font-semibold text-sm border-b-2 transition-all {{ $activeTab === 'inventories' ? 'border-blue-600 text-blue-600' : 'border-transparent text-slate-500 hover:text-slate-700' }}">
            Batch Stok Fisik
        </button>
    </div>

    <!-- Filters & Datatable Card -->
    <div class="bg-white rounded-xl shadow-sm border border-slate-100 overflow-hidden">
        <div class="p-4 border-b border-slate-100 flex flex-col md:flex-row gap-3">
            <div class="relative flex-1">
                <span class="absolute inset-y-0 left-0 pl-3 flex items-center text-slate-400">
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path></svg>
                </span>
                <input wire:model.live.debounce.300ms="search" type="text" placeholder="{{ $activeTab === 'medicines' ? 'Cari berdasarkan nama obat, generic, merk...' : 'Cari batch atau nama obat...' }}" class="w-full pl-10 pr-4 py-2 border border-slate-200 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-all">
            </div>
        </div>

        @if($activeTab === 'medicines')
        <!-- Tab Medicines -->
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-100">
                <thead class="bg-slate-50/75">
                    <tr>
                        <th class="px-6 py-3.5 text-left text-xs font-semibold text-slate-500 uppercase tracking-wider">Nama Obat</th>
                        <th class="px-6 py-3.5 text-left text-xs font-semibold text-slate-500 uppercase tracking-wider">Nama Generik</th>
                        <th class="px-6 py-3.5 text-left text-xs font-semibold text-slate-500 uppercase tracking-wider">Dosis & Sediaan</th>
                        <th class="px-6 py-3.5 text-left text-xs font-semibold text-slate-500 uppercase tracking-wider">Satuan</th>
                        <th class="px-6 py-3.5 text-left text-xs font-semibold text-slate-500 uppercase tracking-wider">Resep Dokter</th>
                        @if($this->canManage)
                        <th class="px-6 py-3.5 text-right text-xs font-semibold text-slate-500 uppercase tracking-wider">Aksi</th>
                        @endif
                    </tr>
                </thead>
                <tbody class="bg-white divide-y divide-slate-100">
                    @forelse ($this->medicinesList as $med)
                        <tr class="hover:bg-slate-50/50 transition-colors">
                            <td class="px-6 py-4 whitespace-nowrap">
                                <div class="text-sm font-semibold text-slate-800">{{ $med->name }}</div>
                                <div class="text-xs text-slate-400">Merk: {{ $med->brand_name }}</div>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-slate-600 font-medium">
                                {{ $med->generic_name }}
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <div class="text-sm text-slate-800 font-medium capitalize">{{ getDosageTypeLabel($med->type_dosage) }}</div>
                                <div class="text-xs text-slate-400">Kekuatan: {{ $med->strength_dosage }}</div>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-slate-600 font-medium">
                                {{ $med->unit }}
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                @if($med->use_prescription)
                                    <span class="px-2.5 py-0.5 inline-flex text-xs leading-5 font-semibold rounded-full bg-red-50 text-red-700 border border-red-200">Wajib Resep</span>
                                @else
                                    <span class="px-2.5 py-0.5 inline-flex text-xs leading-5 font-semibold rounded-full bg-green-50 text-green-700 border border-green-200">Bebas</span>
                                @endif
                            </td>
                            @if($this->canManage)
                            <td class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium">
                                <div class="inline-flex items-center gap-2">
                                    <button wire:click="editMedicine({{ $med->id }})" class="p-1 text-slate-400 hover:text-blue-600 rounded-md hover:bg-slate-50 transition-colors">
                                        <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
                                        </svg>
                                    </button>
                                    <button wire:click="confirmDeleteMedicine({{ $med->id }})" class="p-1 text-slate-400 hover:text-red-600 rounded-md hover:bg-slate-50 transition-colors">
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
                                Tidak ada data obat yang ditemukan.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($this->medicinesList->hasPages())
        <div class="p-4 border-t border-slate-100">
            {{ $this->medicinesList->links() }}
        </div>
        @endif

        @else
        <!-- Tab Inventories -->
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-100">
                <thead class="bg-slate-50/75">
                    <tr>
                        <th class="px-6 py-3.5 text-left text-xs font-semibold text-slate-500 uppercase tracking-wider">Nama Obat</th>
                        <th class="px-6 py-3.5 text-left text-xs font-semibold text-slate-500 uppercase tracking-wider">Nomor Batch</th>
                        <th class="px-6 py-3.5 text-left text-xs font-semibold text-slate-500 uppercase tracking-wider">Tanggal Kadaluarsa</th>
                        <th class="px-6 py-3.5 text-left text-xs font-semibold text-slate-500 uppercase tracking-wider">Harga Jual</th>
                        <th class="px-6 py-3.5 text-left text-xs font-semibold text-slate-500 uppercase tracking-wider">Stok</th>
                        @if($this->canManage)
                        <th class="px-6 py-3.5 text-right text-xs font-semibold text-slate-500 uppercase tracking-wider">Aksi</th>
                        @endif
                    </tr>
                </thead>
                <tbody class="bg-white divide-y divide-slate-100">
                    @forelse ($this->inventoriesList as $inv)
                        @php
                            $isLowStock = $inv->stock <= $inv->min_stock;
                            $isExpired = $inv->expired->isPast();
                            $isNearExpiry = !$isExpired && $inv->expired->diffInDays(now()) < 90;
                        @endphp
                        <tr class="hover:bg-slate-50/50 transition-colors">
                            <td class="px-6 py-4 whitespace-nowrap">
                                <div class="text-sm font-semibold text-slate-800">{{ optional($inv->medicine)->name }}</div>
                                <div class="text-xs text-slate-400">Generik: {{ optional($inv->medicine)->generic_name }}</div>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-slate-700 font-semibold">
                                {{ $inv->batch_number }}
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <div class="text-sm font-medium {{ $isExpired ? 'text-red-600' : ($isNearExpiry ? 'text-amber-600' : 'text-slate-600') }}">
                                    {{ $inv->expired->format('d-m-Y') }}
                                </div>
                                @if($isExpired)
                                    <span class="inline-flex items-center px-1.5 py-0.2 rounded text-[10px] font-semibold bg-red-100 text-red-800">KADALUARSA</span>
                                @elseif($isNearExpiry)
                                    <span class="inline-flex items-center px-1.5 py-0.2 rounded text-[10px] font-semibold bg-amber-100 text-amber-800">SEGERA KADALUARSA</span>
                                @endif
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-slate-600 font-medium">
                                Rp {{ number_format($inv->price_sale, 2, ',', '.') }}
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <div class="flex flex-col">
                                    <span class="text-sm font-semibold {{ $isLowStock ? 'text-red-600' : 'text-slate-800' }}">{{ $inv->stock }} {{ optional($inv->medicine)->unit }}</span>
                                    @if($isLowStock)
                                        <span class="text-[10px] font-bold text-red-500 uppercase">Limit Stok Rendah!</span>
                                    @endif
                                </div>
                            </td>
                            @if($this->canManage)
                            <td class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium">
                                <div class="inline-flex items-center gap-2">
                                    <button wire:click="openAdjustmentModal({{ $inv->id }})" title="Ubah/Sesuaikan Stok" class="p-1 text-slate-400 hover:text-emerald-600 rounded-md hover:bg-slate-50 transition-colors">
                                        <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7h12m0 0l-4-4m4 4l-4 4m0 6H4m0 0l4 4m-4-4l4-4" />
                                        </svg>
                                    </button>
                                    <button wire:click="editInventory({{ $inv->id }})" class="p-1 text-slate-400 hover:text-blue-600 rounded-md hover:bg-slate-50 transition-colors">
                                        <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
                                        </svg>
                                    </button>
                                    <button wire:click="confirmDeleteInventory({{ $inv->id }})" class="p-1 text-slate-400 hover:text-red-600 rounded-md hover:bg-slate-50 transition-colors">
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
                                Tidak ada data batch inventaris yang ditemukan.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($this->inventoriesList->hasPages())
        <div class="p-4 border-t border-slate-100">
            {{ $this->inventoriesList->links() }}
        </div>
        @endif

        @endif
    </div>

    <!-- Medicine Create Modal -->
    @if($showMedicineCreateModal)
    <div class="fixed inset-0 z-50 overflow-y-auto">
        <div class="flex items-center justify-center min-h-screen px-4 pt-4 pb-20 text-center sm:block sm:p-0">
            <div class="fixed inset-0 transition-opacity" aria-hidden="true">
                <div class="absolute inset-0 bg-slate-900/40 backdrop-blur-xs"></div>
            </div>
            <span class="hidden sm:inline-block sm:align-middle sm:h-screen" aria-hidden="true">&#8203;</span>
            
            <div class="inline-block align-bottom bg-white rounded-xl text-left overflow-hidden shadow-xl transform transition-all sm:my-8 sm:align-middle sm:max-w-2xl sm:w-full">
                <div class="p-6">
                    <h3 class="text-lg font-bold text-slate-900 mb-4">Tambah Obat Baru</h3>
                    
                    <form wire:submit.prevent="storeMedicine" class="space-y-4">
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div>
                                <label for="m_name" class="block text-sm font-semibold text-slate-700">Nama Obat</label>
                                <input wire:model="med_name" type="text" id="m_name" placeholder="Contoh: Paracetamol Syrup" class="w-full mt-1.5 px-3 py-2 border border-slate-200 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
                                @error('med_name') <span class="text-red-500 text-xs mt-1 block">{{ $message }}</span> @enderror
                            </div>
                            <div>
                                <label for="m_brand" class="block text-sm font-semibold text-slate-700">Merk Obat</label>
                                <input wire:model="med_brand_name" type="text" id="m_brand" placeholder="Contoh: Sanmol" class="w-full mt-1.5 px-3 py-2 border border-slate-200 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
                                @error('med_brand_name') <span class="text-red-500 text-xs mt-1 block">{{ $message }}</span> @enderror
                            </div>
                            <div>
                                <label for="m_generic" class="block text-sm font-semibold text-slate-700">Nama Generik</label>
                                <input wire:model="med_generic_name" type="text" id="m_generic" placeholder="Contoh: Paracetamol" class="w-full mt-1.5 px-3 py-2 border border-slate-200 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
                                @error('med_generic_name') <span class="text-red-500 text-xs mt-1 block">{{ $message }}</span> @enderror
                            </div>
                            <div>
                                <label for="m_type" class="block text-sm font-semibold text-slate-700">Jenis Sediaan</label>
                                <select wire:model="med_type_dosage" id="m_type" class="w-full mt-1.5 px-3 py-2 border border-slate-200 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
                                    <option value="tablet">Tablet</option>
                                    <option value="capsule">Kapsul</option>
                                    <option value="syrup">Sirup</option>
                                    <option value="inhaler">Inhaler</option>
                                    <option value="etc">Lain-lain</option>
                                </select>
                                @error('med_type_dosage') <span class="text-red-500 text-xs mt-1 block">{{ $message }}</span> @enderror
                            </div>
                            <div>
                                <label for="m_strength" class="block text-sm font-semibold text-slate-700">Kekuatan Sediaan</label>
                                <input wire:model="med_strength_dosage" type="text" id="m_strength" placeholder="Contoh: 120mg/5ml atau 500mg" class="w-full mt-1.5 px-3 py-2 border border-slate-200 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
                                @error('med_strength_dosage') <span class="text-red-500 text-xs mt-1 block">{{ $message }}</span> @enderror
                            </div>
                            <div>
                                <label for="m_unit" class="block text-sm font-semibold text-slate-700">Satuan</label>
                                <input wire:model="med_unit" type="text" id="m_unit" placeholder="Contoh: tablet, botol, strip" class="w-full mt-1.5 px-3 py-2 border border-slate-200 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
                                @error('med_unit') <span class="text-red-500 text-xs mt-1 block">{{ $message }}</span> @enderror
                            </div>
                        </div>

                        <div>
                            <label for="m_desc" class="block text-sm font-semibold text-slate-700">Keterangan / Deskripsi</label>
                            <textarea wire:model="med_description" id="m_desc" rows="2" class="w-full mt-1.5 px-3 py-2 border border-slate-200 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-blue-500"></textarea>
                            @error('med_description') <span class="text-red-500 text-xs mt-1 block">{{ $message }}</span> @enderror
                        </div>

                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div>
                                <label for="m_side" class="block text-sm font-semibold text-slate-700">Efek Samping</label>
                                <input wire:model="med_side_effects" type="text" id="m_side" placeholder="Contoh: Mengantuk" class="w-full mt-1.5 px-3 py-2 border border-slate-200 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
                                @error('med_side_effects') <span class="text-red-500 text-xs mt-1 block">{{ $message }}</span> @enderror
                            </div>
                            <div>
                                <label for="m_contra" class="block text-sm font-semibold text-slate-700">Kontraindikasi</label>
                                <input wire:model="med_contraindications" type="text" id="m_contra" placeholder="Contoh: Hipersensitivitas" class="w-full mt-1.5 px-3 py-2 border border-slate-200 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
                                @error('med_contraindications') <span class="text-red-500 text-xs mt-1 block">{{ $message }}</span> @enderror
                            </div>
                        </div>

                        <div class="flex items-center gap-3 py-1">
                            <input wire:model="med_use_prescription" type="checkbox" id="m_pres" class="h-4.5 w-4.5 text-blue-600 rounded border-slate-300 focus:ring-blue-500">
                            <label for="m_pres" class="text-sm font-semibold text-slate-700">Wajib Resep Dokter</label>
                        </div>

                        <div class="flex justify-end gap-3 pt-4 border-t border-slate-100">
                            <button wire:click="$set('showMedicineCreateModal', false)" type="button" class="px-4 py-2 border border-slate-200 hover:bg-slate-50 text-slate-700 rounded-lg text-sm font-semibold transition-colors duration-150">
                                Batal
                            </button>
                            <button type="submit" class="px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white rounded-lg text-sm font-semibold shadow-sm transition-colors duration-150">
                                Simpan Obat
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
    @endif

    <!-- Medicine Edit Modal -->
    @if($showMedicineEditModal)
    <div class="fixed inset-0 z-50 overflow-y-auto">
        <div class="flex items-center justify-center min-h-screen px-4 pt-4 pb-20 text-center sm:block sm:p-0">
            <div class="fixed inset-0 transition-opacity" aria-hidden="true">
                <div class="absolute inset-0 bg-slate-900/40 backdrop-blur-xs"></div>
            </div>
            <span class="hidden sm:inline-block sm:align-middle sm:h-screen" aria-hidden="true">&#8203;</span>
            
            <div class="inline-block align-bottom bg-white rounded-xl text-left overflow-hidden shadow-xl transform transition-all sm:my-8 sm:align-middle sm:max-w-2xl sm:w-full">
                <div class="p-6">
                    <h3 class="text-lg font-bold text-slate-900 mb-4">Edit Data Obat</h3>
                    
                    <form wire:submit.prevent="updateMedicine" class="space-y-4">
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div>
                                <label for="em_name" class="block text-sm font-semibold text-slate-700">Nama Obat</label>
                                <input wire:model="med_name" type="text" id="em_name" class="w-full mt-1.5 px-3 py-2 border border-slate-200 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
                                @error('med_name') <span class="text-red-500 text-xs mt-1 block">{{ $message }}</span> @enderror
                            </div>
                            <div>
                                <label for="em_brand" class="block text-sm font-semibold text-slate-700">Merk Obat</label>
                                <input wire:model="med_brand_name" type="text" id="em_brand" class="w-full mt-1.5 px-3 py-2 border border-slate-200 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
                                @error('med_brand_name') <span class="text-red-500 text-xs mt-1 block">{{ $message }}</span> @enderror
                            </div>
                            <div>
                                <label for="em_generic" class="block text-sm font-semibold text-slate-700">Nama Generik</label>
                                <input wire:model="med_generic_name" type="text" id="em_generic" class="w-full mt-1.5 px-3 py-2 border border-slate-200 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
                                @error('med_generic_name') <span class="text-red-500 text-xs mt-1 block">{{ $message }}</span> @enderror
                            </div>
                            <div>
                                <label for="em_type" class="block text-sm font-semibold text-slate-700">Jenis Sediaan</label>
                                <select wire:model="med_type_dosage" id="em_type" class="w-full mt-1.5 px-3 py-2 border border-slate-200 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
                                    <option value="tablet">Tablet</option>
                                    <option value="capsule">Kapsul</option>
                                    <option value="syrup">Sirup</option>
                                    <option value="inhaler">Inhaler</option>
                                    <option value="etc">Lain-lain</option>
                                </select>
                                @error('med_type_dosage') <span class="text-red-500 text-xs mt-1 block">{{ $message }}</span> @enderror
                            </div>
                            <div>
                                <label for="em_strength" class="block text-sm font-semibold text-slate-700">Kekuatan Sediaan</label>
                                <input wire:model="med_strength_dosage" type="text" id="em_strength" class="w-full mt-1.5 px-3 py-2 border border-slate-200 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
                                @error('med_strength_dosage') <span class="text-red-500 text-xs mt-1 block">{{ $message }}</span> @enderror
                            </div>
                            <div>
                                <label for="em_unit" class="block text-sm font-semibold text-slate-700">Satuan</label>
                                <input wire:model="med_unit" type="text" id="em_unit" class="w-full mt-1.5 px-3 py-2 border border-slate-200 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
                                @error('med_unit') <span class="text-red-500 text-xs mt-1 block">{{ $message }}</span> @enderror
                            </div>
                        </div>

                        <div>
                            <label for="em_desc" class="block text-sm font-semibold text-slate-700">Keterangan / Deskripsi</label>
                            <textarea wire:model="med_description" id="em_desc" rows="2" class="w-full mt-1.5 px-3 py-2 border border-slate-200 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-blue-500"></textarea>
                            @error('med_description') <span class="text-red-500 text-xs mt-1 block">{{ $message }}</span> @enderror
                        </div>

                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div>
                                <label for="em_side" class="block text-sm font-semibold text-slate-700">Efek Samping</label>
                                <input wire:model="med_side_effects" type="text" id="em_side" class="w-full mt-1.5 px-3 py-2 border border-slate-200 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
                                @error('med_side_effects') <span class="text-red-500 text-xs mt-1 block">{{ $message }}</span> @enderror
                            </div>
                            <div>
                                <label for="em_contra" class="block text-sm font-semibold text-slate-700">Kontraindikasi</label>
                                <input wire:model="med_contraindications" type="text" id="em_contra" class="w-full mt-1.5 px-3 py-2 border border-slate-200 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
                                @error('med_contraindications') <span class="text-red-500 text-xs mt-1 block">{{ $message }}</span> @enderror
                            </div>
                        </div>

                        <div class="flex items-center gap-3 py-1">
                            <input wire:model="med_use_prescription" type="checkbox" id="em_pres" class="h-4.5 w-4.5 text-blue-600 rounded border-slate-300 focus:ring-blue-500">
                            <label for="em_pres" class="text-sm font-semibold text-slate-700">Wajib Resep Dokter</label>
                        </div>

                        <div class="flex justify-end gap-3 pt-4 border-t border-slate-100">
                            <button wire:click="$set('showMedicineEditModal', false)" type="button" class="px-4 py-2 border border-slate-200 hover:bg-slate-50 text-slate-700 rounded-lg text-sm font-semibold transition-colors duration-150">
                                Batal
                            </button>
                            <button type="submit" class="px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white rounded-lg text-sm font-semibold shadow-sm transition-colors duration-150">
                                Perbarui Obat
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
    @endif

    <!-- Inventory Create Modal -->
    @if($showInventoryCreateModal)
    <div class="fixed inset-0 z-50 overflow-y-auto">
        <div class="flex items-center justify-center min-h-screen px-4 pt-4 pb-20 text-center sm:block sm:p-0">
            <div class="fixed inset-0 transition-opacity" aria-hidden="true">
                <div class="absolute inset-0 bg-slate-900/40 backdrop-blur-xs"></div>
            </div>
            <span class="hidden sm:inline-block sm:align-middle sm:h-screen" aria-hidden="true">&#8203;</span>
            
            <div class="inline-block align-bottom bg-white rounded-xl text-left overflow-hidden shadow-xl transform transition-all sm:my-8 sm:align-middle sm:max-w-xl sm:w-full">
                <div class="p-6">
                    <h3 class="text-lg font-bold text-slate-900 mb-4">Tambah Batch Stok Baru</h3>
                    
                    <form wire:submit.prevent="storeInventory" class="space-y-4">
                        <div>
                            <label for="i_med" class="block text-sm font-semibold text-slate-700">Pilih Obat</label>
                            <select wire:model="inv_medicine_id" id="i_med" class="w-full mt-1.5 px-3 py-2 border border-slate-200 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
                                <option value="">-- Pilih Obat --</option>
                                @foreach($this->allMedicines as $medItem)
                                    <option value="{{ $medItem->id }}">{{ $medItem->name }} ({{ $medItem->brand_name }})</option>
                                @endforeach
                            </select>
                            @error('inv_medicine_id') <span class="text-red-500 text-xs mt-1 block">{{ $message }}</span> @enderror
                        </div>

                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div>
                                <label for="i_batch" class="block text-sm font-semibold text-slate-700">Nomor Batch</label>
                                <input wire:model="inv_batch_number" type="text" id="i_batch" placeholder="Contoh: B1002" class="w-full mt-1.5 px-3 py-2 border border-slate-200 rounded-lg text-sm focus:outline-none">
                                @error('inv_batch_number') <span class="text-red-500 text-xs mt-1 block">{{ $message }}</span> @enderror
                            </div>
                            <div>
                                <label for="i_expired" class="block text-sm font-semibold text-slate-700">Tanggal Kadaluarsa</label>
                                <input wire:model="inv_expired" type="date" id="i_expired" class="w-full mt-1.5 px-3 py-2 border border-slate-200 rounded-lg text-sm focus:outline-none">
                                @error('inv_expired') <span class="text-red-500 text-xs mt-1 block">{{ $message }}</span> @enderror
                            </div>
                            <div>
                                <label for="i_stock" class="block text-sm font-semibold text-slate-700">Stok Awal</label>
                                <input wire:model="inv_stock" type="number" id="i_stock" class="w-full mt-1.5 px-3 py-2 border border-slate-200 rounded-lg text-sm focus:outline-none">
                                @error('inv_stock') <span class="text-red-500 text-xs mt-1 block">{{ $message }}</span> @enderror
                            </div>
                            <div>
                                <label for="i_min" class="block text-sm font-semibold text-slate-700">Batas Minimal Stok</label>
                                <input wire:model="inv_min_stock" type="number" id="i_min" class="w-full mt-1.5 px-3 py-2 border border-slate-200 rounded-lg text-sm focus:outline-none">
                                @error('inv_min_stock') <span class="text-red-500 text-xs mt-1 block">{{ $message }}</span> @enderror
                            </div>
                            <div>
                                <label for="i_purchase" class="block text-sm font-semibold text-slate-700">Harga Beli (Satuan)</label>
                                <input wire:model="inv_price_purchase" type="number" id="i_purchase" class="w-full mt-1.5 px-3 py-2 border border-slate-200 rounded-lg text-sm focus:outline-none">
                                @error('inv_price_purchase') <span class="text-red-500 text-xs mt-1 block">{{ $message }}</span> @enderror
                            </div>
                            <div>
                                <label for="i_sale" class="block text-sm font-semibold text-slate-700">Harga Jual (Satuan)</label>
                                <input wire:model="inv_price_sale" type="number" id="i_sale" class="w-full mt-1.5 px-3 py-2 border border-slate-200 rounded-lg text-sm focus:outline-none">
                                @error('inv_price_sale') <span class="text-red-500 text-xs mt-1 block">{{ $message }}</span> @enderror
                            </div>
                            <div>
                                <label for="i_create_date" class="block text-sm font-semibold text-slate-700">Tanggal Produksi</label>
                                <input wire:model="inv_date_create" type="date" id="i_create_date" class="w-full mt-1.5 px-3 py-2 border border-slate-200 rounded-lg text-sm focus:outline-none">
                                @error('inv_date_create') <span class="text-red-500 text-xs mt-1 block">{{ $message }}</span> @enderror
                            </div>
                            <div>
                                <label for="i_purchase_date" class="block text-sm font-semibold text-slate-700">Tanggal Pembelian</label>
                                <input wire:model="inv_date_purchase" type="date" id="i_purchase_date" class="w-full mt-1.5 px-3 py-2 border border-slate-200 rounded-lg text-sm focus:outline-none">
                                @error('inv_date_purchase') <span class="text-red-500 text-xs mt-1 block">{{ $message }}</span> @enderror
                            </div>
                        </div>

                        <div class="flex justify-end gap-3 pt-4 border-t border-slate-100">
                            <button wire:click="$set('showInventoryCreateModal', false)" type="button" class="px-4 py-2 border border-slate-200 hover:bg-slate-50 text-slate-700 rounded-lg text-sm font-semibold transition-colors duration-150">
                                Batal
                            </button>
                            <button type="submit" class="px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white rounded-lg text-sm font-semibold shadow-sm transition-colors duration-150">
                                Simpan Batch
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
    @endif

    <!-- Inventory Edit Modal -->
    @if($showInventoryEditModal)
    <div class="fixed inset-0 z-50 overflow-y-auto">
        <div class="flex items-center justify-center min-h-screen px-4 pt-4 pb-20 text-center sm:block sm:p-0">
            <div class="fixed inset-0 transition-opacity" aria-hidden="true">
                <div class="absolute inset-0 bg-slate-900/40 backdrop-blur-xs"></div>
            </div>
            <span class="hidden sm:inline-block sm:align-middle sm:h-screen" aria-hidden="true">&#8203;</span>
            
            <div class="inline-block align-bottom bg-white rounded-xl text-left overflow-hidden shadow-xl transform transition-all sm:my-8 sm:align-middle sm:max-w-xl sm:w-full">
                <div class="p-6">
                    <h3 class="text-lg font-bold text-slate-900 mb-4">Edit Batch Stok</h3>
                    
                    <form wire:submit.prevent="updateInventory" class="space-y-4">
                        <div>
                            <label for="ei_med" class="block text-sm font-semibold text-slate-700">Pilih Obat</label>
                            <select wire:model="inv_medicine_id" id="ei_med" class="w-full mt-1.5 px-3 py-2 border border-slate-200 rounded-lg text-sm focus:outline-none">
                                <option value="">-- Pilih Obat --</option>
                                @foreach($this->allMedicines as $medItem)
                                    <option value="{{ $medItem->id }}">{{ $medItem->name }} ({{ $medItem->brand_name }})</option>
                                @endforeach
                            </select>
                            @error('inv_medicine_id') <span class="text-red-500 text-xs mt-1 block">{{ $message }}</span> @enderror
                        </div>

                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div>
                                <label for="ei_batch" class="block text-sm font-semibold text-slate-700">Nomor Batch</label>
                                <input wire:model="inv_batch_number" type="text" id="ei_batch" class="w-full mt-1.5 px-3 py-2 border border-slate-200 rounded-lg text-sm focus:outline-none">
                                @error('inv_batch_number') <span class="text-red-500 text-xs mt-1 block">{{ $message }}</span> @enderror
                            </div>
                            <div>
                                <label for="ei_expired" class="block text-sm font-semibold text-slate-700">Tanggal Kadaluarsa</label>
                                <input wire:model="inv_expired" type="date" id="ei_expired" class="w-full mt-1.5 px-3 py-2 border border-slate-200 rounded-lg text-sm focus:outline-none">
                                @error('inv_expired') <span class="text-red-500 text-xs mt-1 block">{{ $message }}</span> @enderror
                            </div>
                            <div>
                                <label for="ei_stock" class="block text-sm font-semibold text-slate-700">Stok Saat Ini</label>
                                <input wire:model="inv_stock" type="number" id="ei_stock" class="w-full mt-1.5 px-3 py-2 border border-slate-200 rounded-lg text-sm focus:outline-none">
                                @error('inv_stock') <span class="text-red-500 text-xs mt-1 block">{{ $message }}</span> @enderror
                            </div>
                            <div>
                                <label for="ei_min" class="block text-sm font-semibold text-slate-700">Batas Minimal Stok</label>
                                <input wire:model="inv_min_stock" type="number" id="ei_min" class="w-full mt-1.5 px-3 py-2 border border-slate-200 rounded-lg text-sm focus:outline-none">
                                @error('inv_min_stock') <span class="text-red-500 text-xs mt-1 block">{{ $message }}</span> @enderror
                            </div>
                            <div>
                                <label for="ei_purchase" class="block text-sm font-semibold text-slate-700">Harga Beli (Satuan)</label>
                                <input wire:model="inv_price_purchase" type="number" id="ei_purchase" class="w-full mt-1.5 px-3 py-2 border border-slate-200 rounded-lg text-sm focus:outline-none">
                                @error('inv_price_purchase') <span class="text-red-500 text-xs mt-1 block">{{ $message }}</span> @enderror
                            </div>
                            <div>
                                <label for="ei_sale" class="block text-sm font-semibold text-slate-700">Harga Jual (Satuan)</label>
                                <input wire:model="inv_price_sale" type="number" id="ei_sale" class="w-full mt-1.5 px-3 py-2 border border-slate-200 rounded-lg text-sm focus:outline-none">
                                @error('inv_price_sale') <span class="text-red-500 text-xs mt-1 block">{{ $message }}</span> @enderror
                            </div>
                            <div>
                                <label for="ei_create_date" class="block text-sm font-semibold text-slate-700">Tanggal Produksi</label>
                                <input wire:model="inv_date_create" type="date" id="ei_create_date" class="w-full mt-1.5 px-3 py-2 border border-slate-200 rounded-lg text-sm focus:outline-none">
                                @error('inv_date_create') <span class="text-red-500 text-xs mt-1 block">{{ $message }}</span> @enderror
                            </div>
                            <div>
                                <label for="ei_purchase_date" class="block text-sm font-semibold text-slate-700">Tanggal Pembelian</label>
                                <input wire:model="inv_date_purchase" type="date" id="ei_purchase_date" class="w-full mt-1.5 px-3 py-2 border border-slate-200 rounded-lg text-sm focus:outline-none">
                                @error('inv_date_purchase') <span class="text-red-500 text-xs mt-1 block">{{ $message }}</span> @enderror
                            </div>
                        </div>

                        <div class="flex justify-end gap-3 pt-4 border-t border-slate-100">
                            <button wire:click="$set('showInventoryEditModal', false)" type="button" class="px-4 py-2 border border-slate-200 hover:bg-slate-50 text-slate-700 rounded-lg text-sm font-semibold transition-colors duration-150">
                                Batal
                            </button>
                            <button type="submit" class="px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white rounded-lg text-sm font-semibold shadow-sm transition-colors duration-150">
                                Perbarui Batch
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
    @endif

    <!-- Adjustment Modal (Quick Stock Adjustment Logged) -->
    @if($showAdjustmentModal)
    <div class="fixed inset-0 z-50 overflow-y-auto">
        <div class="flex items-center justify-center min-h-screen px-4 pt-4 pb-20 text-center sm:block sm:p-0">
            <div class="fixed inset-0 transition-opacity" aria-hidden="true">
                <div class="absolute inset-0 bg-slate-900/40 backdrop-blur-xs"></div>
            </div>
            <span class="hidden sm:inline-block sm:align-middle sm:h-screen" aria-hidden="true">&#8203;</span>
            
            <div class="inline-block align-bottom bg-white rounded-xl text-left overflow-hidden shadow-xl transform transition-all sm:my-8 sm:align-middle sm:max-w-md sm:w-full">
                <div class="p-6">
                    <h3 class="text-lg font-bold text-slate-900 mb-2">Penyesuaian Stok</h3>
                    <p class="text-xs text-slate-500 mb-4">Obat: <span class="font-bold text-slate-700">{{ optional($adj_inventory->medicine)->name }}</span> (Batch: {{ $adj_inventory->batch_number }} - Stok saat ini: {{ $adj_inventory->stock }})</p>
                    
                    <form wire:submit.prevent="saveAdjustment" class="space-y-4">
                        <div>
                            <label for="adj_type" class="block text-sm font-semibold text-slate-700">Tipe Penyesuaian</label>
                            <select wire:model="adj_type" id="adj_type" class="w-full mt-1.5 px-3 py-2 border border-slate-200 rounded-lg text-sm focus:outline-none">
                                <option value="stockin">Stok Masuk (Stock In)</option>
                                <option value="stockout">Stok Keluar (Stock Out)</option>
                            </select>
                        </div>

                        <div>
                            <label for="adj_count" class="block text-sm font-semibold text-slate-700">Jumlah (Qty)</label>
                            <input wire:model="adj_count" type="number" id="adj_count" class="w-full mt-1.5 px-3 py-2 border border-slate-200 rounded-lg text-sm focus:outline-none">
                            @error('adj_count') <span class="text-red-500 text-xs mt-1 block">{{ $message }}</span> @enderror
                        </div>

                        <div>
                            <label for="adj_note" class="block text-sm font-semibold text-slate-700">Catatan / Keterangan</label>
                            <input wire:model="adj_note" type="text" id="adj_note" placeholder="Contoh: Stok masuk pembelian baru atau retur barang" class="w-full mt-1.5 px-3 py-2 border border-slate-200 rounded-lg text-sm focus:outline-none">
                            @error('adj_note') <span class="text-red-500 text-xs mt-1 block">{{ $message }}</span> @enderror
                        </div>

                        <div class="flex justify-end gap-3 pt-4 border-t border-slate-100">
                            <button wire:click="$set('showAdjustmentModal', false)" type="button" class="px-4 py-2 border border-slate-200 hover:bg-slate-50 text-slate-700 rounded-lg text-sm font-semibold transition-colors duration-150">
                                Batal
                            </button>
                            <button type="submit" class="px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white rounded-lg text-sm font-semibold shadow-sm transition-colors duration-150">
                                Simpan Penyesuaian
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
    @endif

    <!-- Medicine Delete Confirmation Modal -->
    @if($showMedicineDeleteModal)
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
                            <h3 class="text-lg font-bold text-slate-900">Hapus Master Obat</h3>
                            <div class="mt-2">
                                <p class="text-sm text-slate-500">Apakah Anda yakin ingin menghapus data obat <span class="font-semibold text-slate-800">{{ $deletingMedicine?->name }}</span>? Semua data stok fisik dari batch obat ini juga akan ikut terhapus.</p>
                            </div>
                        </div>
                    </div>
                    <div class="mt-5 sm:mt-4 sm:flex sm:flex-row-reverse gap-2">
                        <button wire:click="deleteMedicine" type="button" class="w-full sm:w-auto px-4 py-2 bg-red-600 hover:bg-red-700 text-white rounded-lg text-sm font-semibold shadow-sm transition-colors duration-150">
                            Hapus
                        </button>
                        <button wire:click="$set('showMedicineDeleteModal', false)" type="button" class="w-full sm:w-auto mt-3 sm:mt-0 px-4 py-2 border border-slate-200 hover:bg-slate-50 text-slate-700 rounded-lg text-sm font-semibold transition-colors duration-150">
                            Batal
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>
    @endif

    <!-- Inventory Delete Confirmation Modal -->
    @if($showInventoryDeleteModal)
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
                            <h3 class="text-lg font-bold text-slate-900">Hapus Batch Inventaris</h3>
                            <div class="mt-2">
                                <p class="text-sm text-slate-500">Apakah Anda yakin ingin menghapus batch <span class="font-semibold text-slate-800">{{ $deletingInventory?->batch_number }}</span> dari obat <span class="font-semibold text-slate-800">{{ optional($deletingInventory?->medicine)->name }}</span>? Tindakan ini tidak dapat dibatalkan.</p>
                            </div>
                        </div>
                    </div>
                    <div class="mt-5 sm:mt-4 sm:flex sm:flex-row-reverse gap-2">
                        <button wire:click="deleteInventory" type="button" class="w-full sm:w-auto px-4 py-2 bg-red-600 hover:bg-red-700 text-white rounded-lg text-sm font-semibold shadow-sm transition-colors duration-150">
                            Hapus
                        </button>
                        <button wire:click="$set('showInventoryDeleteModal', false)" type="button" class="w-full sm:w-auto mt-3 sm:mt-0 px-4 py-2 border border-slate-200 hover:bg-slate-50 text-slate-700 rounded-lg text-sm font-semibold transition-colors duration-150">
                            Batal
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>
    @endif
</div>
