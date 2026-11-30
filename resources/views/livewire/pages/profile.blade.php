<?php
    use function Livewire\Volt\{layout, state, mount};
    use Illuminate\Support\Facades\Auth;

    layout('layouts.app');

    state([
        'role' => ''
    ]);

    mount(function () {
        $this->role = Auth::user()->role ?: 'patient';
    });
?>

<div class="space-y-6">
    <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4">
        <div>
            <h2 class="text-2xl font-bold text-slate-800 tracking-tight">Halaman Profil</h2>
            <p class="text-slate-500 text-sm">Lihat dan perbarui data profil akun Anda</p>
        </div>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-3 gap-5">
        <div>
            @if($role === 'patient')
                <livewire:profile.card-info lazy />
            @else
                <livewire:profile.employee-card-info />
            @endif
        </div>
        <div class="md:col-span-2">
            <div class="grid grid-cols-1 gap-3">
                @if($role === 'patient')
                    <livewire:profile.update-data-form lazy />
                    <livewire:profile.update-contact-form lazy />
                    <livewire:profile.update-address-form lazy />
                @else
                    <livewire:profile.employee-data-form />
                @endif
                <livewire:profile.update-change-password-form />
            </div>
        </div>
    </div>
</div>
