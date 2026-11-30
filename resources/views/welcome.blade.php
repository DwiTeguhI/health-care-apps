@php
    $settings = \App\Models\LandingSetting::first() ?? (object) [
        'hero_title' => 'CareFlow Clinic & Homecare',
        'hero_subtitle' => 'Layanan Kesehatan Modern Langsung ke Rumah Anda',
        'about_us_text' => 'Kami melayani kesehatan Anda baik di dalam klinik maupun kunjungan rumah (homecare) dengan tenaga medis profesional dan terpercaya. Sistem kami menghubungkan dokter dan perawat secara langsung untuk memberikan kenyamanan maksimal bagi keluarga Anda.',
        'contact_phone' => '021-12345678',
        'contact_email' => 'info@careflow.com',
        'clinic_address' => 'Jl. Kebon Jeruk No. 10, RT 01/RW 03, Jakarta Barat, DKI Jakarta',
        'is_active' => true
    ];
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="scroll-smooth">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>{{ $settings->hero_title }}</title>

        <!-- Fonts (Google Fonts Outfit & Inter) -->
        <link rel="preconnect" href="https://fonts.googleapis.com">
        <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
        <link href="https://fonts.googleapis.com/css?family=Outfit:400,500,600,700|Inter:400,500,600&display=swap" rel="stylesheet" />

        <!-- Scripts & Styles -->
        @vite(['resources/css/app.css', 'resources/js/app.js'])
        <style>
            body {
                font-family: 'Inter', sans-serif;
            }
            h1, h2, h3, .font-display {
                font-family: 'Outfit', sans-serif;
            }
        </style>
    </head>
    <body class="antialiased bg-slate-50 text-slate-800 selection:bg-blue-600 selection:text-white">

        <!-- Top Header Navigation -->
        <nav class="w-full fixed top-0 left-0 bg-white/80 backdrop-blur-md border-b border-slate-200/50 z-50">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                <div class="flex items-center justify-between h-16">
                    <div class="flex items-center gap-3">
                        <div class="size-9 rounded-lg bg-blue-600 flex items-center justify-center text-white shadow-sm shadow-blue-500/20">
                            <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M19.428 15.428a2 2 0 00-1.022-.547l-2.387-.477a6 6 0 00-3.86.517l-.318.158a6 6 0 01-3.86.517L6.05 15.21a2 2 0 00-1.806.547M8 4h8l-1 1v5.172a2 2 0 00.586 1.414l5 5c1.26 1.26.367 3.414-1.415 3.414H4.828c-1.782 0-2.674-2.154-1.414-3.414l5-5A2 2 0 009 10.172V5L8 4z" />
                            </svg>
                        </div>
                        <span class="font-bold text-lg tracking-tight text-slate-900 font-display">{{ $settings->hero_title }}</span>
                    </div>

                    <!-- Navigation Links -->
                    <div class="hidden md:flex items-center gap-8 text-sm font-semibold text-slate-600">
                        <a href="#hero" class="hover:text-blue-600 transition-colors">Beranda</a>
                        <a href="#about" class="hover:text-blue-600 transition-colors">Tentang Kami</a>
                        <a href="#services" class="hover:text-blue-600 transition-colors">Layanan</a>
                        <a href="#contact" class="hover:text-blue-600 transition-colors">Kontak</a>
                    </div>

                    <!-- Auth Actions -->
                    <div class="flex items-center gap-3">
                        @auth
                            <a href="{{ route('dashboard') }}" class="px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white text-xs font-bold rounded-lg shadow-sm shadow-blue-500/10 transition-all duration-150">
                                Dashboard Saya
                            </a>
                        @else
                            <a href="{{ route('login') }}" class="px-4 py-2 border border-slate-200 hover:bg-slate-50 text-slate-700 text-xs font-bold rounded-lg transition-colors">
                                Masuk Portal
                            </a>
                            <a href="{{ route('register') }}" class="px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white text-xs font-bold rounded-lg shadow-sm shadow-blue-500/10 transition-colors">
                                Daftar Pasien
                            </a>
                        @endauth
                    </div>
                </div>
            </div>
        </nav>

        <!-- Hero Section -->
        <section id="hero" class="relative pt-32 pb-20 md:pt-40 md:pb-28 overflow-hidden bg-gradient-to-br from-slate-900 via-slate-950 to-blue-950 text-white">
            <div class="absolute inset-0 opacity-10" style="background-image: radial-gradient(circle at 1px 1px, white 1.5px, transparent 0); background-size: 32px 32px;"></div>
            <div class="absolute -top-40 right-0 transform w-96 h-96 bg-blue-500/20 rounded-full blur-3xl"></div>
            
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 relative z-10">
                <div class="grid grid-cols-1 lg:grid-cols-2 gap-12 items-center">
                    <div class="space-y-6 text-left">
                        <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-bold uppercase tracking-wider bg-blue-500/10 border border-blue-500/30 text-blue-400">
                            <span class="h-1.5 w-1.5 rounded-full bg-blue-400"></span>
                            In-Clinic & Homecare O2O
                        </span>
                        <h1 class="text-4xl sm:text-5xl md:text-6xl font-extrabold leading-tight tracking-tight text-white font-display">
                            {{ $settings->hero_title }}
                        </h1>
                        <p class="text-slate-300 text-lg leading-relaxed max-w-xl">
                            {{ $settings->hero_subtitle }}
                        </p>
                        <div class="flex flex-wrap gap-4 pt-2">
                            <a href="{{ route('register') }}" class="px-6 py-3.5 bg-blue-600 hover:bg-blue-700 text-white font-bold rounded-xl shadow-lg shadow-blue-500/20 text-sm transition-all duration-150 transform hover:-translate-y-0.5">
                                Kunjungi Portal Pasien
                            </a>
                            <a href="#services" class="px-6 py-3.5 bg-slate-800 hover:bg-slate-700 border border-slate-700 text-white font-bold rounded-xl text-sm transition-colors duration-150">
                                Pelajari Layanan Medis
                            </a>
                        </div>
                    </div>

                    <!-- Right graphics placeholder -->
                    <div class="hidden lg:flex justify-center relative">
                        <div class="relative w-[480px] h-[360px] bg-slate-800/40 border border-slate-700/50 backdrop-blur-md rounded-2xl p-6 shadow-2xl flex flex-col justify-between">
                            <div class="flex justify-between items-center border-b border-slate-700/50 pb-4">
                                <div class="flex items-center gap-2">
                                    <div class="h-3 w-3 rounded-full bg-red-500"></div>
                                    <div class="h-3 w-3 rounded-full bg-yellow-500"></div>
                                    <div class="h-3 w-3 rounded-full bg-green-500"></div>
                                </div>
                                <span class="text-xs text-slate-500">{{ $settings->hero_title }} Portal</span>
                            </div>
                            <div class="flex-1 py-6 flex flex-col justify-center text-center space-y-4">
                                <div class="inline-flex size-14 rounded-full bg-blue-500/10 border border-blue-500/30 text-blue-400 items-center justify-center mx-auto">
                                    <svg class="h-7 w-7" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-3 7h3m-3 4h3m-6-4h.01M9 16h.01" /></svg>
                                </div>
                                <h3 class="text-lg font-bold text-white">Online-to-Offline Dispatch</h3>
                                <p class="text-xs text-slate-400 max-w-sm mx-auto">Sistem cerdas mencocokkan jadwal dokter, mengalokasikan kapasitas sesi, serta menghitung biaya transportasi homecare secara real-time.</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <!-- About Us Section -->
        <section id="about" class="py-20 bg-white">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                <div class="grid grid-cols-1 lg:grid-cols-2 gap-12 items-center">
                    <div class="space-y-6">
                        <span class="text-xs font-bold text-blue-600 uppercase tracking-widest block">Tentang Kami</span>
                        <h2 class="text-3xl md:text-4xl font-bold tracking-tight text-slate-900 font-display">Layanan Medis Berkualitas, Lebih Dekat Dengan Anda</h2>
                        <p class="text-slate-600 leading-relaxed text-base">
                            {{ $settings->about_us_text }}
                        </p>
                    </div>
                    <div class="grid grid-cols-2 gap-4">
                        <div class="bg-slate-50 p-6 rounded-xl border border-slate-100/50 space-y-2 text-center">
                            <span class="text-3xl font-extrabold text-blue-600 block">24/7</span>
                            <span class="text-sm font-semibold text-slate-700 block">Layanan Konsultasi</span>
                        </div>
                        <div class="bg-slate-50 p-6 rounded-xl border border-slate-100/50 space-y-2 text-center">
                            <span class="text-3xl font-extrabold text-blue-600 block">100%</span>
                            <span class="text-sm font-semibold text-slate-700 block">Staf Berizin (SIP)</span>
                        </div>
                        <div class="bg-slate-50 p-6 rounded-xl border border-slate-100/50 space-y-2 text-center">
                            <span class="text-3xl font-extrabold text-blue-600 block">O2O</span>
                            <span class="text-sm font-semibold text-slate-700 block">Kunjungan Rumah</span>
                        </div>
                        <div class="bg-slate-50 p-6 rounded-xl border border-slate-100/50 space-y-2 text-center">
                            <span class="text-3xl font-extrabold text-blue-600 block">EMR</span>
                            <span class="text-sm font-semibold text-slate-700 block">Rekam Medis Online</span>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <!-- Services Section -->
        <section id="services" class="py-20 bg-slate-50">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 text-center space-y-12">
                <div class="space-y-4 max-w-2xl mx-auto">
                    <span class="text-xs font-bold text-blue-600 uppercase tracking-widest block">Layanan Medis</span>
                    <h2 class="text-3xl md:text-4xl font-bold tracking-tight text-slate-900 font-display">Tipe Operasional & Fleksibilitas Pemeriksaan</h2>
                    <p class="text-slate-500 text-sm">Pilih jenis pemeriksaan medis langsung di klinik kami yang steril atau datangkan tenaga kesehatan ke rumah Anda.</p>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-8 max-w-4xl mx-auto">
                    <!-- Clinic Service Card -->
                    <div class="bg-white rounded-2xl p-8 border border-slate-100 shadow-xs text-left flex flex-col justify-between gap-6 hover:shadow-md transition-shadow">
                        <div class="space-y-4">
                            <div class="inline-flex size-12 rounded-xl bg-blue-50 border border-blue-100 text-blue-600 items-center justify-center">
                                <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4" /></svg>
                            </div>
                            <h3 class="text-xl font-bold text-slate-900">Pemeriksaan In-Clinic</h3>
                            <p class="text-sm text-slate-500 leading-relaxed">Kunjungi klinik modern kami. Layanan sterilisasi berstandar tinggi, didukung oleh peralatan medis diagnostik canggih serta ruang tunggu yang nyaman dan steril.</p>
                        </div>
                        <a href="{{ route('register') }}" class="inline-flex items-center gap-1 text-sm font-bold text-blue-600 hover:text-blue-700">
                            Pesan Jadwal Klinik &rarr;
                        </a>
                    </div>

                    <!-- Homecare Service Card -->
                    <div class="bg-white rounded-2xl p-8 border border-slate-100 shadow-xs text-left flex flex-col justify-between gap-6 hover:shadow-md transition-shadow">
                        <div class="space-y-4">
                            <div class="inline-flex size-12 rounded-xl bg-emerald-50 border border-emerald-100 text-emerald-600 items-center justify-center">
                                <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6" /></svg>
                            </div>
                            <h3 class="text-xl font-bold text-slate-900">Kunjungan Rumah (Homecare)</h3>
                            <p class="text-sm text-slate-500 leading-relaxed">Staf medis (dokter/perawat) kami mendatangi rumah Anda untuk memberikan perawatan tanpa perlu macet di jalan. Sangat disarankan untuk pemeriksaan anak, lansia, dan terapi rutin.</p>
                        </div>
                        <a href="{{ route('register') }}" class="inline-flex items-center gap-1 text-sm font-bold text-emerald-600 hover:text-emerald-700">
                            Pesan Layanan Homecare &rarr;
                        </a>
                    </div>
                </div>
            </div>
        </section>

        <!-- Contact Section -->
        <section id="contact" class="py-20 bg-white">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 text-center space-y-12">
                <div class="space-y-4 max-w-2xl mx-auto">
                    <span class="text-xs font-bold text-blue-600 uppercase tracking-widest block">Kontak & Lokasi</span>
                    <h2 class="text-3xl md:text-4xl font-bold tracking-tight text-slate-900 font-display">Hubungi Kami / Jadwalkan Kunjungan</h2>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-3 gap-6 max-w-4xl mx-auto text-left">
                    <div class="bg-slate-50 p-6 rounded-xl border border-slate-100 flex flex-col gap-2">
                        <span class="text-xs font-bold text-slate-400 uppercase tracking-wider block">Alamat Klinik</span>
                        <p class="text-sm text-slate-800 font-semibold leading-relaxed">{{ $settings->clinic_address }}</p>
                    </div>
                    <div class="bg-slate-50 p-6 rounded-xl border border-slate-100 flex flex-col gap-2">
                        <span class="text-xs font-bold text-slate-400 uppercase tracking-wider block">Telepon Operasional</span>
                        <p class="text-sm text-slate-800 font-semibold leading-relaxed">{{ $settings->contact_phone }}</p>
                    </div>
                    <div class="bg-slate-50 p-6 rounded-xl border border-slate-100 flex flex-col gap-2">
                        <span class="text-xs font-bold text-slate-400 uppercase tracking-wider block">Email Resmi</span>
                        <p class="text-sm text-slate-800 font-semibold leading-relaxed">{{ $settings->contact_email }}</p>
                    </div>
                </div>
            </div>
        </section>

        <!-- Footer -->
        <footer class="bg-slate-900 text-slate-400 py-12 border-t border-slate-800">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 flex flex-col md:flex-row items-center justify-between gap-6 text-sm">
                <div class="flex items-center gap-3">
                    <div class="size-8 rounded bg-blue-600 flex items-center justify-center text-white font-bold">
                        {{ mb_strtoupper(mb_substr($settings->hero_title ?: 'C', 0, 1)) }}
                    </div>
                    <span class="font-bold text-white">{{ $settings->hero_title }}</span>
                </div>
                <div>
                    &copy; {{ date('Y') }} {{ $settings->hero_title }}. Hak cipta dilindungi undang-undang.
                </div>
            </div>
        </footer>

    </body>
</html>
