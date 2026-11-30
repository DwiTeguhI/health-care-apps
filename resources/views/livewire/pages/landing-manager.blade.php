<?php

use function Livewire\Volt\{state, rules, computed, action, layout, mount};
use App\Models\LandingSetting;
use Illuminate\Support\Facades\Gate;

layout('layouts.app');

state([
    'hero_title' => '',
    'hero_subtitle' => '',
    'about_us_text' => '',
    'contact_phone' => '',
    'contact_email' => '',
    'clinic_address' => '',
    'is_active' => true,
    'settingsId' => null,
]);

rules([
    'hero_title' => 'required|string|max:150',
    'hero_subtitle' => 'required|string',
    'about_us_text' => 'required|string',
    'contact_phone' => 'required|string|max:20',
    'contact_email' => 'required|email|max:100',
    'clinic_address' => 'required|string',
    'is_active' => 'boolean',
]);

mount(function () {
    // Load or create default landing settings
    $settings = LandingSetting::first();
    
    if (!$settings) {
        $settings = LandingSetting::create([
            'hero_title' => 'CareFlow Clinic & Homecare',
            'hero_subtitle' => 'Layanan Kesehatan Modern Langsung ke Rumah Anda',
            'about_us_text' => 'Kami melayani kesehatan Anda baik di dalam klinik maupun kunjungan rumah (homecare) dengan tenaga medis profesional dan terpercaya. Sistem kami menghubungkan dokter dan perawat secara langsung untuk memberikan kenyamanan maksimal bagi keluarga Anda.',
            'contact_phone' => '021-12345678',
            'contact_email' => 'info@careflow.com',
            'clinic_address' => 'Jl. Kebon Jeruk No. 10, RT 01/RW 03, Jakarta Barat, DKI Jakarta',
            'is_active' => true
        ]);
    }

    $this->settingsId = $settings->id;
    $this->hero_title = $settings->hero_title;
    $this->hero_subtitle = $settings->hero_subtitle;
    $this->about_us_text = $settings->about_us_text;
    $this->contact_phone = $settings->contact_phone;
    $this->contact_email = $settings->contact_email;
    $this->clinic_address = $settings->clinic_address;
    $this->is_active = (bool) $settings->is_active;
});

$canManage = computed(function () {
    return Gate::allows('manage-catalog');
});

$save = action(function () {
    Gate::authorize('manage-catalog');
    $this->validate();

    $settings = LandingSetting::find($this->settingsId);
    if ($settings) {
        $settings->update([
            'hero_title' => $this->hero_title,
            'hero_subtitle' => $this->hero_subtitle,
            'about_us_text' => $this->about_us_text,
            'contact_phone' => $this->contact_phone,
            'contact_email' => $this->contact_email,
            'clinic_address' => $this->clinic_address,
            'is_active' => $this->is_active,
        ]);
    }

    $this->dispatch('toast', message: 'Pengaturan Landing Page berhasil disimpan.', type: 'success');
});

?>

<div class="space-y-6">
    <!-- Header -->
    <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4">
        <div>
            <h2 class="text-2xl font-bold text-slate-800 tracking-tight">Pengaturan Landing Page</h2>
            <p class="text-slate-500 text-sm">Sesuaikan judul utama, teks informasi, kontak, dan alamat klinik yang tampil pada beranda utama.</p>
        </div>
    </div>

    <!-- Manager Card Form -->
    <div class="bg-white rounded-xl shadow-sm border border-slate-100 p-6 max-w-3xl">
        <form wire:submit.prevent="save" class="space-y-5">
            
            <div class="border-b border-slate-100 pb-3 mb-2 flex items-center gap-2">
                <svg class="h-5 w-5 text-blue-500" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M11 3.055A9.001 9.001 0 1020.945 13H11V3.055z" /></svg>
                <h3 class="text-sm font-bold text-slate-800 uppercase tracking-wider">Bagian Utama (Hero Section)</h3>
            </div>

            <div>
                <label for="l_hero_title" class="block text-sm font-semibold text-slate-700">Judul Utama Beranda (Hero Title)</label>
                <input wire:model="hero_title" type="text" id="l_hero_title" class="w-full mt-1.5 px-3 py-2 border border-slate-200 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
                @error('hero_title') <span class="text-red-500 text-xs mt-1 block">{{ $message }}</span> @enderror
            </div>

            <div>
                <label for="l_hero_sub" class="block text-sm font-semibold text-slate-700">Subjudul / Deskripsi Utama (Hero Subtitle)</label>
                <textarea wire:model="hero_subtitle" id="l_hero_sub" rows="3" class="w-full mt-1.5 px-3 py-2 border border-slate-200 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-blue-500"></textarea>
                @error('hero_subtitle') <span class="text-red-500 text-xs mt-1 block">{{ $message }}</span> @enderror
            </div>

            <div class="border-b border-slate-100 pb-3 pt-3 mb-2 flex items-center gap-2">
                <svg class="h-5 w-5 text-blue-500" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M19 20H5a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v12a2 2 0 01-2 2z" /></svg>
                <h3 class="text-sm font-bold text-slate-800 uppercase tracking-wider">Tentang Kami (About Us)</h3>
            </div>

            <div>
                <label for="l_about" class="block text-sm font-semibold text-slate-700">Teks Deskripsi Klinik</label>
                <textarea wire:model="about_us_text" id="l_about" rows="4" class="w-full mt-1.5 px-3 py-2 border border-slate-200 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-blue-500"></textarea>
                @error('about_us_text') <span class="text-red-500 text-xs mt-1 block">{{ $message }}</span> @enderror
            </div>

            <div class="border-b border-slate-100 pb-3 pt-3 mb-2 flex items-center gap-2">
                <svg class="h-5 w-5 text-blue-500" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M3 5a2 2 0 012-2h3.28a1 1 0 01.94.725l.548 2.2a1 1 0 01-.321.988l-1.305.98a10.582 10.582 0 004.872 4.872l.98-1.305a1 1 0 01.988-.321l2.2.548a1 1 0 01.725.94V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z" /></svg>
                <h3 class="text-sm font-bold text-slate-800 uppercase tracking-wider">Kontak & Lokasi Klinik</h3>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label for="l_phone" class="block text-sm font-semibold text-slate-700">Nomor Telepon Klinik</label>
                    <input wire:model="contact_phone" type="text" id="l_phone" class="w-full mt-1.5 px-3 py-2 border border-slate-200 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
                    @error('contact_phone') <span class="text-red-500 text-xs mt-1 block">{{ $message }}</span> @enderror
                </div>

                <div>
                    <label for="l_email" class="block text-sm font-semibold text-slate-700">Email Resmi Klinik</label>
                    <input wire:model="contact_email" type="email" id="l_email" class="w-full mt-1.5 px-3 py-2 border border-slate-200 rounded-lg text-sm focus:outline-none">
                    @error('contact_email') <span class="text-red-500 text-xs mt-1 block">{{ $message }}</span> @enderror
                </div>
            </div>

            <div>
                <label for="l_address" class="block text-sm font-semibold text-slate-700">Alamat Fisik Klinik</label>
                <textarea wire:model="clinic_address" id="l_address" rows="2" class="w-full mt-1.5 px-3 py-2 border border-slate-200 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-blue-500"></textarea>
                @error('clinic_address') <span class="text-red-500 text-xs mt-1 block">{{ $message }}</span> @enderror
            </div>

            <div class="flex items-center gap-3 py-2 border-t border-slate-100 pt-4">
                <input wire:model="is_active" type="checkbox" id="l_is_active" class="h-4.5 w-4.5 text-blue-600 rounded border-slate-300 focus:ring-blue-500">
                <label for="l_is_active" class="text-sm font-semibold text-slate-700">Tampilkan Landing Page ke Publik</label>
            </div>

            @if($this->canManage)
            <div class="flex justify-end pt-4 border-t border-slate-100">
                <button type="submit" class="px-6 py-2.5 bg-blue-600 hover:bg-blue-700 text-white rounded-lg text-sm font-bold shadow-sm shadow-blue-500/10 transition-colors">
                    Simpan Konfigurasi
                </button>
            </div>
            @endif
        </form>
    </div>
</div>
